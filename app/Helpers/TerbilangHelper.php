<?php

if (! function_exists('terbilangIndonesia')) {
    function terbilangIndonesia(int $angka): string
    {
        $angka = abs($angka);

        $huruf = [
            '',
            'Satu',
            'Dua',
            'Tiga',
            'Empat',
            'Lima',
            'Enam',
            'Tujuh',
            'Delapan',
            'Sembilan',
            'Sepuluh',
            'Sebelas',
        ];

        if ($angka < 12) {
            return $huruf[$angka];
        }

        if ($angka < 20) {
            return terbilangIndonesia($angka - 10) . ' Belas';
        }

        if ($angka < 100) {
            return terbilangIndonesia((int) ($angka / 10))
                . ' Puluh '
                . terbilangIndonesia($angka % 10);
        }

        if ($angka < 200) {
            return 'Seratus '
                . terbilangIndonesia($angka - 100);
        }

        if ($angka < 1000) {
            return terbilangIndonesia((int) ($angka / 100))
                . ' Ratus '
                . terbilangIndonesia($angka % 100);
        }

        if ($angka < 2000) {
            return 'Seribu '
                . terbilangIndonesia($angka - 1000);
        }

        if ($angka < 1000000) {
            return terbilangIndonesia((int) ($angka / 1000))
                . ' Ribu '
                . terbilangIndonesia($angka % 1000);
        }

        if ($angka < 1000000000) {
            return terbilangIndonesia((int) ($angka / 1000000))
                . ' Juta '
                . terbilangIndonesia($angka % 1000000);
        }

        if ($angka < 1000000000000) {
            return terbilangIndonesia((int) ($angka / 1000000000))
                . ' Miliar '
                . terbilangIndonesia($angka % 1000000000);
        }

        return 'Angka terlalu besar';
    }
}
