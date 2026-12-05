<?php

namespace App\Http\Controllers\Reviewer;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Services\PaperDocx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocxDownloadController extends Controller
{
    public function __invoke(Review $review, PaperDocx $docx): StreamedResponse
    {
        abort_unless(
            auth()->user()?->isReviewer() && $review->reviewer_id === auth()->id(),
            404,
        );

        return $docx->download($review->paper);
    }
}
