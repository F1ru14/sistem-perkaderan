<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Minat extends Model
{
    use HasUuids;

    protected $table = 'minat';

    protected $fillable = ['nama', 'deskripsi', 'rumpun', 'status'];

    public const RUMPUN = [
        'entrepreneur' => 'Entrepreneur',
        'politisi' => 'Politisi',
        'akademisi' => 'Akademisi',
        'pengabdi_persyarikatan' => 'Pengabdi Persyarikatan',
    ];

    public function kompetensi(): HasMany
    {
        return $this->hasMany(Kompetensi::class)->orderBy('urutan');
    }

    public function kaderMinat(): HasMany
    {
        return $this->hasMany(KaderMinat::class);
    }

    public function siklusMinat(): HasMany
    {
        return $this->hasMany(SiklusMinat::class);
    }

    public function mentors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'mentor_minat', 'minat_id', 'mentor_id');
    }

    public function rumpunLabel(): string
    {
        return self::RUMPUN[$this->rumpun] ?? $this->rumpun;
    }
}
