<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefleksiRujukan extends Model
{
    use HasUuids;

    protected $table = 'refleksi_rujukan';

    protected $fillable = ['rujukan_id', 'kader_id', 'isi', 'rencana_aksi'];

    protected function casts(): array
    {
        return ['rencana_aksi' => 'array'];
    }

    public function rujukan(): BelongsTo
    {
        return $this->belongsTo(RujukanMentor::class, 'rujukan_id');
    }
}
