<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PeristiwaAnalitik extends Model
{
    protected $table = 'peristiwa_analitik';

    public const UPDATED_AT = null;

    protected $fillable = ['nama', 'aktor_id', 'properti'];

    protected function casts(): array
    {
        return ['properti' => 'array'];
    }
}
