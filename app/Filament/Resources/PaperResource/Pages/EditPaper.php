<?php

namespace App\Filament\Resources\PaperResource\Pages;

use App\Filament\Resources\PaperResource;
use App\Mail\AdminUserMessage;
use App\Mail\PaperCertificate;
use App\Models\UserEmailMessage;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Filament\Forms\Components\RichEditor;

class EditPaper extends EditRecord
{
    protected static string $resource = PaperResource::class;

    protected function getFormActions(): array
    {
        return [];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendEmail')
                ->label('Send email')
                ->icon('heroicon-o-envelope')
                ->color('info')
                ->modalHeading(fn (): string => 'Email '.$this->record->author?->name)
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
                ->action(function (array $data): void {
                    $recipientEmail = $this->record->author->email;

                    Mail::to($recipientEmail)->send(
                        new AdminUserMessage(
                            $this->record->author,
                            $data['subject'],
                            $data['message'],
                            messageIsHtml: true,
                            emailAttachments: $data['attachments'] ?? [],
                        ),
                    );

                    UserEmailMessage::create([
                        'user_id' => $this->record->author_id,
                        'sent_by' => auth()->id(),
                        'recipient_email' => $recipientEmail,
                        'subject' => $data['subject'],
                        'body' => $data['message'],
                        'sent_at' => now(),
                    ]);

                    Notification::make()
                        ->title('Email sent to '.$recipientEmail)
                        ->success()
                        ->send();
                })
                ->visible(fn (): bool => auth()->user()?->isAdmin()
                    && filled($this->record->author)),
            Action::make('sendCertificate')
                ->label('Send certificate')
                ->icon('heroicon-o-envelope')
                ->color('success')
                ->schema([
                    Forms\Components\TextInput::make('email_subject')
                        ->label('Email subject')
                        ->default('Your PRISME 2026 certificate')
                        ->required()
                        ->maxLength(255),
                    RichEditor::make('email_message')
                        ->label('Email message')
                        ->default("Please find your PRISME 2026 certificate attached.\n\nYou can also download it from your author dashboard.\n\nBest regards,\nSiprisme Conference Team")
                        ->required()
                        ->maxLength(10000)
                        ->columnSpanFull(),
                    Forms\Components\FileUpload::make('certificate')
                        ->label('Certificate PDF')
                        ->disk('local')
                        ->directory('certificates')
                        ->acceptedFileTypes(['application/pdf'])
                        ->maxSize(10240)
                        ->required()
                        ->helperText('PDF only, maximum 10 MB. The certificate will be emailed to the paper author and made available in their dashboard.'),
                    Forms\Components\FileUpload::make('attachments')
                        ->label('Additional attachments')
                        ->multiple()
                        ->maxFiles(5)
                        ->maxSize(10240)
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png', 'image/webp'])
                        ->storeFiles(false)
                        ->helperText('PDF, JPEG, PNG or WebP; up to 5 files, 10 MB each.')
                        ->columnSpanFull(),
                ])
                ->action(function (array $data): void {
                    $certificatePath = $data['certificate'];

                    if (! Storage::disk('local')->exists($certificatePath)) {
                        throw ValidationException::withMessages([
                            'certificate' => 'The uploaded certificate could not be found. Please upload the PDF again.',
                        ]);
                    }

                    $this->record->update([
                        'certificate_path' => $certificatePath,
                    ]);

                    Mail::to($this->record->author->email)
                        ->send(new PaperCertificate(
                            $this->record->refresh(),
                            $data['email_subject'],
                            $data['email_message'],
                            emailAttachments: $data['attachments'] ?? [],
                        ));

                    $this->record->update([
                        'certificate_sent_at' => now(),
                    ]);

                    Notification::make()
                        ->title('Certificate emailed to '.$this->record->author->email)
                        ->success()
                        ->send();
                })
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false),
            Action::make('viewPdf')
                ->label('View PDF')
                ->icon('heroicon-o-document')
                ->url(fn (): string => auth()->user()?->isAdmin()
                    ? route('admin.papers.pdf', $this->record)
                    : route('author.papers.pdf', $this->record))
                ->openUrlInNewTab()
                ->visible(fn (): bool => filled($this->record->file_path)
                    && (auth()->user()?->isAdmin()
                        || (auth()->user()?->isAuthor() && $this->record->author_id === auth()->id()))),
            Action::make('downloadPdf')
                ->label('Download PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => (auth()->user()?->isAdmin()
                    ? route('admin.papers.pdf', $this->record)
                    : route('author.papers.pdf', $this->record)).'?download=1')
                ->visible(fn (): bool => filled($this->record->file_path)
                    && (auth()->user()?->isAdmin()
                        || (auth()->user()?->isAuthor() && $this->record->author_id === auth()->id()))),
            Action::make('downloadDocx')
                ->label('Download DOCX')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => auth()->user()?->isAdmin()
                    ? route('admin.papers.docx', $this->record)
                    : route('author.papers.docx', $this->record))
                ->visible(fn (): bool => filled($this->record->docx_file_path)
                    && (auth()->user()?->isAdmin()
                        || (auth()->user()?->isAuthor() && $this->record->author_id === auth()->id()))),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (auth()->user()?->isAdmin()) {
            return array_intersect_key($data, array_flip(['status']));
        }

        if (auth()->user()?->isAuthor() && ! auth()->user()?->isAdmin()) {
            return array_intersect_key($data, array_flip([
                'title',
                'affiliation',
                'country',
                'phone',
            ]));
        }

        if (filled($data['paper_upload'] ?? null)) {
            $data['file_path'] = $data['paper_upload'];
            $data['file_disk'] = 'local';
        }
        if (filled($data['paper_docx_upload'] ?? null)) {
            $data['docx_file_path'] = $data['paper_docx_upload'];
            $data['docx_file_disk'] = 'local';
        }

        unset($data['paper_upload']);
        unset($data['paper_docx_upload']);

        return $data;
    }
}
