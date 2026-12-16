<?php

namespace Tests\Feature;

use App\Filament\Pages\EditProgramPage;
use App\Models\PageContent;
use App\Models\ProgramDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ProgramPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_edit_program_page_with_rich_text(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->get(route('program'))
            ->assertOk()
            ->assertSee('Coming Soon')
            ->assertSeeInOrder(['PROGRAM', 'VENUE']);

        $this->actingAs($admin)
            ->get(EditProgramPage::getUrl())
            ->assertOk()
            ->assertSee('Program Page')
            ->assertSee('Program content')
            ->assertSee('Content display mode')
            ->assertSee('Program files');

        Livewire::actingAs($admin)
            ->test(EditProgramPage::class)
            ->fillForm([
                'title' => 'SIPRISME 2026 Program',
                'description' => 'Explore the updated symposium schedule.',
                'content' => '<h2>Program schedule</h2><p>Opening keynote <strong>details</strong>.</p><script>alert(1)</script>',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('page_contents', [
            'key' => 'program.title',
            'content' => 'SIPRISME 2026 Program',
        ]);
        $this->assertDatabaseHas('page_contents', [
            'key' => 'program.description',
            'content' => 'Explore the updated symposium schedule.',
        ]);
        $this->assertDatabaseHas('page_contents', [
            'key' => 'program.page',
            'content' => '<h2>Program schedule</h2><p>Opening keynote <strong>details</strong>.</p>',
        ]);

        $this->get(route('program'))
            ->assertOk()
            ->assertSee('<title>SIPRISME 2026 Program</title>', false)
            ->assertSee('<meta name="description" content="Explore the updated symposium schedule.">', false)
            ->assertSee('Program schedule')
            ->assertSee('<strong>details</strong>', false)
            ->assertDontSee('<script>', false);
    }

    public function test_non_admin_cannot_access_program_page_editor(): void
    {
        $author = User::factory()->create(['role' => 'author']);

        $this->actingAs($author)
            ->get(EditProgramPage::getUrl())
            ->assertForbidden();
    }

    public function test_public_program_page_lists_and_downloads_active_documents(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('program-documents/program.pdf', 'pdf-content');
        Storage::disk('public')->put('program-documents/draft.docx', 'docx-content');
        Storage::disk('public')->put('program-documents/agenda.docx', 'valid-docx-content');

        ProgramDocument::query()->create([
            'title' => 'Official program',
            'file_path' => 'program-documents/program.pdf',
            'file_name' => 'SIPRISME-2026-program',
            'sort_order' => 1,
            'is_active' => true,
        ]);
        ProgramDocument::query()->create([
            'title' => 'Draft program',
            'file_path' => 'program-documents/draft.docx',
            'file_name' => 'draft',
            'sort_order' => 2,
            'is_active' => false,
        ]);
        ProgramDocument::query()->create([
            'title' => 'Download agenda',
            'file_path' => 'program-documents/agenda.docx',
            'file_name' => 'SIPRISME-agenda.pdf',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $this->get(route('program'))
            ->assertOk()
            ->assertSee('Official program')
            ->assertDontSee('Draft program');

        $document = ProgramDocument::query()->where('title', 'Official program')->firstOrFail();

        $this->get(route('program.documents.download', $document))
            ->assertOk()
            ->assertDownload('SIPRISME-2026-program.pdf');

        $docx = ProgramDocument::query()->where('title', 'Download agenda')->firstOrFail();

        $this->get(route('program.documents.download', $docx))
            ->assertOk()
            ->assertDownload('SIPRISME-agenda.docx')
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->assertStreamedContent('valid-docx-content');
    }

    public function test_program_page_can_show_an_embedded_pdf_instead_of_rich_text(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('program-content/program.pdf', '%PDF-1.7 program');

        PageContent::query()->updateOrCreate(
            ['key' => 'program.content-mode'],
            ['label' => 'Program display mode', 'content' => 'pdf'],
        );
        PageContent::query()->updateOrCreate(
            ['key' => 'program.pdf-file'],
            ['label' => 'Program PDF', 'content' => 'program-content/program.pdf'],
        );
        PageContent::query()->updateOrCreate(
            ['key' => 'program.page'],
            ['label' => 'Program content', 'content' => '<p>Rich text should not be shown</p>'],
        );

        $this->get(route('program'))
            ->assertOk()
            ->assertSee('<iframe', false)
            ->assertSee(route('program.pdf'), false)
            ->assertDontSee('Rich text should not be shown');

        $this->get(route('program.pdf'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Content-Disposition', 'inline; filename=program.pdf')
            ->assertStreamedContent('%PDF-1.7 program');
    }

}
