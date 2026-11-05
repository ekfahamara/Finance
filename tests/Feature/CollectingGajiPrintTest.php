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
        '160001',
        'DIREKTUR UTAMA',
    );

    expect($out['judul'])->toStartWith('REKAPITULASI PEMBAYARAN 50A / 50D VIA BRI (KP2) BULAN MARET TAHUN 2025')
        ->and($out['judulLines'])->toHaveCount(4)
        ->and(array_keys($out['info']))->toBe(['bankNama', 'disiapkan', 'diverifikasi', 'disetujui'])
        ->and($out['info']['disiapkan'])->toContain('EKY SANDRA Y')
        ->and($out['info']['diverifikasi'])->toBe('140300 - LUKMAN FAUJI')
        ->and($out['info']['disetujui'])->toContain('DIREKTUR UTAMA')
        ->and($out['pdf'])->not->toBeEmpty();

    $html = view('pdf.collecting-gaji', [
        'judulLines' => $out['judulLines'],
        'judul' => $out['judul'],
        'info' => $out['info'],
        'rows' => $out['rows'],
        'jenis' => 'rekap',
    ])->render();

    expect($html)->toContain('TOTAL GAJI VIA BRI');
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
        '160001',
        'DIREKTUR UTAMA',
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
        ->and($html)->toContain('TOTAL GAJI VIA BRI')
        ->and($html)->toContain('Disiapkan')
        ->and($html)->toContain('Diverifikasi')
        ->and($html)->toContain('Disetujui')
        ->and($html)->toContain('DIREKTUR UTAMA');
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
        '160001',
        'DIREKTUR UTAMA',
    );

    // Satu grup per bank yang benar-benar ada di rekap.
    expect(collect($out['grup_bank'])->pluck('bank')->all())
        ->toBe(['BBD', 'BNI', 'BRI']);

    // Setiap grup punya subtotal sendiri; tidak ada total gabungan.
    foreach ($out['grup_bank'] as $grup) {
        expect($grup['total']['besar_gaji'])
            ->toBe((float) collect($grup['rows'])->sum('besar_gaji'));
    }

    expect($out)->not->toHaveKey('grand_total');

    $html = view('pdf.collecting-gaji', [
        'judulLines' => $out['judulLines'],
        'judul' => $out['judul'],
        'info' => $out['info'],
        'rows' => $out['rows'],
        'grup_bank' => $out['grup_bank'],
        'jenis' => 'rekap',
    ])->render();

    expect($html)->toContain('VIA BBD')
        ->and($html)->toContain('VIA BNI')
        ->and($html)->toContain('VIA BRI')
        ->and($html)->toContain('BANK : BBD')
        ->and($html)->toContain('BANK : BNI')
        ->and($html)->toContain('BANK : BRI')
        ->and($html)->toContain('SUBTOTAL BBD')
        ->and($html)->toContain('SUBTOTAL BNI')
        ->and($html)->toContain('SUBTOTAL BRI')
        ->and($html)->not->toContain('TOTAL GAJI SELURUH BANK')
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
        '160001',
        'DIREKTUR UTAMA',
    );

    expect(collect($out['grup_bank'])->pluck('bank')->all())
        ->toBe(['BNI', 'BRI']);

    expect($out)->not->toHaveKey('grand_total');

    $html = view('pdf.collecting-gaji', [
        'judulLines' => $out['judulLines'],
        'judul' => $out['judul'],
        'info' => $out['info'],
        'rows' => $out['rows'],
        'grup_bank' => $out['grup_bank'],
        'jenis' => 'rincian',
    ])->render();

    expect($html)->toContain('VIA BNI')
        ->and($html)->toContain('VIA BRI')
        ->and($html)->toContain('BANK : BNI')
        ->and($html)->toContain('BANK : BRI')
        ->and($html)->toContain('COST CENTER :')
        ->and($html)->toContain('SUBTOTAL BNI')
        ->and($html)->toContain('SUBTOTAL BRI')
        ->and($html)->not->toContain('TOTAL GAJI SELURUH BANK')
        ->and($html)->not->toContain('TOTAL GAJI VIA')
        // Tidak ada cost center yang tercetak tanpa data pada seeds ini.
        ->and($html)->not->toContain('(tidak ada data karyawan)');
});

test('judul dokumen multi bank memakai VIA SEMUA BANK tanpa daftar bank', function () {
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
        '160001',
        'DIREKTUR UTAMA',
    );

    // Judul dokumen tidak lagi menyebut daftar bank.
    expect($out['judulLines'][1])->toBe('VIA SEMUA BANK')
        ->and($out['info']['bankNama'])->toBe('SEMUA BANK')
        ->and($out['judul'])->toContain('VIA SEMUA BANK')
        ->and($out['judul'])->not->toContain('BANK MANDIRI')
        ->and($out['judul'])->not->toContain('BANK NEGARA INDONESIA')
        ->and($out['judul'])->not->toContain('BANK RAKYAT INDONESIA');

    // Tiap lembar memakai judul sendiri sesuai kode banknya.
    expect(collect($out['grup_bank'])->pluck('judul_lines')->map(fn ($lines) => $lines[1])->all())
        ->toBe(['VIA BBD', 'VIA BNI', 'VIA BRI']);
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
        '160001',
        'DIREKTUR UTAMA',
    );

    expect($out['grup_bank'])->toBe([])
        ->and($out)->not->toHaveKey('grand_total')
        ->and($out['judulLines'][1])->toBe('VIA BNI');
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

test('rekap multi bank: tiap bank halaman sendiri, TTD berulang, nomor reset per bank', function () {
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
        '160001',
        'DIREKTUR UTAMA',
    );

    $html = view('pdf.collecting-gaji', [
        'judulLines' => $out['judulLines'],
        'judul' => $out['judul'],
        'info' => $out['info'],
        'rows' => $out['rows'],
        'grup_bank' => $out['grup_bank'],
        'jenis' => 'rekap',
    ])->render();

    // 3 grup bank: grup 2 dan 3 sheet break, tanpa halaman total.
    expect(substr_count($html, 'class="page-break"'))->toBe(2)
        // Judul lengkap diulang di tiap lembar bank (h2, bukan <title>).
        ->and(substr_count($html, '<h2>REKAPITULASI PEMBAYARAN'))->toBe(3)
        // TTD berulang di setiap lembar bank.
        ->and(substr_count($html, 'Disiapkan'))->toBe(3)
        // Halaman total seluruh bank sudah dihapus.
        ->and(substr_count($html, 'TOTAL GAJI SELURUH BANK'))->toBe(0);

    // Nomor urut restart dari 1 di tiap grup bank.
    expect($out['grup_bank'][0]['rows'][0]['no'])->toBe(1)
        ->and($out['grup_bank'][1]['rows'][0]['no'])->toBe(1)
        ->and($out['grup_bank'][2]['rows'][0]['no'])->toBe(1);

    // 3 bank = 3 halaman PDF.
    $jumlahHalaman = preg_match_all('#/Type\s*/Page(?!s)#', $out['pdf']);

    expect($jumlahHalaman)->toBe(3);
});

test('rincian multi bank: tiap bank halaman sendiri dan TTD berulang', function () {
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
        '160001',
        'DIREKTUR UTAMA',
    );

    $html = view('pdf.collecting-gaji', [
        'judulLines' => $out['judulLines'],
        'judul' => $out['judul'],
        'info' => $out['info'],
        'rows' => $out['rows'],
        'grup_bank' => $out['grup_bank'],
        'jenis' => 'rincian',
    ])->render();

    $jumlahGrup = count($out['grup_bank']);

    // Grup lanjutan saja, tanpa page break di grup pertama dan tanpa halaman total.
    expect(substr_count($html, 'class="page-break"'))->toBe($jumlahGrup - 1)
        ->and(substr_count($html, '<h2>REKAPITULASI PEMBAYARAN'))->toBe($jumlahGrup)
        ->and(substr_count($html, 'Disiapkan'))->toBe($jumlahGrup)
        ->and(substr_count($html, 'TOTAL GAJI SELURUH BANK'))->toBe(0)
        // Nomor rincian restart per grup: baris bernomor 1 muncul lagi
        // di setiap grup (tetangga: baris pertama tiap grup).
        ->and(substr_count($html, '<td class="ctr">1</td>'))->toBeGreaterThanOrEqual($jumlahGrup);

    // Minimal satu halaman per bank.
    $jumlahHalaman = preg_match_all('#/Type\s*/Page(?!s)#', $out['pdf']);

    expect($jumlahHalaman)->toBeGreaterThanOrEqual($jumlahGrup);
});
