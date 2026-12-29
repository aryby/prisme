<?php

namespace App\Filament\Resources\PaperResource\Pages;

use App\Filament\Resources\PaperResource;
use App\Mail\AdminUserMessage;
use App\Mail\PaperCertificate;
use App\Models\PaperCorrection;
use App\Models\UserEmailMessage;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Forms\Components\RichEditor;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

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
                    Forms\Components\TextInput::make('certificate_code')
                        ->label('Certificate verification code')
                        ->placeholder('ABC-DEF-JHK')
                        ->required()
                        ->unique(
                            table: 'papers',
                            column: 'certificate_code',
                            ignoreRecord: true,
                        )
                        ->maxLength(100)
                        ->helperText('Enter the code already printed in the certificate QR code.'),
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
                        'certificate_code' => strtoupper(trim($data['certificate_code'])),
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
                        ->body('Certificate code: '.$data['certificate_code'])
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
            return array_intersect_key($data, array_flip(['status', 'correction_enabled']));
        }

        if (auth()->user()?->isAuthor() && ! auth()->user()?->isAdmin()) {
            $legacyData = array_intersect_key($data, array_flip([
                'title',
                'affiliation',
                'country',
                'phone',
            ]));

            if (! isset($this->record) || ! $this->record->correction_enabled) {
                return $legacyData;
            }

            $correctionPdf = $data['correction_paper_upload'] ?? null;
            $correctionDocx = $data['correction_paper_docx_upload'] ?? null;

            $updatedData = [
                'title' => $data['title'] ?? $this->record->title,
                'track' => $data['correction_track'] ?? $this->record->track,
                'submission_option' => $data['correction_submission_option'] ?? $this->record->submission_option,
                'abstract' => $data['correction_abstract'] ?? $this->record->abstract,
                'keywords' => $data['correction_keywords'] ?? $this->record->keywords,
                'affiliation' => $data['correction_affiliation'] ?? $this->record->affiliation,
                'country' => $data['correction_country'] ?? $this->record->country,
                'phone' => $data['correction_phone'] ?? $this->record->phone,
            ];

            if (filled($correctionPdf)) {
                $updatedData['file_path'] = $correctionPdf;
                $updatedData['file_disk'] = 'local';
            }
            if (filled($correctionDocx)) {
                $updatedData['docx_file_path'] = $correctionDocx;
                $updatedData['docx_file_disk'] = 'local';
            }

            PaperCorrection::create([
                'paper_id' => $this->record->id,
                'submitted_by' => auth()->id(),
                'title' => $updatedData['title'],
                'abstract' => $updatedData['abstract'],
                'keywords' => $updatedData['keywords'],
                'track' => $updatedData['track'],
                'submission_option' => $updatedData['submission_option'],
                'affiliation' => $updatedData['affiliation'],
                'country' => $updatedData['country'],
                'phone' => $updatedData['phone'],
                'file_path' => $updatedData['file_path'] ?? $this->record->file_path,
                'file_disk' => $updatedData['file_disk'] ?? $this->record->file_disk,
                'docx_file_path' => $updatedData['docx_file_path'] ?? $this->record->docx_file_path,
                'docx_file_disk' => $updatedData['docx_file_disk'] ?? $this->record->docx_file_disk,
                'submitted_at' => now(),
            ]);

            return $updatedData;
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
