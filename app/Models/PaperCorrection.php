<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PaperCorrection extends Model
{
    use HasFactory;

    protected $fillable = [
        'paper_id',
        'submitted_by',
        'title',
        'abstract',
        'keywords',
        'track',
        'submission_option',
        'affiliation',
        'country',
        'phone',
        'file_path',
        'file_disk',
        'docx_file_path',
        'docx_file_disk',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    public function paper(): BelongsTo
    {
        return $this->belongsTo(Paper::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }
}
