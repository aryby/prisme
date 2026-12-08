<?php

namespace App\Filament\Resources\ReviewResource\Pages;

use App\Filament\Resources\ReviewResource;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Auth\Access\AuthorizationException;

class EditReview extends EditRecord
{
    protected static string $resource = ReviewResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('viewPaper')
                ->label('View paper PDF')
                ->icon('heroicon-o-document')
                ->url(fn (): string => route('reviewer.reviews.paper', ['review' => $this->record]))
                ->openUrlInNewTab()
                ->visible(fn (): bool => auth()->user()?->isReviewer()
                    && filled($this->record->paper->file_path)),
            Action::make('downloadPaper')
                ->label('Download paper PDF')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('reviewer.reviews.paper', ['review' => $this->record]).'?download=1')
                ->visible(fn (): bool => auth()->user()?->isReviewer()
                    && filled($this->record->paper->file_path)),
            Action::make('downloadPaperDocx')
                ->label('Download paper DOCX')
                ->icon('heroicon-o-arrow-down-tray')
                ->url(fn (): string => route('reviewer.reviews.docx', ['review' => $this->record]))
                ->visible(fn (): bool => auth()->user()?->isReviewer()
                    && filled($this->record->paper->docx_file_path)),
            Action::make('toggleCorrections')
                ->label(fn (): string => $this->record->paper->correction_enabled
                    ? 'Disable author corrections'
                    : 'Enable author corrections')
                ->icon(fn (): string => $this->record->paper->correction_enabled
                    ? 'heroicon-o-lock-closed'
                    : 'heroicon-o-lock-open')
                ->color(fn (): string => $this->record->paper->correction_enabled ? 'gray' : 'success')
                ->requiresConfirmation()
                ->modalHeading(fn (): string => $this->record->paper->correction_enabled
                    ? 'Disable corrections?'
                    : 'Enable corrections?')
                ->action(function (): void {
                    $paper = $this->record->paper;
                    $paper->update([
                        'correction_enabled' => ! $paper->correction_enabled,
                    ]);

                    Notification::make()
                        ->title($paper->correction_enabled
                            ? 'Author corrections enabled'
                            : 'Author corrections disabled')
                        ->success()
                        ->send();
                })
                ->visible(fn (): bool => auth()->user()?->isReviewer()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (auth()->user()?->isReviewer()) {
            $review = $this->record->fresh();

            if (! $review || $review->reviewer_id !== auth()->id() || $review->status !== 'pending') {
                throw new AuthorizationException;
            }
        }

        return $data;
    }
}
