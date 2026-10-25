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
    );

    expect($out['judul'])->toStartWith('REKAPITULASI PEMBAYARAN 50A / 50D VIA BANK RAKYAT INDONESIA (KP2) BULAN MARET TAHUN 2025')
        ->and($out['judulLines'])->toHaveCount(4)
        ->and(array_keys($out['info']))->toBe(['bankNama', 'disiapkan', 'diverifikasi'])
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

/*
 * Group-by-bank: dipakai saat dropdown bank dibiarkan kosong, sehingga semua
 * bank ikut tercetak dan harus dipisahkan per bank.
 *
 * Tanggal picked dari seeds yang rekap (TMEMPSALPAY) dan rincian
 * (VEMPSALPAYEMP) memakai bank + cost center yang sama:
 *   2025-03-17 -> rekap 3 bank (BBD, BNI, BRI)
 *   2025-01-24 -> rekap 2 bank (BNI, BRI), seluruh karyawan terpakai
 */

test('bank tidak dipilih membuat rekap PDF dikelompokkan per bank', function () {
    $service = app(CollectingGajiService::class);

    $rekap = $service->getRekapCostCenter(
        tanggalProsesGaji: '2025-03-17',
        bankKas: null,
        grupkanBank: true,
    );

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-17',
            'bankKas' => null,
            'lokasi' => null,
            'nomorBukti' => null,
        ],
        $rekap['rows'],
        'rekap',
        '140300',
        'LUKMAN FAUJI',
        '150155',
        'EKY SANDRA Y',
        $service->getOtorisator(),
    );

    // Satu grup per bank yang benar-benar ada di rekap.
    expect(collect($out['grup_bank'])->pluck('bank')->all())
        ->toBe(['BBD', 'BNI', 'BRI']);

    // Setiap grup punya subtotal; total seluruh grup = grand total.
    foreach ($out['grup_bank'] as $grup) {
        expect($grup['total']['besar_gaji'])
            ->toBe((float) collect($grup['rows'])->sum('besar_gaji'));
    }

    expect($out['grand_total']['besar_gaji'])
        ->toBe((float) collect($out['grup_bank'])->sum(fn ($grup) => $grup['total']['besar_gaji']));

    $html = view('pdf.collecting-gaji', [
        'judulLines' => $out['judulLines'],
        'judul' => $out['judul'],
        'info' => $out['info'],
        'rows' => $out['rows'],
        'grup_bank' => $out['grup_bank'],
        'grand_total' => $out['grand_total'],
        'jenis' => 'rekap',
    ])->render();

    expect($html)->toContain('BANK : BANK MANDIRI (BBD)')
        ->and($html)->toContain('BANK : BANK NEGARA INDONESIA (BNI)')
        ->and($html)->toContain('BANK : BANK RAKYAT INDONESIA (BRI)')
        ->and($html)->toContain('SUBTOTAL BANK MANDIRI')
        ->and($html)->toContain('SUBTOTAL BANK NEGARA INDONESIA')
        ->and($html)->toContain('SUBTOTAL BANK RAKYAT INDONESIA')
        ->and($html)->toContain('TOTAL GAJI SELURUH BANK')
        // Header grup tidak lagi pakai caption per bank tunggal.
        ->and($html)->not->toContain('TOTAL GAJI VIA');
});

test('bank tidak dipilih membuat rincian PDF dikelompokkan per bank', function () {
    $service = app(CollectingGajiService::class);

    $rekap = $service->getRekapCostCenter(
        tanggalProsesGaji: '2025-01-24',
        bankKas: null,
        grupkanBank: true,
    );

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-01-24',
            'bankKas' => null,
            'lokasi' => null,
            'nomorBukti' => null,
        ],
        $rekap['rows'],
        'rincian',
        '140300',
        'LUKMAN FAUJI',
        '150155',
        'EKY SANDRA Y',
        $service->getOtorisator(),
    );

    expect(collect($out['grup_bank'])->pluck('bank')->all())
        ->toBe(['BNI', 'BRI']);

    $html = view('pdf.collecting-gaji', [
        'judulLines' => $out['judulLines'],
        'judul' => $out['judul'],
        'info' => $out['info'],
        'rows' => $out['rows'],
        'grup_bank' => $out['grup_bank'],
        'grand_total' => $out['grand_total'],
        'jenis' => 'rincian',
    ])->render();

    expect($html)->toContain('BANK : BANK NEGARA INDONESIA (BNI)')
        ->and($html)->toContain('BANK : BANK RAKYAT INDONESIA (BRI)')
        ->and($html)->toContain('COST CENTER :')
        ->and($html)->toContain('SUBTOTAL BANK NEGARA INDONESIA')
        ->and($html)->toContain('SUBTOTAL BANK RAKYAT INDONESIA')
        ->and($html)->toContain('TOTAL GAJI SELURUH BANK')
        ->and($html)->not->toContain('TOTAL GAJI VIA')
        // Tidak ada cost center yang tercetak tanpa data pada seeds ini.
        ->and($html)->not->toContain('(tidak ada data karyawan)');
});

test('judul PDF menyebut seluruh nama bank saat bank tidak dipilih', function () {
    $service = app(CollectingGajiService::class);

    $rekap = $service->getRekapCostCenter(
        tanggalProsesGaji: '2025-03-17',
        bankKas: null,
        grupkanBank: true,
    );

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-17',
            'bankKas' => null,
            'lokasi' => null,
            'nomorBukti' => null,
        ],
        $rekap['rows'],
        'rekap',
        '140300',
        'LUKMAN FAUJI',
        '150155',
        'EKY SANDRA Y',
        $service->getOtorisator(),
    );

    // judulLines[1] menambah prefiks "VIA "; info.bankNama menyimpan label polosnya.
    expect($out['judulLines'][1])
        ->toBe('VIA SEMUA BANK (BANK MANDIRI, BANK NEGARA INDONESIA, BANK RAKYAT INDONESIA)');

    expect($out['info']['bankNama'])
        ->toBe('SEMUA BANK (BANK MANDIRI, BANK NEGARA INDONESIA, BANK RAKYAT INDONESIA)');

    expect($out['judul'])->not->toContain('VIA -');
});

test('bank yang dipilih tetap memakai jalur tunggal tanpa grup', function () {
    $service = app(CollectingGajiService::class);

    $rekap = $service->getRekapCostCenter(
        tanggalProsesGaji: '2025-03-17',
        bankKas: 'BNI',
    );

    // Layar tidak perlu pecah per bank: kolom ada tapi null.
    expect($rekap['rows'][0]['bank_gaji'])->toBeNull();

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-17',
            'bankKas' => 'BNI',
            'lokasi' => null,
            'nomorBukti' => null,
        ],
        $rekap['rows'],
        'rekap',
        '140300',
        'LUKMAN FAUJI',
        '150155',
        'EKY SANDRA Y',
        $service->getOtorisator(),
    );

    expect($out['grup_bank'])->toBe([])
        ->and($out['grand_total'])->toBeNull()
        ->and($out['judulLines'][1])->toBe('VIA BANK NEGARA INDONESIA');
});

test('grup bank memakai baris yang sudah dipecah per bank dari repository', function () {
    $service = app(CollectingGajiService::class);

    // Tanpa grupkanBank semua bank menyatu di SQL, jadi kolom bank_gaji kosong.
    $tanpaGrup = $service->getRekapCostCenter(
        tanggalProsesGaji: '2025-03-17',
        bankKas: null,
    );

    expect(collect($tanpaGrup['rows'])->pluck('bank_gaji')->filter())->toBeEmpty();

    $denganGrup = $service->getRekapCostCenter(
        tanggalProsesGaji: '2025-03-17',
        bankKas: null,
        grupkanBank: true,
    );

    $bankTanpaGrup = collect($tanpaGrup['rows'])->sum('besar_gaji');
    $bankDenganGrup = collect($denganGrup['rows'])->sum('besar_gaji');

    // Pecahan per bank mengubah jumlah baris, bukan jumlah nominal.
    expect($denganGrup['rows'])->toHaveCount(8)
        ->and($bankDenganGrup)->toBe($bankTanpaGrup)
        // Urutan baris mengikuti ORDER BY FD; yang dijamin hanya himpunannya.
        ->and(collect($denganGrup['rows'])->pluck('bank_gaji')->unique()->sort()->values()->all())
        ->toBe(['BBD', 'BNI', 'BRI']);
});
