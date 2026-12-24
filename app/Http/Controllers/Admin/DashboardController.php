<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Contracts\View\View;

/**
 * Dashboard admin: jumlah akun per peran, kelas, dan badge.
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard', [
            'studentCount' => User::query()->where('role', User::ROLE_STUDENT)->count(),
            'teacherCount' => User::query()->where('role', User::ROLE_TEACHER)->count(),
            'classCount' => SchoolClass::query()->count(),
            'studentsWithoutClass' => User::query()->where('role', User::ROLE_STUDENT)->whereDoesntHave('enrollments')->count(),
            'classes' => SchoolClass::query()->with('teacher')->withCount('students')->latest()->take(6)->get(),
            'badges' => Badge::query()->withCount('users')->orderByDesc('users_count')->orderBy('name')->take(5)->get(),
        ]);
    }
}
