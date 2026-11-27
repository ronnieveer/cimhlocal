<?php

namespace App\Services;

use App\Support\MonthYear;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
// Symfony's StreamedResponse, not Illuminate\Http\StreamedResponse: it is the
// superclass, and response()->streamDownload() hands back exactly this type.
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Renders the Employee Extra Work report as PDF, Excel or Word.
 *
 * The only backend report generator outside the AI module, but it deliberately
 * reuses what is already installed (dompdf, PhpSpreadsheet) and streams the
 * result straight to the browser rather than writing a file - so a generated
 * report never lands on disk and there is nothing to expire, clean up or protect.
 */
class SalaryExtraWorkReportService
{
    /** @var array<string, string> */
    private const FORMATS = ['pdf', 'xlsx', 'docx'];

    /** @var array<string, array{title: string, width: string, index: int}> */
    private const COLUMN_META = [
        'id' => ['title' => 'ID', 'width' => '8%', 'index' => 0],
        'employee' => ['title' => 'Employee', 'width' => '20%', 'index' => 1],
        'code' => ['title' => 'Employee Code', 'width' => '12%', 'index' => 2],
        'center' => ['title' => 'Center', 'width' => '18%', 'index' => 3],
        'month' => ['title' => 'Month', 'width' => '8%', 'index' => 4],
        'year' => ['title' => 'Year', 'width' => '7%', 'index' => 5],
        'gross' => ['title' => 'Gross Salary', 'width' => '11%', 'index' => 6],
        'days' => ['title' => 'Extra Days', 'width' => '9%', 'index' => 7],
        'amount' => ['title' => 'Extra Amount', 'width' => '11%', 'index' => 8],
    ];

    /**
     * Header lines printed under the report title, in order. Kept as label => value
     * so the PDF, the spreadsheet and the Word document all describe the report identically.
     *
     * @return array<string, string>
     */
    private function metaLines(array $meta): array
    {
        return array_filter([
            'Title' => $meta['headerText'] ?? null,
            'Company' => $meta['companyName'] ?? null,
            'Bank' => $meta['bankName'] ?? null,
            'Branch' => $meta['branchName'] ?? null,
            'Salary Period' => $meta['period'] ?? null,
            'Footer' => $meta['footerText'] ?? null,
        ]);
    }

    public function stream(string $format, Collection $rows, string $title, array $meta = [], array $layout = []): StreamedResponse
    {
        $format = in_array($format, self::FORMATS, true) ? $format : 'pdf';

        $keys = $this->layoutColumns($layout);
        $labels = array_map(fn ($key) => self::COLUMN_META[$key]['title'], $keys);
        $filename = str($title)->slug()->append('.'.$format)->value();

        return match ($format) {
            'xlsx' => $this->xlsx($rows, $title, $filename, $meta, $keys, $labels, $layout),
            'docx' => $this->docx($rows, $title, $filename, $meta, $keys, $labels, $layout),
            default => $this->pdf($rows, $title, $filename, $meta, $keys, $labels, $layout),
        };
    }

    /** @return array<int, string> */
    private function layoutColumns(array $layout): array
    {
        $valid = array_keys(self::COLUMN_META);

        $columns = $layout['columns'] ?? $valid;

        if (! is_array($columns) || $columns === []) {
            return $valid;
        }

        $keys = array_values(array_intersect($valid, $columns));

        return $keys === [] ? $valid : $keys;
    }

    /** @return array<int, string<|message|>float|int> */
    private function selectedCells(array $cells, array $keys): array
    {
        $out = [];

        foreach ($keys as $key) {
            $out[] = $cells[self::COLUMN_META[$key]['index']];
        }

        return $out;
    }

    /** @return array<int, string<|message|>float|int> */
    private function totalsRow(Collection $rows, array $keys, array $labels): array
    {
        $row = [];

        foreach ($keys as $key) {
            $row[] = match ($key) {
                'gross' => (float) $rows->sum('grosssal'),
                'days' => (float) $rows->sum('extraworkdays'),
                'amount' => (float) $rows->sum('extraworkamount'),
                default => '',
            };
        }

        if (count($row) > 0 && $row[0] === '') {
            $row[0] = 'Total';
        }

        return $row;
    }

    private function pdf(Collection $rows, string $title, string $filename, array $meta = [], array $keys = [], array $labels = [], array $layout = []): StreamedResponse
    {
        $keys = $keys === [] ? array_keys(self::COLUMN_META) : $keys;
        $labels = $labels === [] ? array_map(fn ($key) => self::COLUMN_META[$key]['title'], $keys) : $labels;

        $allCells = $rows->map(fn ($row) => $this->cells($row))->all();
        $selectedRows = array_map(fn ($row) => $this->selectedCells($row, $keys), $allCells);

        $html = view('reports.extra-work', [
            'title' => $title,
            'metaLines' => $this->metaLines($meta),
            'headers' => $labels,
            'rows' => $selectedRows,
            'totals' => ($layout['showTotals'] ?? true) ? $this->totalsRow($rows, $keys, $labels) : null,
            'rowCount' => $rows->count(),
            'headerHtml' => $layout['headerText'] ?? null,
            'footerHtml' => $layout['footerText'] ?? null,
        ])->render();

        $pdf = Pdf::loadHTML($html)->setPaper('a4', 'landscape');

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, $filename, ['Content-Type' => 'application/pdf']);
    }

    private function xlsx(Collection $rows, string $title, string $filename, array $meta = [], array $keys = [], array $labels = [], array $layout = []): StreamedResponse
    {
        $keys = $keys === [] ? array_keys(self::COLUMN_META) : $keys;
        $labels = $labels === [] ? array_map(fn ($key) => self::COLUMN_META[$key]['title'], $keys) : $labels;

        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $last = Coordinate::stringFromColumnIndex(count($labels));

        // Header block grows with the meta lines, so the column row is derived
        // rather than hard-coded to 3.
        $line = 2;
        foreach ($this->metaLines($meta) as $label => $value) {
            $sheet->setCellValue('A'.$line, $label.': '.$value);
            $line++;
        }

        $sheet->setCellValue('A'.$line, 'Generated: '.now()->format('d M Y, H:i'));

        $headerRow = $line + 1;
        $sheet->setCellValue('A'.$headerRow, '');
        foreach ($labels as $index => $label) {
            $sheet->setCellValue(Coordinate::stringFromColumnIndex($index + 1).$headerRow, $label);
        }

        $sheet->getStyle("A{$headerRow}:{$last}{$headerRow}")->getFont()->setBold(true);

        $row = $headerRow + 1;

        foreach ($rows as $record) {
            foreach ($this->selectedCells($this->cells($record), $keys) as $index => $value) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($index + 1).$row, $value);
            }

            $row++;
        }

        if (($layout['showTotals'] ?? true) && $rows->count() > 0) {
            $sheet->setCellValue('A'.$row, '');
            foreach ($this->totalsRow($rows, $keys, $labels) as $index => $value) {
                $sheet->setCellValue(Coordinate::stringFromColumnIndex($index + 1).$row, $value);
            }
            $sheet->getStyle('A'.$row.':'.$last.$row)->getFont()->setBold(true);
            $row++;
        }

        foreach ($labels as $index => $label) {
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index + 1))->setAutoSize(true);
        }

        return response()->streamDownload(function () use ($spreadsheet) {
            (new Xlsx($spreadsheet))->save('php://output');

            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function docx(Collection $rows, string $title, string $filename, array $meta = [], array $keys = [], array $labels = [], array $layout = []): StreamedResponse
    {
        $keys = $keys === [] ? array_keys(self::COLUMN_META) : $keys;
        $labels = $labels === [] ? array_map(fn ($key) => self::COLUMN_META[$key]['title'], $keys) : $labels;

        $phpWord = new PhpWord;
        $phpWord->getCompatibility()->setOoxmlVersion(15);

        $section = $phpWord->addSection();
        $section->addText($title, ['bold' => true, 'size' => 13]);
        $section->addText($rows->count().' record'.($rows->count() === 1 ? '' : 's').'  |  Generated '.now()->format('d M Y, H:i'), ['size' => 9, 'color' => '666666']);

        foreach ($this->metaLines($meta) as $label => $value) {
            $section->addText($label.': '.$value, ['size' => 9, 'color' => '444444']);
        }

        $table = $section->addTable([
            'borderSize' => 6,
            'borderColor' => 'b9b8d8',
            'cellMargin' => 60,
        ]);

        $table->addRow();
        foreach ($labels as $label) {
            $cell = $table->addCell(1200);
            $cell->addText($label, ['bold' => true, 'size' => 9]);
        }

        foreach ($rows as $record) {
            $table->addRow();
            foreach ($this->selectedCells($this->cells($record), $keys) as $value) {
                $cell = $table->addCell(1200);
                $cell->addText((string) $value, ['size' => 9]);
            }
        }

        if (($layout['showTotals'] ?? true) && $rows->count() > 0) {
            $table->addRow();
            foreach ($this->totalsRow($rows, $keys, $labels) as $value) {
                $cell = $table->addCell(1200);
                $cell->addText((string) $value, ['bold' => true, 'size' => 9]);
            }
        }

        $writer = IOFactory::createWriter($phpWord, 'Word2007');

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ]);
    }

    /**
     * One report row. Values are cast to strings/numbers here so the Blade view,
     * the spreadsheet and the Word document all render the same figure for the same record.
     *
     * @return array<int, string|float|int>
     */
    private function cells($record): array
    {
        $employee = $record->employee;

        return [
            (int) $record->empextraworkid,
            trim(($employee->empFirstName ?? '').' '.($employee->empLastName ?? '')),
            (string) ($employee->empCode ?? ''),
            (string) ($record->center->centerName ?? ''),
            MonthYear::monthName((int) $record->month),
            (int) $record->year,
            (float) $record->grosssal,
            (float) $record->extraworkdays,
            (float) $record->extraworkamount,
        ];
    }

    /** @return array{gross: float, days: float, amount: float} */
    private function totals(Collection $rows): array
    {
        return [
            'gross' => (float) $rows->sum('grosssal'),
            'days' => (float) $rows->sum('extraworkdays'),
            'amount' => (float) $rows->sum('extraworkamount'),
        ];
    }
}
