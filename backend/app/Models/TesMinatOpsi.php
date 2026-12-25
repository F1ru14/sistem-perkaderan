<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class TesMinatOpsi extends Model
{
    use HasUuids;

    protected $table = 'tes_minat_opsi';

    protected $fillable = ['soal_id', 'urutan', 'teks'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(TesMinatSoal::class, 'soal_id');
    }

    public function bobot(): BelongsToMany
    {
        return $this->belongsToMany(Minat::class, 'tes_minat_opsi_bobot', 'opsi_id', 'minat_id')->withPivot('bobot');
    }
}
