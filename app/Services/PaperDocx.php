<?php

namespace App\Services;

use App\Models\Paper;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaperDocx
{
    public function download(Paper $paper): StreamedResponse
    {
        abort_unless(filled($paper->docx_file_path), 404);

        $disk = Storage::disk($paper->docx_file_disk ?: 'local');
        abort_unless($disk->exists($paper->docx_file_path), 404);

        return $disk->download($paper->docx_file_path, basename($paper->docx_file_path), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
