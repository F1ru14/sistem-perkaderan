<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KaderProfile extends Model
{
    protected $table = 'kader_profiles';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['user_id', 'nim', 'whatsapp', 'angkatan', 'siap_rujukan'];

    protected function casts(): array
    {
        return [
            'whatsapp' => 'encrypted',
            'angkatan' => 'integer',
            'siap_rujukan' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
