<?php

namespace App\Filament\Resources;

use App\Jobs\ResendMailToUserJob;
use App\Models\User;
use Backstage\Mails\Laravel\Models\Mail;
use Backstage\Mails\Resources\MailResource as BackstageMailResource;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class LoggedMailResource extends BackstageMailResource
{
    public static function table(Table $table): Table
    {
        $table = parent::table($table);

        $recordActions = array_values(array_filter(
            $table->getRecordActions(),
            fn (Action $action): bool => $action->getName() !== 'resend',
        ));
        $recordActions[] = self::resendAction();

        return $table
            ->recordActions($recordActions)
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('resendToUser')
                        ->label(__('Resend to user email'))
                        ->icon('heroicon-o-arrow-uturn-right')
                        ->requiresConfirmation()
                        ->modalDescription(__('Choose a user account. The selected emails will be sent to that user only.'))
                        ->schema([self::userEmailSelect()])
                        ->action(function (Collection $records, array $data): void {
                            $user = User::query()->findOrFail($data['user_id']);

                            foreach ($records as $record) {
                                ResendMailToUserJob::dispatch($record, $user);
                            }

                            Notification::make()
                                ->title(__('Resend queued for :email', ['email' => $user->email]))
                                ->success()
                                ->send();
                        })
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function resendAction(): Action
    {
        return Action::make('resend')
            ->label(__('Resend to user email'))
            ->icon('heroicon-o-arrow-uturn-right')
            ->requiresConfirmation()
            ->modalHeading(__('Resend email to a user'))
            ->modalDescription(__('Choose a user account. The email will be sent to that user only.'))
            ->schema([self::userEmailSelect()])
            ->fillForm(fn (Mail $record): array => [
                'user_id' => self::originalRecipientUserId($record),
            ])
            ->action(function (Mail $record, array $data): void {
                $user = User::query()->findOrFail($data['user_id']);

                ResendMailToUserJob::dispatch($record, $user);

                Notification::make()
                    ->title(__('Resend queued for :email', ['email' => $user->email]))
                    ->success()
                    ->send();
            });
    }

    private static function userEmailSelect(): Select
    {
        return Select::make('user_id')
            ->label(__('User email'))
            ->searchable()
            ->getSearchResultsUsing(fn (string $search): array => User::query()
                ->where(function ($query) use ($search): void {
                    $query->where('email', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%");
                })
                ->orderBy('email')
                ->limit(50)
                ->pluck('email', 'id')
                ->all())
            ->getOptionLabelUsing(fn ($value): ?string => User::query()
                ->whereKey($value)
                ->value('email'))
            ->required();
    }

    private static function originalRecipientUserId(Mail $record): ?int
    {
        $recipients = array_keys($record->to ?? []);

        if (count($recipients) !== 1) {
            return null;
        }

        return User::query()
            ->where('email', $recipients[0])
            ->value('id');
    }
}
