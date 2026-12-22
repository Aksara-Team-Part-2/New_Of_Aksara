<?php

namespace App\Policies;

use App\Models\SchoolClass;
use App\Models\User;

/**
 * Hak akses kelas (NFR-03). Dipanggil dengan Gate::authorize('teach', $schoolClass).
 */
class SchoolClassPolicy
{
    /** Guru pengampu kelas. */
    public function teach(User $user, SchoolClass $schoolClass): bool
    {
        return $schoolClass->isTaughtBy($user);
    }

    /** Siswa yang terdaftar di kelas. */
    public function attend(User $user, SchoolClass $schoolClass): bool
    {
        return $schoolClass->hasStudent($user);
    }

    /** Admin dan guru pengampu selalu boleh; siswa hanya bila leaderboard kelas aktif (FR-48, FR-51). */
    public function viewLeaderboard(User $user, SchoolClass $schoolClass): bool
    {
        if ($user->isAdmin() || $schoolClass->isTaughtBy($user)) {
            return true;
        }

        return $schoolClass->leaderboard_enabled && $schoolClass->hasStudent($user);
    }
}
