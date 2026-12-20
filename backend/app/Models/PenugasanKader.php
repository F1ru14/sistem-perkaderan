<?php

namespace App\Models;

use App\Support\Waktu;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PenugasanKader extends Model
{
    use HasUuids;

    protected $table = 'penugasan_kader';

    protected $fillable = [
        'pendampingan_id', 'slot', 'judul', 'instruksi', 'hasil_diharapkan', 'tenggat',
        'status', 'catatan_kader', 'tautan_bukti', 'dikumpulkan_pada', 'umpan_balik',
        'ditinjau_pada', 'ditinjau_oleh', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'slot' => 'integer',
            'tenggat' => 'date',
            'dikumpulkan_pada' => 'datetime',
            'ditinjau_pada' => 'datetime',
        ];
    }

    public function pendampingan(): BelongsTo
    {
        return $this->belongsTo(Pendampingan::class);
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(PenugasanRiwayat::class, 'penugasan_id')->orderBy('created_at');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }

    public function lewatTenggat(): bool
    {
        return $this->status !== 'diterima' && $this->tenggat->toDateString() < Waktu::today()->toDateString();
    }
}
