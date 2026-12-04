<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    protected $fillable = [
        'name',
        'email',
        'subject',
        'message',
        'response',
        'sent_response',
        'responded_at',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
            'read_at' => 'datetime',
        ];
    }

    public function getStatusAttribute(): string
    {
        if ($this->responded_at) {
            return 'responded';
        }

        return $this->read_at ? 'read' : 'unread';
    }

    public function scopeUnread($query)
    {
        return $query->whereNull('read_at')->whereNull('responded_at');
    }

    public function markAsRead(): void
    {
        if (! $this->read_at) {
            $this->forceFill(['read_at' => now()])->save();
        }
    }
}
