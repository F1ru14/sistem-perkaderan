<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanPertemuanMentor extends Model
{
    use HasUuids;

    protected $table = 'catatan_pertemuan_mentor';

    protected $fillable = [
        'rujukan_id', 'tanggal_pertemuan', 'catatan', 'tanggal_pertemuan_berikutnya', 'disunting_pada',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pertemuan' => 'date',
            'tanggal_pertemuan_berikutnya' => 'date',
            'disunting_pada' => 'datetime',
        ];
    }

    public function rujukan(): BelongsTo
    {
        return $this->belongsTo(RujukanMentor::class, 'rujukan_id');
    }
}
