<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Badge;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Total XP serta koleksi badge yang terbuka dan terkunci (FR-49).
 */
class AchievementController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $student */
        $student = $request->user();

        return view('student.achievements.index', [
            'student' => $student,
            'badges' => Badge::query()->orderBy('name')->get(),
            'ownedAt' => $student->badges()->pluck('user_badges.created_at', 'badges.id'),
            'pointLogs' => $student->pointLogs()->with(['schoolClass', 'submission.assignment', 'quizAttempt.quiz'])->latest()->take(10)->get(),
        ]);
    }
}
