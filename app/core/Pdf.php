<?php
/**
 * PDF documents with the clinic letterhead (FPDF 1.7 from /fpdf17).
 * Every page: logo, clinic name and contacts, document title and filters; footer with page numbers.
 */
if (!function_exists('get_magic_quotes_runtime')) {
    // removed in PHP 8 but still called by FPDF 1.7
    function get_magic_quotes_runtime() { return false; }
}
require_once ROOT . '/fpdf17/fpdf.php';

class Pdf extends FPDF
{
    const BLUE = [27, 79, 200];
    const DARK = [11, 46, 122];
    const GREY = [100, 110, 125];

    private string $docTitle;
    private string $docSubtitle;
    private array $tableHead = [];      // repeated at the top of each page while a table is drawn

    public function __construct(string $title, string $subtitle = '', string $orientation = 'L')
    {
        // FPDF 1.7 has an old-style constructor that PHP 8 no longer calls by itself
        $this->FPDF($orientation, 'mm', 'A4');
        $this->docTitle = $title;
        $this->docSubtitle = $subtitle;
        $this->SetMargins(10, 10, 10);
        $this->SetAutoPageBreak(true, 16);
        $this->AliasNbPages();
        $this->SetTitle(self::t(clinic_name() . ' - ' . $title));
        $this->SetAuthor(self::t(clinic_name()));
        $this->SetCreator('SNOW WHITE DENTAL CLINIC MIS');
        $this->AddPage();
    }

    /** UTF-8 text to the PDF's Windows-1252 fonts */
    public static function t($s): string
    {
        $s = str_replace(['·', '–', '—', '’', '“', '”', '×'], ['-', '-', '-', "'", '"', '"', 'x'], (string) $s);
        $out = @iconv('UTF-8', 'windows-1252//TRANSLIT', $s);
        return $out === false ? utf8_decode($s) : $out;
    }

    public function Header()
    {
        $logo = ROOT . '/uploads/avatars/logo.png';
        $top = 8;
        if (is_file($logo)) {
            $this->Image($logo, 10, $top, 0, 20);      // 20 mm high, width follows the logo's proportions
        }
        $right = $this->w - 10;
        $this->SetXY(70, $top + 1);
        $this->SetFont('Helvetica', 'B', 14);
        $this->SetTextColor(...self::DARK);
        $this->Cell($right - 70, 7, self::t(clinic_name()), 0, 2, 'R');
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(...self::GREY);
        $this->Cell($right - 70, 4, self::t(setting('address')), 0, 2, 'R');
        $this->Cell($right - 70, 4, self::t('Tel: ' . setting('phone') . '   Email: ' . setting('email')), 0, 2, 'R');
        $this->SetFont('Helvetica', 'BI', 8);
        $this->SetTextColor(...self::BLUE);
        $this->Cell($right - 70, 4, self::t(setting('tagline')), 0, 2, 'R');

        $this->SetDrawColor(...self::BLUE);
        $this->SetLineWidth(0.6);
        $this->Line(10, $top + 23, $right, $top + 23);
        $this->SetLineWidth(0.2);

        $this->SetXY(10, $top + 25);
        $this->SetFont('Helvetica', 'B', 13);
        $this->SetTextColor(0, 0, 0);
        $this->Cell(($right - 10) * 0.6, 7, self::t($this->docTitle), 0, 0, 'L');
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(...self::GREY);
        $who = Auth::user()['user_names'] ?? '';
        $this->Cell(($right - 10) * 0.4, 7, self::t('Printed ' . date('d M Y H:i') . ($who ? ' by ' . $who : '')), 0, 1, 'R');
        if ($this->docSubtitle !== '') {
            $this->SetFont('Helvetica', '', 9);
            $this->MultiCell(0, 4.5, self::t($this->docSubtitle), 0, 'L');
        }
        $this->Ln(2);
        $this->SetTextColor(0, 0, 0);
        if ($this->tableHead) {
            $this->drawHead();
        }
    }

    public function Footer()
    {
        $this->SetY(-12);
        $this->SetDrawColor(200, 205, 215);
        $this->Line(10, $this->GetY(), $this->w - 10, $this->GetY());
        $this->SetFont('Helvetica', '', 7.5);
        $this->SetTextColor(...self::GREY);
        $this->Cell(0, 6, self::t(clinic_name() . ' - confidential: for clinic use only'), 0, 0, 'L');
        $this->Cell(0, 6, self::t('Page ' . $this->PageNo() . ' of {nb}'), 0, 0, 'R');
    }

    /** A row of boxes: label => value */
    public function summary(?array $items): void
    {
        if (!$items) {
            return;
        }
        $items = array_slice($items, 0, 8, true);
        $gap = 3;
        $w = ($this->w - 20 - $gap * (count($items) - 1)) / count($items);
        $y = $this->GetY();
        $x = 10;
        foreach ($items as $label => $value) {
            $this->SetFillColor(232, 239, 249);
            $this->Rect($x, $y, $w, 14, 'F');
            $this->SetFillColor(...self::BLUE);
            $this->Rect($x, $y, 1.2, 14, 'F');
            $this->SetXY($x + 3, $y + 1.5);
            $this->SetFont('Helvetica', 'B', 12);
            $this->SetTextColor(...self::DARK);
            $this->Cell($w - 4, 6, self::t((string) $value), 0, 2);
            $this->SetFont('Helvetica', '', 7.5);
            $this->SetTextColor(...self::GREY);
            $this->Cell($w - 4, 4, self::t($this->fit((string) $label, $w - 4)), 0, 0);
            $x += $w + $gap;
        }
        $this->SetTextColor(0, 0, 0);
        $this->SetXY(10, $y + 18);
    }

    /** Small heading inside the document */
    public function heading(string $text): void
    {
        if ($this->GetY() > $this->PageBreakTrigger - 20) {
            $this->AddPage();
        }
        $this->SetFont('Helvetica', 'B', 10.5);
        $this->SetTextColor(...self::DARK);
        $this->Cell(0, 7, self::t($text), 0, 1);
        $this->SetTextColor(0, 0, 0);
    }

    /**
     * Table: $columns = key => label, $rows = list of assoc arrays.
     * $rowColor(row) may return [r, g, b] to highlight a row (low stock, overdue...).
     */
    public function table(array $columns, array $rows, ?callable $rowColor = null, string $empty = 'No data for these filters.'): void
    {
        $keys = array_keys($columns);
        $avail = $this->w - 20;
        $this->SetFont('Helvetica', '', 8);

        // widths from the content, capped so long text wraps, then scaled to the page width
        $widths = [];
        $numeric = [];
        foreach ($keys as $k) {
            $max = $this->GetStringWidth(self::t($columns[$k])) + 4;
            $isNum = true;
            $seen = false;
            foreach (array_slice($rows, 0, 300) as $r) {
                $v = (string) ($r[$k] ?? '');
                $max = max($max, $this->GetStringWidth(self::t($v)) + 4);
                if ($v === '' || $v === '-') {
                    continue;
                }
                $seen = true;
                // phone numbers and codes like 0788... are text, not quantities
                if (!is_numeric(str_replace([' %', ','], '', $v)) || preg_match('/^0\d/', $v)) {
                    $isNum = false;
                }
            }
            $widths[$k] = min(max($max, 12), 62);
            $numeric[$k] = $isNum && $seen;
        }
        $scale = $avail / array_sum($widths);
        foreach ($widths as $k => $w) {
            $widths[$k] = $w * $scale;
        }

        $this->tableHead = ['columns' => $columns, 'widths' => $widths, 'numeric' => $numeric];
        $this->drawHead();

        if (!$rows) {
            $this->SetFont('Helvetica', 'I', 8.5);
            $this->SetTextColor(...self::GREY);
            $this->Cell($avail, 8, self::t($empty), 1, 1, 'C');
            $this->SetTextColor(0, 0, 0);
        }
        $this->SetFont('Helvetica', '', 8);
        $lineH = 4.2;
        foreach ($rows as $i => $r) {
            $lines = 1;
            foreach ($keys as $k) {
                $lines = max($lines, $this->nbLines($widths[$k], self::t((string) ($r[$k] ?? ''))));
            }
            $h = $lines * $lineH + 1.6;
            if ($this->GetY() + $h > $this->PageBreakTrigger) {
                $this->AddPage();       // Header() redraws the table head
                $this->SetFont('Helvetica', '', 8);
            }
            $fill = $rowColor ? $rowColor($r) : null;
            $fill = $fill ?: ($i % 2 ? [246, 248, 252] : [255, 255, 255]);
            $y = $this->GetY();
            $x = 10;
            foreach ($keys as $k) {
                $w = $widths[$k];
                $this->SetFillColor(...$fill);
                $this->SetDrawColor(215, 222, 235);
                $this->Rect($x, $y, $w, $h, 'DF');
                $this->SetXY($x, $y + 0.8);
                $this->MultiCell($w, $lineH, self::t((string) ($r[$k] ?? '')), 0, $numeric[$k] ? 'R' : 'L');
                $x += $w;
            }
            $this->SetXY(10, $y + $h);
        }
        $this->tableHead = [];
        $this->Ln(4);
    }

    private function drawHead(): void
    {
        $this->SetFont('Helvetica', 'B', 8);
        $this->SetFillColor(...self::BLUE);
        $this->SetTextColor(255, 255, 255);
        $this->SetDrawColor(...self::BLUE);
        $lineH = 4.2;
        $lines = 1;
        foreach ($this->tableHead['columns'] as $k => $label) {
            $lines = max($lines, $this->nbLines($this->tableHead['widths'][$k], self::t($label)));
        }
        $h = $lines * $lineH + 2;
        $y = $this->GetY();
        $x = 10;
        foreach ($this->tableHead['columns'] as $k => $label) {
            $w = $this->tableHead['widths'][$k];
            $this->Rect($x, $y, $w, $h, 'DF');
            $this->SetXY($x, $y + 1);
            $this->MultiCell($w, $lineH, self::t($label), 0, $this->tableHead['numeric'][$k] ? 'R' : 'L');
            $x += $w;
        }
        $this->SetXY(10, $y + $h);
        $this->SetTextColor(0, 0, 0);
        $this->SetFont('Helvetica', '', 8);
    }

    /** Lines a MultiCell of width $w will take */
    private function nbLines(float $w, string $txt): int
    {
        $cw = $this->CurrentFont['cw'];
        $wmax = ($w - 2 * $this->cMargin) * 1000 / $this->FontSize;
        $s = str_replace("\r", '', $txt);
        $nb = strlen($s);
        if ($nb > 0 && $s[$nb - 1] === "\n") {
            $nb--;
        }
        $sep = -1;
        $i = 0;
        $j = 0;
        $l = 0;
        $nl = 1;
        while ($i < $nb) {
            $c = $s[$i];
            if ($c === "\n") {
                $i++;
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
                continue;
            }
            if ($c === ' ') {
                $sep = $i;
            }
            $l += $cw[$c] ?? 500;
            if ($l > $wmax) {
                if ($sep === -1) {
                    if ($i === $j) {
                        $i++;
                    }
                } else {
                    $i = $sep + 1;
                }
                $sep = -1;
                $j = $i;
                $l = 0;
                $nl++;
            } else {
                $i++;
            }
        }
        return $nl;
    }

    private function fit(string $text, float $w): string
    {
        while ($text !== '' && $this->GetStringWidth(self::t($text)) > $w) {
            $text = mb_substr($text, 0, -1);
        }
        return $text;
    }

    /** Send to the browser (opens in a new tab) */
    public function send(string $filename): void
    {
        Audit::log('pdf_exported', 'document', null, $filename);
        $this->Output(preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '.pdf', 'I');
        exit;
    }
}
