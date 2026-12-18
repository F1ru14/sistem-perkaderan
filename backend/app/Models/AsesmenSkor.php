<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AsesmenSkor extends Model
{
    protected $table = 'asesmen_skor';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'asesmen_id';

    protected $keyType = 'string';

    protected $fillable = ['asesmen_id', 'kompetensi_id', 'skor'];

    protected function casts(): array
    {
        return ['skor' => 'integer'];
    }

    public function kompetensi(): BelongsTo
    {
        return $this->belongsTo(Kompetensi::class);
    }
}
