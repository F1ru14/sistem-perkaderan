<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TesMinatSoal extends Model
{
    use HasUuids;

    protected $table = 'tes_minat_soal';

    protected $fillable = ['urutan', 'teks', 'status'];

    protected function casts(): array
    {
        return ['urutan' => 'integer'];
    }

    public function opsi(): HasMany
    {
        return $this->hasMany(TesMinatOpsi::class, 'soal_id')->orderBy('urutan');
    }
}
