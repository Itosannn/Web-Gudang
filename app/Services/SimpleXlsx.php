<?php

namespace App\Services;

/**
 * Penulis .xlsx minimal tanpa library eksternal / ekstensi zip.
 * Dipakai untuk ekspor laporan (satu sheet, teks + angka, header tebal berwarna).
 */
class SimpleXlsx
{
    public const STYLE_DEFAULT = 0;
    public const STYLE_BOLD = 1;
    public const STYLE_HEADER = 2;
    public const STYLE_CELL = 3;
    public const STYLE_MONEY = 4;       // #,##0 + border
    public const STYLE_TOTAL = 5;       // tebal + border
    public const STYLE_TOTAL_MONEY = 6; // tebal + #,##0 + border

    /**
     * @param  array<int, array{cells: array, style?: int, styles?: array<int,int>}>  $rows
     * @param  float[]  $widths  lebar kolom (karakter)
     */
    public static function build(string $sheetName, array $rows, array $widths = []): string
    {
        $sheetData = '';
        foreach ($rows as $r => $row) {
            $rowStyle = $row['style'] ?? self::STYLE_DEFAULT;
            $sheetData .= '<row r="'.($r + 1).'">';
            foreach (array_values($row['cells']) as $c => $value) {
                $style = $row['styles'][$c] ?? $rowStyle;
                $ref = self::col($c).($r + 1);
                if ($value === null || $value === '') {
                    $sheetData .= '<c r="'.$ref.'" s="'.$style.'"/>';
                } elseif (is_int($value) || is_float($value)) {
                    $sheetData .= '<c r="'.$ref.'" s="'.$style.'"><v>'.$value.'</v></c>';
                } else {
                    $sheetData .= '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.self::esc((string) $value).'</t></is></c>';
                }
            }
            $sheetData .= '</row>';
        }

        $cols = '';
        foreach ($widths as $i => $w) {
            $cols .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.$w.'" customWidth="1"/>';
        }

        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $decl = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';

        $files = [
            '[Content_Types].xml' => $decl.'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'</Types>',
            '_rels/.rels' => $decl.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => $decl.'<workbook xmlns="'.$ns.'" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="'.self::esc(substr($sheetName, 0, 31)).'" sheetId="1" r:id="rId1"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => $decl.'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                .'</Relationships>',
            'xl/styles.xml' => $decl.'<styleSheet xmlns="'.$ns.'">'
                .'<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
                .'<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FFD1FAE5"/><bgColor indexed="64"/></patternFill></fill></fills>'
                .'<borders count="2"><border><left/><right/><top/><bottom/><diagonal/></border>'
                .'<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right>'
                .'<top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom><diagonal/></border></borders>'
                .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                .'<cellXfs count="7">'
                .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
                .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
                .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
                .'<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1"/>'
                .'<xf numFmtId="3" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
                .'<xf numFmtId="0" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1"/>'
                .'<xf numFmtId="3" fontId="1" fillId="0" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyBorder="1"/>'
                .'</cellXfs>'
                .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>',
            'xl/worksheets/sheet1.xml' => $decl.'<worksheet xmlns="'.$ns.'">'
                .($cols ? '<cols>'.$cols.'</cols>' : '')
                .'<sheetData>'.$sheetData.'</sheetData></worksheet>',
        ];

        return self::zip($files);
    }

    private static function col(int $i): string
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26).$s;
        }

        return $s;
    }

    private static function esc(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);

        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /** ZIP tanpa kompresi (method "store"). */
    private static function zip(array $files): string
    {
        $out = '';
        $central = '';
        $count = 0;

        foreach ($files as $name => $content) {
            $crc = crc32($content) & 0xFFFFFFFF;
            $size = strlen($content);
            $offset = strlen($out);
            $nameLen = strlen($name);

            $out .= pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 0, 0, 33, $crc, $size, $size, $nameLen, 0).$name.$content;
            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0, 0, 0, 33, $crc, $size, $size, $nameLen, 0, 0, 0, 0, 0, $offset).$name;
            $count++;
        }

        return $out.$central.pack('VvvvvVVv', 0x06054B50, 0, 0, $count, $count, strlen($central), strlen($out), 0);
    }
}
