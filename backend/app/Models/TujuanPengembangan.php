<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TujuanPengembangan extends Model
{
    use HasUuids;

    protected $table = 'tujuan_pengembangan';

    protected $fillable = ['rencana_id', 'judul', 'indikator_keberhasilan', 'tanggal_target', 'status'];

    protected function casts(): array
    {
        return ['tanggal_target' => 'date'];
    }

    public function rencana(): BelongsTo
    {
        return $this->belongsTo(RencanaPengembangan::class, 'rencana_id');
    }

    public function riwayat(): HasMany
    {
        return $this->hasMany(TujuanRiwayat::class, 'tujuan_id')->orderBy('created_at');
    }
}
