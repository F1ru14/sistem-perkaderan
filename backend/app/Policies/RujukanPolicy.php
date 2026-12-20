<?php

namespace App\Policies;

use App\Models\RujukanMentor;
use App\Models\User;

class RujukanPolicy
{
    public function view(User $user, RujukanMentor $r): bool
    {
        $r->loadMissing('siklusMinat.pendampingan');
        $p = $r->siklusMinat?->pendampingan;
        if (! $p) {
            return false;
        }
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role === 'kader') {
            return $p->kader_id === $user->id;
        }
        if ($user->role === 'mentor') {
            return $r->mentor_id === $user->id;
        }
        if ($user->role === 'fasilitator') {
            return $p->fasilitator_id === $user->id;
        }

        return false;
    }

    public function respond(User $user, RujukanMentor $r): bool
    {
        return $user->role === 'mentor' && $r->mentor_id === $user->id;
    }

    public function kelolaMentor(User $user, RujukanMentor $r): bool
    {
        return $user->role === 'mentor' && $r->mentor_id === $user->id;
    }

    public function batalkan(User $user, RujukanMentor $r): bool
    {
        $r->loadMissing('siklusMinat.pendampingan');

        return $user->role === 'fasilitator'
            && $r->siklusMinat?->pendampingan?->fasilitator_id === $user->id;
    }

    public function refleksiKader(User $user, RujukanMentor $r): bool
    {
        $r->loadMissing('siklusMinat.pendampingan');

        return $user->role === 'kader'
            && $r->siklusMinat?->pendampingan?->kader_id === $user->id;
    }
}
