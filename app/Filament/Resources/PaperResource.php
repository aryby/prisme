<?php

namespace App\Filament\Resources;

use App\Filament\Exports\PaperExporter;
use App\Filament\Resources\PaperResource\Pages\CreatePaper;
use App\Filament\Resources\PaperResource\Pages\EditPaper;
use App\Filament\Resources\PaperResource\Pages\ListPapers;
use App\Mail\AdminUserMessage;
use App\Models\Paper;
use App\Models\User;
use App\Models\UserEmailMessage;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms;
use Filament\Notifications\Notification;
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

        return $schema
            ->components([
                Section::make('Submission')
                    ->schema([
                        Forms\Components\Select::make('author_id')
                            ->relationship('author', 'name')
                            ->searchable()
                            ->required()
                            ->disabled($disableForAuthorEdit),
                        Forms\Components\TextInput::make('title')
                            ->required()
                            ->maxLength(255),
                        Forms\Components\TextInput::make('track')
                            ->required()
                            ->maxLength(255)
                            ->disabled($disableForAuthorEdit),
                        Forms\Components\Select::make('status')
                            ->options([
                                'submitted' => 'Submitted',
                                'under_review' => 'Under review',
                                'accepted' => 'Accepted',
                                'rejected' => 'Rejected',
                            ])
                            ->required()
                            ->disabled($disableForAuthorEdit),
                        Forms\Components\Select::make('submission_option')
                            ->options([
                                'full_submission' => 'Full submission',
                                'abstract_submission' => 'Abstract submission',
                            ])
                            ->required()
                            ->disabled($disableForAuthorEdit),
                        Forms\Components\TextInput::make('affiliation')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('country')
                            ->maxLength(255),
                        Forms\Components\TextInput::make('phone')
                            ->maxLength(255),
                        Forms\Components\FileUpload::make('paper_upload')
                            ->label('Paper PDF')
                            ->disk('local')
                            ->directory('papers')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(10240)
                            ->required(fn (?Paper $record): bool => ! filled($record?->file_path))
                            ->helperText('PDF only, maximum 10 MB.')
                            ->disabled($disableForAuthorEdit)
                            ->columnSpanFull(),
                        Forms\Components\FileUpload::make('paper_docx_upload')
                            ->label('Paper DOCX')
                            ->disk('local')
                            ->directory('papers')
                            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                            ->maxSize(10240)
                            ->helperText('Optional DOCX file, maximum 10 MB.')
                            ->disabled($disableForAuthorEdit)
                            ->columnSpanFull(),
                        Forms\Components\DateTimePicker::make('submitted_at')
                            ->disabled($disableForAuthorEdit),
                    ])
                    ->columns(2),
                Section::make('Abstract and keywords')
                    ->schema([
                        Forms\Components\Textarea::make('abstract')
                            ->rows(6)
                            ->required()
                            ->disabled($disableForAuthorEdit),
                        Forms\Components\Textarea::make('keywords')
                            ->rows(3)
                            ->required()
                            ->disabled($disableForAuthorEdit),
                    ]),
                Section::make('Reviewer assignments')
                    ->schema([
                        Forms\Components\Repeater::make('reviews')
                            ->relationship()
                            ->label('Assigned reviewers')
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
                            ->columns(1),
                    ])
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
                Section::make('Sent email history')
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
                    ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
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
                    // send email to author from table action is only visible if the author has an email address, so we can safely assume that if the author name is displayed, the email address is also present

                    ->label('Author')
                    ->sortable(),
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
                        Forms\Components\Textarea::make('message')
                            ->required()
                            ->rows(8)
                            ->maxLength(10000),
                    ])
                    ->action(function (Paper $record, array $data): void {
                        self::sendEmailToAuthor(
                            $record->author,
                            $data['subject'],
                            $data['message'],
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
                        Forms\Components\Textarea::make('message')
                            ->required()
                            ->rows(8)
                            ->maxLength(10000),
                    ])
                    ->action(function (EloquentCollection $records, array $data): void {
                        $authors = $records
                            ->loadMissing('author')
                            ->pluck('author')
                            ->filter(fn (?User $author): bool => $author !== null && filled($author->email))
                            ->unique('id');

                        foreach ($authors as $author) {
                            self::sendEmailToAuthor($author, $data['subject'], $data['message']);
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

    private static function sendEmailToAuthor(User $author, string $subject, string $message): void
    {
        Mail::to($author->email)->send(
            new AdminUserMessage($author, $subject, $message),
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
