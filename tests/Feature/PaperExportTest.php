<?php

namespace Tests\Feature;

use App\Filament\Exports\PaperExporter;
use App\Filament\Resources\PaperResource\Pages\ListPapers;
use App\Models\Paper;
use App\Models\User;
use Filament\Actions\ExportAction;
use Filament\Actions\Exports\Enums\ExportFormat;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PaperExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_the_excel_export_action(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $component = Livewire::actingAs($admin)
            ->test(ListPapers::class)
            ->assertTableHeaderActionsExistInOrder(['exportPapers']);

        $action = $component->instance()->getTable()->getHeaderActions()[0];

        $this->assertInstanceOf(ExportAction::class, $action);
        $this->assertSame(PaperExporter::class, $action->getExporter());
        $this->assertSame([ExportFormat::Xlsx], $action->getFormats());
    }

    public function test_export_action_dispatches_an_excel_export(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $fake = ExportAction::fake();

        Livewire::actingAs($admin)
            ->test(ListPapers::class)
            ->callTableAction('exportPapers')
            ->assertHasNoTableActionErrors();

        $fake->assertDispatched(
            PaperExporter::class,
            fn (
                Export $export,
                Builder $query,
                array $columnMap,
                array $options,
                array $formats,
                ?array $records,
            ): bool => $formats === [ExportFormat::Xlsx],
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
