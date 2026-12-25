<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreAssignmentRequest;
use App\Http\Requests\Teacher\UpdateAssignmentRequest;
use App\Models\Assignment;
use App\Models\SchoolClass;
use App\Models\Submission;
use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Tugas kelas oleh guru pengampu (FR-17, FR-43).
 */
class AssignmentController extends Controller
{
    public function index(SchoolClass $schoolClass): View
    {
        Gate::authorize('teach', $schoolClass);

        $assignments = $schoolClass->assignments()->withCount('submissions')->orderByDesc('deadline')->get();

        return view('teacher.assignments.index', compact('schoolClass', 'assignments'));
    }

    public function create(SchoolClass $schoolClass): View
    {
        Gate::authorize('teach', $schoolClass);

        return view('teacher.assignments.create', compact('schoolClass'));
    }

    public function store(StoreAssignmentRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('teach', $schoolClass);

        $schoolClass->assignments()->create($request->validated());

        return redirect()->route('teacher.classes.assignments.index', $schoolClass)
            ->with('success', 'Tugas berhasil dibuat.');
    }

    public function show(Assignment $assignment): View
    {
        Gate::authorize('teach', $assignment->schoolClass);

        return view('teacher.assignments.show', compact('assignment'));
    }

    public function edit(Assignment $assignment): View
    {
        Gate::authorize('teach', $assignment->schoolClass);

        return view('teacher.assignments.edit', compact('assignment'));
    }

    /** Bila deadline berubah, XP kiriman yang sudah ada dihitung ulang (FR-43). */
    public function update(UpdateAssignmentRequest $request, Assignment $assignment, GamificationService $gamification): RedirectResponse
    {
        Gate::authorize('teach', $assignment->schoolClass);

        DB::transaction(function () use ($request, $assignment, $gamification) {
            $assignment->update($request->validated());

            if ($assignment->wasChanged('deadline')) {
                $assignment->submissions()->has('pointLog')->get()->each(
                    fn (Submission $submission) => $gamification->awardForSubmission($submission->setRelation('assignment', $assignment))
                );
            }
        });

        return redirect()->route('teacher.assignments.show', $assignment)->with('success', 'Tugas berhasil diperbarui.');
    }

    /** XP siswa dihitung ulang dan folder kiriman dihapus (FR-15, FR-43). */
    public function destroy(Assignment $assignment, GamificationService $gamification): RedirectResponse
    {
        Gate::authorize('teach', $assignment->schoolClass);

        $userIds = $assignment->submissions()->pluck('student_id');

        DB::transaction(function () use ($assignment, $userIds, $gamification) {
            $assignment->delete();
            $gamification->recalculateTotals($userIds);
        });

        Storage::disk(config('aksara.uploads.disk'))
            ->deleteDirectory("classes/{$assignment->class_id}/assignments/{$assignment->id}");

        return redirect()->route('teacher.classes.assignments.index', $assignment->class_id)
            ->with('success', 'Tugas berhasil dihapus.');
    }
}
