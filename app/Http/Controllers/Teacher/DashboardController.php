<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $teacherId = \Illuminate\Support\Facades\Auth::id();
        $activeSy = \App\Models\SchoolYear::where('is_current', true)->first();

        $assignmentsQuery = \App\Models\SubjectAssignment::academicOnly()->where('teacher_id', $teacherId);
        if ($activeSy) {
            $hasCurrentLoads = (clone $assignmentsQuery)->where('school_year_id', $activeSy->id)->exists();
            if ($hasCurrentLoads) {
                $assignmentsQuery->where('school_year_id', $activeSy->id);
            }
        }

        $activeClassesCount = (clone $assignmentsQuery)->count();
        $latestAssignments = $assignmentsQuery->with(['subject', 'schoolYear'])->get();

        return view('teacher.dashboard', compact('activeClassesCount', 'latestAssignments'));
    }

    /**
     * Display the authenticated faculty member's official digital ID card.
     */
    public function idCard()
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        $schoolYearName = \App\Models\SchoolYear::where('is_current', true)->value('name') ?? '2026 - 2027';
        $idNumber = $user->student_id_number ?: 'FAC-' . str_pad($user->id, 4, '0', STR_PAD_LEFT);

        return view('id-card.show', [
            'cardType'             => 'faculty',
            'idNumber'             => $idNumber,
            'name'                 => $user->name,
            'levelOrRole'          => 'Faculty Member',
            'schoolYear'           => 'SY: ' . $schoolYearName,
            'photoUrl'             => $user->avatar_url,
            'emergencyContactName' => 'Office of Administration',
            'emergencyContactPhone'=> $user->phone ?: 'Tel: (043) 404-9927',
            'backUrl'              => route('teacher.dashboard'),
            'uploadUrl'            => null,
            'canUpload'            => false,
        ]);
    }
}
