<?php

namespace App\Policies;

use App\Models\Quiz;
use App\Models\User;

class QuizPolicy
{
    /** Guru pengampu boleh mengubah soal selama kuis belum punya pengerjaan (D-12, FR-29). */
    public function editQuestions(User $user, Quiz $quiz): bool
    {
        return $quiz->schoolClass->isTaughtBy($user) && ! $quiz->hasAttempts();
    }
}
