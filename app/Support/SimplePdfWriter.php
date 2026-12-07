<?php

namespace App\Support;

/**
 * Penulis PDF 1.4 ringkas berbasis teks murni (Helvetica) untuk bukti booking & laporan tabel.
 */
class SimplePdfWriter
{
    private array $pages = [];

    private array $currentOps = [];

    private float $cursorY = 790.0;

    private float $pageWidth = 595.28; // A4 Portrait

    private float $pageHeight = 841.89;

    public function __construct(bool $landscape = false)
    {
        if ($landscape) {
            $this->pageWidth = 841.89;
            $this->pageHeight = 595.28;
        }
        $this->addPage();
    }

    public function addPage(): void
    {
        if (! empty($this->currentOps)) {
            $this->pages[] = implode("\n", $this->currentOps);
        }
        $this->currentOps = [];
        $this->cursorY = $this->pageHeight - 48.0;
    }

    public function addHeading(string $title, ?string $subtitle = null): void
    {
        $this->ensureSpace(46);
        $this->drawText(40, $this->cursorY, $title, 15, true);
        $this->cursorY -= 18;
        if ($subtitle) {
            $this->drawText(40, $this->cursorY, $subtitle, 9, false);
            $this->cursorY -= 14;
        }
        $this->drawLine(40, $this->cursorY, $this->pageWidth - 40, $this->cursorY);
        $this->cursorY -= 16;
    }

    public function addKeyValue(string $label, string $value): void
    {
        $this->ensureSpace(18);
        $this->drawText(40, $this->cursorY, $label, 10, true);
        $this->drawText(190, $this->cursorY, ': '.$value, 10, false);
        $this->cursorY -= 16;
    }

    public function addLine(string $text, int $size = 10, bool $bold = false): void
    {
        $this->ensureSpace(16);
        $this->drawText(40, $this->cursorY, $text, $size, $bold);
        $this->cursorY -= ($size + 6);
    }

    public function addTable(array $headers, array $rows, array $widths): void
    {
        $this->ensureSpace(32);
        $x = 40.0;
        foreach ($headers as $i => $header) {
            $this->drawText($x, $this->cursorY, self::truncate($header, (int) ($widths[$i] / 5)), 8, true);
            $x += $widths[$i];
        }
        $this->cursorY -= 6;
        $this->drawLine(40, $this->cursorY, $this->pageWidth - 40, $this->cursorY);
        $this->cursorY -= 13;

        foreach ($rows as $row) {
            if ($this->cursorY < 50) {
                $this->addPage();
                $x = 40.0;
                foreach ($headers as $i => $header) {
                    $this->drawText($x, $this->cursorY, self::truncate($header, (int) ($widths[$i] / 5)), 8, true);
                    $x += $widths[$i];
                }
                $this->cursorY -= 6;
                $this->drawLine(40, $this->cursorY, $this->pageWidth - 40, $this->cursorY);
                $this->cursorY -= 13;
            }
            $x = 40.0;
            foreach (array_values($row) as $i => $cell) {
                $maxChars = max(6, (int) (($widths[$i] ?? 80) / 4.8));
                $this->drawText($x, $this->cursorY, self::truncate((string) $cell, $maxChars), 8, false);
                $x += ($widths[$i] ?? 80);
            }
            $this->cursorY -= 14;
        }
    }

    public function output(): string
    {
        $pages = $this->pages;
        if (! empty($this->currentOps)) {
            $pages[] = implode("\n", $this->currentOps);
        }

        $objects = [];
        // 1: Catalog, 2: Pages, 3: Font Regular, 4: Font Bold
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pageIds = [];
        $nextId = 5;
        foreach ($pages as $stream) {
            $contentId = $nextId++;
            $pageId = $nextId++;
            $pageIds[] = $pageId;

            $objects[$contentId] = "<< /Length ".strlen($stream)." >>\nstream\n{$stream}\nendstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R >>',
                $this->pageWidth,
                $this->pageHeight,
                $contentId
            );
        }

        $kids = implode(' ', array_map(fn ($id) => "{$id} 0 R", $pageIds));
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[2] = '<< /Type /Pages /Kids ['.$kids.'] /Count '.count($pageIds).' >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $total = count($objects) + 1;
        $pdf .= "xref\n0 {$total}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i < $total; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$total} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function ensureSpace(float $needed): void
    {
        if ($this->cursorY - $needed < 44) {
            $this->addPage();
        }
    }

    private function drawText(float $x, float $y, string $text, int $size, bool $bold): void
    {
        $font = $bold ? 'F2' : 'F1';
        $encoded = self::escapeText($text);
        $this->currentOps[] = sprintf('BT /%s %d Tf %.2F %.2F Td (%s) Tj ET', $font, $size, $x, $y, $encoded);
    }

    private function drawLine(float $x1, float $y1, float $x2, float $y2): void
    {
        $this->currentOps[] = sprintf('0.7 w %.2F %.2F m %.2F %.2F l S', $x1, $y1, $x2, $y2);
    }

    private static function escapeText(string $text): string
    {
        $ascii = iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        $clean = $ascii !== false ? $ascii : preg_replace('/[^\x20-\x7E]/', '?', $text);

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], (string) $clean);
    }

    private static function truncate(string $text, int $limit): string
    {
        $clean = preg_replace('/\s+/', ' ', trim($text)) ?? '';
        if (mb_strlen($clean) <= $limit) {
            return $clean;
        }

        return mb_substr($clean, 0, max(1, $limit - 1)).'.';
    }
}
