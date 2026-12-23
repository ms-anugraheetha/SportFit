<?php

namespace App\Services\ProductImport;

use DateTimeInterface;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Cell\FormulaCell;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\CSV\Options as CsvReaderOptions;
use OpenSpout\Reader\CSV\Reader as CsvReader;
use OpenSpout\Reader\XLSX\Options as XlsxReaderOptions;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use RuntimeException;
use ZipArchive;

/**
 * Reads and writes CSV / XLSX with OpenSpout, which streams rows so large files use little memory.
 *
 * Safety: spreadsheet formulas are never evaluated (an XLSX formula cell gives the value Excel last
 * saved); every value is written as a plain text cell, and in CSV a value
 * starting with = + - @ is prefixed with ' so Excel cannot run it (CSV injection).
 */
final class SpreadsheetFile
{
    public const FORMATS = ['csv', 'xlsx'];

    /**
     * Quick content check so a renamed file (an image, a .exe, a PDF) is refused before parsing.
     * Returns an error message, or null when the file looks right.
     */
    public static function contentProblem(string $path, string $format): ?string
    {
        if ($format === 'xlsx') {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::RDONLY) !== true) {
                return 'This is not a valid Excel (.xlsx) file.';
            }
            $ok = $zip->locateName('[Content_Types].xml') !== false && $zip->locateName('xl/workbook.xml') !== false;
            $zip->close();

            return $ok ? null : 'This is not a valid Excel (.xlsx) file. Old .xls files must be saved as .xlsx or CSV first.';
        }

        $head = (string) file_get_contents($path, false, null, 0, 65536);
        if (str_contains($head, "\0")) {
            return 'This is not a text CSV file.';
        }
        // Cut at the last line break so a multi-byte letter split by the 64 KB limit does not count as invalid.
        $sample = strlen($head) === 65536 ? substr($head, 0, (int) strrpos($head, "\n")) : $head;
        if (! mb_check_encoding($sample, 'UTF-8')) {
            return 'The CSV is not UTF-8. In Excel choose "Save as" > "CSV UTF-8 (Comma delimited)" so Arabic text is kept.';
        }

        return null;
    }

    /**
     * Rows of the first sheet as arrays of trimmed strings, header row first. Blank rows are kept
     * (as arrays of '') so row numbers match what the admin sees in Excel.
     *
     * @return \Generator<int, array<int, string>> keyed by 1-based line number
     */
    public static function rows(string $path, string $format): \Generator
    {
        $reader = $format === 'xlsx' ? self::xlsxReader() : self::csvReader($path);
        $reader->open($path);

        try {
            foreach ($reader->getSheetIterator() as $sheet) {
                $line = 0;
                foreach ($sheet->getRowIterator() as $row) {
                    yield ++$line => array_map(self::text(...), $row->cells);
                }
                break; // first sheet only
            }
        } finally {
            $reader->close();
        }
    }

    /**
     * Write rows to a new file. $sheets = ['Sheet name' => [[header...], [row...], ...]]; CSV uses the first sheet only.
     */
    public static function write(string $path, string $format, array $sheets): void
    {
        if (! in_array($format, self::FORMATS, true)) {
            throw new RuntimeException("Unknown format {$format}.");
        }

        if ($format === 'csv') {
            $writer = new CsvWriter(); // UTF-8 with BOM, so Excel shows Arabic correctly
            $writer->openToFile($path);
            foreach (reset($sheets) ?: [] as $values) {
                $writer->addRow(new Row(array_map(fn ($v) => new StringCell(self::csvSafe((string) $v), null), $values)));
            }
            $writer->close();

            return;
        }

        $writer = new XlsxWriter();
        $writer->openToFile($path);
        $bold = new Style(fontBold: true);
        $first = true;
        foreach ($sheets as $name => $rows) {
            $sheet = $first ? $writer->getCurrentSheet() : $writer->addNewSheetAndMakeItCurrent();
            $sheet->setName(mb_substr((string) $name, 0, 31));
            foreach (array_values($rows) as $i => $values) {
                // OpenSpout 5: styles belong to cells, not rows.
                $style = $i === 0 ? $bold : null;
                $writer->addRow(new Row(
                    array_map(fn ($v) => new StringCell((string) $v, $style), $values),
                ));
            }
            $first = false;
        }
        $writer->close();
    }

    /** A value that starts like a formula gets a leading apostrophe in CSV. */
    public static function csvSafe(string $value): string
    {
        return $value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)
            && ! preg_match('/^-?\d+(\.\d+)?$/', $value)
            ? "'".$value
            : $value;
    }

    /** Undo csvSafe() on import: "'=SUM" becomes "=SUM" (kept as text, never evaluated). */
    public static function unescape(string $value): string
    {
        return preg_match("/^'[=+\-@]/", $value) ? substr($value, 1) : $value;
    }

    private static function text(Cell $cell): string
    {
        // OpenSpout turns any text starting with "=" into a FormulaCell. A real Excel formula carries the
        // value Excel last calculated; plain text such as "=Sale" (CSV, or an Excel text cell) has none, so
        // its text is kept. Either way nothing is ever evaluated.
        $value = $cell instanceof FormulaCell ? ($cell->getComputedValue() ?? $cell->getValue()) : $cell->getValue();

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }
        if (is_bool($value)) {
            return $value ? 'yes' : 'no';
        }
        if (is_float($value)) {
            // 125.5 stays "125.5"; whole numbers (SKUs such as 100200300) lose the ".0".
            $value = floor($value) === $value && abs($value) < 1e15
                ? sprintf('%.0f', $value)
                : rtrim(rtrim(sprintf('%.6F', $value), '0'), '.');
        }
        if ($value instanceof \DateInterval || $value === null) {
            return '';
        }

        return self::unescape(trim((string) $value));
    }

    private static function xlsxReader(): XlsxReader
    {
        // Keeps line numbers equal to Excel's row numbers. (OpenSpout 5 options are read-only: set in the constructor.)
        return new XlsxReader(new XlsxReaderOptions(SHOULD_PRESERVE_EMPTY_ROWS: true));
    }

    /** Excel in some regions saves CSV with semicolons: pick the delimiter the header line uses most. */
    private static function csvReader(string $path): CsvReader
    {
        $first = (string) fgets($handle = fopen($path, 'rb'));
        fclose($handle);

        $counts = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
        arsort($counts);

        return new CsvReader(new CsvReaderOptions(
            SHOULD_PRESERVE_EMPTY_ROWS: true,
            FIELD_DELIMITER: (string) array_key_first($counts),
        ));
    }
}
