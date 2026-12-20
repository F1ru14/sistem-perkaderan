<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KaderMinat extends Model
{
    use HasUuids;

    protected $table = 'kader_minat';

    protected $fillable = ['kader_id', 'minat_id', 'motivasi', 'tujuan_awal'];

    protected function casts(): array
    {
        return ['tujuan_awal' => 'array'];
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kader_id');
    }

    public function minat(): BelongsTo
    {
        return $this->belongsTo(Minat::class);
    }

    public function siklusMinat(): HasMany
    {
        return $this->hasMany(SiklusMinat::class);
    }
}
