<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreClassStudentRequest;
use App\Http\Requests\Admin\StoreSchoolClassRequest;
use App\Http\Requests\Admin\UpdateSchoolClassRequest;
use App\Models\PointLog;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Kelola kelas dan anggotanya (FR-08, FR-09).
 */
class SchoolClassController extends Controller
{
    public function index(): View
    {
        return view('admin.classes.index', [
            'classes' => SchoolClass::query()->with('teacher')->withCount('students')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.classes.create', ['teachers' => $this->teachers()]);
    }

    public function store(StoreSchoolClassRequest $request): RedirectResponse
    {
        $schoolClass = SchoolClass::create($request->validated());

        return redirect()->route('admin.classes.show', $schoolClass)->with('success', 'Kelas berhasil dibuat.');
    }

    public function show(SchoolClass $schoolClass): View
    {
        return view('admin.classes.show', [
            'schoolClass' => $schoolClass->load(['teacher', 'schedules']),
            'students' => $schoolClass->students()->orderBy('users.name')->get(),
            'candidates' => User::query()->where('role', User::ROLE_STUDENT)
                ->whereDoesntHave('enrollments', fn ($query) => $query->whereKey($schoolClass->id))
                ->orderBy('name')->get(),
        ]);
    }

    public function edit(SchoolClass $schoolClass): View
    {
        return view('admin.classes.edit', ['schoolClass' => $schoolClass, 'teachers' => $this->teachers()]);
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        $schoolClass->update($request->validated());

        return redirect()->route('admin.classes.show', $schoolClass)->with('success', 'Kelas berhasil diperbarui.');
    }

    /** XP siswa dihitung ulang dan folder berkas kelas dihapus (FR-15, FR-43). */
    public function destroy(SchoolClass $schoolClass, GamificationService $gamification): RedirectResponse
    {
        $userIds = PointLog::query()->where('class_id', $schoolClass->id)->distinct()->pluck('user_id');

        DB::transaction(function () use ($schoolClass, $userIds, $gamification) {
            $schoolClass->delete();
            $gamification->recalculateTotals($userIds);
        });

        Storage::disk(config('aksara.uploads.disk'))->deleteDirectory("classes/{$schoolClass->id}");

        return redirect()->route('admin.classes.index')->with('success', 'Kelas berhasil dihapus.');
    }

    /** Satu atau beberapa siswa sekaligus. */
    public function addStudents(StoreClassStudentRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        /** @var array<int, int|string> $studentIds */
        $studentIds = $request->validated('student_ids');
        $schoolClass->students()->attach($studentIds);

        return back()->with('success', count($studentIds).' siswa berhasil ditambahkan.');
    }

    public function removeStudent(SchoolClass $schoolClass, User $student): RedirectResponse
    {
        $schoolClass->students()->detach($student->id);

        return back()->with('success', 'Siswa berhasil dikeluarkan.');
    }

    /**
     * @return Collection<int, User>
     */
    private function teachers(): Collection
    {
        return User::query()->where('role', User::ROLE_TEACHER)->orderBy('name')->get();
    }
}
