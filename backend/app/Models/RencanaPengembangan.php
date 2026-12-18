<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RencanaPengembangan extends Model
{
    use HasUuids;

    protected $table = 'rencana_pengembangan';

    protected $fillable = ['pendampingan_id', 'status', 'published_at', 'completed_at'];

    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public function pendampingan(): BelongsTo
    {
        return $this->belongsTo(Pendampingan::class);
    }

    public function tujuan(): HasMany
    {
        return $this->hasMany(TujuanPengembangan::class, 'rencana_id')->orderBy('created_at');
    }
}
