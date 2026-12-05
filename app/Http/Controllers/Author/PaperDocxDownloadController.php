<?php

namespace App\Http\Controllers\Author;

use App\Http\Controllers\Controller;
use App\Models\Paper;
use App\Services\PaperDocx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaperDocxDownloadController extends Controller
{
    public function __invoke(Paper $paper, PaperDocx $docx): StreamedResponse
    {
        abort_unless(
            auth()->user()?->isAuthor() && $paper->author_id === auth()->id(),
            404,
        );

        return $docx->download($paper);
    }
}
