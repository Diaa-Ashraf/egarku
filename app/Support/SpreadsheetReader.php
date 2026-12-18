<?php

declare(strict_types=1);

namespace App\Support;

use RuntimeException;
use ZipArchive;

class SpreadsheetReader
{
    private const MAX_ROWS = 101;

    /**
     * Read rows from a .csv, .txt, or .xlsx file into a list of string arrays.
     *
     * @return list<list<string>>
     */
    public static function readFile(string $path, ?string $extension = null): array
    {
        $ext = strtolower($extension ?: pathinfo($path, PATHINFO_EXTENSION));

        return match ($ext) {
            'xlsx' => self::readXlsx($path),
            default => self::readCsv($path),
        };
    }

    /**
     * Build a UTF-8 BOM CSV string compatible with Arabic Microsoft Excel.
     *
     * @param  list<string>  $headers
     * @param  list<list<string|int|float>>  $rows
     */
    public static function buildCsv(array $headers, array $rows): string
    {
        $handle = fopen('php://temp', 'w+');
        if ($handle === false) {
            throw new RuntimeException('تعذر إنشاء ملف القالب مؤقتاً.');
        }

        // UTF-8 BOM so Microsoft Excel renders Arabic columns cleanly
        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    /**
     * @return list<list<string>>
     */
    private static function readCsv(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('تعذر قراءة الملف المرفوع.');
        }

        // Strip UTF-8 BOM if present
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content) ?? $content;

        // Convert Windows-1256 if needed
        if (! mb_check_encoding($content, 'UTF-8')) {
            $converted = @mb_convert_encoding($content, 'UTF-8', 'Windows-1256');
            if (is_string($converted)) {
                $content = $converted;
            }
        }

        $firstLine = strtok($content, "\r\n") ?: '';
        $delimiter = ',';
        if (substr_count($firstLine, ';') > substr_count($firstLine, ',')) {
            $delimiter = ';';
        } elseif (substr_count($firstLine, "\t") > substr_count($firstLine, ',')) {
            $delimiter = "\t";
        }

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return [];
        }

        fwrite($handle, $content);
        rewind($handle);

        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $clean = array_map(static fn (?string $cell): string => trim((string) $cell), $data);
            if (implode('', $clean) === '') {
                continue;
            }
            $rows[] = $clean;
            if (count($rows) >= self::MAX_ROWS) {
                break;
            }
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private static function readXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('دعم ملفات XLSX غير متاح حالياً على الخادم؛ يرجى حفظ الملف بصيغة CSV UTF-8.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('ملف Excel غير صالح أو تالف.');
        }

        try {
            $sharedStrings = [];
            $sharedXmlRaw = $zip->getFromName('xl/sharedStrings.xml');
            if (is_string($sharedXmlRaw) && $sharedXmlRaw !== '') {
                $sharedXml = @simplexml_load_string($sharedXmlRaw, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
                if ($sharedXml !== false) {
                    foreach ($sharedXml->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = trim((string) $si->t);
                        } else {
                            $text = '';
                            foreach ($si->r as $run) {
                                $text .= (string) $run->t;
                            }
                            $sharedStrings[] = trim($text);
                        }
                    }
                }
            }

            $sheetPath = self::resolveFirstSheetPath($zip);
            $sheetXmlRaw = $sheetPath ? $zip->getFromName($sheetPath) : false;
            if (! is_string($sheetXmlRaw) || $sheetXmlRaw === '') {
                throw new RuntimeException('لم يتم العثور على أي ورقة بيانات داخل ملف Excel.');
            }

            $sheetXml = @simplexml_load_string($sheetXmlRaw, 'SimpleXMLElement', LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            if ($sheetXml === false || ! isset($sheetXml->sheetData->row)) {
                return [];
            }

            $rows = [];
            foreach ($sheetXml->sheetData->row as $rowNode) {
                $cells = [];
                $maxColIndex = -1;

                foreach ($rowNode->c as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    $colIndex = $ref !== '' ? self::columnLettersToIndex($ref) : ($maxColIndex + 1);
                    $maxColIndex = max($maxColIndex, $colIndex);

                    $type = (string) ($cell['t'] ?? '');
                    $value = '';

                    if ($type === 's') {
                        $idx = (int) ((string) ($cell->v ?? '0'));
                        $value = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = trim((string) ($cell->is->t ?? ''));
                    } elseif ($type === 'b') {
                        $value = ((string) ($cell->v ?? '0')) === '1' ? 'نعم' : 'لا';
                    } else {
                        $value = trim((string) ($cell->v ?? ''));
                    }

                    $cells[$colIndex] = $value;
                }

                if ($maxColIndex < 0) {
                    continue;
                }

                $normalizedRow = [];
                for ($i = 0; $i <= $maxColIndex; $i++) {
                    $normalizedRow[] = $cells[$i] ?? '';
                }

                if (implode('', $normalizedRow) === '') {
                    continue;
                }

                $rows[] = $normalizedRow;
                if (count($rows) >= self::MAX_ROWS) {
                    break;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private static function resolveFirstSheetPath(ZipArchive $zip): ?string
    {
        if ($zip->locateName('xl/worksheets/sheet1.xml') !== false) {
            return 'xl/worksheets/sheet1.xml';
        }

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if (is_string($name) && preg_match('#^xl/worksheets/sheet\d+\.xml$#i', $name)) {
                return $name;
            }
        }

        return null;
    }

    private static function columnLettersToIndex(string $cellRef): int
    {
        if (! preg_match('/^([A-Z]+)/i', $cellRef, $m)) {
            return 0;
        }

        $letters = strtoupper($m[1]);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - 64);
        }

        return max(0, $index - 1);
    }
}
