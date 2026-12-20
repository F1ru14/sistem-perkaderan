<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pendampingan extends Model
{
    use HasUuids;

    protected $table = 'pendampingan';

    public const STATUS_OPEN = ['menunggu', 'belum_terhubung', 'aktif'];

    public const STATUS_NONAKTIF = ['menunggu', 'belum_terhubung', 'ditolak'];

    protected $fillable = [
        'kader_id', 'fasilitator_id', 'status',
        'alasan_penolakan', 'alasan_pembatalan', 'alasan_pengakhiran', 'dibatalkan_oleh',
        'active_at', 'closed_at', 'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'active_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kader_id');
    }

    public function fasilitator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fasilitator_id');
    }

    public function kaderMinat(): HasMany
    {
        return $this->hasMany(KaderMinat::class, 'kader_id', 'kader_id')->orderBy('created_at');
    }

    public function siklusMinat(): HasMany
    {
        return $this->hasMany(SiklusMinat::class)->orderBy('created_at');
    }

    public function penugasan(): HasMany
    {
        return $this->hasMany(PenugasanKader::class)->orderBy('slot');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(PendampinganRiwayat::class)->orderBy('created_at');
    }

    public function catatanSesi(): HasMany
    {
        return $this->hasMany(CatatanSesi::class)->orderByDesc('tanggal_sesi')->orderByDesc('created_at');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::STATUS_OPEN, true);
    }
}
