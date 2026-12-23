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
    public function index(Request $request): View
    {
        return view('teacher.classes.index', [
            'classes' => $request->user()?->teaches()->withCount('students')->orderBy('name')->get(),
        ]);
    }

    public function show(SchoolClass $schoolClass): View
    {
        Gate::authorize('teach', $schoolClass);

        return view('teacher.classes.show', ['schoolClass' => $schoolClass->load('schedules')]);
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
