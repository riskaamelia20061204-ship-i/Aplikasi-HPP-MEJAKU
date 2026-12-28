<?php
/**
 * Generator PDF 1.4 Murni PHP (Tanpa Library Eksternal / 100% Offline)
 * Mendukung ukuran A4 Portrait / Landscape, warna RGB, tabel rapi, header, dan footer halaman.
 */

class SimplePdf
{
    private $pageWidth;
    private $pageHeight;
    private $pages = [];
    private $currentPage = -1;
    private $cursorY = 0;
    private $marginLeft = 36;
    private $marginRight = 36;
    private $marginTop = 36;
    private $marginBottom = 42;
    private $title = 'Dokumen PDF';

    public function __construct(string $orientation = 'L', string $title = 'Laporan HPP MEJAKU')
    {
        if (strtoupper($orientation) === 'L') {
            $this->pageWidth  = 841.89; // A4 Landscape
            $this->pageHeight = 595.28;
        } else {
            $this->pageWidth  = 595.28; // A4 Portrait
            $this->pageHeight = 841.89;
        }
        $this->title = $title;
        $this->addPage();
    }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->currentPage = count($this->pages) - 1;
        $this->cursorY = $this->marginTop;
    }

    public function getContentWidth(): float
    {
        return $this->pageWidth - $this->marginLeft - $this->marginRight;
    }

    public function getY(): float
    {
        return $this->cursorY;
    }

    public function setY(float $y): void
    {
        $this->cursorY = $y;
    }

    public function moveY(float $delta): void
    {
        $this->cursorY += $delta;
    }

    public function ensureSpace(float $height, ?callable $onNewPage = null): void
    {
        if ($this->cursorY + $height > $this->pageHeight - $this->marginBottom) {
            $this->addPage();
            if ($onNewPage !== null) {
                $onNewPage($this);
            }
        }
    }

    private function write(string $cmd): void
    {
        $this->pages[$this->currentPage] .= $cmd . "\n";
    }

    private function py(float $topY): float
    {
        return $this->pageHeight - $topY;
    }

    private function esc(string $text): string
    {
        // Konversi UTF-8 ke Windows-1252 / ASCII agar karakter PDF standar Helvetica rapi
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', '', $text);
        }
        $converted = str_replace('\\', '\\\\', $converted);
        $converted = str_replace('(', '\\(', $converted);
        $converted = str_replace(')', '\\)', $converted);
        return $converted;
    }

    /**
     * Estimasi lebar string Helvetica dalam point
     */
    public function textWidth(string $text, float $fontSize = 9, bool $bold = false): float
    {
        $factor = $bold ? 0.56 : 0.51;
        return strlen($text) * $fontSize * $factor;
    }

    public function truncateText(string $text, float $maxWidth, float $fontSize = 9, bool $bold = false): string
    {
        if ($this->textWidth($text, $fontSize, $bold) <= $maxWidth) {
            return $text;
        }
        $ellipsis = '...';
        $len = mb_strlen($text, 'UTF-8');
        while ($len > 1) {
            $len--;
            $candidate = mb_substr($text, 0, $len, 'UTF-8') . $ellipsis;
            if ($this->textWidth($candidate, $fontSize, $bold) <= $maxWidth) {
                return $candidate;
            }
        }
        return $ellipsis;
    }

    public function rect(float $x, float $topY, float $w, float $h, ?array $fillRgb = null, ?array $strokeRgb = null, float $lineWidth = 0.6): void
    {
        $this->write('q');
        $y = $this->py($topY + $h);
        if ($fillRgb !== null) {
            $this->write(sprintf('%.3f %.3f %.3f rg', $fillRgb[0] / 255, $fillRgb[1] / 255, $fillRgb[2] / 255));
        }
        if ($strokeRgb !== null) {
            $this->write(sprintf('%.2f w', $lineWidth));
            $this->write(sprintf('%.3f %.3f %.3f RG', $strokeRgb[0] / 255, $strokeRgb[1] / 255, $strokeRgb[2] / 255));
        }
        $op = ($fillRgb !== null && $strokeRgb !== null) ? 'B' : ($fillRgb !== null ? 'f' : 'S');
        $this->write(sprintf('%.2f %.2f %.2f %.2f re %s', $x, $y, $w, $h, $op));
        $this->write('Q');
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $rgb = [198, 156, 109], float $lineWidth = 0.8): void
    {
        $this->write('q');
        $this->write(sprintf('%.2f w', $lineWidth));
        $this->write(sprintf('%.3f %.3f %.3f RG', $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255));
        $this->write(sprintf('%.2f %.2f m %.2f %.2f l S', $x1, $this->py($y1), $x2, $this->py($y2)));
        $this->write('Q');
    }

    public function text(float $x, float $topY, string $text, float $fontSize = 10, string $style = 'normal', array $rgb = [62, 39, 35], string $align = 'L', float $boxWidth = 0): void
    {
        $fontRef = ($style === 'bold') ? '/F2' : (($style === 'italic') ? '/F3' : '/F1');
        $isBold = ($style === 'bold');
        $drawX = $x;
        if ($boxWidth > 0 && $align !== 'L') {
            $tw = $this->textWidth($text, $fontSize, $isBold);
            if ($align === 'R') {
                $drawX = $x + max(0, $boxWidth - $tw);
            } elseif ($align === 'C') {
                $drawX = $x + max(0, ($boxWidth - $tw) / 2);
            }
        }
        $baselineY = $this->py($topY + $fontSize * 0.82);

        $this->write('q');
        $this->write('BT');
        $this->write(sprintf('%s %.2f Tf', $fontRef, $fontSize));
        $this->write(sprintf('%.3f %.3f %.3f rg', $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255));
        $this->write(sprintf('1 0 0 1 %.2f %.2f Tm', $drawX, $baselineY));
        $this->write('(' . $this->esc($text) . ') Tj');
        $this->write('ET');
        $this->write('Q');
    }

    public function drawHeaderBanner(string $title, string $subtitle, string $metaRight): void
    {
        $w = $this->getContentWidth();
        $x = $this->marginLeft;
        $y = $this->cursorY;

        $this->rect($x, $y, $w, 60, [62, 39, 35]);
        $this->rect($x, $y + 56, $w, 4, [198, 156, 109]);

        $this->text($x + 16, $y + 12, 'HPP MEJAKU', 10, 'bold', [232, 207, 173]);
        $this->text($x + 16, $y + 26, $title, 18, 'bold', [255, 253, 249]);
        $this->text($x + 16, $y + 44, $subtitle, 9, 'normal', [243, 232, 216]);

        $this->text($x + 16, $y + 22, $metaRight, 9, 'normal', [243, 232, 216], 'R', $w - 32);
        $this->text($x + 16, $y + 37, 'Dicetak: ' . date('d/m/Y H:i'), 8.5, 'normal', [215, 184, 153], 'R', $w - 32);

        $this->cursorY = $y + 74;
    }

    public function drawSummaryCards(array $cards): void
    {
        $count = count($cards);
        if ($count === 0) {
            return;
        }
        $gap = 10;
        $totalW = $this->getContentWidth();
        $cardW = ($totalW - $gap * ($count - 1)) / $count;
        $h = 52;
        $y = $this->cursorY;

        foreach ($cards as $idx => $card) {
            $cx = $this->marginLeft + $idx * ($cardW + $gap);
            $bg     = isset($card['bg']) ? $card['bg'] : [250, 245, 238];
            $border = isset($card['border']) ? $card['border'] : [215, 184, 153];
            $valRgb = isset($card['color']) ? $card['color'] : [62, 39, 35];

            $this->rect($cx, $y, $cardW, $h, $bg, $border, 0.7);
            $this->rect($cx, $y, $cardW, 3.5, $valRgb);
            $this->text($cx + 10, $y + 11, $card['label'], 7.8, 'bold', [110, 79, 58]);
            $valText = $this->truncateText($card['value'], $cardW - 20, 12, true);
            $this->text($cx + 10, $y + 24, $valText, 12, 'bold', $valRgb);
            if (!empty($card['sub'])) {
                $subText = $this->truncateText($card['sub'], $cardW - 20, 7.5, false);
                $this->text($cx + 10, $y + 40, $subText, 7.5, 'normal', [120, 96, 80]);
            }
        }
        $this->cursorY = $y + $h + 14;
    }

    public function drawTableHeader(array $columns, float $rowHeight = 24): void
    {
        $x = $this->marginLeft;
        $y = $this->cursorY;
        $totalW = $this->getContentWidth();

        $this->rect($x, $y, $totalW, $rowHeight, [93, 58, 26]);
        foreach ($columns as $col) {
            $cw = $col['width'];
            $align = isset($col['align']) ? $col['align'] : 'L';
            $txt = $this->truncateText($col['label'], $cw - 8, 7.8, true);
            $this->text($x + 4, $y + ($rowHeight - 8) / 2, $txt, 7.8, 'bold', [255, 253, 249], $align, $cw - 8);
            $x += $cw;
        }
        $this->cursorY = $y + $rowHeight;
    }

    public function drawTableRow(array $columns, array $cells, bool $alt = false, float $rowHeight = 21, ?callable $onNewPage = null): void
    {
        $this->ensureSpace($rowHeight, $onNewPage);
        $x = $this->marginLeft;
        $y = $this->cursorY;
        $totalW = $this->getContentWidth();

        $bg = $alt ? [250, 245, 238] : [255, 253, 249];
        $this->rect($x, $y, $totalW, $rowHeight, $bg, [226, 209, 188], 0.45);

        foreach ($columns as $i => $col) {
            $cw = $col['width'];
            $align = isset($col['align']) ? $col['align'] : 'L';
            $cell = isset($cells[$i]) ? $cells[$i] : '';
            if (is_array($cell)) {
                $rawText = (string) $cell['text'];
                $color   = isset($cell['color']) ? $cell['color'] : [62, 39, 35];
                $style   = !empty($cell['bold']) ? 'bold' : 'normal';
            } else {
                $rawText = (string) $cell;
                $color   = [62, 39, 35];
                $style   = 'normal';
            }
            $txt = $this->truncateText($rawText, $cw - 8, 7.8, $style === 'bold');
            $this->text($x + 4, $y + ($rowHeight - 8) / 2, $txt, 7.8, $style, $color, $align, $cw - 8);
            $x += $cw;
        }
        $this->cursorY = $y + $rowHeight;
    }

    public function drawTableFooter(array $columns, array $cells, float $rowHeight = 23): void
    {
        $x = $this->marginLeft;
        $y = $this->cursorY;
        $totalW = $this->getContentWidth();

        $this->rect($x, $y, $totalW, $rowHeight, [243, 232, 216], [161, 106, 63], 0.7);
        foreach ($columns as $i => $col) {
            $cw = $col['width'];
            $align = isset($col['align']) ? $col['align'] : 'L';
            $cell = isset($cells[$i]) ? $cells[$i] : '';
            if (is_array($cell)) {
                $rawText = (string) $cell['text'];
                $color   = isset($cell['color']) ? $cell['color'] : [62, 39, 35];
            } else {
                $rawText = (string) $cell;
                $color   = [62, 39, 35];
            }
            $txt = $this->truncateText($rawText, $cw - 8, 8.0, true);
            $this->text($x + 4, $y + ($rowHeight - 8) / 2, $txt, 8.0, 'bold', $color, $align, $cw - 8);
            $x += $cw;
        }
        $this->cursorY = $y + $rowHeight;
    }

    public function render(): string
    {
        $totalPages = count($this->pages);

        // Tambahkan footer di setiap halaman
        for ($i = 0; $i < $totalPages; $i++) {
            $this->currentPage = $i;
            $fy = $this->pageHeight - 28;
            $this->line($this->marginLeft, $fy - 6, $this->pageWidth - $this->marginRight, $fy - 6, [215, 184, 153], 0.6);
            $this->text($this->marginLeft, $fy, 'HPP MEJAKU — Laporan Harga Pokok Produksi & Keuntungan Usaha Mebel', 7.5, 'normal', [120, 96, 80]);
            $this->text($this->marginLeft, $fy, 'Halaman ' . ($i + 1) . ' / ' . $totalPages, 7.5, 'bold', [93, 58, 26], 'R', $this->getContentWidth());
        }

        // Susun struktur objek PDF 1.4
        $objects = [];
        // 1: Catalog, 2: Pages, 3: F1 Helvetica, 4: F2 Helvetica-Bold, 5: F3 Helvetica-Oblique
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $pageObjIds = [];
        $nextId = 6;
        $pageEntries = [];

        foreach ($this->pages as $stream) {
            $contentId = $nextId++;
            $pageId    = $nextId++;
            $pageObjIds[] = $pageId;

            $len = strlen($stream);
            $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$stream}endstream";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R >> >> /Contents %d 0 R >>',
                $this->pageWidth,
                $this->pageHeight,
                $contentId
            );
            $pageEntries[] = $pageId;
        }

        $kids = implode(' ', array_map(function ($id) {
            return $id . ' 0 R';
        }, $pageObjIds));
        $objects[2] = "<< /Type /Pages /Kids [ {$kids} ] /Count " . count($pageObjIds) . ' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Oblique /Encoding /WinAnsiEncoding >>';

        $infoId = $nextId++;
        $objects[$infoId] = '<< /Title (' . $this->esc($this->title) . ') /Producer (HPP MEJAKU PDF Generator) /CreationDate (D:' . date('YmdHis') . ') >>';

        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $maxObj = count($objects);
        $pdf .= "xref\n0 " . ($maxObj + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxObj; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size " . ($maxObj + 1) . " /Root 1 0 R /Info {$infoId} 0 R >>\n";
        $pdf .= "startxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }

    public function download(string $filename): void
    {
        $binary = $this->render();
        $safeName = preg_replace('/[^a-zA-Z0-9_\-\.]/', '_', $filename);
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . strlen($binary));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        echo $binary;
        exit;
    }
}
