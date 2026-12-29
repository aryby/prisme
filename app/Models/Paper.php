<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Paper extends Model
{
    use HasFactory;

    protected $fillable = [
        'author_id',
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
        'certificate_path',
        'certificate_code',
        'certificate_sent_at',
        'status',
        'correction_enabled',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'certificate_sent_at' => 'datetime',
            'correction_enabled' => 'boolean',
        ];
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function corrections(): HasMany
    {
        return $this->hasMany(PaperCorrection::class)->latest();
    }

    public function reviewerDecision(): string
    {
        $reviews = $this->reviews;

        if ($reviews->isEmpty()) {
            return 'No reviewers';
        }

        $statuses = $reviews
            ->pluck('status')
            ->filter()
            ->unique()
            ->values();

        if ($statuses->isEmpty() || $statuses->every(fn (string $status): bool => $status === 'pending')) {
            return 'Pending';
        }

        if ($statuses->count() === 1) {
            return match ($statuses->first()) {
                'accepted' => 'Recommend acceptance',
                'rejected' => 'Recommend rejection',
                'revision_required' => 'Revision required',
                'pending' => 'In progress',
                default => 'In progress',
            };
        }

        if ($statuses->contains('pending')) {
            return 'In progress';
        }

        return 'Mixed decisions';
    }
}
