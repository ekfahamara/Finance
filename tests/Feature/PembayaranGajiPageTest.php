<?php

use App\Actions\PembayaranGaji\GeneratePembayaranGajiPdfAction;
use App\Filament\Pages\PembayaranGaji;
use App\Models\TmCashout;
use App\Models\TmCashoutItem;
use App\Models\Tmempsalpay;
use App\Models\User;
use Database\Seeders\PembayaranGajiSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(PembayaranGajiSeeder::class);

    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    Tmempsalpay::query()->create([
        'd_proc_gaji' => '2026-05-31',
        'c_org_cur' => '50H00',
        'i_inv_gaji' => 'INV-2026-001',
        'c_bank_gaji' => 'BCA',
        'c_emp_payloc' => '01',
        'v_emp_tunjgaji' => 50000000.00,
        'v_emp_potgaji' => 2500000.00,
        'v_emp_gaji' => 47500000.00,
    ]);
});

it('renders the pembayaran gaji page successfully', function () {
    Livewire::test(PembayaranGaji::class)
        ->assertSuccessful()
        ->assertSee('Pembayaran Gaji')
        ->assertSee('Rincian Gaji (Rekap per Unit Organisasi)');
});

it('initializes with default sequence and values', function () {
    Livewire::test(PembayaranGaji::class)
        ->assertSet('data.no_bukti_media_prefix', 'KU0000')
        ->assertSet('data.rek_no', 'TERLAMPIR')
        ->assertSet('data.rek_val', 'IDR')
        ->assertSet('data.pj_kode', '')
        ->assertSet('data.pj_nama', '')
        ->assertSet('data.cara_pembayaran', 'TRF');
});

it('loads responsible person name from master when NIK is entered', function () {
    Livewire::test(PembayaranGaji::class)
        ->set('data.pj_kode', '130008')
        ->assertSet('data.pj_nama', 'BAGIAN PEMBAYARAN GAJI (CASHOUT)');
});

it('loads rincian gaji when bukti gaji is selected', function () {
    Livewire::test(PembayaranGaji::class)
        ->call('pilihBuktiGaji', '2026-05-31', 'BCA', 'BANK CENTRAL ASIA TBK')
        ->assertSet('data.tgl_proses', '2026-05-31')
        ->assertSet('data.uraian_pembayaran', 'Pembayaran Gaji Karyawan Mei 2026')
        ->assertSet('data.bank_kode', 'BCA')
        ->assertSet('data.bank_nama', 'BANK CENTRAL ASIA TBK')
        ->assertCount('rincianGaji', 1);
});

it('updates the default payment description when the process date changes', function () {
    Livewire::test(PembayaranGaji::class)
        ->set('data.tgl_proses', '2026-06-30')
        ->assertSet('data.uraian_pembayaran', 'Pembayaran Gaji Karyawan Juni 2026');
});

it('preserves a manually entered payment description when the process date changes', function () {
    Livewire::test(PembayaranGaji::class)
        ->set('data.uraian_pembayaran', 'Pembayaran khusus')
        ->set('data.tgl_proses', '2026-06-30')
        ->assertSet('data.uraian_pembayaran', 'Pembayaran khusus');
});

it('updates form fields through modal selection handlers', function () {
    Livewire::test(PembayaranGaji::class)
        ->call('pilihPon', 'GS', '001', '01', 'Pengembangan N219')
        ->assertSet('data.pon_no', 'GS')
        ->assertSet('data.pon_seq', '001')
        ->assertSet('data.pon_sub', '01')
        ->assertSet('data.pon_ket', 'Pengembangan N219')
        ->call('pilihRekBayar', '0012399881', 'BANK CENTRAL ASIA TBK', 'BCA', 'IDR', '01')
        ->assertSet('data.rek_bayar_no', '0012399881')
        ->assertSet('data.rek_bayar_nama', 'BANK CENTRAL ASIA TBK')
        ->assertSet('data.rek_val', 'IDR')
        ->call('pilihGiro', 'BG-2605-00101')
        ->assertSet('data.no_giro_cek', 'BG-2605-00101')
        ->call('pilihPj', '130008', 'BAGIAN PEMBAYARAN GAJI (CASHOUT)')
        ->assertSet('data.pj_kode', '130008')
        ->assertSet('data.pj_nama', 'BAGIAN PEMBAYARAN GAJI (CASHOUT)')
        ->call('pilihBankTujuan', 'BANK CENTRAL ASIA TBK')
        ->assertSet('data.bank_tujuan', 'BANK CENTRAL ASIA TBK');
});

it('inserts cashout transaction and detail items into database', function () {
    Livewire::test(PembayaranGaji::class)
        ->call('pilihBuktiGaji', '2026-05-31', 'BCA', 'BANK CENTRAL ASIA TBK')
        ->call('pilihRekBayar', '0012399881', 'BANK CENTRAL ASIA TBK', 'BCA', 'IDR', '01')
        ->set('data.uraian_pembayaran', 'Pembayaran Gaji Bulan Mei 2026')
        ->call('insert');

    expect(TmCashout::query()->count())->toBe(1);
    expect(TmCashoutItem::query()->count())->toBe(1);

    $cashout = TmCashout::query()->first();
    expect($cashout->c_org_payrecpt)->toBe('KU0000');
    expect($cashout->v_inv_payrecpt)->toEqual(47500000.00);
});

it('opens form nota transfer when print action is triggered', function () {
    Livewire::test(PembayaranGaji::class)
        ->call('pilihBuktiGaji', '2026-05-31', 'BCA', 'BANK CENTRAL ASIA TBK')
        ->call('print')
        ->assertSet('showFormNotaTransferModal', true)
        ->assertSet('showPrintModal', false);
});

it('shows cash-out voucher after form nota transfer is confirmed', function () {
    Livewire::test(PembayaranGaji::class)
        ->call('pilihBuktiGaji', '2026-05-31', 'BCA', 'BANK CENTRAL ASIA TBK')
        ->set('data.cara_pembayaran', 'CHK')
        ->call('print')
        ->set('formNotaTransferData.operator_nik', '130008')
        ->set('formNotaTransferData.operator_nama', 'BAGIAN PEMBAYARAN GAJI (CASHOUT)')
        ->set('formNotaTransferData.operator_jabatan', 'KASUBDIV')
        ->set('formNotaTransferData.originator_nik', '130009')
        ->set('formNotaTransferData.originator_nama', 'ORIGINATOR TEST')
        ->set('formNotaTransferData.nama_penerima', 'PENERIMA TEST')
        ->set('formNotaTransferData.no_rekening', '1234567890')
        ->set('formNotaTransferData.nama_alamat_bank', 'BANK TEST JAKARTA')
        ->call('konfirmasiFormNotaTransfer')
        ->assertSet('showFormNotaTransferModal', false)
        ->assertSet('showPrintModal', true)
        ->assertSee('KU0000 - BB-')
        ->assertSee('AC000 - INV-2026-001')
        ->assertSee('BAGIAN PEMBAYARAN GAJI (CASHOUT) (130008)')
        ->assertSee('Cara Pembayaran : CHK')
        ->assertSee('Cek/Giro No. - dari Rek. No. - (IDR)')
        ->assertSee('Tanggal :')
        ->assertSee('Unit Org. / Nomor Ref./Item')
        ->assertSee('TERLAMPIR')
        ->assertDontSee('Total Pembayaran Gaji')
        ->assertSee('PENERIMA')
        ->assertSee('KASIR')
        ->assertSee('Bandung, '.now('Asia/Jakarta')->format('d-m-Y'));
});

it('shows nota transfer preview after form nota transfer is confirmed for transfer payment', function () {
    Livewire::test(PembayaranGaji::class)
        ->call('pilihBuktiGaji', '2026-05-31', 'BCA', 'BANK CENTRAL ASIA TBK')
        ->call('pilihPon', 'GS', '001', '01', 'PROJECT TEST')
        ->call('print')
        ->set('formNotaTransferData.operator_nik', '130008')
        ->set('formNotaTransferData.operator_nama', 'OPERATOR TEST')
        ->set('formNotaTransferData.operator_jabatan', 'KASUBDIV')
        ->set('formNotaTransferData.originator_nik', '130009')
        ->set('formNotaTransferData.originator_nama', 'ORIGINATOR TEST')
        ->set('formNotaTransferData.nama_penerima', 'PENERIMA TEST')
        ->set('formNotaTransferData.no_rekening', '1234567890')
        ->set('formNotaTransferData.nama_alamat_bank', 'BANK TEST JAKARTA')
        ->set('formNotaTransferData.berita_penerima', 'BERITA TEST')
        ->set('formNotaTransferData.bank_koresponden', 'BANK KORESPONDEN TEST')
        ->call('konfirmasiFormNotaTransfer')
        ->assertSet('showFormNotaTransferModal', false)
        ->assertSet('showPrintModal', true)
        ->assertSee('Cetak Nota Transfer')
        ->assertSee('Nota Transfer / Transfer Note')
        ->assertSee('Kode PON / PON Code')
        ->assertSee('GS')
        ->assertSee('(TRA) Transfer dengan kawat / Cable Transfer')
        ->assertSee('✓')
        ->assertSee('Kode Organisasi / Org. Code')
        ->assertSee('KU0000')
        ->assertSee('Cap dan Tanda tangan Pejabat')
        ->assertSee('FORM KU_TRF02')
        ->assertSee('7. Nama dan Alamat Penerima')
        ->assertSee('12. Nilai transferan')
        ->assertSee('14. Perincian / Details')
        ->assertSee('• Bukti Gaji')
        ->assertSee('PENERIMA TEST')
        ->assertSee('1234567890')
        ->assertSee('BANK TEST JAKARTA')
        ->assertSee('BERITA TEST')
        ->assertSee('BANK KORESPONDEN TEST')
        ->assertDontSee('Cara Pembayaran : CHK');
});

it('keeps form nota transfer open when required data is missing', function () {
    Livewire::test(PembayaranGaji::class)
        ->call('pilihBuktiGaji', '2026-05-31', 'BCA', 'BANK CENTRAL ASIA TBK')
        ->call('print')
        ->call('konfirmasiFormNotaTransfer')
        ->assertSet('showFormNotaTransferModal', true)
        ->assertSet('showPrintModal', false);
});

it('generates bukti kas/bank pdf for non-transfer payment', function () {
    $action = app(GeneratePembayaranGajiPdfAction::class);

    $out = $action->handle(
        [
            'tgl_bukti_media' => '2026-05-31',
            'tgl_proses' => '2026-05-31',
            'no_bukti_media' => 'BB-2605-00001',
            'no_bukti_media_prefix' => 'KU0000',
            'nomor_bukti' => 'INV-2026-001',
            'c_org_id' => 'CO',
            'pon_no' => 'GS',
            'pon_seq' => '001',
            'pon_sub' => '01',
            'pon_ket' => 'PROJECT TEST',
            'bank_kode' => 'BCA',
            'uraian_pembayaran' => 'Pembayaran Gaji Test',
            'cara_pembayaran' => 'CHK',
            'rek_bayar_no' => '0012399881',
            'no_giro_cek' => 'BG-001',
        ],
        [
            ['unit_org' => '50H00', 'nama_unit' => 'UNIT TEST', 'via' => 'BCA', 'besar_gaji' => 50000000, 'potongan' => 2500000, 'jumlah_dibayar' => 47500000, 'i_inv_gaji' => 'INV-2026-001', 'c_cost' => '510000'],
            ['unit_org' => '50H00', 'nama_unit' => 'UNIT TEST 2', 'via' => 'BCA', 'besar_gaji' => 10000000, 'potongan' => 0, 'jumlah_dibayar' => 10000000, 'i_inv_gaji' => 'INV-2026-002', 'c_cost' => '510001'],
        ],
        [
            'jenis_transfer' => 'TRA',
            'operator_nik' => '130008',
            'operator_nama' => 'OPERATOR TEST',
            'operator_jabatan' => 'KASUBDIV',
            'originator_nik' => '130009',
            'originator_nama' => 'ORIGINATOR TEST',
            'nama_penerima' => 'PENERIMA TEST',
            'no_rekening' => '1234567890',
            'nama_alamat_bank' => 'BANK TEST',
        ],
        57500000.0,
        'TESTUSER'
    );

    expect($out['pdf'])->not->toBeEmpty()
        ->and($out['filename'])->toContain('Bukti_Gaji_')
        ->and($out['template'])->toBe('pdf.pembayaran-gaji')
        ->and($out['judul'])->toBe('BUKTI KAS/BANK PENGELUARAN')
        ->and($out['info']['nomor'])->toBe('KU0000 - BB-2605-00001')
        ->and($out['info']['nomor_transaksi'])->toBe('AC000 - INV-2026-001')
        ->and($out['info']['kode_organisasi'])->toBe('KU0000')
        ->and($out['info']['kode_pon'])->toBe('GS 001 01 PROJECT TEST')
        ->and($out['info']['pon_pgm'])->toBe('GS')
        ->and($out['info']['pon_pgm_sub'])->toBe('001')
        ->and($out['info']['pon_pgm_versi'])->toBe('01')
        ->and($out['info']['dibayarkan_kepada'])->toBe('OPERATOR TEST (130008)')
        ->and($out['info']['rek_sumber'])->toBe('0012399881')
        ->and($out['info']['tanggal_cetak'])->toBe(now('Asia/Jakarta')->format('d-m-Y'))
        ->and($out['info']['uang_sejumlah'])->toBe(57500000.0)
        ->and($out['info']['terbilang'])->toBe('Lima Puluh Tujuh Juta Lima Ratus Ribu Rupiah')
        ->and($out['info']['jumlah_terbilang'])->toBe('Lima Puluh Tujuh Juta Lima Ratus Ribu Rupiah')
        ->and($out['info']['bukti_pendukung'])->toBe(['INV-2026-001', 'INV-2026-002'])
        ->and($out['rows'])->toHaveCount(1)
        ->and($out['rows'][0]['unit_org'])->toBe('TERLAMPIR')
        ->and($out['rows'][0]['nomor_ref'])->toBe('TERLAMPIR')
        ->and($out['rows'][0]['coa'])->toBe('510000, 510001')
        ->and($out['rows'][0]['uraian'])->toBe('Pembayaran Gaji Test')
        ->and($out['rows'][0]['nilai_transaksi'])->toBe(57500000.0)
        ->and($out['rows'][0]['jumlah'])->toBe(57500000.0)
        ->and($out['rows'][0]['kurs'])->toBe('IDR');
});

it('generates nota transfer pdf for transfer payment', function () {
    $action = app(GeneratePembayaranGajiPdfAction::class);

    $out = $action->handle(
        [
            'tgl_bukti_media' => '2026-05-31',
            'tgl_proses' => '2026-05-31',
            'no_bukti_media' => 'TR-2605-00001',
            'no_bukti_media_prefix' => 'KU0000',
            'nomor_bukti' => 'INV-2026-001',
            'c_org_id' => 'CO',
            'pon_no' => 'GS',
            'pon_seq' => '001',
            'pon_sub' => '01',
            'pon_ket' => 'PROJECT TEST',
            'bank_kode' => 'BCA',
            'uraian_pembayaran' => 'Pembayaran Gaji Test',
            'cara_pembayaran' => 'TRF',
            'rek_bayar_no' => '0012399881',
            'no_giro_cek' => 'BG-001',
        ],
        [
            ['unit_org' => '50H00', 'nama_unit' => 'UNIT TEST', 'via' => 'BCA', 'besar_gaji' => 50000000, 'potongan' => 2500000, 'jumlah_dibayar' => 47500000, 'i_inv_gaji' => 'INV-2026-001', 'c_cost' => '510000'],
            ['unit_org' => '50H00', 'nama_unit' => 'UNIT TEST 2', 'via' => 'BCA', 'besar_gaji' => 10000000, 'potongan' => 0, 'jumlah_dibayar' => 10000000, 'i_inv_gaji' => 'INV-2026-002', 'c_cost' => '510001'],
        ],
        [
            'jenis_transfer' => 'TRA',
            'operator_nik' => '130008',
            'operator_nama' => 'OPERATOR TEST',
            'operator_jabatan' => 'KASUBDIV',
            'originator_nik' => '130009',
            'originator_nama' => 'ORIGINATOR TEST',
            'nama_penerima' => 'PENERIMA TEST',
            'no_rekening' => '1234567890',
            'nama_alamat_bank' => 'BANK TEST',
        ],
        57500000.0,
        'TESTUSER'
    );

    expect($out['pdf'])->not->toBeEmpty()
        ->and($out['filename'])->toContain('Bukti_Gaji_')
        ->and($out['template'])->toBe('pdf.nota-transfer')
        ->and($out['judul'])->toBe('BUKTI PEMBAYARAN GAJI')
        ->and($out['info']['nomor'])->toBe('KU0000 - TR-2605-00001')
        ->and($out['info']['no_nota'])->toBe('TR-2605-00001')
        ->and($out['info']['jenis_transfer'])->toBe('TRA')
        ->and($out['info']['kode_organisasi'])->toBe('KU0000')
        ->and($out['info']['pon_pgm'])->toBe('GS')
        ->and($out['info']['pon_pgm_sub'])->toBe('001')
        ->and($out['info']['pon_pgm_versi'])->toBe('01')
        ->and($out['info']['terbilang'])->toBe('Lima Puluh Tujuh Juta Lima Ratus Ribu Rupiah')
        ->and($out['info']['jumlah_terbilang'])->toBe('Lima Puluh Tujuh Juta Lima Ratus Ribu Rupiah')
        ->and($out['rows'])->toHaveCount(2)
        ->and($out['rows'][0]['no'])->toBe(1)
        ->and($out['rows'][0]['unit_org'])->toBe('50H00')
        ->and($out['rows'][0]['nama_unit'])->toBe('UNIT TEST')
        ->and($out['rows'][0]['jumlah_dibayar'])->toBe(47500000.0)
        ->and($out['rows'][1]['no'])->toBe(2)
        ->and($out['rows'][1]['nama_unit'])->toBe('UNIT TEST 2')
        ->and($out['rows'][1]['jumlah_dibayar'])->toBe(10000000.0);
});

it('renders target nota transfer form with merged sections and total-only details', function () {
    $html = view('pdf.nota-transfer', [
        'info' => [
            'pon_pgm' => 'PGM-UNIK',
            'pon_pgm_sub' => 'SUB-UNIK',
            'pon_pgm_versi' => 'VER-UNIK',
            'jenis_transfer' => 'TRA',
            'kode_organisasi' => 'KU0000',
            'biaya_bank' => 'BENEFICIARY',
            'valuta' => 'IDR',
            'pj_nama' => 'PEJABAT TEST',
            'pj_kode' => '130008',
        ],
        'rows' => [
            [
                'no' => 1,
                'unit_org' => 'UNIT-UNIK',
                'nama_unit' => 'NAMA-UNIT-UNIK',
                'jumlah_dibayar' => 1000,
            ],
        ],
        'total' => ['jumlah_dibayar' => 1000],
    ])->render();

    expect($html)
        ->toContain('PGM-UNIK')
        ->toContain('SUB-UNIK')
        ->toContain('VER-UNIK')
        ->toContain('KU0000')
        ->toContain('✓')
        ->toContain('class="nt-combined"')
        ->toContain('7. Nama dan Alamat Penerima')
        ->toContain('12. Nilai transferan')
        ->toContain('13. Catatan / Notes')
        ->toContain('14. Perincian / Details')
        ->toContain('• Bukti Gaji')
        ->toContain('15. Tempat & Tanggal')
        ->toContain('16. Cap dan Tanda tangan Pejabat')
        ->toContain('PEJABAT TEST')
        ->toContain('FORM KU_TRF02')
        ->not->toContain('Unit Organisasi')
        ->not->toContain('NAMA-UNIT-UNIK')
        ->not->toContain('>LEA<');
});

it('updates transaction details on update action', function () {
    $component = Livewire::test(PembayaranGaji::class)
        ->call('pilihBuktiGaji', '2026-05-31', 'BCA', 'BANK CENTRAL ASIA TBK')
        ->call('pilihRekBayar', '0012399881', 'BANK CENTRAL ASIA TBK', 'BCA', 'IDR', '01')
        ->set('data.uraian_pembayaran', 'Pembayaran Awal')
        ->call('insert');

    $noBukti = TmCashout::query()->first()->i_inv_payrecpt;

    $component->call('muatTransaksiLama', $noBukti)
        ->set('data.uraian_pembayaran', 'Pembayaran Revisi')
        ->call('update');

    expect(TmCashout::query()->where('i_inv_payrecpt', $noBukti)->first()->e_inv_payrecpt)
        ->toBe('Pembayaran Revisi');
});

it('deletes transaction and resets state on delete action', function () {
    $component = Livewire::test(PembayaranGaji::class)
        ->call('pilihBuktiGaji', '2026-05-31', 'BCA', 'BANK CENTRAL ASIA TBK')
        ->call('pilihRekBayar', '0012399881', 'BANK CENTRAL ASIA TBK', 'BCA', 'IDR', '01')
        ->set('data.uraian_pembayaran', 'Pembayaran Akan Dihapus')
        ->call('insert');

    expect(TmCashout::query()->count())->toBe(1);

    $component->call('delete');

    expect(TmCashout::query()->count())->toBe(0);
    expect(TmCashoutItem::query()->count())->toBe(0);
});

it('resets form state on cancel action', function () {
    Livewire::test(PembayaranGaji::class)
        ->call('pilihBuktiGaji', '2026-05-31', 'BCA', 'BANK CENTRAL ASIA TBK')
        ->assertSet('data.bank_kode', 'BCA')
        ->call('cancel')
        ->assertSet('data.bank_kode', '')
        ->assertCount('rincianGaji', 0);
});
