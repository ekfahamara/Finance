<?php

declare(strict_types=1);

namespace App\Support;

final class Terbilang
{
    private const SATUAN = [
        '',
        'satu',
        'dua',
        'tiga',
        'empat',
        'lima',
        'enam',
        'tujuh',
        'delapan',
        'sembilan',
        'sepuluh',
        'sebelas',
    ];

    private const SKALA = [
        'triliun' => 1_000_000_000_000,
        'miliar' => 1_000_000_000,
        'juta' => 1_000_000,
        'ribu' => 1_000,
    ];

    public static function rupiah(float $amount): string
    {
        $isNegative = $amount < 0;
        $nilai = (int) round(abs($amount));
        $hasil = ucwords(self::make($nilai));

        return ($isNegative ? 'Minus ' : '').$hasil.' Rupiah';
    }

    public static function make(int $nilai): string
    {
        if ($nilai < 0) {
            return 'minus '.self::make(abs($nilai));
        }

        if ($nilai < 12) {
            return self::SATUAN[$nilai] ?: 'nol';
        }

        if ($nilai < 20) {
            return self::SATUAN[$nilai - 10].' belas';
        }

        if ($nilai < 100) {
            return self::make(intdiv($nilai, 10)).' puluh'
                .($nilai % 10 > 0 ? ' '.self::make($nilai % 10) : '');
        }

        if ($nilai < 200) {
            return 'seratus'
                .($nilai % 100 > 0 ? ' '.self::make($nilai % 100) : '');
        }

        if ($nilai < 1000) {
            return self::make(intdiv($nilai, 100)).' ratus'
                .($nilai % 100 > 0 ? ' '.self::make($nilai % 100) : '');
        }

        if ($nilai < 2000) {
            return 'seribu'
                .($nilai % 1000 > 0 ? ' '.self::make($nilai % 1000) : '');
        }

        foreach (self::SKALA as $label => $divisor) {
            if ($nilai < $divisor) {
                continue;
            }

            $sisa = $nilai % $divisor;

            return self::make(intdiv($nilai, $divisor)).' '.$label
                .($sisa > 0 ? ' '.self::make($sisa) : '');
        }

        return 'nol';
    }
}
