<?php

namespace App\Services\AI;

use App\Models\AiDownload;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Server-side generator for the formats the assistant may hand out (CSV,
 * XLSX, PDF). Every generated file is registered as an AiDownload row so the
 * frontend only ever receives a short-lived, permission-checked download URL.
 */
class AiExportService
{
    public const FORMATS = ['csv', 'xlsx', 'pdf'];

    /**
     * @param  array<int, array<string, mixed>>  $rows  flat associative rows
     * @param  array<int, string>  $columns  ordered display columns
     * @param  array<string, string>  $headers  column => friendly label
     */
    public function generate(
        User $user,
        string $format,
        array $rows,
        array $columns,
        array $headers,
        string $title,
    ): AiDownload {
        $format = in_array($format, self::FORMATS, true) ? $format : 'csv';
        $disk = (string) config('ai.storage_disk', 'local');
        $dir = sprintf('ai-exports/%s', $user->id);
        $filename = sprintf('%s-%s.%s', Str::slug($title), Str::lower(Str::random(6)), $format);
        $path = sprintf('%s/%s', $dir, $filename);

        Storage::disk($disk)->makeDirectory($dir);

        match ($format) {
            'xlsx' => $this->writeXlsx($rows, $columns, $headers, $disk, $path),
            'pdf' => $this->writePdf($rows, $columns, $headers, $title, $disk, $path),
            default => $this->writeCsv($rows, $columns, $headers, $disk, $path),
        };

        return $this->registerDownload($user, 'ai-export', $filename, $disk, $path, $this->contentType($format), $format);
    }

    /** @param  array<int, array<string, mixed>>  $rows */
    private function writeCsv(array $rows, array $columns, array $headers, string $disk, string $path): void
    {
        $handle = fopen('php://temp', 'r+');

        fputcsv($handle, array_map(fn ($c) => $headers[$c] ?? ucfirst($c), $columns));

        foreach ($rows as $row) {
            fputcsv($handle, array_map(fn ($c) => $this->flatten($row[$c] ?? ''), $columns));
        }

        rewind($handle);
        Storage::disk($disk)->put($path, stream_get_contents($handle));
        fclose($handle);
    }

    /** @param  array<int, array<string, mixed>>  $rows */
    private function writeXlsx(array $rows, array $columns, array $headers, string $disk, string $path): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $colLetters = [];
        foreach ($columns as $i => $column) {
            $letter = Coordinate::stringFromColumnIndex($i + 1);

            $colLetters[$i] = $letter;
            $sheet->setCellValue($letter.'1', $headers[$column] ?? ucfirst($column));
            $sheet->getColumnDimension($letter)->setAutoSize(true);
        }

        $first = $colLetters[0] ?? 'A';
        $last = $colLetters[array_key_last($colLetters)] ?? $first;
        $sheet->getStyle($first.'1:'.$last.'1')->getFont()->setBold(true);

        $r = 2;
        foreach ($rows as $row) {
            foreach ($columns as $i => $column) {
                $sheet->setCellValue($colLetters[$i].$r, $this->flatten($row[$column] ?? ''));
            }
            $r++;
        }

        $writer = new Xlsx($spreadsheet);
        $temp = tempnam(sys_get_temp_dir(), 'xlsx');

        $writer->save($temp);
        Storage::disk($disk)->put($path, file_get_contents($temp));
        @unlink($temp);
        $spreadsheet->disconnectWorksheets();
    }

    /** @param  array<int, array<string, mixed>>  $rows */
    private function writePdf(array $rows, array $columns, array $headers, string $title, string $disk, string $path): void
    {
        $htmlRows = collect($rows)->map(function (array $row) use ($columns): string {
            $cells = array_map(fn ($c) => '<td>'.e($this->flatten($row[$c] ?? ''), false).'</td>', $columns);

            return '<tr>'.implode('', $cells).'</tr>';
        })->implode('');

        $headerCells = '<thead><tr>'.collect($columns)->map(fn ($c) => '<th>'.e($headers[$c] ?? ucfirst($c), false).'</th>')->implode('').'</tr></thead>';

        $html = view('ai.export-table', [
            'title' => $title,
            'headerCells' => $headerCells,
            'bodyRows' => $htmlRows,
        ])->render();

        Storage::disk($disk)->put($path, Pdf::loadHTML($html)->output());
    }

    private function flatten(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'Yes' : 'No';
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i');
        }

        return (string) $value;
    }

    private function registerDownload(
        User $user,
        string $permission,
        string $filename,
        string $disk,
        string $path,
        string $contentType,
        string $kind,
    ): AiDownload {
        return AiDownload::create([
            'token' => (string) Str::uuid(),
            'user_id' => $user->id,
            'permission_required' => $permission,
            'filename' => $filename,
            'disk' => $disk,
            'path' => $path,
            'content_type' => $contentType,
            'expires_at' => now()->addMinutes((int) config('ai.exports.link_ttl_minutes', 120)),
        ]);
    }

    public function contentType(string $format): string
    {
        return match ($format) {
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'pdf' => 'application/pdf',
            default => 'text/csv; charset=UTF-8',
        };
    }
}
