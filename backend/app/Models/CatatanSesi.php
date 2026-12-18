<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class CatatanSesi extends Model
{
    use HasUuids;

    protected $table = 'catatan_sesi';

    protected $fillable = [
        'pendampingan_id', 'fasilitator_id', 'tanggal_sesi', 'moda', 'topik',
        'catatan_pembahasan', 'tindak_lanjut', 'tanggal_sesi_berikutnya', 'disunting_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_sesi' => 'date',
            'tanggal_sesi_berikutnya' => 'date',
            'disunting_pada' => 'datetime',
        ];
    }

    public function pendampingan(): BelongsTo
    {
        return $this->belongsTo(Pendampingan::class);
    }

    public function fasilitator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fasilitator_id');
    }

    public function refleksi(): HasOne
    {
        return $this->hasOne(RefleksiSesi::class);
    }
}
