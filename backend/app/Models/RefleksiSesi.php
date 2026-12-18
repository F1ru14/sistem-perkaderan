<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefleksiSesi extends Model
{
    use HasUuids;

    protected $table = 'refleksi_sesi';

    protected $fillable = ['catatan_sesi_id', 'kader_id', 'isi'];

    public function catatanSesi(): BelongsTo
    {
        return $this->belongsTo(CatatanSesi::class);
    }
}
