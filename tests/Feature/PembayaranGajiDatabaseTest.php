<?php

use App\Models\TmCashout;
use App\Models\TmCashoutItem;
use App\Models\Tmempsalpay;
use App\Models\Trbank;
use App\Models\Trbankgaji;
use App\Models\Trorg;
use App\Models\Trorgid;
use App\Models\Trpaymentseq;
use App\Models\Vempsalpaylist;
use App\Repositories\TmempSalPayRepository;
use App\Repositories\TrpaymentseqRepository;
use App\Services\PembayaranGajiService;
use Database\Seeders\PembayaranGajiSeeder;
use Database\Seeders\TrbankgajiSeeder;
use Database\Seeders\TrorgidSeeder;
use Database\Seeders\VempsalpaylistSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;

uses(RefreshDatabase::class);

it('creates all pembayaran gaji tables successfully', function () {
    expect(Schema::hasTable('trpaymentseq'))->toBeTrue();
    expect(Schema::hasTable('tmcashout'))->toBeTrue();
    expect(Schema::hasTable('tmcashoutitem'))->toBeTrue();
    expect(Schema::hasTable('trbank'))->toBeTrue();
    expect(Schema::hasTable('trbankaccttype'))->toBeTrue();
    expect(Schema::hasTable('tmcoh'))->toBeTrue();
    expect(Schema::hasTable('tmgirocek'))->toBeTrue();
    expect(Schema::hasTable('trpay'))->toBeTrue();
    expect(Schema::hasTable('tmowner'))->toBeTrue();
    expect(Schema::hasTable('trorgid'))->toBeTrue();
    expect(Schema::hasTable('trbankgaji'))->toBeTrue();
    expect(Schema::hasTable('vempsalpaylist'))->toBeTrue();
    expect(Schema::hasTable('trorg'))->toBeTrue();
    expect(Schema::hasTable('tmempsalpay'))->toBeTrue();
});

it('creates a payment sequence without timestamp columns', function () {
    $noBukti = app(TrpaymentseqRepository::class)
        ->generateNextNoBukti('2026-12-30', 'CO', 'BB');

    expect($noBukti)->toBe('BB-2612-00001')
        ->and(Schema::hasColumn('trpaymentseq', 'created_at'))->toBeFalse()
        ->and(Trpaymentseq::query()->where('c_genseq', 'BB2612')->value('i_genseq'))->toBe(1);
});

it('increments the sequence for the selected month only', function () {
    Trpaymentseq::query()->insert([
        ['c_org_id' => 'CO', 'c_genseq' => 'BB2604', 'i_genseq' => 43],
        ['c_org_id' => 'CO', 'c_genseq' => 'BB2605', 'i_genseq' => 14],
    ]);

    $repository = app(TrpaymentseqRepository::class);
    $preview = $repository->getNextSequence('2026-05-31', 'CO', 'BB');
    $noBukti = $repository->generateNextNoBukti('2026-05-31', 'CO', 'BB');

    expect($preview)->toBe('BB-2605-00015')
        ->and($noBukti)->toBe('BB-2605-00015')
        ->and(Trpaymentseq::query()->where('c_genseq', 'BB2605')->value('i_genseq'))->toBe(15)
        ->and(Trpaymentseq::query()->where('c_genseq', 'BB2604')->value('i_genseq'))->toBe(43);
});

it('ensures no pembayaran gaji tables have an id column', function () {
    $tables = [
        'trpaymentseq',
        'tmcashout',
        'tmcashoutitem',
        'trbank',
        'trbankaccttype',
        'tmcoh',
        'tmgirocek',
        'trpay',
        'tmowner',
        'trorgid',
        'trbankgaji',
        'vempsalpaylist',
        'trorg',
        'tmempsalpay',
    ];

    foreach ($tables as $table) {
        expect(Schema::hasColumn($table, 'id'))
            ->toBeFalse("Table {$table} should not have an id column");
    }
});

it('does not multiply salary totals when organization lookup rows are duplicated', function () {
    Schema::table('trorg', function (Blueprint $table) {
        $table->dropUnique(['c_org_cur']);
    });

    Trorg::query()->insert([
        ['c_org_cur' => 'DUP01', 'n_org' => 'Nama Lama'],
        ['c_org_cur' => 'DUP01', 'n_org' => 'Nama Baru'],
        ['c_org_cur' => 'DUP02', 'n_org' => 'Unit Tunggal'],
        ['c_org_cur' => 'DUP02', 'n_org' => 'Unit Tunggal'],
        ['c_org_cur' => 'DUP03', 'n_org' => 'Divisi Detail Part Manufacturing '],
        ['c_org_cur' => 'DUP03', 'n_org' => 'DIVISI DETAIL PART MANUFACTURING'],
    ]);

    Tmempsalpay::query()->insert([
        [
            'd_proc_gaji' => '2026-05-31',
            'c_org_cur' => 'DUP01',
            'i_inv_gaji' => 'INV-DUP01',
            'c_bank_gaji' => 'BBD',
            'c_emp_payloc' => '01',
            'c_cost' => '50A',
            'v_emp_tunjgaji' => 1000,
            'v_emp_potgaji' => 100,
        ],
        [
            'd_proc_gaji' => '2026-05-31',
            'c_org_cur' => 'DUP02',
            'i_inv_gaji' => 'INV-DUP02',
            'c_bank_gaji' => 'BBD',
            'c_emp_payloc' => '01',
            'c_cost' => '50A',
            'v_emp_tunjgaji' => 2000,
            'v_emp_potgaji' => 200,
        ],
        [
            'd_proc_gaji' => '2026-05-31',
            'c_org_cur' => 'DUP03',
            'i_inv_gaji' => 'INV-DUP03',
            'c_bank_gaji' => 'BBD',
            'c_emp_payloc' => '01',
            'c_cost' => '50A',
            'v_emp_tunjgaji' => 3000,
            'v_emp_potgaji' => 300,
        ],
    ]);

    $rows = app(TmempSalPayRepository::class)
        ->getRincianGaji('2026-05-31', 'BBD')
        ->keyBy('unit_org');

    expect($rows)->toHaveCount(3)
        ->and($rows['DUP01']->nama_unit)->toBe('DUP01')
        ->and((float) $rows['DUP01']->besar_gaji)->toBe(1000.0)
        ->and($rows['DUP02']->nama_unit)->toBe('Unit Tunggal')
        ->and((float) $rows['DUP02']->besar_gaji)->toBe(2000.0)
        ->and(strtoupper(trim($rows['DUP03']->nama_unit)))
        ->toBe('DIVISI DETAIL PART MANUFACTURING')
        ->and((float) $rows['DUP03']->besar_gaji)->toBe(3000.0);
});

it('seeds master and reference data for pembayaran gaji', function () {
    $this->seed(PembayaranGajiSeeder::class);

    expect(Trbank::query()->count())->toBeGreaterThanOrEqual(4);
    expect(Trbank::query()->where('c_bank', 'BCA')->exists())->toBeTrue();
    expect(Trpaymentseq::query()->where('c_genseq', 'BB2605')->exists())->toBeTrue();
    expect(Trbankgaji::query()->where('c_bank_gaji', 'BNI')->exists())->toBeTrue();
    expect(Vempsalpaylist::query()->count())->toBe(800);
});

it('can create and relate tmcashout and tmcashoutitem', function () {
    $header = TmCashout::query()->create([
        'c_org_payrecpt' => 'KU0000',
        'i_inv_payrecpt' => 'BB-202605-00001',
        'c_inv_payrecpt' => 'MGJ',
        'd_inv_payrecpt' => '2026-05-31',
        'e_inv_payrecpt' => 'Pembayaran Gaji Mei 2026',
        'c_busassc' => '130008',
        'c_org_id' => 'CO',
        'c_cy_acct' => 'IDR',
        'v_inv_payrecpt' => 150000000.00,
    ]);

    $item = TmCashoutItem::query()->create([
        'c_org_payrecpt' => 'KU0000',
        'i_inv_payrecpt' => 'BB-202605-00001',
        'c_org_ref' => '50H00',
        'i_inv_payrecref' => 'INV-001',
        'c_org_req' => '50H00',
        'c_cost' => 'CF1',
        'c_inv_pay' => 'JKT',
        'd_inv' => '2026-05-31',
        'c_pay' => 'TRF',
        'c_bank' => 'BCA',
        'i_bank_acct' => '0012399881',
        'c_bank_accttype' => '01',
        'c_cy_acct' => 'IDR',
        'c_cy' => 'IDR',
        'v_inv' => 150000000.00,
        'v_cy_conv' => 1.0,
        'v_inv_payrecpt' => 150000000.00,
        'v_idr' => 150000000.00,
        'c_cost_dbcr' => 'D',
        'v_inv_srce' => 150000000.00,
    ]);

    expect($header->items)->toHaveCount(1);
    expect($item->cashout->i_inv_payrecpt)->toBe('BB-202605-00001');
});

it('creates transfer pembayaran gaji with TR prefix and updates sequence', function () {
    $this->seed(PembayaranGajiSeeder::class);

    // Create test tmempsalpay row
    Tmempsalpay::query()->create([
        'd_proc_gaji' => '2026-05-31',
        'c_org_cur' => '50H00',
        'i_inv_gaji' => 'INV-001',
        'c_bank_gaji' => 'BCA',
        'c_emp_payloc' => 'JKT',
        'c_cost' => 'CF1',
        'c_sal_paystat' => '-',
        'c_org_payrecpt' => '-',
        'i_inv_payrecpt' => '-',
        'v_emp_tunjgaji' => 10000000.00,
        'v_emp_potgaji' => 1000000.00,
        'v_emp_gaji' => 9000000.00,
    ]);

    $service = app(PembayaranGajiService::class);

    $headerData = [
        'nomor_bukti' => 'INV-001',
        'tgl_proses' => '2026-05-31',
        'tgl_bukti_media' => '2026-05-31',
        'no_bukti_media_prefix' => 'KU0000',
        'bank_kode' => 'BCA',
        'uraian_pembayaran' => 'Uji Pembayaran Gaji',
        'cara_pembayaran' => 'TRF',
        'pj_kode' => '130008',
        'rek_val' => 'IDR',
        'rek_bayar_no' => '0012399881',
        'rek_bayar_bank_kode' => 'BCA',
        'rek_bayar_jenis_kode' => '01',
    ];

    $rincian = [
        [
            'unit_org' => '50H00',
            'nama_unit' => 'DIVISI TI',
            'via' => 'BCA',
            'besar_gaji' => 10000000.00,
            'potongan' => 1000000.00,
            'jumlah_dibayar' => 9000000.00,
            'i_inv_gaji' => 'INV-001',
            'c_cost' => 'CF1',
            'c_emp_payloc' => 'JKT',
        ],
    ];

    $cashout = $service->createPembayaranGaji($headerData, $rincian, 'testuser');

    expect($cashout->i_inv_payrecpt)->toBe('TR-2605-00001');
    expect($cashout->v_inv_payrecpt)->toEqual(9000000.00);

    // Check item
    $items = TmCashoutItem::query()->where('i_inv_payrecpt', 'TR-2605-00001')->get();
    expect($items)->toHaveCount(1);
    expect($items->first()->v_inv_payrecpt)->toEqual(9000000.00);

    // Check tmempsalpay status updated
    $salpay = Tmempsalpay::query()->where('i_inv_gaji', 'INV-001')->first();
    expect($salpay->c_sal_paystat)->toBe('TRN');
    expect($salpay->i_inv_payrecpt)->toBe('TR-2605-00001');

    // Test delete rollback
    $service->deletePembayaranGaji('TR-2605-00001');
    expect(TmCashout::query()->where('i_inv_payrecpt', 'TR-2605-00001')->exists())->toBeFalse();
    expect(TmCashoutItem::query()->where('i_inv_payrecpt', 'TR-2605-00001')->exists())->toBeFalse();

    $salpay->refresh();
    expect($salpay->c_sal_paystat)->toBe('-');
});

it('creates non-transfer pembayaran gaji with BB prefix', function () {
    $this->seed(PembayaranGajiSeeder::class);

    Tmempsalpay::query()->create([
        'd_proc_gaji' => '2026-05-31',
        'c_org_cur' => '50H00',
        'i_inv_gaji' => 'INV-001',
        'c_bank_gaji' => 'BCA',
        'c_emp_payloc' => 'JKT',
        'c_cost' => 'CF1',
        'c_sal_paystat' => '-',
        'c_org_payrecpt' => '-',
        'i_inv_payrecpt' => '-',
        'v_emp_tunjgaji' => 10000000.00,
        'v_emp_potgaji' => 1000000.00,
        'v_emp_gaji' => 9000000.00,
    ]);

    $service = app(PembayaranGajiService::class);

    $headerData = [
        'nomor_bukti' => 'INV-001',
        'tgl_proses' => '2026-05-31',
        'tgl_bukti_media' => '2026-05-31',
        'no_bukti_media_prefix' => 'KU0000',
        'bank_kode' => 'BCA',
        'uraian_pembayaran' => 'Uji Pembayaran Gaji',
        'cara_pembayaran' => 'CHK',
        'pj_kode' => '130008',
        'rek_val' => 'IDR',
        'rek_bayar_no' => '0012399881',
        'rek_bayar_bank_kode' => 'BCA',
        'rek_bayar_jenis_kode' => '01',
    ];

    $rincian = [
        [
            'unit_org' => '50H00',
            'nama_unit' => 'DIVISI TI',
            'via' => 'BCA',
            'besar_gaji' => 10000000.00,
            'potongan' => 1000000.00,
            'jumlah_dibayar' => 9000000.00,
            'i_inv_gaji' => 'INV-001',
            'c_cost' => 'CF1',
            'c_emp_payloc' => 'JKT',
        ],
    ];

    $cashout = $service->createPembayaranGaji($headerData, $rincian, 'testuser');

    expect($cashout->i_inv_payrecpt)->toBe('BB-2605-00001');

    $item = TmCashoutItem::query()
        ->where('i_inv_payrecpt', 'BB-2605-00001')
        ->first();

    expect($item)->not->toBeNull();
    expect($item->c_pay)->toBe('CHK');

    $service->deletePembayaranGaji('BB-2605-00001');

    expect(TmCashout::query()->where('i_inv_payrecpt', 'BB-2605-00001')->exists())->toBeFalse();
    expect(TmCashoutItem::query()->where('i_inv_payrecpt', 'BB-2605-00001')->exists())->toBeFalse();
});

it('can run individual seeders independently', function () {
    $this->seed(TrorgidSeeder::class);
    expect(Trorgid::query()->count())->toBe(1);

    $this->seed(TrbankgajiSeeder::class);
    expect(Trbankgaji::query()->count())->toBe(4);

    $this->seed(VempsalpaylistSeeder::class);
    expect(Vempsalpaylist::query()->count())->toBe(800);
});
