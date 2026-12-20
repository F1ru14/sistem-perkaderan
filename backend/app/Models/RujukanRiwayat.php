<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RujukanRiwayat extends Model
{
    use HasUuids;

    protected $table = 'rujukan_riwayat';

    public const UPDATED_AT = null;

    protected $fillable = ['rujukan_id', 'jenis', 'status_asal', 'status_tujuan', 'aktor_id', 'catatan'];
}
