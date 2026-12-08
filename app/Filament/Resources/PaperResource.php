<?php

namespace App\Filament\Resources;

use App\Filament\Exports\PaperExporter;
use App\Filament\Resources\PaperResource\Pages\CreatePaper;
use App\Filament\Resources\PaperResource\Pages\EditPaper;
use App\Filament\Resources\PaperResource\Pages\ListPapers;
use App\Mail\AdminUserMessage;
use App\Models\Paper;
use App\Models\PaperCorrection;
use App\Models\User;
use App\Models\UserEmailMessage;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\HtmlString;
use Livewire\Component;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Filament\Forms\Components\RichEditor;

class PaperResource extends Resource
{
    protected static ?string $model = Paper::class;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|\UnitEnum|null $navigationGroup = 'Symposium Management';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        $disableForAuthorEdit = fn (?Paper $record): bool => $record !== null
            && auth()->user()?->isAuthor()
            && ! auth()->user()?->isAdmin();
        $disableForAdminEdit = fn (?Paper $record): bool => $record !== null
            && (auth()->user()?->isAdmin() ?? false);
        $disableSubmissionDetails = fn (?Paper $record): bool => $disableForAuthorEdit($record)
            || $disableForAdminEdit($record);

        return $schema
            ->components([
                Section::make('Submission')
                    ->description('Author and paper information.')
                    ->icon('heroicon-o-document-text')
                    ->schema([
                        Forms\Components\Select::make('author_id')
                            ->relationship('author', 'name')
                            ->searchable()
                            ->required()
                            ->disabled($disableSubmissionDetails)
                            ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255)
                            ->disabled($disableForAdminEdit)
                            ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                        Forms\Components\TextInput::make('track')
                            ->required()
                            ->maxLength(255)
                            ->disabled($disableSubmissionDetails)
                            ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                        Forms\Components\Select::make('submission_option')
                            ->options([
                                'full_submission' => 'Full submission',
                                'abstract_submission' => 'Abstract submission',
                            ])
                            ->required()
                            ->disabled($disableSubmissionDetails)
                            ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                        Forms\Components\TextInput::make('affiliation')
                            ->maxLength(255)
                            ->disabled($disableForAdminEdit)
                            ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                        Forms\Components\TextInput::make('country')
                            ->maxLength(255)
                            ->disabled($disableForAdminEdit)
                            ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                        Forms\Components\TextInput::make('phone')
                            ->maxLength(255)
                            ->disabled($disableForAdminEdit)
                            ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                        Forms\Components\DateTimePicker::make('submitted_at')
                            ->disabled($disableSubmissionDetails)
                            ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                        TextEntry::make('submission_author')
                            ->label('Author')
                            ->state(fn (?Paper $record): string => $record?->author?->name ?? 'Not available')
                            ->visible($disableForAdminEdit),
                        TextEntry::make('submission_author_email')
                            ->label('Author email')
                            ->state(fn (?Paper $record): string => $record?->author?->email ?? 'Not available')
                            ->visible($disableForAdminEdit),
                        TextEntry::make('submission_title')
                            ->label('Title')
                            ->state(fn (?Paper $record): string => $record?->title ?? 'Not available')
                            ->visible($disableForAdminEdit),
                        TextEntry::make('submission_track')
                            ->label('Track')
                            ->state(fn (?Paper $record): string => $record?->track ?? 'Not available')
                            ->visible($disableForAdminEdit),
                        TextEntry::make('submission_option_display')
                            ->label('Submission type')
                            ->state(fn (?Paper $record): string => match ($record?->submission_option) {
                                'full_submission' => 'Full submission',
                                'abstract_submission' => 'Abstract submission',
                                default => 'Not available',
                            })
                            ->visible($disableForAdminEdit),
                        TextEntry::make('submission_affiliation')
                            ->label('Affiliation')
                            ->state(fn (?Paper $record): string => $record?->affiliation ?: 'Not provided')
                            ->visible($disableForAdminEdit),
                        TextEntry::make('submission_country')
                            ->label('Country')
                            ->state(fn (?Paper $record): string => $record?->country ?: 'Not provided')
                            ->visible($disableForAdminEdit),
                        TextEntry::make('submission_phone')
                            ->label('Phone')
                            ->state(fn (?Paper $record): string => $record?->phone ?: 'Not provided')
                            ->visible($disableForAdminEdit),
                        TextEntry::make('submission_date')
                            ->label('Submitted')
                            ->state(fn (?Paper $record): string => $record?->submitted_at?->format('M j, Y, g:i A') ?? 'Not available')
                            ->visible($disableForAdminEdit),
                        Section::make('Abstract and keywords')
                            ->description("Read-only content from the author's submission.")
                            ->icon('heroicon-o-bars-3-bottom-left')
                            ->schema([
                                TextEntry::make('submission_abstract')
                                    ->label('Abstract')
                                    ->state(fn (?Paper $record): string => $record?->abstract ?: 'Not provided')
                                    ->visible($disableForAdminEdit)
                                    ->columnSpanFull()
                                    ->prose()
                                    ->lineClamp(3)
                                    ->suffixAction(
                                        Action::make('viewFullAbstract')
                                            ->label('More')
                                            ->button()
                                            ->icon('heroicon-o-eye')
                                            ->tooltip('Read the full abstract')
                                            ->modalHeading('Full abstract')
                                            ->modalWidth('4xl')
                                            ->modalContent(fn (?Paper $record): HtmlString => new HtmlString(
                                                '<div class="max-h-[60vh] overflow-y-auto whitespace-pre-wrap text-sm leading-6">'
                                                    .e($record?->abstract ?: 'No abstract provided.')
                                                    .'</div>',
                                            ))
                                            ->modalSubmitAction(false)
                                            ->modalCancelActionLabel('Close'),
                                    ),
                                Forms\Components\Textarea::make('abstract')
                                    ->rows(6)
                                    ->required()
                                    ->disabled($disableSubmissionDetails)
                                    ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                                TextEntry::make('submission_keywords')
                                    ->label('Keywords')
                                    ->state(fn (?Paper $record): string => $record?->keywords ?: 'Not provided')
                                    ->visible($disableForAdminEdit)
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('keywords')
                                    ->rows(3)
                                    ->required()
                                    ->disabled($disableSubmissionDetails)
                                    ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                        Section::make('Submitted files')
                            ->description('Original files attached to this submission.')
                            ->icon('heroicon-o-paper-clip')
                            ->schema([
                                TextEntry::make('submitted_pdf')
                                    ->label('Paper PDF')
                                    ->state(fn (?Paper $record): string => filled($record?->file_path)
                                        ? basename($record->file_path)
                                        : 'No file uploaded')
                                    ->url(fn (?Paper $record): ?string => filled($record?->file_path)
                                        ? route('admin.papers.pdf', $record).'?download=1'
                                        : null)
                                    ->visible($disableForAdminEdit),
                                Forms\Components\FileUpload::make('paper_upload')
                                    ->label('Paper PDF')
                                    ->disk('local')
                                    ->directory('papers')
                                    ->acceptedFileTypes(['application/pdf'])
                                    ->maxSize(10240)
                                    ->required(fn (?Paper $record): bool => ! filled($record?->file_path))
                                    ->helperText('PDF only, maximum 10 MB.')
                                    ->disabled($disableSubmissionDetails)
                                    ->columnSpanFull()
                                    ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                                TextEntry::make('submitted_docx')
                                    ->label('Paper DOCX')
                                    ->state(fn (?Paper $record): string => filled($record?->docx_file_path)
                                        ? basename($record->docx_file_path)
                                        : 'No file uploaded')
                                    ->url(fn (?Paper $record): ?string => filled($record?->docx_file_path)
                                        ? route('admin.papers.docx', $record)
                                        : null)
                                    ->visible($disableForAdminEdit),
                                Forms\Components\FileUpload::make('paper_docx_upload')
                                    ->label('Paper DOCX')
                                    ->disk('local')
                                    ->directory('papers')
                                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                                    ->maxSize(10240)
                                    ->helperText('Optional DOCX file, maximum 10 MB.')
                                    ->disabled($disableSubmissionDetails)
                                    ->columnSpanFull()
                                    ->visible(fn (?Paper $record): bool => ! $disableForAdminEdit($record)),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                        Section::make('Submit a correction')
                            ->description('These fields replace the submitted information only after you save.')
                            ->icon('heroicon-o-arrow-path')
                            ->schema([
                                Forms\Components\TextInput::make('correction_track')
                                    ->label('Track')
                                    ->required()
                                    ->default(fn (?Paper $record): ?string => $record?->track)
                                    ->maxLength(255),
                                Forms\Components\Select::make('correction_submission_option')
                                    ->label('Submission type')
                                    ->options([
                                        'full_submission' => 'Full submission',
                                        'abstract_submission' => 'Abstract submission',
                                    ])
                                    ->default(fn (?Paper $record): ?string => $record?->submission_option)
                                    ->required(),
                                Forms\Components\Textarea::make('correction_abstract')
                                    ->label('Abstract')
                                    ->rows(6)
                                    ->required()
                                    ->default(fn (?Paper $record): ?string => $record?->abstract)
                                    ->columnSpanFull(),
                                Forms\Components\Textarea::make('correction_keywords')
                                    ->label('Keywords')
                                    ->rows(3)
                                    ->required()
                                    ->default(fn (?Paper $record): ?string => $record?->keywords)
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('correction_affiliation')
                                    ->label('Affiliation')
                                    ->default(fn (?Paper $record): ?string => $record?->affiliation)
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('correction_country')
                                    ->label('Country')
                                    ->default(fn (?Paper $record): ?string => $record?->country)
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('correction_phone')
                                    ->label('Phone')
                                    ->default(fn (?Paper $record): ?string => $record?->phone)
                                    ->maxLength(255),
                                Forms\Components\FileUpload::make('correction_paper_upload')
                                    ->label('Corrected paper PDF')
                                    ->disk('local')
                                    ->directory('papers')
                                    ->acceptedFileTypes(['application/pdf'])
                                    ->maxSize(10240)
                                    ->helperText('PDF only, maximum 10 MB. Leave empty to keep the current PDF.')
                                    ->columnSpanFull(),
                                Forms\Components\FileUpload::make('correction_paper_docx_upload')
                                    ->label('Corrected paper DOCX')
                                    ->disk('local')
                                    ->directory('papers')
                                    ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                                    ->maxSize(10240)
                                    ->helperText('Optional DOCX file, maximum 10 MB.')
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->columnSpanFull()
                            ->visible(fn (?Paper $record): bool => $record !== null
                                && (bool) $record->correction_enabled
                                && (auth()->user()?->isAuthor() ?? false)),
                        Section::make('Correction history')
                            ->description('Saved author correction submissions.')
                            ->icon('heroicon-o-clock')
                            ->schema([
                                Forms\Components\Repeater::make('corrections')
                                    ->relationship()
                                    ->hiddenLabel()
                                    ->disabled()
                                    ->addable(false)
                                    ->deletable(false)
                                    ->reorderable(false)
                                    ->schema([
                                        TextEntry::make('submitted_at')
                                            ->label('Submitted')
                                            ->state(fn (?PaperCorrection $record): string => $record?->submitted_at?->format('M j, Y, g:i A') ?? 'Unknown'),
                                        TextEntry::make('title')
                                            ->label('Title')
                                            ->state(fn (?PaperCorrection $record): string => $record?->title ?: 'Not provided'),
                                        TextEntry::make('track')
                                            ->label('Track')
                                            ->state(fn (?PaperCorrection $record): string => $record?->track ?: 'Not provided'),
                                        TextEntry::make('submitted_pdf')
                                            ->label('PDF')
                                            ->state(fn (?PaperCorrection $record): string => filled($record?->file_path)
                                                ? basename($record->file_path)
                                                : 'No file'),
                                    ])
                                    ->columns(4)
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull()
                            ->visible(fn (?Paper $record): bool => $record !== null
                                && $record->corrections()->exists()
                                && ((auth()->user()?->isAdmin() ?? false)
                                    || (auth()->user()?->isAuthor() ?? false))),
                    ])
                    ->columns(2),
                Section::make('Editorial status and reviewers')
                    ->description('Update the paper status and manage reviewer assignments.')
                    ->icon('heroicon-o-clipboard-document-check')
                    ->footerActions([
                        Action::make('save')
                            ->label('Save changes')
                            ->icon('heroicon-o-check')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                        Action::make('cancel')
                            ->label('Cancel')
                            ->color('gray')
                            ->url(fn (): string => self::getUrl('index')),
                    ])
                    ->schema([
                        Forms\Components\Select::make('status')
                            ->options([
                                'submitted' => 'Submitted',
                                'under_review' => 'Under review',
                                'accepted' => 'Accepted',
                                'rejected' => 'Rejected',
                            ])
                            ->required()
                            ->disabled($disableForAuthorEdit),
                        Forms\Components\Toggle::make('correction_enabled')
                            ->label('Allow author corrections')
                            ->helperText('When enabled, the author can submit corrected paper details and files.')
                            ->default(false)
                            ->inline(false)
                            ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                        Forms\Components\Repeater::make('reviews')
                            ->relationship()
                            ->label('Reviewer assignments')
                            ->schema([
                                Forms\Components\Select::make('reviewer_id')
                                    ->label('Reviewer')
                                    ->options(fn (): array => User::query()
                                        ->where('role', 'reviewer')
                                        ->orderBy('name')
                                        ->pluck('name', 'id')
                                        ->all())
                                    ->searchable()
                                    ->disableOptionsWhenSelectedInSiblingRepeaterItems()
                                    ->required(),
                            ])
                            ->addActionLabel('Assign reviewer')
                            ->columns(1)
                            ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                        Section::make('Sent email history')
                            ->icon('heroicon-o-envelope')
                            ->schema([
                                Forms\Components\Placeholder::make('sent_email_history')
                                    ->hiddenLabel()
                                    ->content(fn (?Paper $record): HtmlString => new HtmlString(
                                        view('filament.resources.users.email-history', [
                                            'messages' => $record?->author?->sentMessages ?? collect(),
                                        ])->render(),
                                    ))
                                    ->columnSpanFull(),
                            ])
                            ->columnSpanFull()
                            ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                    ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('reviews');

        if (auth()->check() && auth()->user()->isAuthor() && ! auth()->user()->isAdmin()) {
            $query->where('author_id', auth()->id());
        }

        return $query;
    }

    public static function canEdit(Model $record): bool
    {
        if (auth()->user()?->isReviewer()) {
            return false;
        }

        return parent::canEdit($record);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->limit(40),

                Tables\Columns\TextColumn::make('author.name')
                    ->description(
                        fn (Paper $record): string => $record->author?->email ?? ''
                        )
                    ->label('Author')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('track')
                    ->sortable(),
                Tables\Columns\TextColumn::make('reviewer_decision')
                    ->label('Reviewer Decision')
                    ->getStateUsing(fn (Paper $record): string => $record->reviewerDecision())
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Recommend acceptance' => 'success',
                        'Recommend rejection' => 'danger',
                        'Revision required', 'Mixed decisions' => 'warning',
                        'In progress', 'Pending' => 'info',
                        default => 'gray',
                    })
                    ->sortable(),



                Tables\Columns\TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'accepted' => 'success',
                        'rejected' => 'danger',
                        'under_review' => 'warning',
                        'submitted' => 'info',
                        default => 'gray',
                    })
                    ->sortable()
                    ->formatStateUsing(fn (string $state): string => ucfirst(str_replace('_', ' ', $state))),
                Tables\Columns\TextColumn::make('submitted_at')
                    ->label('Submitted')
                    ->sortable()
                    ->dateTime(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'submitted' => 'Submitted',
                        'under_review' => 'Under review',
                        'accepted' => 'Accepted',
                        'rejected' => 'Rejected',
                    ]),
                SelectFilter::make('track')
                    ->options(fn () => Paper::query()->distinct()->pluck('track', 'track')->toArray()),
            ])
            ->headerActions([
                Action::make('exportPapers')
                    ->label('Download Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function (Component $livewire): BinaryFileResponse {
                        abort_unless(auth()->user()?->isAdmin(), 403);

                        if (! $livewire instanceof HasTable) {
                            throw new \LogicException('The paper export action must be used on a table.');
                        }

                        return PaperExporter::download(
                            $livewire->getTableQueryForExport()->with(['author', 'reviews']),
                        );
                    })
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
            ])
            ->actions([
                Action::make('emailAuthorFromTable')
                    ->label('Email author')
                    ->icon('heroicon-o-envelope')
                    ->hiddenLabel()
                    ->tooltip('Email author')
                    ->color('info')
                    ->modalHeading(fn (Paper $record): string => 'Email '.$record->author?->name)
                    ->schema([
                        Forms\Components\TextInput::make('subject')
                            ->required()
                            ->maxLength(255),
                        RichEditor::make('message')
                            ->required()
                            ->maxLength(10000),
                        Forms\Components\FileUpload::make('attachments')
                            ->label('Attachments')
                            ->multiple()
                            ->maxFiles(5)
                            ->maxSize(10240)
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                            ->storeFiles(false)
                            ->helperText('PDF, JPEG, PNG or WebP; up to 5 files, 10 MB each.')
                            ->columnSpanFull(),
                    ])
                    ->action(function (Paper $record, array $data): void {
                        self::sendEmailToAuthor(
                            $record->author,
                            $data['subject'],
                            $data['message'],
                            $data['attachments'] ?? [],
                        );

                        Notification::make()
                            ->title('Email sent to '.$record->author->email)
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Paper $record): bool => auth()->user()?->isAdmin()
                        && filled($record->author?->email)),
                EditAction::make()
                    ->visible(fn (Paper $record): bool => ! auth()->user()?->isReviewer()
                        && (auth()->user()?->isAdmin()
                            || $record->author_id === auth()->id())),
                Action::make('viewPdf')
                    ->label('View PDF')
                    ->icon('heroicon-o-document')
                    ->url(fn (Paper $record): string => auth()->user()?->isAdmin()
                        ? route('admin.papers.pdf', $record)
                        : route('author.papers.pdf', $record))
                    ->openUrlInNewTab()
                    ->visible(fn (Paper $record): bool => filled($record->file_path)
                        && (auth()->user()?->isAdmin()
                            || (auth()->user()?->isAuthor() && $record->author_id === auth()->id()))),
                Action::make('downloadPdf')
                    ->label('Download PDF')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Paper $record): string => (auth()->user()?->isAdmin()
                        ? route('admin.papers.pdf', $record)
                        : route('author.papers.pdf', $record)).'?download=1')
                    ->visible(fn (Paper $record): bool => filled($record->file_path)
                        && (auth()->user()?->isAdmin()
                            || (auth()->user()?->isAuthor() && $record->author_id === auth()->id()))),
                Action::make('downloadDocx')
                    ->label('Download DOCX')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Paper $record): string => auth()->user()?->isAdmin()
                        ? route('admin.papers.docx', $record)
                        : route('author.papers.docx', $record))
                    ->visible(fn (Paper $record): bool => filled($record->docx_file_path)
                        && (auth()->user()?->isAdmin()
                            || (auth()->user()?->isAuthor() && $record->author_id === auth()->id()))),
                Action::make('downloadCertificate')
                    ->label('Download certificate')
                    ->icon('heroicon-o-academic-cap')
                    ->url(fn (Paper $record): string => route('author.papers.certificate', $record))
                    ->visible(fn (Paper $record): bool => filled($record->certificate_path)
                        && auth()->user()?->isAuthor()
                        && $record->author_id === auth()->id()),
            ])
            ->bulkActions([
                BulkAction::make('emailAuthors')
                    ->label('Email authors')
                    ->icon('heroicon-o-envelope')
                    ->color('info')
                    ->modalHeading('Email selected authors')
                    ->modalDescription('The email is sent separately to each unique author represented by the selected papers.')
                    ->schema([
                        Forms\Components\TextInput::make('subject')
                            ->required()
                            ->maxLength(255),
                        RichEditor::make('message')
                            ->required()
                            ->columnSpanFull()
                            ->maxLength(10000),
                        Forms\Components\FileUpload::make('attachments')
                            ->label('Attachments')
                            ->multiple()
                            ->maxFiles(5)
                            ->maxSize(10240)
                            ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                            ->storeFiles(false)
                            ->helperText('PDF, JPEG, PNG or WebP; up to 5 files, 10 MB each.')
                            ->columnSpanFull(),
                    ])
                    ->action(function (EloquentCollection $records, array $data): void {
                        $authors = $records
                            ->loadMissing('author')
                            ->pluck('author')
                            ->filter(fn (?User $author): bool => $author !== null && filled($author->email))
                            ->unique('id');

                        foreach ($authors as $author) {
                            self::sendEmailToAuthor(
                                $author,
                                $data['subject'],
                                $data['message'],
                                $data['attachments'] ?? [],
                            );
                        }

                        Notification::make()
                            ->title('Email sent to '.$authors->count().' author'.($authors->count() === 1 ? '' : 's'))
                            ->success()
                            ->send();
                    })
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                DeleteBulkAction::make()
                    ->visible(fn (): bool => auth()->check() && auth()->user()?->isAdmin()),
            ]);
    }

    private static function sendEmailToAuthor(
        User $author,
        string $subject,
        string $message,
        array $attachments = [],
    ): void
    {
        Mail::to($author->email)->send(
            new AdminUserMessage(
                $author,
                $subject,
                $message,
                messageIsHtml: true,
                emailAttachments: $attachments,
            ),
        );

        UserEmailMessage::create([
            'user_id' => $author->id,
            'sent_by' => auth()->id(),
            'recipient_email' => $author->email,
            'subject' => $subject,
            'body' => $message,
            'sent_at' => now(),
        ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPapers::route('/'),
            'create' => CreatePaper::route('/create'),
            'edit' => EditPaper::route('/{record}/edit'),
        ];
    }
}
