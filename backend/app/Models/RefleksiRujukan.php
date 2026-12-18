<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class RefleksiRujukan extends Model
{
    use HasUuids;

    protected $table = 'refleksi_rujukan';

    protected $fillable = ['rujukan_id', 'kader_id', 'isi'];
}
