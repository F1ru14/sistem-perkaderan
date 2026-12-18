<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Kompetensi extends Model
{
    use HasUuids;

    protected $table = 'kompetensi';

    protected $fillable = ['minat_id', 'nama', 'urutan'];

    public function minat(): BelongsTo
    {
        return $this->belongsTo(Minat::class);
    }
}
