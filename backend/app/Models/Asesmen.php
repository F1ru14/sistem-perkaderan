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

    protected $fillable = ['pendampingan_id', 'jenis', 'komentar', 'submitted_at', 'locked_at'];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    public function pendampingan(): BelongsTo
    {
        return $this->belongsTo(Pendampingan::class);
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
