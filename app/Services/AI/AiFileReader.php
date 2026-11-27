<?php

namespace App\Services\AI;

use App\Models\AiAttachment;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReader;
use PhpOffice\PhpWord\Element\AbstractContainer;
use PhpOffice\PhpWord\Element\Table;
use Smalot\PdfParser\Parser;

/**
 * Extracts readable text from uploaded attachments and stored knowledge
 * documents so the assistant can answer questions about them or chunk them
 * for embedding.
 *
 * txt/csv are read as text, xlsx/xls with PhpSpreadsheet, docx with PhpWord and
 * (digital) PDFs with pdfparser. Scanned/image-only PDFs and image uploads have
 * no extractable text: OCR is intentionally NOT used so document content never
 * leaves the server and no external binary is required.
 */
class AiFileReader
{
    private const MAX_CHARS_ROW_TRUNCATION = 50000;

    /**
     * Extract readable text from a chat attachment.
     *
     * @return array{content: string|null, note: string|null}
     */
    public function extract(AiAttachment $attachment): array
    {
        $disk = Storage::disk($attachment->disk);

        if (! $disk->exists($attachment->path)) {
            return ['content' => null, 'note' => 'the file is no longer available'];
        }

        return $this->extractFileContent(
            $disk,
            $attachment->path,
            (string) $attachment->original_name,
        );
    }

    /**
     * Extract readable text from an already-stored file (used by the RAG
     * indexing pipeline for knowledge documents).
     *
     * @return array{content: string|null, note: string|null}
     */
    public function extractFileContent(Filesystem $disk, string $path, string $originalName): array
    {
        $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));

        try {
            $content = match ($extension) {
                'txt' => $this->fromText((string) $disk->get($path)),
                'csv' => $this->fromCsv($disk->path($path)),
                'xlsx', 'xls' => $this->fromSpreadsheet($disk->path($path)),
                'docx' => $this->fromWord($disk->path($path)),
                'pdf' => $this->fromPdf($disk->path($path)),
                default => null,
            };
        } catch (\Throwable) {
            return ['content' => null, 'note' => 'the file could not be read'];
        }

        if ($content === null || trim($content) === '') {
            $note = $extension === 'pdf'
                ? 'a scanned or image-only PDF (no OCR available - only digital PDFs can be read)'
                : 'a file type the assistant cannot read';

            return ['content' => null, 'note' => $note];
        }

        $max = (int) config('ai.attachments.read_max_chars', 20000);

        return ['content' => mb_substr($content, 0, $max), 'note' => null];
    }

    private function fromText(string $content): string
    {
        return trim($this->normalize((string) str_replace("\r\n", "\n", $content)));
    }

    private function fromCsv(string $path): string
    {
        $handle = fopen($path, 'r');

        if ($handle === false) {
            return '';
        }

        $lines = [];
        $max = (int) config('ai.attachments.read_max_rows', 1000);

        while (($row = fgetcsv($handle)) !== false && count($lines) < $max) {
            $lines[] = implode(' | ', array_map('strval', $row));
        }

        fclose($handle);

        return $this->normalize(implode("\n", $lines));
    }

    private function fromSpreadsheet(string $path): string
    {
        $reader = IOFactory::createReaderForFile($path);

        if ($reader instanceof IReader) {
            $reader->setReadDataOnly(true);
        }

        $spreadsheet = $reader->load($path);
        $lines = [];
        $max = (int) config('ai.attachments.read_max_rows', 1000);

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $lines[] = '= '.$sheet->getTitle().' =';

            foreach ($sheet->getRowIterator() as $row) {
                if (count($lines) >= $max) {
                    break 2;
                }

                $cells = [];

                foreach ($row->getCellIterator() as $cell) {
                    $cells[] = (string) $cell->getValue();
                }

                $lines[] = implode(' | ', $cells);
            }
        }

        $spreadsheet->disconnectWorksheets();

        return $this->normalize(implode("\n", $lines));
    }

    private function fromWord(string $path): string
    {
        $phpWord = \PhpOffice\PhpWord\IOFactory::load($path);
        $lines = [];

        foreach ($phpWord->getSections() as $section) {
            $this->collectElements($section->getElements(), $lines);
        }

        return $this->normalize(implode("\n", $lines));
    }

    /** @param  array<int, mixed>  $elements  @param  array<int, string>  $lines */
    private function collectElements(array $elements, array &$lines): void
    {
        foreach ($elements as $element) {
            if ($element instanceof Table) {
                foreach ($element->getRows() as $row) {
                    $cells = [];

                    foreach ($row->getCells() as $cell) {
                        $this->collectElements($cell->getElements(), $in = []);
                        $cells[] = implode(' ', $in);
                    }

                    $lines[] = implode(' | ', $cells);
                }

                continue;
            }

            if ($element instanceof AbstractContainer) {
                $this->collectElements($element->getElements(), $lines);

                continue;
            }

            if (method_exists($element, 'getText')) {
                $text = (string) $element->getText();

                if ($text !== '') {
                    $lines[] = $text;
                }
            }
        }
    }

    private function fromPdf(string $path): string
    {
        $pdf = (new Parser)->parseFile($path);
        $text = (string) $pdf->getText();
        $text = (string) preg_replace('/[ \t\f]+/u', ' ', $text);

        return $this->normalize($text);
    }

    private function normalize(string $text): string
    {
        $text = (string) preg_replace('/[^\S\n]+/u', ' ', $text);

        return trim((string) preg_replace("/\n{3,}/", "\n\n", $text));
    }
}
