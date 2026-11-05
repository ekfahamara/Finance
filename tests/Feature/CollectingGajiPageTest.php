<?php

use App\Actions\CollectingGaji\GenerateCollectingGajiPdfAction;
use App\Filament\Pages\CollectingGaji;
use App\Models\Tmempsalpay;
use App\Models\User;
use App\Services\CollectingGajiService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->user = User::first();
    $this->actingAs($this->user);
});

test('collecting gaji page can be rendered', function () {
    Livewire::test(CollectingGaji::class)
        ->assertSuccessful()
        ->assertSee('Proses Gaji / Collecting Data Gaji');
});

test('updating tanggalProsesGaji populates dropdown options and auto-loads rekap', function () {
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->assertSet('noBuktiOptions', fn ($options) => count($options) > 0)
        ->assertSet('bankKasOptions', fn ($options) => count($options) > 0)
        ->assertSet('dataLoaded', true)
        ->assertSet('rekapCostCenter', fn ($rows) => count($rows) > 0);
});

test('tombol titik-titik membuka modal daftar bukti gaji', function () {
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->call('pilihNoBukti')
        ->assertDispatched('open-modal', id: 'daftar-bukti-gaji')
        ->assertSet('daftarBuktiGaji', function ($rows) {
            expect($rows)->not->toBeEmpty();
            expect($rows[0]['nomor_bukti'])->not->toBeEmpty();
            expect($rows[0]['dibayar_via'])->not->toBeEmpty();
            expect($rows[0]['lokasi'])->not->toBeEmpty();

            return true;
        });
});

test('pilihBaris mengisi tiga filter, menutup modal, dan me-refresh rekap', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-21')
        ->where('c_bank_gaji', 'BBD')
        ->where('c_emp_payloc', 'KP2')
        ->delete();

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->call('pilihBaris', '25/03/BG/00001', 'BBD', 'KP2')
        ->assertSet('noBuktiGaji', '25/03/BG/00001')
        ->assertSet('bankKas', 'BBD')
        ->assertSet('lokasi', 'KP2')
        ->assertDispatched('close-modal', id: 'daftar-bukti-gaji')
        ->assertSet('dataLoaded', true)
        ->assertSet('rekapCostCenter', fn ($rows) => count($rows) > 0);
});

test('filters reactively reload rekap without show button', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-21')
        ->where('c_bank_gaji', 'BBD')
        ->where('c_emp_payloc', 'KP2')
        ->delete();

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->assertSet('dataLoaded', true)
        ->assertSet('rekapCostCenter', fn ($rows) => count($rows) > 0)
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->assertSet('rekapCostCenter', fn ($rows) => count($rows) > 0)
        ->set('bankKas', 'BBD')
        ->assertSet('rekapCostCenter', fn ($rows) => count($rows) > 0)
        ->set('lokasi', 'KP2')
        ->assertSet('rekapCostCenter', fn ($rows) => count($rows) > 0)
        ->set('noBuktiGaji', 'TIDAK-ADA-XYZ')
        ->assertSet('rekapCostCenter', fn ($rows) => count($rows) === 0);
});

test('showRekapCostCenter loads data from vempsalpay when not yet in tmempsalpay', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-21')
        ->where('c_bank_gaji', 'BBD')
        ->where('c_emp_payloc', 'KP2')
        ->delete();

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->set('bankKas', 'BBD')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->assertSet('dataLoaded', true)
        ->assertSet('dataSudahAda', false)
        ->assertSet('rekapCostCenter', fn ($rows) => count($rows) > 0);
});

test('lihatDaftarKaryawan loads employee details', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-21')
        ->where('c_bank_gaji', 'BBD')
        ->where('c_emp_payloc', 'KP2')
        ->delete();

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->set('bankKas', 'BBD')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->call('lihatDaftarKaryawan', 0)
        ->assertDispatched('open-modal', id: 'daftar-gaji-karyawan')
        ->assertSet('karyawanRincian', fn ($rows) => is_array($rows));
});

test('insert collecting gaji saves to tmempsalpay', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-21')
        ->where('c_bank_gaji', 'BBD')
        ->where('c_emp_payloc', 'KP2')
        ->delete();

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->set('bankKas', 'BBD')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->call('insert')
        ->assertNotified()
        ->assertSet('dataSudahAda', true);

    expect(Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-21')
        ->where('c_bank_gaji', 'BBD')
        ->where('c_emp_payloc', 'KP2')
        ->count())->toBeGreaterThan(0);
});

test('delete collecting gaji removes from tmempsalpay', function () {
    $exists = Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-21')
        ->where('c_bank_gaji', 'BBD')
        ->where('c_emp_payloc', 'KP2')
        ->exists();

    if (! $exists) {
        Livewire::test(CollectingGaji::class)
            ->set('tanggalProsesGaji', '2025-03-21')
            ->set('noBuktiGaji', '25/03/BG/00001')
            ->set('bankKas', 'BBD')
            ->set('lokasi', 'KP2')
            ->call('showRekapCostCenter')
            ->call('insert');
    }

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->set('bankKas', 'BBD')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->assertSet('dataSudahAda', true)
        ->call('delete')
        ->assertNotified();

    expect(Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-21')
        ->where('i_inv_gaji', '25/03/BG/00001')
        ->where('c_bank_gaji', 'BBD')
        ->where('c_emp_payloc', 'KP2')
        ->exists())->toBeFalse();
});

test('print opens modal and populates otorisator and originator', function () {
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->set('bankKas', 'BBD')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->call('print')
        ->assertDispatched('open-modal', id: 'print-transaksi-gaji')
        ->assertSet('daftarOtorisator', fn ($list) => count($list) > 0)
        ->assertSet('daftarOriginator', fn ($list) => count($list) > 0)
        ->assertSet('daftarDisetujui', fn ($list) => count($list) > 0)
        ->call('pilihOtorisator', '140300', 'LUKMAN FAUJI')
        ->call('pilihOriginator', '150155', 'EKY SANDRA Y')
        ->call('pilihDisetujui', '160001', 'DIREKTUR UTAMA')
        ->assertSet('otorisatorNIK', '140300')
        ->assertSet('originatorNIK', '150155')
        ->assertSet('disetujuiNIK', '160001')
        ->assertSet('previewUrl', null);
});

test('konfirmasiCetak membuka modal preview terpisah dan menutup form', function () {
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->set('bankKas', 'BBD')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->call('print')
        ->call('pilihOtorisator', '140300', 'LUKMAN FAUJI')
        ->call('pilihOriginator', '150155', 'EKY SANDRA Y')
        ->call('pilihDisetujui', '160001', 'DIREKTUR UTAMA')
        ->call('konfirmasiCetak')
        ->assertDispatched('close-modal', id: 'print-transaksi-gaji')
        ->assertDispatched('open-modal', id: 'preview-pdf-gaji')
        ->assertSet('previewToken', fn ($token) => filled($token))
        ->assertSet('previewUrl', fn ($url) => str_contains((string) $url, 'collecting-gaji/preview-pdf') && str_contains((string) $url, '#zoom=page-width'))
        ->assertSet('downloadUrl', fn ($url) => str_contains((string) $url, 'collecting-gaji/download-pdf'))
        ->assertSet('previewFilename', fn ($name) => str_ends_with((string) $name, '.pdf'));
});

test('tutupPreview menutup modal preview dan membersihkan state', function () {
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->set('bankKas', 'BBD')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->call('print')
        ->call('pilihOtorisator', '140300', 'LUKMAN FAUJI')
        ->call('pilihOriginator', '150155', 'EKY SANDRA Y')
        ->call('pilihDisetujui', '160001', 'DIREKTUR UTAMA')
        ->call('konfirmasiCetak')
        ->assertSet('previewUrl', fn ($url) => filled($url))
        ->call('tutupPreview')
        ->assertDispatched('close-modal', id: 'preview-pdf-gaji')
        ->assertSet('previewToken', null)
        ->assertSet('previewUrl', null)
        ->assertSet('downloadUrl', null)
        ->assertSet('previewFilename', null);
});

test('kembaliKePilihan menutup preview dan membuka kembali form', function () {
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->set('bankKas', 'BBD')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->call('print')
        ->call('pilihOtorisator', '140300', 'LUKMAN FAUJI')
        ->call('pilihOriginator', '150155', 'EKY SANDRA Y')
        ->call('pilihDisetujui', '160001', 'DIREKTUR UTAMA')
        ->call('konfirmasiCetak')
        ->call('kembaliKePilihan')
        ->assertDispatched('close-modal', id: 'preview-pdf-gaji')
        ->assertDispatched('open-modal', id: 'print-transaksi-gaji')
        ->assertSet('previewUrl', null)
        ->assertSet('otorisatorNIK', '140300')
        ->assertSet('originatorNIK', '150155');
});

test('perubahan filter menghapus preview basi', function () {
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->set('bankKas', 'BBD')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->call('print')
        ->call('pilihOtorisator', '140300', 'LUKMAN FAUJI')
        ->call('pilihOriginator', '150155', 'EKY SANDRA Y')
        ->call('pilihDisetujui', '160001', 'DIREKTUR UTAMA')
        ->call('konfirmasiCetak')
        ->assertSet('previewUrl', fn ($url) => filled($url))
        ->set('bankKas', 'BRI')
        ->assertSet('previewUrl', null)
        ->assertSet('previewToken', null)
        ->set('lokasi', 'KP1')
        ->assertSet('previewUrl', null)
        ->call('cancel')
        ->assertSet('previewUrl', null)
        ->assertSet('downloadUrl', null);
});

test('typing an invalid date is rejected and reverts to last valid date', function () {
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->assertSet('tanggalProsesGaji', '2025-03-21')
        ->set('tanggalProsesGaji', '2025-13-99')
        ->assertNotified()
        ->assertSet('tanggalProsesGaji', '2025-03-21')
        ->assertSet('dataLoaded', true);
});

test('cancel resets all properties', function () {
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->call('cancel')
        ->assertSet('tanggalProsesGaji', null)
        ->assertSet('noBuktiGaji', null)
        ->assertSet('bankKas', null)
        ->assertSet('lokasi', null)
        ->assertSet('dataLoaded', false)
        ->assertDispatched('form-direset');
});

test('rekap is empty for dates without vempsalpay rows (no vempsalpayemp fallback)', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-24')
        ->where('c_bank_gaji', 'BNI')
        ->where('c_emp_payloc', 'KP2')
        ->delete();

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-24')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->set('bankKas', 'BNI')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->assertSet('dataLoaded', true)
        ->assertSet('dataSudahAda', false)
        ->assertSet('rekapCostCenter', fn ($rows) => count($rows) === 0);
});

test('dropdown options are empty for dates without vempsalpay', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-24')
        ->delete();

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-24')
        ->assertSet('noBuktiOptions', [])
        ->assertSet('bankKasOptions', [])
        ->assertSet('lokasiOptions', []);
});

test('tanggal tanpa data di kedua sumber memunculkan peringatan', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-24')
        ->delete();

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-24')
        ->assertNotified('Tidak ada data gaji untuk tanggal ini.');
});

test('dropdown menggabungkan vempsalpay dan tmempsalpay', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-04-21')
        ->delete();

    Tmempsalpay::query()->create([
        'd_proc_gaji' => '2025-04-21',
        'c_org_cur' => 'CF6300',
        'i_inv_gaji' => '25/04/BG/00001',
        'c_bank_gaji' => 'KAS',
        'c_emp_payloc' => 'KP1',
        'c_cost' => '50D',
        'c_cy' => 'IDR',
        'v_emp_tunjgaji' => 1000000,
        'v_emp_potgaji' => 100000,
        'v_emp_gaji' => 900000,
        'c_org_id' => 'CO',
    ]);

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-04-21')
        ->assertSet('noBuktiOptions', fn ($options) => in_array('25/04/BG/00001', $options, true))
        ->assertSet('bankKasOptions', fn ($options) => isset($options['KAS']))
        ->assertSet('lokasiOptions', fn ($options) => isset($options['KP1']));
});

test('insert on date without vempsalpay rows is refused', function () {
    Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-24')
        ->where('c_bank_gaji', 'BNI')
        ->where('c_emp_payloc', 'KP2')
        ->delete();

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-24')
        ->set('noBuktiGaji', '25/03/BG/00001')
        ->set('bankKas', 'BNI')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->assertSet('dataSudahAda', false)
        ->call('insert')
        ->assertNotified();

    expect(Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-03-24')
        ->where('c_bank_gaji', 'BNI')
        ->where('c_emp_payloc', 'KP2')
        ->count())->toBe(0);
});

test('insert on date without any source is refused with clear message', function () {
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-01-01')
        ->set('noBuktiGaji', '25/01/BG/00001')
        ->set('bankKas', 'BNI')
        ->set('lokasi', 'KP2')
        ->call('showRekapCostCenter')
        ->assertSet('dataSudahAda', false)
        ->call('insert')
        ->assertNotified();

    expect(Tmempsalpay::query()
        ->whereDate('d_proc_gaji', '2025-01-01')
        ->count())->toBe(0);
});

test('preview pdf route menyajikan pdf bertoken dan menolak tanpa token', function () {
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

    $preview = app(GenerateCollectingGajiPdfAction::class)->preparePreview(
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

    $token = $preview['token'];

    $response = $this->get(route('collecting-gaji.preview-pdf', ['token' => $token]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->headers->get('Content-Disposition'))->toContain('inline');

    $this->get(route('collecting-gaji.preview-pdf'))->assertNotFound();
    $this->get(route('collecting-gaji.preview-pdf', ['token' => 'token-basi']))
        ->assertNotFound();
});
