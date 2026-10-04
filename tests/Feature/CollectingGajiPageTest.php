<?php

use App\Filament\Pages\CollectingGaji;
use App\Models\Tmempsalpay;
use App\Models\User;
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
        ->call('pilihOtorisator', '140300', 'LUKMAN FAUJI')
        ->call('pilihOriginator', '150155', 'EKY SANDRA Y')
        ->assertSet('otorisatorNIK', '140300')
        ->assertSet('originatorNIK', '150155')
        ->call('konfirmasiCetak')
        ->assertDispatched('close-modal', id: 'print-transaksi-gaji')
        ->assertDispatched('buka-tab-baru');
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
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-24')
        ->assertSet('noBuktiOptions', [])
        ->assertSet('bankKasOptions', [])
        ->assertSet('lokasiOptions', []);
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

test('preview pdf route returns inline pdf response', function () {
    $response = $this->get(route('collecting-gaji.preview-pdf', [
        'tanggalProsesGaji' => '2025-03-21',
        'nomorBukti' => '25/03/BG/00001',
        'bankKas' => 'BBD',
        'lokasi' => 'KP2',
        'jenisPrint' => 'rekap',
        'otorisatorNIK' => '140300',
        'originatorNIK' => '150155',
    ]));

    $response->assertOk()
        ->assertHeader('Content-Type', 'application/pdf');

    expect($response->headers->get('Content-Disposition'))->toContain('inline');
});
