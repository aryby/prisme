<?php

namespace App\Services;

use App\Models\Certificate;
use App\Models\ImportList;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use RuntimeException;

class CertificateImporter
{
    /** À appeler dans une transaction : une erreur annule tout l'import. */
    public function import(ImportList $list, string $path): int
    {
        $reader = IOFactory::createReaderForFile($path);
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);

        // La feuille « Vérifier » est ignorée : les données sont dans « Codes ».
        $sheet = $book->getSheetByName('Codes') ?? $book->getSheet(0);
        $rows = $sheet->toArray(null, false, false, false);

        $columns = $this->mapColumns(array_shift($rows) ?? []);

        $codes = [];
        $numbers = [];
        $count = 0;

        foreach ($rows as $index => $row) {
            $line = $index + 2;
            $data = [];

            foreach ($columns as $field => $position) {
                $data[$field] = trim((string) ($row[$position] ?? ''));
            }

            if (implode('', $data) === '') {
                continue;
            }

            $data['code'] = Certificate::normalizeCode($data['code']);

            if ($data['code'] === '' || $data['number'] === '' || $data['full_name'] === '') {
                throw new RuntimeException("Ligne {$line} : code, numéro et nom sont obligatoires.");
            }

            if (isset($codes[$data['code']]) || isset($numbers[$data['number']])) {
                throw new RuntimeException("Ligne {$line} : code ou numéro en double dans le fichier.");
            }

            if (Certificate::where('code', $data['code'])->orWhere('number', $data['number'])->exists()) {
                throw new RuntimeException("Ligne {$line} : {$data['number']} (ou son code) existe déjà dans la base.");
            }

            // Si Excel a stocké une vraie date (nombre)
            if (is_numeric($data['issued_on'])) {
                $data['issued_on'] = Date::excelToDateTimeObject((float) $data['issued_on'])->format('d/m/Y');
            }

            $codes[$data['code']] = $numbers[$data['number']] = true;
            $list->certificates()->create($data);
            $count++;
        }

        if ($count === 0) {
            throw new RuntimeException('Aucune attestation trouvée dans le fichier.');
        }

        return $count;
    }

    private function mapColumns(array $headers): array
    {
        $columns = [];

        foreach ($headers as $position => $header) {
            $slug = Str::slug((string) $header);

            $field = match (true) {
                str_starts_with($slug, 'code') => 'code',
                str_contains($slug, 'attestation') => 'number',
                str_starts_with($slug, 'nom') => 'full_name',
                str_starts_with($slug, 'titre') => 'title',
                str_starts_with($slug, 'date') => 'issued_on',
                default => null,
            };

            if ($field !== null) {
                $columns[$field] ??= $position;
            }
        }

        $missing = array_diff(['code', 'number', 'full_name', 'title', 'issued_on'], array_keys($columns));

        if ($missing !== []) {
            throw new RuntimeException('Colonnes manquantes : ' . implode(', ', $missing));
        }

        return $columns;
    }
}
