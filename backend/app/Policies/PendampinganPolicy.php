<?php

namespace App\Policies;

use App\Models\Pendampingan;
use App\Models\User;

class PendampinganPolicy
{
    public function view(User $user, Pendampingan $p): bool
    {
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role === 'kader') {
            return $p->kader_id === $user->id;
        }
        if ($user->role === 'fasilitator') {
            return $p->fasilitator_id === $user->id;
        }

        return false;
    }

    public function kelolaFasilitator(User $user, Pendampingan $p): bool
    {
        return $user->role === 'fasilitator'
            && $p->fasilitator_id === $user->id
            && $p->status === 'aktif';
    }

    public function suntingRencanaDraf(User $user, Pendampingan $p): bool
    {
        return ($user->role === 'kader' && $p->kader_id === $user->id)
            || ($user->role === 'fasilitator' && $p->fasilitator_id === $user->id);
    }

    public function terbitkanRencana(User $user, Pendampingan $p): bool
    {
        return $user->role === 'fasilitator' && $p->fasilitator_id === $user->id;
    }

    public function batalkanSebagaiKader(User $user, Pendampingan $p): bool
    {
        return $user->role === 'kader' && $p->kader_id === $user->id;
    }

    public function respondPermintaan(User $user, Pendampingan $p): bool
    {
        return $user->role === 'fasilitator' && $p->fasilitator_id === $user->id;
    }

    public function tinjauan(User $user, Pendampingan $p): bool
    {
        return $this->kelolaFasilitator($user, $p);
    }
}
