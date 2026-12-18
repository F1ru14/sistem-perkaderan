<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class RujukanMentor extends Model
{
    use HasUuids;

    protected $table = 'rujukan_mentor';

    protected $fillable = [
        'pendampingan_id', 'mentor_id', 'dibuat_oleh', 'tujuan_id', 'alasan_kebutuhan',
        'catatan_untuk_mentor', 'persetujuan_kader_at', 'status', 'alasan_penolakan',
        'catatan_pendampingan', 'catatan_hasil', 'alasan_pembatalan',
        'responded_at', 'completed_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'persetujuan_kader_at' => 'datetime',
            'responded_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function pendampingan(): BelongsTo
    {
        return $this->belongsTo(Pendampingan::class);
    }

    public function mentor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function tujuan(): BelongsTo
    {
        return $this->belongsTo(TujuanPengembangan::class, 'tujuan_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(RujukanRiwayat::class, 'rujukan_id')->orderBy('created_at');
    }

    public function refleksi(): HasOne
    {
        return $this->hasOne(RefleksiRujukan::class, 'rujukan_id');
    }
}
