<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportList extends Model
{
    protected $fillable = ['name', 'notes', 'file', 'original_filename'];

    public function certificates(): HasMany
    {
        return $this->hasMany(Certificate::class);
    }
}
