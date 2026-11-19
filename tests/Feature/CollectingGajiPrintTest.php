<?php

use App\Actions\CollectingGaji\GenerateCollectingGajiPdfAction;
use App\Models\Tmempsalpay;
use App\Models\User;
use App\Repositories\VempSalPayEmpRepository;
use App\Services\CollectingGajiService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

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

    // vempsalpay 2025-03-21 / BRI / KP2 memakai c_cost 50A+50D yang
    // dipetakan ke e_cost master: diurutkan lalu digabung.
    expect($service->resolveECost(
        tanggalProsesGaji: '2025-03-21',
        nomorBukti: '25/03/BG/00001',
        bankKas: 'BRI',
        lokasi: 'KP2',
        sudahAda: false,
    ))->toBe('BIAYA MAKAN / BIAYA OPERASIONAL');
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
    ))->toBe('BIAYA OPERASIONAL');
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

    expect($out['judul'])->toStartWith('REKAPITULASI PEMBAYARAN BIAYA MAKAN / BIAYA OPERASIONAL VIA BRI (KP2) BULAN MARET TAHUN 2025')
        ->and($out['judulLines'])->toBe([
            'REKAPITULASI PEMBAYARAN BIAYA MAKAN / BIAYA OPERASIONAL VIA BRI (KP2)',
            'BULAN MARET TAHUN 2025',
        ])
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
 * Group-by-bank/kode: dipakai saat dropdown bank/lokasi dibiarkan kosong,
 * sehingga semua kombinasi kode + bank + lokasi ikut tercetak dan harus
 * dipisahkan per lembar.
 *
 * Tanggal 2025-03-21 bersumber dari VEMPSALPAY: 3 bank (BBD, BNI, BRI),
 * 1 lokasi (KP2), dan 2 kode (50A, 50D) -> 6 lembar.
 */

test('bank tidak dipilih membuat rekap PDF dikelompokkan per kode dan bank', function () {
    $service = app(CollectingGajiService::class);

    $rows = $service->getRekapCetak(
        tanggalProsesGaji: '2025-03-21',
        bankKas: null,
        lokasi: null,
        nomorBukti: null,
        daftarEselon: null,
        rekapLayar: [],
    );

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-21',
            'bankKas' => null,
            'lokasi' => null,
            'nomorBukti' => null,
        ],
        $rows,
        'rekap',
        '140300',
        'LUKMAN FAUJI',
        '150155',
        'EKY SANDRA Y',
        '160001',
        'DIREKTUR UTAMA',
    );

    // Satu grup per kombinasi kode + bank + lokasi.
    expect(collect($out['grup_bank'])
        ->map(fn (array $grup): array => [$grup['kode_raw'], $grup['bank'], $grup['lokasi']])
        ->all())
        ->toBe([
            ['50A', 'BBD', 'KP2'],
            ['50A', 'BNI', 'KP2'],
            ['50A', 'BRI', 'KP2'],
            ['50D', 'BBD', 'KP2'],
            ['50D', 'BNI', 'KP2'],
            ['50D', 'BRI', 'KP2'],
        ]);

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

    expect($html)->toContain('REKAPITULASI PEMBAYARAN BIAYA MAKAN')
        ->and($html)->toContain('REKAPITULASI PEMBAYARAN BIAYA OPERASIONAL')
        ->and($html)->toContain('VIA BBD')
        ->and($html)->toContain('VIA BNI')
        ->and($html)->toContain('VIA BRI')
        ->and($html)->toContain('BANK : BBD (KP2)')
        ->and($html)->toContain('BANK : BNI (KP2)')
        ->and($html)->toContain('BANK : BRI (KP2)')
        ->and($html)->toContain('SUBTOTAL BBD (KP2)')
        ->and($html)->toContain('SUBTOTAL BNI (KP2)')
        ->and($html)->toContain('SUBTOTAL BRI (KP2)')
        ->and($html)->not->toContain('TOTAL GAJI SELURUH BANK')
        ->and($html)->not->toContain('TOTAL GAJI VIA');
});

test('bank tidak dipilih membuat rincian PDF dikelompokkan per kode dan bank', function () {
    $service = app(CollectingGajiService::class);

    $rows = $service->getRekapCetak(
        tanggalProsesGaji: '2025-03-21',
        bankKas: null,
        lokasi: null,
        nomorBukti: null,
        daftarEselon: null,
        rekapLayar: [],
    );

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-21',
            'bankKas' => null,
            'lokasi' => null,
            'nomorBukti' => null,
        ],
        $rows,
        'rincian',
        '140300',
        'LUKMAN FAUJI',
        '150155',
        'EKY SANDRA Y',
        '160001',
        'DIREKTUR UTAMA',
    );

    expect(collect($out['grup_bank'])->pluck('kode_raw')->unique()->values()->all())
        ->toBe(['50A', '50D'])
        ->and(collect($out['grup_bank'])->pluck('bank')->unique()->values()->all())
        ->toBe(['BBD', 'BNI', 'BRI']);

    expect($out)->not->toHaveKey('grand_total');

    $html = view('pdf.collecting-gaji', [
        'judulLines' => $out['judulLines'],
        'judul' => $out['judul'],
        'info' => $out['info'],
        'rows' => $out['rows'],
        'grup_bank' => $out['grup_bank'],
        'jenis' => 'rincian',
    ])->render();

    expect($html)->toContain('REKAPITULASI PEMBAYARAN BIAYA MAKAN')
        ->and($html)->toContain('REKAPITULASI PEMBAYARAN BIAYA OPERASIONAL')
        ->and($html)->toContain('VIA BBD')
        ->and($html)->toContain('VIA BNI')
        ->and($html)->toContain('VIA BRI')
        ->and($html)->toContain('BANK : BBD (KP2)')
        ->and($html)->toContain('BANK : BNI (KP2)')
        ->and($html)->toContain('BANK : BRI (KP2)')
        ->and($html)->toContain('COST CENTER :')
        ->and($html)->toContain('SUBTOTAL BBD (KP2)')
        ->and($html)->toContain('SUBTOTAL BNI (KP2)')
        ->and($html)->toContain('SUBTOTAL BRI (KP2)')
        ->and($html)->not->toContain('TOTAL GAJI SELURUH BANK')
        ->and($html)->not->toContain('TOTAL GAJI VIA');
});

test('judul dokumen multi bank memakai VIA SEMUA BANK tanpa daftar bank', function () {
    $service = app(CollectingGajiService::class);

    $rows = $service->getRekapCetak(
        tanggalProsesGaji: '2025-03-21',
        bankKas: null,
        lokasi: null,
        nomorBukti: null,
        daftarEselon: null,
        rekapLayar: [],
    );

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-21',
            'bankKas' => null,
            'lokasi' => null,
            'nomorBukti' => null,
        ],
        $rows,
        'rekap',
        '140300',
        'LUKMAN FAUJI',
        '150155',
        'EKY SANDRA Y',
        '160001',
        'DIREKTUR UTAMA',
    );

    // Judul dokumen tidak lagi menyebut daftar bank.
    expect($out['judulLines'][0])->toContain('VIA SEMUA BANK')
        ->and($out['judulLines'][1])->toBe('BULAN MARET TAHUN 2025')
        ->and($out['info']['bankNama'])->toBe('SEMUA BANK')
        ->and($out['judul'])->toContain('VIA SEMUA BANK')
        ->and($out['judul'])->not->toContain('BANK MANDIRI')
        ->and($out['judul'])->not->toContain('BANK NEGARA INDONESIA')
        ->and($out['judul'])->not->toContain('BANK RAKYAT INDONESIA');

    // Tiap lembar memakai judul sendiri sesuai kode + bank + lokasi.
    expect(collect($out['grup_bank'])->pluck('judul_lines')->map(fn ($lines) => $lines[0])->all())
        ->toBe([
            'REKAPITULASI PEMBAYARAN BIAYA MAKAN VIA BBD (KP2)',
            'REKAPITULASI PEMBAYARAN BIAYA MAKAN VIA BNI (KP2)',
            'REKAPITULASI PEMBAYARAN BIAYA MAKAN VIA BRI (KP2)',
            'REKAPITULASI PEMBAYARAN BIAYA OPERASIONAL VIA BBD (KP2)',
            'REKAPITULASI PEMBAYARAN BIAYA OPERASIONAL VIA BNI (KP2)',
            'REKAPITULASI PEMBAYARAN BIAYA OPERASIONAL VIA BRI (KP2)',
        ])
        ->and(collect($out['grup_bank'])->pluck('judul_lines')->map(fn ($lines) => $lines[1])->unique()->values()->all())
        ->toBe(['BULAN MARET TAHUN 2025']);
});

test('bank dan lokasi dipilih tetap dipecah per kode', function () {
    $service = app(CollectingGajiService::class);

    $rekap = $service->getRekapCostCenter(
        tanggalProsesGaji: '2025-03-21',
        bankKas: 'BRI',
        lokasi: 'KP2',
    );

    // Layar tidak perlu pecah per bank: kolom ada tapi null.
    expect($rekap['rows'][0]['bank_gaji'])->toBeNull();

    $rows = $service->getRekapCetak(
        tanggalProsesGaji: '2025-03-21',
        bankKas: 'BRI',
        lokasi: 'KP2',
        nomorBukti: null,
        daftarEselon: null,
        rekapLayar: $rekap['rows'],
    );

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-21',
            'bankKas' => 'BRI',
            'lokasi' => 'KP2',
            'nomorBukti' => null,
        ],
        $rows,
        'rekap',
        '140300',
        'LUKMAN FAUJI',
        '150155',
        'EKY SANDRA Y',
        '160001',
        'DIREKTUR UTAMA',
    );

    expect(collect($out['grup_bank'])->pluck('kode_raw')->all())
        ->toBe(['50A', '50D'])
        ->and($out)->not->toHaveKey('grand_total')
        ->and(collect($out['grup_bank'])->pluck('judul_lines')->map(fn ($lines) => $lines[0])->all())
        ->toBe([
            'REKAPITULASI PEMBAYARAN BIAYA MAKAN VIA BRI (KP2)',
            'REKAPITULASI PEMBAYARAN BIAYA OPERASIONAL VIA BRI (KP2)',
        ])
        ->and(collect($out['grup_bank'])->pluck('judul_lines')->map(fn ($lines) => $lines[1])->unique()->values()->all())
        ->toBe(['BULAN MARET TAHUN 2025']);
});

test('bank dipilih tanpa lokasi tetap membuat grup rekap per lokasi', function () {
    $service = app(CollectingGajiService::class);
    $rows = [
        [
            'org_echl' => '01',
            'lokasi' => 'KP1',
            'besar_gaji' => 100.0,
            'pihak_lain' => 10.0,
            'yang_bersangkutan' => 90.0,
        ],
        [
            'org_echl' => '01',
            'lokasi' => 'KP2',
            'besar_gaji' => 200.0,
            'pihak_lain' => 20.0,
            'yang_bersangkutan' => 180.0,
        ],
    ];

    $grup = $service->buildRekapPdfRowsPerGroup(
        $rows,
        [],
        perBank: false,
        perLokasi: true,
        bankTerpilih: 'BNI',
    );

    expect(collect($grup)->pluck('bank')->all())->toBe(['BNI', 'BNI'])
        ->and(collect($grup)->pluck('lokasi')->all())->toBe(['KP1', 'KP2'])
        ->and($grup[0]['rows'][0]['no'])->toBe(1)
        ->and($grup[1]['rows'][0]['no'])->toBe(1);

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-17',
            'bankKas' => 'BNI',
            'lokasi' => null,
            'nomorBukti' => null,
        ],
        $rows,
        'rekap',
        '140300',
        'LUKMAN FAUJI',
        '150155',
        'EKY SANDRA Y',
        '160001',
        'DIREKTUR UTAMA',
    );

    expect(collect($out['grup_bank'])->pluck('judul_lines')->map(fn ($lines) => $lines[0])->all())
        ->toHaveCount(2)
        ->and($out['grup_bank'][0]['judul_lines'][0])->toContain('VIA BNI (KP1)')
        ->and($out['grup_bank'][1]['judul_lines'][0])->toContain('VIA BNI (KP2)')
        ->and(collect($out['grup_bank'])->pluck('judul_lines')->map(fn ($lines) => $lines[1])->unique()->values()->all())
        ->toBe(['BULAN MARET TAHUN 2025']);
});

test('grup bank memakai baris yang sudah dipecah per bank dari repository', function () {
    $service = app(CollectingGajiService::class);

    // Tanpa grupkanBank semua bank menyatu di SQL, jadi kolom bank_gaji kosong.
    $tanpaGrup = $service->getRekapCostCenter(
        tanggalProsesGaji: '2025-03-21',
        bankKas: null,
    );

    expect(collect($tanpaGrup['rows'])->pluck('bank_gaji')->filter())->toBeEmpty();

    $denganGrup = $service->getRekapCostCenter(
        tanggalProsesGaji: '2025-03-21',
        bankKas: null,
        grupkanBank: true,
    );

    $bankTanpaGrup = collect($tanpaGrup['rows'])->sum('besar_gaji');
    $bankDenganGrup = collect($denganGrup['rows'])->sum('besar_gaji');

    // Pecahan per bank mengubah jumlah baris, bukan jumlah nominal.
    expect($denganGrup['rows'])->not->toBeEmpty()
        ->and($bankDenganGrup)->toBe($bankTanpaGrup)
        // Urutan baris mengikuti ORDER BY FD; yang dijamin hanya himpunannya.
        ->and(collect($denganGrup['rows'])->pluck('bank_gaji')->unique()->sort()->values()->all())
        ->toBe(['BBD', 'BNI', 'BRI'])
        ->and(collect($denganGrup['rows'])->pluck('c_cost')->filter())->toBeEmpty();
});

test('rekap multi kode/bank: tiap lembar halaman sendiri, TTD berulang, nomor reset', function () {
    $service = app(CollectingGajiService::class);

    $rows = $service->getRekapCetak(
        tanggalProsesGaji: '2025-03-21',
        bankKas: null,
        lokasi: null,
        nomorBukti: null,
        daftarEselon: null,
        rekapLayar: [],
    );

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-21',
            'bankKas' => null,
            'lokasi' => null,
            'nomorBukti' => null,
        ],
        $rows,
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

    $jumlahGrup = count($out['grup_bank']);

    expect($jumlahGrup)->toBe(6)
        // Grup lanjutan saja, tanpa halaman total.
        ->and(substr_count($html, 'class="page-break"'))->toBe($jumlahGrup - 1)
        // Judul lengkap diulang di tiap lembar.
        ->and(substr_count($html, '<h2>REKAPITULASI PEMBAYARAN'))->toBe($jumlahGrup)
        // TTD berulang di setiap lembar.
        ->and(substr_count($html, 'Disiapkan'))->toBe($jumlahGrup)
        // Halaman total seluruh bank sudah dihapus.
        ->and(substr_count($html, 'TOTAL GAJI SELURUH BANK'))->toBe(0);

    // Nomor urut restart dari 1 di tiap grup.
    foreach ($out['grup_bank'] as $grup) {
        expect($grup['rows'][0]['no'])->toBe(1);
    }

    // Minimal satu halaman PDF per grup kode/bank.
    $jumlahHalaman = preg_match_all('#/Type\s*/Page(?!s)#', $out['pdf']);

    expect($jumlahHalaman)->toBeGreaterThanOrEqual($jumlahGrup);
});

test('rincian multi kode/bank: tiap lembar halaman sendiri dan TTD berulang', function () {
    $service = app(CollectingGajiService::class);

    $rows = $service->getRekapCetak(
        tanggalProsesGaji: '2025-03-21',
        bankKas: null,
        lokasi: null,
        nomorBukti: null,
        daftarEselon: null,
        rekapLayar: [],
    );

    $out = app(GenerateCollectingGajiPdfAction::class)->handle(
        [
            'tanggalProsesGaji' => '2025-03-21',
            'bankKas' => null,
            'lokasi' => null,
            'nomorBukti' => null,
        ],
        $rows,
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

    expect($jumlahGrup)->toBe(6)
        // Grup lanjutan saja, tanpa page break di grup pertama dan tanpa halaman total.
        ->and(substr_count($html, 'class="page-break"'))->toBe($jumlahGrup - 1)
        ->and(substr_count($html, '<h2>REKAPITULASI PEMBAYARAN'))->toBe($jumlahGrup)
        ->and(substr_count($html, 'Disiapkan'))->toBe($jumlahGrup)
        ->and(substr_count($html, 'TOTAL GAJI SELURUH BANK'))->toBe(0);

    // Minimal satu halaman per grup kode/bank.
    $jumlahHalaman = preg_match_all('#/Type\s*/Page(?!s)#', $out['pdf']);

    expect($jumlahHalaman)->toBeGreaterThanOrEqual($jumlahGrup);
});

test('rincian difilter per c_cost saat cetak', function () {
    $tanggal = '2025-03-21';
    $nomorBukti = '25/03/BG/90001';

    DB::table('vempsalpayemp')->insert([
        [
            'i_emp' => 'TESTSALPAY1',
            'd_proc_gaji' => $tanggal,
            'i_jour' => $nomorBukti,
            'c_org_asal' => 'CF6300',
            'c_org_cur' => 'CF6300',
            'c_cost' => '50A',
            'c_bank_gaji' => 'BRI',
            'c_emp_payloc' => 'KP2',
            'v_emp_tunjgaji' => 100000,
            'v_emp_potgaji' => 0,
        ],
        [
            'i_emp' => 'TESTSALPAY2',
            'd_proc_gaji' => $tanggal,
            'i_jour' => $nomorBukti,
            'c_org_asal' => 'CF6300',
            'c_org_cur' => 'CF6300',
            'c_cost' => '50D',
            'c_bank_gaji' => 'BRI',
            'c_emp_payloc' => 'KP2',
            'v_emp_tunjgaji' => 200000,
            'v_emp_potgaji' => 0,
        ],
    ]);

    $repository = app(VempSalPayEmpRepository::class);

    $rows = $repository->findByCostCenter(
        tanggalProsesGaji: $tanggal,
        orgCur: 'CF6300',
        bankKas: 'BRI',
        lokasi: 'KP2',
        nomorBukti: $nomorBukti,
        cCost: '50A',
    );

    expect($rows)->toHaveCount(1)
        ->and($rows->first()->nik)->toBe('TESTSALPAY1');

    $tanpaFilterKode = $repository->findByCostCenter(
        tanggalProsesGaji: $tanggal,
        orgCur: 'CF6300',
        bankKas: 'BRI',
        lokasi: 'KP2',
        nomorBukti: $nomorBukti,
    );

    expect($tanpaFilterKode)->toHaveCount(2);
});
