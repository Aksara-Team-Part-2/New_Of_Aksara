<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Kelas yang diikuti siswa.
 */
class SchoolClassController extends Controller
{
    public function index(Request $request): View
    {
        return view('student.classes.index', [
            'classes' => $request->user()?->enrollments()->with('teacher')->orderBy('name')->get(),
        ]);
    }

    public function show(SchoolClass $schoolClass): View
    {
        Gate::authorize('attend', $schoolClass);

        return view('student.classes.show', ['schoolClass' => $schoolClass->load(['teacher', 'schedules'])]);
    }
}
