<?php

namespace App\Policies;

use App\Models\Submission;
use App\Models\User;

/**
 * Siswa hanya boleh mengganti atau menghapus kirimannya sendiri,
 * sebelum deadline dan selama belum dinilai (D-28, D-30).
 */
class SubmissionPolicy
{
    public function update(User $user, Submission $submission): bool
    {
        return $this->isStillEditableBy($user, $submission);
    }

    public function delete(User $user, Submission $submission): bool
    {
        return $this->isStillEditableBy($user, $submission);
    }

    private function isStillEditableBy(User $user, Submission $submission): bool
    {
        return $submission->student_id === $user->id
            && ! $submission->isGraded()
            && ! $submission->assignment->isPastDeadline();
    }
}
