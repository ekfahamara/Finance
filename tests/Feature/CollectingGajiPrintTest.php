<?php

use App\Actions\CollectingGaji\GenerateCollectingGajiPdfAction;
use App\Models\Tmempsalpay;
use App\Models\User;
use App\Services\CollectingGajiService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = User::first();
    $this->actingAs($this->user);
});

test('resolveECost memakai kode c_cost bila master trchartacct tidak ada', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-21')
        ->delete();

    $service = app(CollectingGajiService::class);

    // vempsalpay 2025-03-21 / BRI / KP2 memakai c_cost 50A+50D yang tidak ada
    // di master: diurutkan lalu digabung, fallback ke kodenya sendiri.
    expect($service->resolveECost(
        tanggalProsesGaji: '2025-03-21',
        nomorBukti: '25/03/BG/00001',
        bankKas: 'BRI',
        lokasi: 'KP2',
        sudahAda: false,
    ))->toBe('50A / 50D');
});

test('resolveECost mengembalikan strip bila tanpa c_cost', function () {
    $service = app(CollectingGajiService::class);

    expect($service->resolveECost(
        tanggalProsesGaji: '2025-01-01',
        nomorBukti: '25/01/BG/00001',
        bankKas: 'BNI',
        lokasi: 'KP2',
        sudahAda: false,
    ))->toBe('-');
});

test('resolveECost membaca c_cost dari tmempsalpay bila sudah collecting', function () {
    Tmempsalpay::query()->create([
        'd_proc_gaji' => '2025-03-21',
        'c_org_cur' => 'CF6300',
        'i_inv_gaji' => '25/03/BG/00001',
        'c_bank_gaji' => 'BRI',
        'c_emp_payloc' => 'KP2',
        'c_cost' => '50D',
        'c_cy' => 'IDR',
        'v_emp_tunjgaji' => 1502122,
        'v_emp_potgaji' => 287840,
        'v_emp_gaji' => 1214282,
        'c_org_id' => 'CO',
    ]);

    $service = app(CollectingGajiService::class);

    expect($service->resolveECost(
        tanggalProsesGaji: '2025-03-21',
        nomorBukti: '25/03/BG/00001',
        bankKas: 'BRI',
        lokasi: 'KP2',
        sudahAda: true,
    ))->toBe('50D');
});

test('cetak rekap memakai judul FD dan footer tiga kolom', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-21')
        ->delete();

    $service = app(CollectingGajiService::class);

    $rekap = $service->getRekapCostCenter(
        tanggalProsesGaji: '2025-03-21',
        bankKas: 'BRI',
        lokasi: 'KP2',
        nomorBukti: '25/03/BG/00001',
    );

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-21',
            'bankKas' => 'BRI',
            'lokasi' => 'KP2',
            'nomorBukti' => '25/03/BG/00001',
        ],
        $rekap['rows'],
        'rekap',
        '140300',
        'LUKMAN FAUJI',
        '150155',
        'EKY SANDRA Y',
        $service->getOtorisator(),
        'TEST',
    );

    expect($out['judul'])->toStartWith('REKAPITULASI PEMBAYARAN 50A / 50D VIA BANK RAKYAT INDONESIA (KP2) BULAN MARET TAHUN 2025')
        ->and($out['judulLines'])->toHaveCount(4)
        ->and($out['info'])->toHaveKeys(['disiapkan', 'diverifikasi'])
        ->and($out['info'])->not->toHaveKey('otorisator')
        ->and($out['info']['disiapkan'])->toContain('EKY SANDRA Y')
        ->and($out['info']['diverifikasi'])->toContain('LUKMAN FAUJI')
        ->and($out['pdf'])->not->toBeEmpty();

    $html = view('pdf.collecting-gaji', [
        'judulLines' => $out['judulLines'],
        'judul' => $out['judul'],
        'info' => $out['info'],
        'rows' => $out['rows'],
        'jenis' => 'rekap',
    ])->render();

    expect($html)->toContain('TOTAL GAJI VIA BANK RAKYAT INDONESIA');
});

test('cetak rincian tanpa baris subtotal dan total via bank', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-21')
        ->delete();

    $service = app(CollectingGajiService::class);

    $rekap = $service->getRekapCostCenter(
        tanggalProsesGaji: '2025-03-21',
        bankKas: 'BRI',
        lokasi: 'KP2',
        nomorBukti: '25/03/BG/00001',
    );

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-21',
            'bankKas' => 'BRI',
            'lokasi' => 'KP2',
            'nomorBukti' => '25/03/BG/00001',
        ],
        $rekap['rows'],
        'rincian',
        '140300',
        'LUKMAN FAUJI',
        '150155',
        'EKY SANDRA Y',
        $service->getOtorisator(),
        'TEST',
    );

    $html = view('pdf.collecting-gaji', [
        'judulLines' => $out['judulLines'],
        'judul' => $out['judul'],
        'info' => $out['info'],
        'rows' => $out['rows'],
        'jenis' => 'rincian',
    ])->render();

    expect($html)->not->toContain('SUBTOTAL')
        ->and($html)->not->toContain('GRAND TOTAL')
        ->and($html)->toContain('TOTAL GAJI VIA BANK RAKYAT INDONESIA')
        ->and($html)->toContain('Disiapkan')
        ->and($html)->toContain('Diverifikasi')
        ->and($html)->toContain('Disetujui');
});
