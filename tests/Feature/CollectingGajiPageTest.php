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

test('updating tanggalProsesGaji populates dropdown options and daftar bukti', function () {
    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', '2025-03-21')
        ->assertSet('noBuktiOptions', fn ($options) => count($options) > 0)
        ->assertSet('bankKasOptions', fn ($options) => count($options) > 0)
        ->assertSet('daftarBuktiGaji', function ($rows) {
            expect($rows)->not->toBeEmpty();
            expect($rows[0]['nomor_bukti'])->not->toBeEmpty();
            expect($rows[0]['dibayar_via'])->not->toBeEmpty();
            expect($rows[0]['lokasi'])->not->toBeEmpty();

            return true;
        });
});

test('pilihBaris updates filter fields and closes modal', function () {
    Livewire::test(CollectingGaji::class)
        ->call('pilihBaris', '25/03/BG/00001', 'BBD', 'KP2')
        ->assertSet('noBuktiGaji', '25/03/BG/00001')
        ->assertSet('bankKas', 'BBD')
        ->assertSet('lokasi', 'KP2')
        ->assertDispatched('close-modal', id: 'daftar-bukti-gaji');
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
        ->assertNotified();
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
