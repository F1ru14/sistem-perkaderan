<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TesMinatHasil extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $table = 'tes_minat_hasil';

    protected $fillable = ['kader_id', 'jawaban', 'skor', 'rekomendasi'];

    protected function casts(): array
    {
        return [
            'jawaban' => 'array',
            'skor' => 'array',
            'rekomendasi' => 'array',
        ];
    }

    public function kader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'kader_id');
    }
}
