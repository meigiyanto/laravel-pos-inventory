<?php

namespace App\Support;

class Format
{
    /** Uang Rupiah: Rp1.250.000 (pemisah ribuan titik, tanpa desimal). */
    public static function rupiah(int|float|null $amount): string
    {
        return 'Rp'.number_format((float) ($amount ?? 0), 0, ',', '.');
    }

    /** Jumlah barang: 1.000 — bukan uang, jangan diberi awalan Rp. */
    public static function qty(int|float|null $quantity): string
    {
        return number_format((float) ($quantity ?? 0), 0, ',', '.');
    }
}
