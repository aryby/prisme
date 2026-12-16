<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class ProgramDocument extends Model
{
    protected $fillable = [
        'title',
        'file_path',
        'file_name',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::deleting(function (self $document): void {
            if ($document->file_path) {
                Storage::disk('public')->delete($document->file_path);
            }
        });
    }

    public function getExtensionAttribute(): string
    {
        return strtoupper(pathinfo($this->file_path, PATHINFO_EXTENSION));
    }

    public function getDownloadFileNameAttribute(): string
    {
        $fileName = filled($this->file_name) ? $this->file_name : basename($this->file_path);
        $extension = pathinfo($this->file_path, PATHINFO_EXTENSION);

        if ($extension && strcasecmp(pathinfo($fileName, PATHINFO_EXTENSION), $extension) !== 0) {
            return pathinfo($fileName, PATHINFO_FILENAME).'.'.$extension;
        }

        return $fileName;
    }

    public function getMimeTypeAttribute(): string
    {
        return match (strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION))) {
            'pdf' => 'application/pdf',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'zip' => 'application/zip',
            'txt' => 'text/plain',
            default => 'application/octet-stream',
        };
    }
}
