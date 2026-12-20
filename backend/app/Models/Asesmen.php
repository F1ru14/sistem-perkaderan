<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Asesmen extends Model
{
    use HasUuids;

    protected $table = 'asesmen';

    protected $fillable = ['siklus_minat_id', 'jenis', 'komentar', 'submitted_at', 'locked_at'];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function siklusMinat(): BelongsTo
    {
        return $this->belongsTo(SiklusMinat::class, 'siklus_minat_id');
    }

    public function skor(): HasMany
    {
        return $this->hasMany(AsesmenSkor::class, 'asesmen_id');
    }

    public function isLocked(): bool
    {
        if ($this->locked_at !== null) {
            return true;
        }

        return $this->submitted_at->copy()->addDays(7)->isPast();
    }
}
