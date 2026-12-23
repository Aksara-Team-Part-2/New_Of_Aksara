<?php

namespace App\Http\Controllers\Teacher;

use App\Exports\RecapExport;
use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\SchoolClass;
use App\Services\MonitoringService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Siswa perlu perhatian (FR-53, FR-54) dan ekspor rekap (FR-55).
 */
class MonitoringController extends Controller
{
    public function needsAttention(SchoolClass $schoolClass, MonitoringService $monitoring): View
    {
        Gate::authorize('teach', $schoolClass);

        return view('teacher.monitoring.needs-attention', [
            'schoolClass' => $schoolClass,
            'students' => $monitoring->studentsNeedingAttention($schoolClass),
        ]);
    }

    public function exportRecap(SchoolClass $schoolClass, MonitoringService $monitoring): BinaryFileResponse
    {
        Gate::authorize('teach', $schoolClass);

        $schoolClass->quizzes()->get()->each(fn (Quiz $quiz) => $quiz->finalizeExpiredAttempts());

        $export = new RecapExport(
            $schoolClass->assignments()->orderBy('deadline')->get(),
            $schoolClass->quizzes()->oldest()->get(),
            $monitoring->recap($schoolClass),
        );

        return Excel::download($export, 'rekap-'.Str::slug($schoolClass->name).'.xlsx');
    }
}
