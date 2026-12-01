<?php

namespace App\Filament\Exports;

use App\Models\Paper;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;

class PaperExporter extends Exporter
{
    protected static ?string $model = Paper::class;

    public static function getColumns(): array
    {
        return [
            ExportColumn::make('title')
                ->label('Paper title')
                ->preventFormulaInjection(),
            ExportColumn::make('author.name')
                ->label('Author')
                ->preventFormulaInjection(),
            ExportColumn::make('author.email')
                ->label('Author email')
                ->preventFormulaInjection(),
            ExportColumn::make('track')
                ->preventFormulaInjection(),
            ExportColumn::make('reviewer_decision')
                ->state(fn (Paper $record): string => $record->reviewerDecision())
                ->preventFormulaInjection(),
            ExportColumn::make('status')
                ->label('Submission status')
                ->formatStateUsing(fn (?string $state): ?string => $state === null
                    ? null
                    : ucfirst(str_replace('_', ' ', $state)))
                ->preventFormulaInjection(),
            ExportColumn::make('submitted_at')
                ->label('Submitted at')
                ->formatStateUsing(fn ($state): ?string => $state?->format('Y-m-d H:i:s')),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = number_format($export->successful_rows).' papers exported.';

        if ($failedRows = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRows).' rows failed.';
        }

        return $body;
    }
}
