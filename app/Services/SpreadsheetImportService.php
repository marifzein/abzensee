<?php

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Lightweight local parser for .csv and .xlsx files without external packages or CDN.
 */
class SpreadsheetImportService
{
    /**
     * @return list<array<string, string>>
     */
    public function parse(string $filePath, string $extension): array
    {
        $ext = strtolower($extension);

        $rawRows = match ($ext) {
            'csv' => $this->parseCsv($filePath),
            'xlsx' => $this->parseXlsx($filePath),
            default => throw new RuntimeException('Format file harus .csv atau .xlsx.'),
        };

        if (count($rawRows) < 2) {
            return [];
        }

        $headers = array_map(
            static fn ($h): string => strtolower(trim((string) $h)),
            $rawRows[0]
        );

        $records = [];
        for ($i = 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $assoc = [];
            $hasValue = false;

            foreach ($headers as $colIdx => $header) {
                if ($header === '') {
                    continue;
                }
                $val = trim((string) ($row[$colIdx] ?? ''));
                if ($val !== '') {
                    $hasValue = true;
                }
                $assoc[$header] = $val;
            }

            if ($hasValue) {
                $assoc['_row_number'] = (string) ($i + 1);
                $records[] = $assoc;
            }
        }

        return $records;
    }

    /**
     * Normalize NISN string so numeric/scientific notation is avoided where possible.
     */
    public function normalizeNisn(string $raw): string
    {
        $trimmed = trim($raw);
        if ($trimmed === '') {
            return '';
        }

        if (preg_match('/^\d+(\.0+)?$/', $trimmed)) {
            return preg_replace('/\.0+$/', '', $trimmed) ?? $trimmed;
        }

        if (preg_match('/^[0-9]+(?:\.[0-9]+)?[eE]\+?[0-9]+$/', $trimmed)) {
            return sprintf('%.0f', (float) $trimmed);
        }

        return $trimmed;
    }

    /**
     * @return list<list<string>>
     */
    private function parseCsv(string $filePath): array
    {
        $content = file_get_contents($filePath);
        if ($content === false) {
            throw new RuntimeException('Gagal membaca file CSV.');
        }

        // Strip UTF-8 BOM if present
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;
        $lines = preg_split("/\r\n|\n|\r/", $content) ?: [];

        $firstLine = $lines[0] ?? '';
        $delimiter = substr_count($firstLine, ';') > substr_count($firstLine, ',') ? ';' : ',';

        $rows = [];
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rows[] = array_map(
                static fn ($cell): string => (string) $cell,
                str_getcsv($line, $delimiter)
            );
        }

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private function parseXlsx(string $filePath): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia untuk membaca .xlsx.');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File .xlsx tidak valid atau rusak.');
        }

        try {
            $sharedStrings = $this->readSharedStrings($zip);
            $sheetXmlString = $zip->getFromName('xl/worksheets/sheet1.xml');

            if ($sheetXmlString === false) {
                throw new RuntimeException('Worksheet utama (sheet1.xml) tidak ditemukan di file .xlsx.');
            }

            $sheetXml = new SimpleXMLElement($sheetXmlString);
            $sheetXml->registerXPathNamespace('s', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

            $rows = [];
            $rowNodes = $sheetXml->xpath('//s:sheetData/s:row') ?: [];

            foreach ($rowNodes as $rowNode) {
                $rowValues = [];
                foreach ($rowNode->c as $cell) {
                    $ref = (string) $cell['r'];
                    $colIdx = $this->columnIndexFromRef($ref);
                    $type = (string) $cell['t'];

                    $value = '';
                    if ($type === 's') {
                        $idx = (int) $cell->v;
                        $value = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = (string) ($cell->is->t ?? '');
                    } else {
                        $value = (string) ($cell->v ?? '');
                    }

                    $rowValues[$colIdx] = $value;
                }

                if ($rowValues !== []) {
                    $maxCol = max(array_keys($rowValues));
                    $normalized = [];
                    for ($c = 0; $c <= $maxCol; $c++) {
                        $normalized[] = $rowValues[$c] ?? '';
                    }
                    $rows[] = $normalized;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return list<string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $xmlString = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlString === false) {
            return [];
        }

        $xml = new SimpleXMLElement($xmlString);
        $strings = [];

        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } else {
                $parts = [];
                foreach ($si->r as $run) {
                    $parts[] = (string) ($run->t ?? '');
                }
                $strings[] = implode('', $parts);
            }
        }

        return $strings;
    }

    private function columnIndexFromRef(string $cellRef): int
    {
        if (! preg_match('/^([A-Z]+)/i', $cellRef, $matches)) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return max(0, $index - 1);
    }
}
