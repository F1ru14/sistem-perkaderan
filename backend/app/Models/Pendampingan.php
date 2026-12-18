<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pendampingan extends Model
{
    use HasUuids;

    protected $table = 'pendampingan';

    public const STATUS_OPEN = ['menunggu', 'belum_terhubung', 'aktif'];

    protected $fillable = [
        'kader_id', 'fasilitator_id', 'minat_id', 'status', 'motivasi', 'tujuan_awal',
        'alasan_penolakan', 'alasan_pembatalan', 'alasan_pengakhiran', 'dibatalkan_oleh',
        'active_at', 'closed_at', 'closed_by', 'review_opened_at', 'review_comment', 'review_closed_at',
    ];

    protected function casts(): array
    {
        return [
            'active_at' => 'datetime',
            'closed_at' => 'datetime',
            'review_opened_at' => 'datetime',
            'review_closed_at' => 'datetime',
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

    public function minat(): BelongsTo
    {
        return $this->belongsTo(Minat::class);
    }

    public function rencana(): HasOne
    {
        return $this->hasOne(RencanaPengembangan::class);
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(PendampinganRiwayat::class)->orderBy('created_at');
    }

    public function catatanSesi(): HasMany
    {
        return $this->hasMany(CatatanSesi::class)->orderByDesc('tanggal_sesi')->orderByDesc('created_at');
    }

    public function rujukan(): HasMany
    {
        return $this->hasMany(RujukanMentor::class)->orderByDesc('created_at');
    }

    public function asesmen(): HasMany
    {
        return $this->hasMany(Asesmen::class);
    }

    public function isOpen(): bool
    {
        return in_array($this->status, self::STATUS_OPEN, true);
    }

    /** @return array<int, string> */
    public function tujuanAwalList(): array
    {
        $decoded = json_decode($this->tujuan_awal, true);

        return is_array($decoded) ? array_values($decoded) : array_values(array_filter([$this->tujuan_awal]));
    }
}
