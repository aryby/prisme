<?php

namespace App\Filament\Pages;

use App\Models\PageContent;
use App\Models\ProgramDocument;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class EditProgramPage extends Page
{
    protected static ?string $slug = 'program-page';

    protected static ?string $title = 'Program Page';

    protected static ?string $navigationLabel = 'Program Page';

    protected static string|\UnitEnum|null $navigationGroup = 'Website Content';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.edit-program-page';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'title' => PageContent::text('program.title'),
            'description' => PageContent::text('program.description'),
            'content_type' => PageContent::text('program.content-mode'),
            'content' => PageContent::text('program.page'),
            'pdf_file' => PageContent::text('program.pdf-file'),
            'documents' => ProgramDocument::query()
                ->orderBy('sort_order')
                ->orderBy('title')
                ->get()
                ->map(fn (ProgramDocument $document): array => [
                    'id' => $document->id,
                    'title' => $document->title,
                    'file_path' => $document->file_path,
                    'file_name' => $document->file_name,
                    'sort_order' => $document->sort_order,
                    'is_active' => $document->is_active,
                ])
                ->all(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Page details')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(255),
                        Textarea::make('description')
                            ->rows(3)
                            ->required()
                            ->maxLength(500)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
                Section::make('Program content')
                    ->description('Choose between rich-text content and an embedded PDF viewer.')
                    ->schema([
                        Select::make('content_type')
                            ->label('Content display mode')
                            ->options([
                                'rich_text' => 'Rich text',
                                'pdf' => 'PDF viewer',
                            ])
                            ->required()
                            ->default('rich_text')
                            ->live(),
                        RichEditor::make('content')
                            ->label('Rich-text content')
                            ->visible(fn (Get $get): bool => $get('content_type') === 'rich_text')
                            ->required(fn (Get $get): bool => $get('content_type') === 'rich_text')
                            ->dehydrated()
                            ->maxLength(50000)
                            ->columnSpanFull(),
                        FileUpload::make('pdf_file')
                            ->label('Program PDF')
                            ->disk('public')
                            ->directory('program-content')
                            ->visibility('public')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(20480)
                            ->rules(['extensions:pdf'])
                            ->getUploadedFileNameForStorageUsing(
                                fn (UploadedFile $file): string => Str::uuid().'.pdf',
                            )
                            ->visible(fn (Get $get): bool => $get('content_type') === 'pdf')
                            ->required(fn (Get $get): bool => $get('content_type') === 'pdf')
                            ->dehydrated()
                            ->downloadable()
                            ->openable()
                            ->helperText('Upload a PDF up to 20 MB.')
                            ->columnSpanFull(),
                    ]),
                Section::make('Program files')
                    ->description('Upload and manage downloadable files displayed on the public program page.')
                    ->schema([
                        Repeater::make('documents')
                            ->label('Downloadable files')
                            ->schema([
                                Hidden::make('id'),
                                TextInput::make('title')
                                    ->label('Link text')
                                    ->required()
                                    ->maxLength(255),
                                FileUpload::make('file_path')
                                    ->label('File')
                                    ->disk('public')
                                    ->directory('program-documents')
                                    ->visibility('public')
                                    ->acceptedFileTypes([
                                        'application/pdf',
                                        'application/msword',
                                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                                        'application/vnd.ms-excel',
                                        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                                        'application/vnd.ms-powerpoint',
                                        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
                                        'application/zip',
                                        'text/plain',
                                    ])
                                    ->maxSize(20480)
                                    ->rules(['extensions:pdf,doc,docx,xls,xlsx,ppt,pptx,zip,txt'])
                                    ->getUploadedFileNameForStorageUsing(
                                        fn (UploadedFile $file): string => Str::uuid().'.'.strtolower($file->getClientOriginalExtension()),
                                    )
                                    ->storeFileNamesIn('file_name')
                                    ->downloadable()
                                    ->openable()
                                    ->required()
                                    ->helperText('PDF, DOC, DOCX, XLS, XLSX, PPT, PPTX, ZIP, or TXT up to 20 MB.')
                                    ->columnSpanFull(),
                                TextInput::make('file_name')
                                    ->label('Download filename')
                                    ->maxLength(255)
                                    ->helperText('Filename shown when visitors download the file.'),
                                TextInput::make('sort_order')
                                    ->label('Display order')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->default(0)
                                    ->required(),
                                Toggle::make('is_active')
                                    ->label('Visible on the program page')
                                    ->default(true),
                            ])
                            ->columns(2)
                            ->addActionLabel('Add file')
                            ->reorderable(false)
                            ->columnSpanFull(),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->isAdmin(), 403);

        $data = $this->form->getState();

        $fields = config('page-content');
        $oldPdfPath = PageContent::text('program.pdf-file');
        $data['content'] ??= PageContent::text('program.page');
        $data['pdf_file'] ??= $data['content_type'] === 'pdf' ? '' : $oldPdfPath;

        foreach ([
            'program.title' => 'title',
            'program.description' => 'description',
            'program.content-mode' => 'content_type',
            'program.page' => 'content',
            'program.pdf-file' => 'pdf_file',
        ] as $key => $fieldName) {
            PageContent::query()->updateOrCreate(
                ['key' => $key],
                [
                    'label' => $fields[$key]['label'],
                    'content' => $data[$fieldName],
                ],
            );
        }

        $newPdfPath = $data['pdf_file'] ?? '';
        if ($oldPdfPath && $oldPdfPath !== $newPdfPath) {
            Storage::disk('public')->delete($oldPdfPath);
        }

        $documents = $data['documents'] ?? [];
        foreach ($documents as $documentKey => $documentData) {
            $filePath = $documentData['file_path'] ?? null;

            if (! filled($filePath) || ! Storage::disk('public')->exists($filePath)) {
                throw ValidationException::withMessages([
                    "data.documents.{$documentKey}.file_path" => 'The uploaded file is missing from storage. Please upload it again.',
                ]);
            }
        }

        $existingDocuments = ProgramDocument::query()->get()->keyBy('id');
        $submittedIds = collect($documents)
            ->pluck('id')
            ->filter()
            ->map(fn ($id): int => (int) $id)
            ->all();

        foreach ($existingDocuments as $document) {
            if (! in_array($document->id, $submittedIds, true)) {
                $document->delete();
            }
        }

        foreach ($documents as $documentData) {
            $document = filled($documentData['id'] ?? null)
                ? ProgramDocument::query()->findOrFail($documentData['id'])
                : new ProgramDocument;
            $oldPath = $document->file_path;
            $filePath = $documentData['file_path'];

            $document->fill([
                'title' => $documentData['title'],
                'file_path' => $filePath,
                'file_name' => filled($documentData['file_name'] ?? null)
                    ? $documentData['file_name']
                    : basename($filePath),
                'sort_order' => $documentData['sort_order'] ?? 0,
                'is_active' => $documentData['is_active'] ?? false,
            ])->save();

            if ($oldPath && $oldPath !== $filePath) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        Notification::make()
            ->title('Program page saved')
            ->success()
            ->send();
    }
}
