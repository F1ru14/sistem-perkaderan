<?php

namespace App\Policies;

use App\Models\RujukanMentor;
use App\Models\User;

class RujukanPolicy
{
    public function view(User $user, RujukanMentor $r): bool
    {
        $r->loadMissing('pendampingan');
        if ($user->role === 'admin') {
            return true;
        }
        if ($user->role === 'kader') {
            return $r->pendampingan->kader_id === $user->id;
        }
        if ($user->role === 'mentor') {
            return $r->mentor_id === $user->id;
        }
        if ($user->role === 'fasilitator') {
            return $r->pendampingan->fasilitator_id === $user->id;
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
        $r->loadMissing('pendampingan');

        return $user->role === 'fasilitator'
            && $r->pendampingan->fasilitator_id === $user->id;
    }

    public function refleksiKader(User $user, RujukanMentor $r): bool
    {
        $r->loadMissing('pendampingan');

        return $user->role === 'kader' && $r->pendampingan->kader_id === $user->id;
    }
}
