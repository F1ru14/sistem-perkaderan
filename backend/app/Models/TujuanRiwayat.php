<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TujuanRiwayat extends Model
{
    use HasUuids;

    protected $table = 'tujuan_riwayat';

    public const UPDATED_AT = null;

    protected $fillable = ['tujuan_id', 'jenis', 'nilai_lama', 'nilai_baru', 'alasan', 'aktor_id'];
}
