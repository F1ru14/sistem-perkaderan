<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenugasanRiwayat extends Model
{
    use HasUuids;

    protected $table = 'penugasan_riwayat';

    public const UPDATED_AT = null;

    protected $fillable = ['penugasan_id', 'jenis', 'nilai_lama', 'nilai_baru', 'aktor_id'];

    public function penugasan(): BelongsTo
    {
        return $this->belongsTo(PenugasanKader::class, 'penugasan_id');
    }

    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor_id');
    }
}
