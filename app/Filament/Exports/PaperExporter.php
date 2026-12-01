<?php

namespace App\Filament\Exports;

use App\Models\Paper;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use Illuminate\Database\Eloquent\Builder;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class PaperExporter extends Exporter
{
    protected static ?string $model = Paper::class;

    public static function download(Builder $query): BinaryFileResponse
    {
        $columnMap = collect(static::getVisibleColumns())
            ->mapWithKeys(fn (ExportColumn $column): array => [$column->getName() => $column->getLabel()])
            ->all();

        $export = app(Export::class);
        $export->exporter = static::class;
        $exporter = $export->getExporter($columnMap, []);

        $temporaryFile = tempnam(sys_get_temp_dir(), 'paper-export-');

        if ($temporaryFile === false) {
            throw new RuntimeException('Unable to create a temporary paper export file.');
        }

        try {
            $writer = new Writer;
            $writer->openToFile($temporaryFile);
            $writer->addRow(Row::fromValues(array_values($columnMap)));

            $query->chunk(100, function ($papers) use ($exporter, $writer): void {
                foreach ($papers as $paper) {
                    $writer->addRow(Row::fromValues($exporter($paper)));
                }
            });

            $writer->close();
        } catch (Throwable $exception) {
            if (is_file($temporaryFile)) {
                unlink($temporaryFile);
            }

            throw $exception;
        }

        return response()
            ->download(
                $temporaryFile,
                'papers-'.now()->format('Y-m-d').'.xlsx',
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
            )
            ->deleteFileAfterSend();
    }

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
