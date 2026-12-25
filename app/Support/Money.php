<?php

namespace App\Support;

class Money
{
    /** 1250000 -> "1.250.000" ; 1250.5 -> "1.250,50" */
    public static function num($v): string
    {
        $v = round((float) $v, 2);

        return floor($v) == $v ? number_format($v, 0, ',', '.') : number_format($v, 2, ',', '.');
    }

    /** 1250000 -> "Rp 1.250.000" */
    public static function rp($v): string
    {
        return 'Rp '.self::num($v);
    }

    /** Untuk CSV: angka polos tanpa pemisah ribuan, desimal koma (cocok Excel Indonesia). */
    public static function csv($v): string
    {
        $v = round((float) $v, 2);

        return floor($v) == $v ? (string) (int) $v : str_replace('.', ',', (string) $v);
    }
}
