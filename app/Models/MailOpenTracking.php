<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MailOpenTracking extends Model
{
    protected $fillable = [
        'token',
        'user_id',
        'subject',
        'sent_at',
        'first_opened_at',
        'last_opened_at',
        'opens',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
            'first_opened_at' => 'datetime',
            'last_opened_at' => 'datetime',
            'opens' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
