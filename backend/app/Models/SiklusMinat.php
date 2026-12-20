<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SiklusMinat extends Model
{
    use HasUuids;

    protected $table = 'siklus_minat';

    protected $fillable = [
        'pendampingan_id', 'kader_id', 'kader_minat_id', 'minat_id', 'status',
        'active_at', 'review_opened_at', 'review_comment', 'review_closed_at',
        'closed_at', 'closed_by',
    ];

    protected function casts(): array
    {
        return [
            'active_at' => 'datetime',
            'review_opened_at' => 'datetime',
            'review_closed_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function pendampingan(): BelongsTo
    {
        return $this->belongsTo(Pendampingan::class);
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kader_id');
    }

    public function kaderMinat(): BelongsTo
    {
        return $this->belongsTo(KaderMinat::class);
    }

    public function minat(): BelongsTo
    {
        return $this->belongsTo(Minat::class);
    }

    public function rujukan(): HasMany
    {
        return $this->hasMany(RujukanMentor::class, 'siklus_minat_id')->orderByDesc('created_at');
    }

    public function asesmen(): HasMany
    {
        return $this->hasMany(Asesmen::class, 'siklus_minat_id');
    }

    public function asesmenAwal(): HasOne
    {
        return $this->hasOne(Asesmen::class, 'siklus_minat_id')->where('jenis', 'awal');
    }

    public function asesmenAkhir(): HasOne
    {
        return $this->hasOne(Asesmen::class, 'siklus_minat_id')->where('jenis', 'akhir');
    }

    public function isAktif(): bool
    {
        return $this->status === 'aktif';
    }
}
