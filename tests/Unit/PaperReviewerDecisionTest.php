<?php

namespace Tests\Unit;

use App\Models\Paper;
use Illuminate\Database\Eloquent\Collection;
use stdClass;
use Tests\TestCase;

class PaperReviewerDecisionTest extends TestCase
{
    public function test_reviewer_decision_uses_review_statuses(): void
    {
        $paper = new Paper();

        $this->assertSame('No reviewers', $paper->reviewerDecision());

        $paper->setRelation('reviews', $this->reviews('pending', 'pending'));
        $this->assertSame('Pending', $paper->reviewerDecision());

        $paper->setRelation('reviews', $this->reviews('pending', 'accepted'));
        $this->assertSame('In progress', $paper->reviewerDecision());

        $paper->setRelation('reviews', $this->reviews('accepted', 'accepted'));
        $this->assertSame('Recommend acceptance', $paper->reviewerDecision());

        $paper->setRelation('reviews', $this->reviews('revision_required', 'revision_required'));
        $this->assertSame('Revision required', $paper->reviewerDecision());

        $paper->setRelation('reviews', $this->reviews('accepted', 'rejected'));
        $this->assertSame('Mixed decisions', $paper->reviewerDecision());
    }

    private function reviews(string ...$statuses): Collection
    {
        return new Collection(array_map(
            function (string $status): stdClass {
                $review = new stdClass();
                $review->status = $status;

                return $review;
            },
            $statuses,
        ));
    }
}
