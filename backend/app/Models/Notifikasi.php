<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use HasUuids;

    protected $table = 'notifikasi';

    public const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'jenis', 'judul', 'pesan', 'entitas_jenis', 'entitas_id',
        'kunci_deduplikasi', 'dibaca_pada',
    ];

    protected function casts(): array
    {
        return ['dibaca_pada' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
