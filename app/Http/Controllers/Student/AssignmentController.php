<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use App\Models\SchoolClass;
use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar dan rincian tugas untuk siswa (FR-18).
 */
class AssignmentController extends Controller
{
    public function index(Request $request, SchoolClass $schoolClass): View
    {
        Gate::authorize('attend', $schoolClass);

        $assignments = $schoolClass->assignments()
            ->with(['submissions' => fn ($query) => $query->where('student_id', $request->user()?->id)])
            ->orderByDesc('deadline')
            ->get();

        return view('student.assignments.index', compact('schoolClass', 'assignments'));
    }

    public function show(Request $request, Assignment $assignment, GamificationService $gamification): View
    {
        Gate::authorize('attend', $assignment->schoolClass);

        return view('student.assignments.show', [
            'assignment' => $assignment,
            'submission' => $assignment->submissions()->with('pointLog')->where('student_id', $request->user()?->id)->first(),
            'pointsNow' => $gamification->pointsForAssignment($assignment, now()),
        ]);
    }
}
