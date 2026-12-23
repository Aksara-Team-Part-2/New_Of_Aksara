<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Services\MonitoringService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

/**
 * Rekap nilai kelas (FR-26).
 */
class GradeController extends Controller
{
    public function recap(SchoolClass $schoolClass, MonitoringService $monitoring): View
    {
        Gate::authorize('teach', $schoolClass);

        $schoolClass->quizzes()->get()->each(fn (Quiz $quiz) => $quiz->finalizeExpiredAttempts());

        return view('teacher.grades.recap', [
            'schoolClass' => $schoolClass,
            'assignments' => $schoolClass->assignments()->orderBy('deadline')->get(),
            'quizzes' => $schoolClass->quizzes()->oldest()->get(),
            'rows' => $monitoring->recap($schoolClass),
        ]);
    }
}
