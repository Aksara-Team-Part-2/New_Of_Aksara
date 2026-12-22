<?php

namespace App\Http\Controllers;

use App\Http\Requests\Teacher\UpdateLeaderboardRequest;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\GamificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Leaderboard per kelas untuk admin, guru pengampu, dan siswa terdaftar (FR-46 s.d. FR-48, FR-51).
 */
class LeaderboardController extends Controller
{
    public function show(Request $request, SchoolClass $schoolClass, GamificationService $gamification): View
    {
        Gate::authorize('viewLeaderboard', $schoolClass);

        /** @var User $viewer */
        $viewer = $request->user();

        return view('leaderboard.show', [
            'schoolClass' => $schoolClass,
            'rows' => $gamification->leaderboard($schoolClass, $viewer),
            'canToggle' => $schoolClass->isTaughtBy($viewer),
        ]);
    }

    /** Guru pengampu menyalakan atau mematikan leaderboard kelasnya; XP tetap tercatat (FR-51, D-37). */
    public function update(UpdateLeaderboardRequest $request, SchoolClass $schoolClass): RedirectResponse
    {
        Gate::authorize('teach', $schoolClass);

        $schoolClass->update(['leaderboard_enabled' => $request->boolean('leaderboard_enabled')]);

        return back()->with('success', $schoolClass->leaderboard_enabled
            ? 'Leaderboard dinyalakan.'
            : 'Leaderboard dimatikan. XP siswa tetap tercatat.');
    }
}
