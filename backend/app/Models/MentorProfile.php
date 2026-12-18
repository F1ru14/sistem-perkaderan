<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MentorProfile extends Model
{
    protected $table = 'mentor_profiles';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'user_id', 'jabatan_organisasi', 'biografi', 'contact_email', 'contact_whatsapp',
    ];

    protected function casts(): array
    {
        return [
            'contact_email' => 'encrypted',
            'contact_whatsapp' => 'encrypted',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
