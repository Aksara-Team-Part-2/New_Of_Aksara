<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Assignment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Dashboard siswa (FR-02).
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $classes = $user?->enrollments()->orderBy('name')->get();

        return view('student.dashboard.index', [
            'user' => $user,
            'classes' => $classes,
            'pending' => Assignment::query()->with('schoolClass')
                ->whereIn('class_id', $classes?->modelKeys() ?? [])
                ->whereDoesntHave('submissions', fn ($query) => $query->where('student_id', $user?->id))
                ->orderBy('deadline')
                ->get(),
        ]);
    }
}
