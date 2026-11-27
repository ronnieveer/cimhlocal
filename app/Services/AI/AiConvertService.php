<?php

namespace App\Services\AI;

use App\Models\AiAttachment;
use App\Models\AiDownload;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;

/**
 * Converts an uploaded document into a spreadsheet or Word file (XLSX/CSV/DOCX).
 *
 * Conversion is text-based: the source document is read with AiFileReader and
 * its lines are restructured into rows. It works well for digital PDFs, CSV and
 * spreadsheet uploads; it cannot recover visual layout from scanned documents.
 * The output is registered as an AiDownload so only a short-lived, permission
 * and ownership checked download link is ever handed to the frontend.
 */
class AiConvertService
{
    public const FORMATS = ['xlsx', 'csv', 'docx'];

    public function __construct(private readonly AiFileReader $reader) {}

    /**
     * @param  string|null  $extractedText  optionally reuse an already extracted read
     */
    public function convert(User $user, AiAttachment $attachment, string $format, ?string $extractedText = null): AiDownload
    {
        abort_unless((int) $attachment->user_id === (int) $user->id, 403, 'Not your file.');

        $format = strtolower($format);

        abort_unless(in_array($format, self::FORMATS, true), 422, 'Unsupported target format.');

        $source = $extractedText ?? ($this->reader->extract($attachment)['content'] ?? null);

        abort_unless($source !== null && trim($source) !== '', 422, 'This file cannot be converted.');

        $base = Str::ascii((string) preg_replace('/[^A-Za-z0-9._-]+/', '-', pathinfo($attachment->original_name, PATHINFO_FILENAME)));
        $base = $base !== '' ? $base : 'converted';

        $disk = (string) config('ai.storage_disk', 'local');
        $dir = sprintf('ai-conversions/%s', $user->id);
        Storage::disk($disk)->makeDirectory($dir);

        $filename = sprintf('%s-%s.%s', Str::limit($base, 120), Str::lower(Str::random(6)), $format);
        $path = sprintf('%s/%s', $dir, $filename);

        $rows = $this->tableize($source);

        match ($format) {
            'xlsx' => $this->writeXlsx($rows, $disk, $path),
            'docx' => $this->writeDocx($rows, $disk, $path),
            default => $this->writeCsv($rows, $disk, $path),
        };

        return AiDownload::create([
            'token' => (string) Str::uuid(),
            'user_id' => $user->id,
            'permission_required' => 'ai-assistant',
            'filename' => $filename,
            'disk' => $disk,
            'path' => $path,
            'content_type' => $this->contentType($format),
            'expires_at' => now()->addMinutes((int) config('ai.exports.link_ttl_minutes', 120)),
        ]);
    }

    public function contentType(string $format): string
    {
        return match ($format) {
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            default => 'text/csv; charset=UTF-8',
        };
    }

    /**
     * Split extracted text into table rows. One text line becomes one row; cells
     * are separated by tabs, the " | " pipe, semicolons or commas when present.
     *
     * @return array<int, array<int, string>>
     */
    private function tableize(string $content): array
    {
        $max = (int) config('ai.attachments.max_convert_rows', 5000);
        $rows = [];

        foreach (preg_split("/\r\n|\n|\r/", $content) ?: [] as $line) {
            if (count($rows) >= $max) {
                break;
            }

            $line = trim($line);

            if ($line === '') {
                continue;
            }

            $cells = $this->splitCells($line);

            if ($cells === []) {
                $rows[] = [$line];

                continue;
            }

            $rows[] = $cells;
        }

        return $rows;
    }

    /** @return array<int, string> */
    private function splitCells(string $line): array
    {
        foreach (["\t", ' | ', '; ', ';', ','] as $delimiter) {
            $parts = array_map('trim', explode($delimiter, $line));
            $parts = array_values(array_filter($parts, fn (string $p) => $p !== ''));

            if (count($parts) > 1) {
                return $parts;
            }
        }

        return [trim($line)];
    }

    /** @param  array<int, array<int, string>>  $rows */
    private function writeCsv(array $rows, string $disk, string $path): void
    {
        $handle = fopen('php://temp', 'r+');

        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }

        rewind($handle);
        Storage::disk($disk)->put($path, stream_get_contents($handle));
        fclose($handle);
    }

    /** @param  array<int, array<int, string>>  $rows */
    private function writeXlsx(array $rows, string $disk, string $path): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $widths = [];

        foreach ($rows as $r => $row) {
            foreach ($row as $c => $value) {
                $sheet->setCellValue([$c + 1, $r + 1], $value);
                $widths[$c] = max($widths[$c] ?? 0, strlen($value));
            }
        }

        foreach ($widths as $c => $width) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($c + 1))->setWidth($width + 2);
        }

        $writer = new Xlsx($spreadsheet);
        $temp = tempnam(sys_get_temp_dir(), 'xlsx');

        $writer->save($temp);
        Storage::disk($disk)->put($path, file_get_contents($temp));
        @unlink($temp);
        $spreadsheet->disconnectWorksheets();
    }

    /** @param  array<int, array<int, string>>  $rows */
    private function writeDocx(array $rows, string $disk, string $path): void
    {
        $phpWord = new PhpWord;
        $phpWord->getCompatibility()->setOoxmlVersion(15);
        $section = $phpWord->addSection();

        $table = $section->addTable(['borderSize' => 1, 'borderColor' => 'auto']);
        $table->addRow();

        foreach (array_shift($rows) ?? [] as $cell) {
            $table->addCell()->addText($cell);
        }

        foreach ($rows as $row) {
            $table->addRow();

            foreach ($row as $cell) {
                $table->addCell()->addText($cell);
            }
        }

        $writer = IOFactory::createWriter($phpWord, 'Word2007');
        $temp = tempnam(sys_get_temp_dir(), 'docx');

        $writer->save($temp);
        Storage::disk($disk)->put($path, file_get_contents($temp));
        @unlink($temp);
    }
}
