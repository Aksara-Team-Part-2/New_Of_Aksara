<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\GradeSubmissionRequest;
use App\Models\Assignment;
use App\Models\Submission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Penilaian kiriman oleh guru pengampu (FR-23, FR-24).
 */
class SubmissionController extends Controller
{
    public function index(Assignment $assignment): View
    {
        Gate::authorize('teach', $assignment->schoolClass);

        return view('teacher.submissions.index', [
            'assignment' => $assignment,
            'students' => $assignment->schoolClass->students()->orderBy('users.name')->get(),
            'submissions' => $assignment->submissions()->get()
                ->each(fn (Submission $submission) => $submission->setRelation('assignment', $assignment))
                ->keyBy('student_id'),
        ]);
    }

    public function download(Submission $submission): StreamedResponse
    {
        Gate::authorize('teach', $submission->assignment->schoolClass);

        $disk = Storage::disk(config('aksara.uploads.disk'));
        abort_unless($disk->exists($submission->file_path), 404);

        $name = Str::slug($submission->student->name).'.'.pathinfo($submission->file_path, PATHINFO_EXTENSION);

        return $disk->download($submission->file_path, $name);
    }

    public function grade(GradeSubmissionRequest $request, Submission $submission): RedirectResponse
    {
        Gate::authorize('teach', $submission->assignment->schoolClass);

        $submission->update($request->validated());

        return back()->with('success', 'Nilai berhasil disimpan.');
    }
}
