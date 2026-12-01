<?php

namespace Tests\Feature;

use App\Filament\Exports\PaperExporter;
use App\Filament\Resources\PaperResource\Pages\ListPapers;
use App\Models\Paper;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaperExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_download_the_xlsx_file_from_the_table_action(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        Livewire::actingAs($admin)
            ->test(ListPapers::class)
            ->callTableAction('exportPapers')
            ->assertFileDownloaded(
                'papers-'.now()->format('Y-m-d').'.xlsx',
                contentType: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            );
    }

    public function test_exporter_includes_paper_fields_and_prevents_formula_injection(): void
    {
        $author = User::factory()->create([
            'name' => '=HYPERLINK("https://example.com")',
            'email' => 'author@example.com',
            'role' => 'author',
        ]);
        $paper = Paper::create([
            'author_id' => $author->id,
            'title' => '=1+1',
            'abstract' => 'Test abstract.',
            'keywords' => 'export, test',
            'track' => '@SUM(A1:A2)',
            'submission_option' => 'full_submission',
            'status' => 'under_review',
            'submitted_at' => '2026-12-01 10:30:00',
        ]);

        $row = PaperExporter::test()->export($paper);

        $this->assertSame("'=1+1", $row[0]);
        $this->assertSame("'=HYPERLINK(\"https://example.com\")", $row[1]);
        $this->assertSame('author@example.com', $row[2]);
        $this->assertSame("'@SUM(A1:A2)", $row[3]);
        $this->assertSame('No reviewers', $row[4]);
        $this->assertSame('Under review', $row[5]);
        $this->assertSame('2026-12-01 10:30:00', $row[6]);
    }
}
