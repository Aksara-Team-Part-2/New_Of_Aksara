<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\StoreSubmissionRequest;
use App\Models\Assignment;
use App\Models\Submission;
use App\Services\GamificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Kumpulkan, ganti, dan hapus jawaban tugas (FR-18 s.d. FR-22, FR-40, FR-43).
 */
class SubmissionController extends Controller
{
    public function store(StoreSubmissionRequest $request, Assignment $assignment, GamificationService $gamification): RedirectResponse
    {
        Gate::authorize('attend', $assignment->schoolClass);

        $studentId = (int) $request->user()?->id;
        $existing = $assignment->submissions()->where('student_id', $studentId)->first();

        // Kiriman pertama boleh terlambat (FR-18); mengganti berkas tidak (D-08, D-30).
        if ($existing !== null) {
            Gate::authorize('update', $existing);
        }

        /** @var UploadedFile $file */
        $file = $request->file('file');
        $path = (string) $file->store(
            "classes/{$assignment->class_id}/assignments/{$assignment->id}/submissions",
            config('aksara.uploads.disk'),
        );
        $oldPath = $existing?->file_path;

        $this->save($assignment, $studentId, $path, $gamification);

        if ($oldPath !== null) {
            Storage::disk(config('aksara.uploads.disk'))->delete($oldPath);
        }

        return back()->with('success', 'Tugas berhasil dikumpulkan.');
    }

    public function destroy(Submission $submission, GamificationService $gamification): RedirectResponse
    {
        Gate::authorize('attend', $submission->assignment->schoolClass);
        Gate::authorize('delete', $submission);

        DB::transaction(function () use ($submission, $gamification) {
            $submission->delete();
            $gamification->recalculateTotals([$submission->student_id]);
        });

        Storage::disk(config('aksara.uploads.disk'))->delete($submission->file_path);

        return redirect()->route('student.assignments.show', $submission->assignment_id)
            ->with('success', 'Kiriman berhasil dihapus.');
    }

    /** Simpan kiriman dan catat XP dalam satu transaksi (NFR-05). Bila gagal, berkas baru dibuang. */
    private function save(Assignment $assignment, int $studentId, string $path, GamificationService $gamification): void
    {
        try {
            DB::transaction(function () use ($assignment, $studentId, $path, $gamification) {
                $submission = Submission::query()->updateOrCreate(
                    ['assignment_id' => $assignment->id, 'student_id' => $studentId],
                    ['file_path' => $path, 'submitted_at' => now()],
                );
                $gamification->awardForSubmission($submission);
            });
        } catch (Throwable $e) {
            Storage::disk(config('aksara.uploads.disk'))->delete($path);

            throw $e;
        }
    }
}
