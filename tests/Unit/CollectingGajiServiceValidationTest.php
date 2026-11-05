<?php

declare(strict_types=1);

use App\Services\CollectingGajiService;

beforeEach(function () {
    $this->service = app(CollectingGajiService::class);
});

test('isTanggalProsesValid hanya menerima YYYY-MM-DD kalender valid', function () {
    expect(CollectingGajiService::isTanggalProsesValid('2025-03-21'))->toBeTrue()
        ->and(CollectingGajiService::isTanggalProsesValid('2025-13-99'))->toBeFalse()
        ->and(CollectingGajiService::isTanggalProsesValid('2025-02-30'))->toBeFalse()
        ->and(CollectingGajiService::isTanggalProsesValid('21/03/2025'))->toBeFalse()
        ->and(CollectingGajiService::isTanggalProsesValid(''))->toBeFalse();
});

test('validateInsert menolak sesuai urutan guard', function () {
    expect($this->service->validateInsert(false, [['x' => 1]], false))
        ->toBe(['title' => 'Pilih Tanggal Proses Gaji terlebih dahulu sebelum Insert.', 'body' => null])
        ->and($this->service->validateInsert(true, [], false))
        ->toBe(['title' => 'Tidak ada data rekap untuk filter saat ini sehingga tidak ada yang di-insert.', 'body' => null])
        ->and($this->service->validateInsert(true, [['x' => 1]], true))
        ->toBe(['title' => 'Data untuk filter ini sudah ada di TMEMPSALPAY.', 'body' => 'Gunakan Update untuk data yang sudah ada.'])
        ->and($this->service->validateInsert(true, [['x' => 1]], false))
        ->toBeNull();
});

test('validateUpdate menolak sesuai urutan guard', function () {
    expect($this->service->validateUpdate(false, false, 'CF6300', ['CF']))
        ->toBe(['title' => 'Update hanya untuk data yang sudah ada di TMEMPSALPAY.', 'body' => 'Pilih Tanggal Proses Gaji dahulu.'])
        ->and($this->service->validateUpdate(true, true, null, ['CF']))
        ->toBe(['title' => 'Organisasi tujuan untuk Update belum tersedia.', 'body' => null])
        ->and($this->service->validateUpdate(true, true, 'CF6300', []))
        ->toBe(['title' => 'Daftar organisasi/eselon untuk Update belum tersedia.', 'body' => null])
        ->and($this->service->validateUpdate(true, true, 'CF6300', ['CF']))
        ->toBeNull();
});

test('validateDelete menolak bila data belum collecting', function () {
    expect($this->service->validateDelete(false, false))
        ->toBe(['title' => 'Delete hanya untuk data yang sudah ada di TMEMPSALPAY.', 'body' => 'Pilih Tanggal Proses Gaji dahulu.'])
        ->and($this->service->validateDelete(true, true))
        ->toBeNull();
});

test('validatePrint menolak sesuai urutan guard', function () {
    $pesanPilih = ['title' => 'Pilih Otorisator, Originator, dan Disetujui terlebih dahulu.', 'body' => 'Double click baris yang dimaksud.'];

    expect($this->service->validatePrint(null, null, null, true, [['x' => 1]]))
        ->toBe($pesanPilih)
        ->and($this->service->validatePrint('140300', '150155', null, true, [['x' => 1]]))
        ->toBe($pesanPilih)
        ->and($this->service->validatePrint('140300', '150155', '160001', false, []))
        ->toBe(['title' => 'Pilih Tanggal Proses Gaji terlebih dahulu untuk memuat rekap.', 'body' => null])
        ->and($this->service->validatePrint('140300', '150155', '160001', true, [['x' => 1]]))
        ->toBeNull();
});

test('sanitizeNoBuktiGaji hanya mengizinkan angka huruf slash dan maksimal 14 karakter', function () {
    expect(CollectingGajiService::sanitizeNoBuktiGaji('25/03/BG/00001'))
        ->toBe('25/03/BG/00001')
        ->and(CollectingGajiService::sanitizeNoBuktiGaji('25-03/bg 00001!!'))
        ->toBe('2503/BG00001')
        ->and(CollectingGajiService::sanitizeNoBuktiGaji('25/03/BG/0000123456789'))
        ->toBe('25/03/BG/00001')
        ->and(CollectingGajiService::sanitizeNoBuktiGaji(''))
        ->toBe('');
});

test('stripKutipanBukti melepas kutip pembungkus', function () {
    expect(CollectingGajiService::stripKutipanBukti("'25/03/BG/00001'"))
        ->toBe('25/03/BG/00001')
        ->and(CollectingGajiService::stripKutipanBukti('"25/03/BG/00001"'))
        ->toBe('25/03/BG/00001')
        ->and(CollectingGajiService::stripKutipanBukti('  25/03/BG/00001  '))
        ->toBe('25/03/BG/00001');
});

test('validateTanggalTerisi menolak tanggal kosong', function () {
    expect($this->service->validateTanggalTerisi(null))
        ->toBe(['title' => 'Tanggal Proses Gaji harus dipilih terlebih dahulu.', 'body' => null])
        ->and($this->service->validateTanggalTerisi(''))
        ->toBe(['title' => 'Tanggal Proses Gaji harus dipilih terlebih dahulu.', 'body' => null])
        ->and($this->service->validateTanggalTerisi('2025-03-21'))
        ->toBeNull();
});
