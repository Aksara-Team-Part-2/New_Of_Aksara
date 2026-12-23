<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Contracts\View\View;

/**
 * Dashboard admin (FR-02).
 */
class DashboardController extends Controller
{
    public function index(): View
    {
        return view('admin.dashboard.index', [
            'teacherCount' => User::query()->where('role', User::ROLE_TEACHER)->count(),
            'studentCount' => User::query()->where('role', User::ROLE_STUDENT)->count(),
            'classCount' => SchoolClass::query()->count(),
        ]);
    }
}
