<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Kelas yang diampu guru (FR-12).
 */
class SchoolClassController extends Controller
{
    /** Banyaknya materi, tugas, kuis, dan siswa yang tampil di halaman kelas. */
    private const PREVIEW = 5;

    public function index(Request $request): View
    {
        return view('teacher.classes.index', [
            'classes' => $request->user()?->teaches()->withCount('students')->orderBy('name')->get(),
        ]);
    }

    /** Materi, tugas, kuis, jadwal, dan siswa dalam satu halaman. */
    public function show(SchoolClass $schoolClass): View
    {
        Gate::authorize('teach', $schoolClass);

        return view('teacher.classes.show', [
            'schoolClass' => $schoolClass->load('schedules')->loadCount(['students', 'materials', 'assignments', 'quizzes']),
            'assignments' => $schoolClass->assignments()
                ->withCount(['submissions', 'submissions as ungraded_count' => fn ($query) => $query->whereNull('grade')])
                ->latest('deadline')
                ->take(self::PREVIEW)
                ->get(),
            'materials' => $schoolClass->materials()->latest()->take(self::PREVIEW)->get(),
            'quizzes' => $schoolClass->quizzes()->withCount('questions')->latest()->take(self::PREVIEW)->get(),
            'students' => $schoolClass->students()->orderBy('users.name')->take(self::PREVIEW)->get(),
        ]);
    }

    public function students(SchoolClass $schoolClass): View
    {
        Gate::authorize('teach', $schoolClass);

        return view('teacher.classes.students', [
            'schoolClass' => $schoolClass,
            'students' => $schoolClass->students()->orderBy('users.name')->get(),
        ]);
    }
}
