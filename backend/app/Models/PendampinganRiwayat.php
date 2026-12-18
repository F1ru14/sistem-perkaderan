<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendampinganRiwayat extends Model
{
    use HasUuids;

    protected $table = 'pendampingan_riwayat';

    public const UPDATED_AT = null;

    protected $fillable = [
        'pendampingan_id', 'jenis', 'status_asal', 'status_tujuan',
        'fasilitator_asal', 'fasilitator_tujuan', 'aktor_id', 'alasan',
    ];

    public function pendampingan(): BelongsTo
    {
        return $this->belongsTo(Pendampingan::class);
    }
}
