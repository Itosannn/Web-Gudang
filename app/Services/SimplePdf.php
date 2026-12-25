<?php

namespace App\Services;

/**
 * Pembuat PDF tabel sederhana (A4 landscape, font Helvetica bawaan PDF)
 * tanpa library eksternal. Mendukung banyak halaman dengan header tabel berulang.
 */
class SimplePdf
{
    private const W = 842;
    private const H = 595;
    private const MARGIN = 36;
    private const ROW_H = 17;

    /** Lebar karakter Helvetica (ASCII 32..126) per 1000 unit. */
    private const WIDTHS = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    /**
     * @param  string[]  $meta  baris keterangan di bawah judul
     * @param  array<int, array{label: string, w: int|float, align?: string}>  $columns  lebar dalam poin (total <= 770)
     * @param  array<int, array<int, string|int|float>>  $rows
     */
    public static function table(string $title, array $meta, array $columns, array $rows, ?array $totalRow = null): string
    {
        $usable = self::H - 2 * self::MARGIN;
        $pages = [];
        $page = [];
        $y = 0.0;
        $first = true;

        $startPage = function () use (&$page, &$y, &$first, $title, $meta, $columns) {
            $page = [];
            $y = self::H - self::MARGIN;
            if ($first) {
                $page[] = self::text(self::MARGIN, $y - 14, $title, 16, true);
                $y -= 22;
                foreach ($meta as $line) {
                    $y -= 12;
                    $page[] = self::text(self::MARGIN, $y, $line, 9);
                }
                $y -= 10;
                $first = false;
            } else {
                $page[] = self::text(self::MARGIN, $y - 10, $title.' (lanjutan)', 10, true);
                $y -= 22;
            }
            // header tabel
            $page[] = self::rect(self::MARGIN, $y - self::ROW_H, array_sum(array_column($columns, 'w')), self::ROW_H, '0.82 0.98 0.90');
            $x = self::MARGIN;
            foreach ($columns as $col) {
                $page[] = self::cell($x, $y - self::ROW_H + 5, $col['w'], $col['label'], $col['align'] ?? 'L', 8, true);
                $x += $col['w'];
            }
            $y -= self::ROW_H;
        };

        $startPage();
        $totalW = array_sum(array_column($columns, 'w'));

        foreach ($rows as $i => $row) {
            if ($y - self::ROW_H < self::MARGIN + 14) {
                $pages[] = $page;
                $startPage();
            }
            if ($i % 2 === 1) {
                $page[] = self::rect(self::MARGIN, $y - self::ROW_H, $totalW, self::ROW_H, '0.96 0.97 0.98');
            }
            $x = self::MARGIN;
            foreach ($columns as $c => $col) {
                $page[] = self::cell($x, $y - self::ROW_H + 5, $col['w'], (string) ($row[$c] ?? ''), $col['align'] ?? 'L', 8);
                $x += $col['w'];
            }
            $page[] = '0.85 G 0.4 w '.self::MARGIN.' '.round($y - self::ROW_H, 2).' m '.round(self::MARGIN + $totalW, 2).' '.round($y - self::ROW_H, 2).' l S';
            $y -= self::ROW_H;
        }

        if ($totalRow !== null) {
            if ($y - self::ROW_H < self::MARGIN + 14) {
                $pages[] = $page;
                $startPage();
            }
            $page[] = self::rect(self::MARGIN, $y - self::ROW_H, $totalW, self::ROW_H, '0.82 0.98 0.90');
            $x = self::MARGIN;
            foreach ($columns as $c => $col) {
                $page[] = self::cell($x, $y - self::ROW_H + 5, $col['w'], (string) ($totalRow[$c] ?? ''), $col['align'] ?? 'L', 8, true);
                $x += $col['w'];
            }
        }
        $pages[] = $page;

        return self::assemble($pages);
    }

    private static function assemble(array $pages): string
    {
        $n = count($pages);
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        for ($i = 0; $i < $n; $i++) {
            $kids[] = (6 + 2 * $i).' 0 R';
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$n.' >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        foreach ($pages as $i => $items) {
            $items[] = self::cell(self::MARGIN, 18, self::W - 2 * self::MARGIN, 'Halaman '.($i + 1).' dari '.$n, 'C', 8);
            $stream = implode("\n", $items);
            $objects[5 + 2 * $i] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."\nendstream";
            $objects[6 + 2 * $i] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.self::W.' '.self::H.'] '
                .'/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents '.(5 + 2 * $i).' 0 R >>';
        }

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id." 0 obj\n".$body."\nendobj\n";
        }
        $xref = strlen($pdf);
        $max = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 {$max}\n0000000000 65535 f \n";
        for ($id = 1; $id < $max; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $pdf .= "trailer\n<< /Size {$max} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return $pdf;
    }

    private static function cell(float $x, float $y, float $w, string $text, string $align, float $size, bool $bold = false): string
    {
        $pad = 4;
        $text = self::fit($text, $w - 2 * $pad, $size);
        $tw = self::width($text, $size);
        $tx = match ($align) {
            'R' => $x + $w - $pad - $tw,
            'C' => $x + ($w - $tw) / 2,
            default => $x + $pad,
        };

        return self::text($tx, $y, $text, $size, $bold);
    }

    private static function text(float $x, float $y, string $text, float $size, bool $bold = false): string
    {
        return 'BT /'.($bold ? 'F2' : 'F1').' '.$size.' Tf 0.1 0.12 0.16 rg '.round($x, 2).' '.round($y, 2).' Td ('.self::enc($text).') Tj ET';
    }

    private static function rect(float $x, float $y, float $w, float $h, string $rgb): string
    {
        return $rgb.' rg '.round($x, 2).' '.round($y, 2).' '.round($w, 2).' '.round($h, 2).' re f';
    }

    private static function width(string $text, float $size): float
    {
        $w = 0;
        foreach (self::chars($text) as $ch) {
            $o = strlen($ch) === 1 ? ord($ch) : 0;
            $w += ($o >= 32 && $o <= 126) ? self::WIDTHS[$o - 32] : 556;
        }

        return $w * $size / 1000 * 1.04; // margin aman untuk teks tebal
    }

    private static function fit(string $text, float $max, float $size): string
    {
        if (self::width($text, $size) <= $max) {
            return $text;
        }
        $chars = self::chars($text);
        while ($chars && self::width(implode('', $chars).'...', $size) > $max) {
            array_pop($chars);
        }

        return implode('', $chars).'...';
    }

    /** @return string[] karakter UTF-8 */
    private static function chars(string $text): array
    {
        return preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: str_split($text);
    }

    private static function enc(string $s): string
    {
        $c = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        if ($c === false) {
            $c = preg_replace('/[^\x20-\x7E]/', '?', $s);
        }

        return str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $c);
    }
}
