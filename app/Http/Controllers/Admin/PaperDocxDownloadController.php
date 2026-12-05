<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Paper;
use App\Services\PaperDocx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaperDocxDownloadController extends Controller
{
    public function __invoke(Paper $paper, PaperDocx $docx): StreamedResponse
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        return $docx->download($paper);
    }
}
