<?php

namespace App\Policies;

use App\Models\QuizAttempt;
use App\Models\User;

class QuizAttemptPolicy
{
    /** Hanya pemilik pengerjaan. Dipakai @show dan @submit. */
    public function view(User $user, QuizAttempt $attempt): bool
    {
        return $attempt->student()->is($user);
    }

    /** Pemilik, belum selesai, dan masih dalam waktu (FR-34, D-36). Hanya untuk @saveAnswer. */
    public function answer(User $user, QuizAttempt $attempt): bool
    {
        return $this->view($user, $attempt)
            && ! $attempt->isFinished()
            && $attempt->isWithinTime(now());
    }
}
