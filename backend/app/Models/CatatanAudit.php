<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatatanAudit extends Model
{
    protected $table = 'catatan_audit';

    public const UPDATED_AT = null;

    protected $fillable = ['aktor_id', 'aksi', 'entitas_jenis', 'entitas_id', 'data_sebelum', 'data_sesudah'];

    protected function casts(): array
    {
        return [
            'data_sebelum' => 'array',
            'data_sesudah' => 'array',
        ];
    }
}
