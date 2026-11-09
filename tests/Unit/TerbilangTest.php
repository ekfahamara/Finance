<?php

declare(strict_types=1);

use App\Support\Terbilang;

test('terbilang mengubah nominal dasar menjadi huruf', function () {
    expect(Terbilang::rupiah(0))->toBe('Nol Rupiah')
        ->and(Terbilang::rupiah(1))->toBe('Satu Rupiah')
        ->and(Terbilang::rupiah(11))->toBe('Sebelas Rupiah')
        ->and(Terbilang::rupiah(12))->toBe('Dua Belas Rupiah')
        ->and(Terbilang::rupiah(20))->toBe('Dua Puluh Rupiah')
        ->and(Terbilang::rupiah(100))->toBe('Seratus Rupiah')
        ->and(Terbilang::rupiah(101))->toBe('Seratus Satu Rupiah')
        ->and(Terbilang::rupiah(1000))->toBe('Seribu Rupiah')
        ->and(Terbilang::rupiah(1500))->toBe('Seribu Lima Ratus Rupiah')
        ->and(Terbilang::rupiah(2000))->toBe('Dua Ribu Rupiah');
});

test('terbilang mengubah nominal besar menjadi huruf', function () {
    expect(Terbilang::rupiah(47_500_000))
        ->toBe('Empat Puluh Tujuh Juta Lima Ratus Ribu Rupiah')
        ->and(Terbilang::rupiah(1_000_000_000))
        ->toBe('Satu Miliar Rupiah')
        ->and(Terbilang::rupiah(1_000_000_000_000))
        ->toBe('Satu Triliun Rupiah')
        ->and(Terbilang::rupiah(1_234_567_890))
        ->toBe('Satu Miliar Dua Ratus Tiga Puluh Empat Juta Lima Ratus Enam Puluh Tujuh Ribu Delapan Ratus Sembilan Puluh Rupiah');
});

test('terbilang menangani nilai negatif dan pembulatan', function () {
    expect(Terbilang::rupiah(-1000))->toBe('Minus Seribu Rupiah')
        ->and(Terbilang::rupiah(1250.4))->toBe('Seribu Dua Ratus Lima Puluh Rupiah')
        ->and(Terbilang::rupiah(1250.6))->toBe('Seribu Dua Ratus Lima Puluh Satu Rupiah');
});
