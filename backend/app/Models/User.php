<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasUuids, Notifiable;

    protected $fillable = [
        'name', 'username', 'email', 'password', 'role', 'status', 'must_change_password', 'last_login_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function kaderProfile(): HasOne
    {
        return $this->hasOne(KaderProfile::class);
    }

    public function facilitatorProfile(): HasOne
    {
        return $this->hasOne(FacilitatorProfile::class);
    }

    public function mentorProfile(): HasOne
    {
        return $this->hasOne(MentorProfile::class);
    }

    public function kaderMinat(): HasMany
    {
        return $this->hasMany(KaderMinat::class, 'kader_id');
    }

    public function tesMinatHasil(): HasMany
    {
        return $this->hasMany(TesMinatHasil::class, 'kader_id')->orderByDesc('created_at')->orderByDesc('id');
    }

    public function pendampinganSebagaiKader(): HasMany
    {
        return $this->hasMany(Pendampingan::class, 'kader_id');
    }

    public function pendampinganSebagaiFasilitator(): HasMany
    {
        return $this->hasMany(Pendampingan::class, 'fasilitator_id');
    }

    public function siklusMinat(): HasMany
    {
        return $this->hasMany(SiklusMinat::class, 'kader_id');
    }

    public function minatMentor(): BelongsToMany
    {
        return $this->belongsToMany(Minat::class, 'mentor_minat', 'mentor_id', 'minat_id');
    }

    public function isRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isActive(): bool
    {
        return $this->status === 'aktif';
    }

    public function onboardingSelesai(): bool
    {
        if ($this->role !== 'kader') {
            return true;
        }

        return $this->kaderProfile()->exists()
            && $this->kaderMinat()->count() === 1
            && $this->pendampinganSebagaiKader()->exists();
    }
}
