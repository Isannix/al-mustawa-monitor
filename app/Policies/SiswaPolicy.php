<?php

namespace App\Policies;

use App\Models\Siswa;
use App\Models\User;

class SiswaPolicy
{
    public function view(User $user, Siswa $siswa): bool
    {
        if ($user->role === 'admin') {
            return true;
        }

        if ($user->role === 'wali') {
            return (int) $siswa->wali_user_id === (int) $user->id;
        }

        if ($user->role === 'guru' && $user->guru) {
            return $user->guru->canAccessKelas((int) $siswa->kelas_id);
        }

        return false;
    }
}
