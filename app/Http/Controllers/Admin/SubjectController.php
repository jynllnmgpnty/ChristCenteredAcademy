<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Subject;
use Illuminate\Http\Request;

class SubjectController extends Controller
{
    public function index(Request $request)
    {
        $query = Subject::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%')
                  ->orWhere('code', 'like', '%' . $search . '%');
            });
        }

        if ($request->filled('grade_level')) {
            $query->where('grade_level', $request->grade_level);
        }

        $subjects = $query->latest()->paginate(10)->withQueryString();
        return view('admin.subjects.index', compact('subjects'));
    }

    public function create()
    {
        return view('admin.subjects.create');
    }

    public function store(Request $request)
    {
        if ($request->has('grade_level') && !$request->has('grade_levels')) {
            $gl = $request->input('grade_level');
            $request->merge(['grade_levels' => is_array($gl) ? $gl : ($gl ? [$gl] : [])]);
        }

        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'code'           => 'nullable|string|unique:subjects,code',
            'grade_levels'   => 'required|array|min:1',
            'grade_levels.*' => 'required|string',
            'is_subject'     => 'nullable|boolean',
            'description'    => 'nullable|string',
        ], [
            'grade_levels.required' => 'Please select at least one grade level.',
            'grade_levels.min'      => 'Please select at least one grade level.',
        ]);

        $cleanName = trim($validated['name']);
        $createdGrades = [];
        $isSubject = $request->has('is_subject')
            ? $request->boolean('is_subject')
            : !in_array(strtolower($cleanName), ['arrival', 'arrival time', 'assembly', 'morning assembly', 'flag ceremony', 'recess', 'lunch', 'break', 'dismissal', 'homeroom routine', 'routine', 'dispersal']);

        foreach ($validated['grade_levels'] as $gradeLevel) {
            $targetGradeNorm = in_array($gradeLevel, ['Kinder', 'Kindergarten'])
                ? ['Kindergarten', 'Kinder']
                : [$gradeLevel];

            $exists = Subject::whereRaw('LOWER(TRIM(name)) = ?', [strtolower($cleanName)])
                ->whereIn('grade_level', $targetGradeNorm)
                ->exists();

            if ($exists) {
                continue;
            }

            $code = (!empty($validated['code']) && count($validated['grade_levels']) === 1)
                ? $validated['code']
                : Subject::generateUniqueCode($cleanName, $gradeLevel);

            Subject::create([
                'name'        => $cleanName,
                'code'        => $code,
                'grade_level' => $gradeLevel,
                'is_subject'  => $isSubject,
                'description' => $validated['description'] ?? null,
            ]);
            $createdGrades[] = $gradeLevel;
        }

        if (empty($createdGrades)) {
            return back()->withInput()->withErrors([
                'name' => "A subject named '{$cleanName}' already exists for the selected grade level(s).",
            ]);
        }

        $msg = count($createdGrades) > 1
            ? "Subject '{$cleanName}' created for " . implode(', ', $createdGrades) . ' successfully.'
            : 'Subject created successfully.';

        return redirect()->route('admin.subjects.index')->with('success', $msg);
    }

    public function edit(Subject $subject)
    {
        return view('admin.subjects.edit', compact('subject'));
    }

    public function update(Request $request, Subject $subject)
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'code'        => 'nullable|string|unique:subjects,code,' . $subject->id,
            'grade_level' => 'required|string',
            'is_subject'  => 'nullable|boolean',
            'description' => 'nullable|string',
        ]);

        if ($request->has('is_subject')) {
            $validated['is_subject'] = $request->boolean('is_subject');
        }

        if (empty($validated['code'])) {
            $validated['code'] = $subject->code ?: Subject::generateUniqueCode($validated['name'], $validated['grade_level'], $subject->id);
        }

        $subject->update($validated);

        return redirect()->route('admin.subjects.index')->with('success', 'Subject updated successfully.');
    }

    public function destroy(Subject $subject)
    {
        if ($subject->assignments()->exists()) {
            return redirect()->route('admin.subjects.index')->with('error', 'Cannot delete subject because it is currently assigned to sections.');
        }

        $subject->delete();

        return redirect()->route('admin.subjects.index')->with('success', 'Subject deleted successfully.');
    }
}
