<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index()
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        $student = $user->studentProfile ?? \App\Models\Student::where('user_id', $user->id)->first();
        
        $outstandingBalance = 0;
        $subjectsCount = 0;
        
        if ($student) {
            $activeSyId = \App\Models\SchoolYear::where('is_current', true)->value('id');
            $feesQuery = \App\Models\StudentFee::where('student_id', $student->id);
            if ($activeSyId && (clone $feesQuery)->where('school_year_id', $activeSyId)->exists()) {
                $feesQuery->where('school_year_id', $activeSyId);
            }
            $outstandingBalance = $feesQuery->sum('balance');

            $gradesQuery = \App\Models\Grade::where('student_id', $student->id);
            if ($activeSyId && (clone $gradesQuery)->where('school_year_id', $activeSyId)->exists()) {
                $gradesQuery->where('school_year_id', $activeSyId);
            }
            $subjectsCount = $gradesQuery->distinct('subject_id')->count('subject_id');
        }

        return view('student.dashboard', compact('student', 'outstandingBalance', 'subjectsCount'));
    }

    /**
     * Display the authenticated student's official digital ID card.
     */
    public function idCard()
    {
        $user = \Illuminate\Support\Facades\Auth::user();
        $student = $user->studentProfile ?? \App\Models\Student::where('user_id', $user->id)->first();
        if (!$student) {
            return redirect()->route('student.dashboard')->with('error', 'Student profile not found.');
        }

        $schoolYearName = $student->schoolYear?->name ?? '2026 - 2027';
        $name = "{$student->first_name} " . ($student->middle_name ? $student->middle_name[0] . '. ' : '') . $student->last_name;
        
        $guardianName = $student->guardian_name ?: ($student->father_profile['name'] ?? $student->mother_profile['name'] ?? 'Parent / Guardian');
        $guardianPhone = $student->guardian_phone ?: ($student->father_profile['mobile'] ?? $student->mother_profile['mobile'] ?? 'Tel: (043) 404-9927');

        return view('id-card.show', [
            'cardType'             => 'student',
            'idNumber'             => $student->student_number,
            'name'                 => $name,
            'levelOrRole'          => $student->grade_level ?: 'Student',
            'schoolYear'           => 'SY: ' . $schoolYearName,
            'photoUrl'             => $student->avatar_url,
            'emergencyContactName' => $guardianName,
            'emergencyContactPhone'=> $guardianPhone,
            'backUrl'              => route('student.dashboard'),
            'uploadUrl'            => null,
            'canUpload'            => false,
        ]);
    }
}
