<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImapAccount extends Model
{
    protected $fillable = [
        'name',
        'email',
        'host',
        'port',
        'encryption',
        'username',
        'password',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'encrypted',
            'port' => 'integer',
        ];
    }
}
