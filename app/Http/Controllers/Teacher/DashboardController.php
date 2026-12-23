<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Models\Submission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Dashboard guru (FR-02).
 */
class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $classes = $request->user()?->teaches()->withCount(['students', 'assignments'])->orderBy('name')->get();

        return view('teacher.dashboard.index', [
            'classes' => $classes,
            'ungradedCount' => Submission::query()->whereNull('grade')
                ->whereHas('assignment', fn ($query) => $query->whereIn('class_id', $classes?->modelKeys() ?? []))
                ->count(),
        ]);
    }
}
