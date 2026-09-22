<?php

use App\Filament\Pages\PlafondAnggaran;
use App\Models\TmbdgtPlafond;
use App\Models\Tmcontr;
use App\Models\Trchartacct;
use App\Models\User;
use App\Models\Vororg;
use App\Models\Vpon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();

    Trchartacct::query()->create([
        'c_cost_bsis' => '69',
        'c_cost_acctgrp' => 6,
        'c_cost_acctsub' => null,
        'c_cost_acctsubgrp' => 9,
        'c_cost' => '69A',
        'e_cost' => 'Biaya Operasional',
    ]);

    Vpon::query()->create([
        'c_pgm' => 'GS',
        'c_pgm_sub' => 'COR',
        'c_pgm_ver' => '902',
        'e_pgm' => 'Operasional Support',
        'c_org_core' => 'CO',
        'c_pgm_veract' => 'OPN',
    ]);

    Vororg::query()->create([
        'i_org' => 'AK0000',
        'i_org_ut' => 1,
        'i_org_dir' => 1,
        'i_org_subdir' => '',
        'i_org_div' => '',
        'i_org_subdiv' => '',
        'i_org_dept' => '',
        'i_org_subdept' => '',
        'i_org_bid' => '',
        'i_org_subbid' => '',
        'i_org_00' => '',
        'c_org_statlvl' => 1,
        'c_org_cur' => 'AK0000',
        'c_org_direktorat' => '',
        'n_org_cur' => 'Unit AK',
    ]);

    Tmcontr::query()->create([
        'i_id_contr' => 1,
        'c_org_contr' => 'AI0000',
        'i_contr' => 'Operasional Thn 2000',
        'i_contr_ref' => '',
        'n_contr_proj' => 'Proyek Operasional',
    ]);
});

test('can render plafond anggaran page', function () {
    $this->actingAs($this->user);

    Livewire::test(PlafondAnggaran::class)
        ->assertSuccessful()
        ->assertSee('Plafond Anggaran');
});

test('can load and insert plafond anggaran via page component', function () {
    $this->actingAs($this->user);
    $currentYear = now()->year;

    $component = Livewire::test(PlafondAnggaran::class)
        ->set('tahunAnggaran', $currentYear)
        ->set('organisasi', 'AK0000')
        ->set('sandi', '69A')
        ->set('pon', '902')
        ->set('kontrak', 'Operasional Thn 2000')
        ->call('loadData')
        ->assertSet('dataLoaded', true)
        ->assertSet('existingId', null);

    // Insert penambahan
    $addMonth = [1000000, 2000000, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
    $component->call('insert', $addMonth)
        ->assertNotified('Data Plafond Anggaran berhasil disimpan');

    $this->assertDatabaseHas('tmbdgtplafond', [
        'c_bdgt_anggaran' => $currentYear,
        'c_org' => 'AK0000',
        'c_coa_dr' => '69A',
        'c_pgm_ver' => '902',
        'i_contr' => 'Operasional Thn 2000',
        'v_bdgt_saldomonth1' => 1000000,
        'v_bdgt_saldomonth2' => 2000000,
    ]);
});

test('can update existing plafond data via page component', function () {
    $this->actingAs($this->user);
    $currentYear = now()->year;

    // Seed an existing record
    $record = TmbdgtPlafond::query()->create([
        'c_source' => 'COL',
        'c_org_id' => 'CO',
        'c_org' => 'AK0000',
        'c_org_contr' => 'AI0000',
        'i_contr' => 'Operasional Thn 2000',
        'c_bdgt_contrstat' => 'A3',
        'c_bdgt_contrinex' => 'I',
        'c_bdgt_anggaran' => $currentYear,
        'c_pgm' => 'GS',
        'c_pgm_sub' => 'COR',
        'c_pgm_ver' => '902',
        'c_coa_dr' => '69A',
        'c_coa_cr' => 'A23',
        'c_cy' => 'IDR',
        'c_bdgt_stat' => 'OPN',
        'v_bdgt_saldomonth1' => 500000,
        'v_bdgt_saldomonth2' => 0,
        'v_bdgt_saldomonth3' => 0,
        'v_bdgt_saldomonth4' => 0,
        'v_bdgt_saldomonth5' => 0,
        'v_bdgt_saldomonth6' => 0,
        'v_bdgt_saldomonth7' => 0,
        'v_bdgt_saldomonth8' => 0,
        'v_bdgt_saldomonth9' => 0,
        'v_bdgt_saldomonth10' => 0,
        'v_bdgt_saldomonth11' => 0,
        'v_bdgt_saldomonth12' => 0,
        'v_bdgt_total' => 500000,
        'v_bdgt_saldototal' => 500000,
        'v_bdgt_plantotal' => 500000,
        'v_bdgt_addtotal' => 500000,
    ]);

    $component = Livewire::test(PlafondAnggaran::class)
        ->set('tahunAnggaran', $currentYear)
        ->set('organisasi', 'AK0000')
        ->set('sandi', '69A')
        ->set('pon', '902')
        ->set('kontrak', 'Operasional Thn 2000')
        ->call('loadData')
        ->assertSet('existingId', true)
        ->assertSet('canUpdate', true);

    // Update with delta
    $addMonth = [250000, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];
    $component->call('update', $addMonth)
        ->assertNotified('Data Plafond Anggaran berhasil diupdate');

    $record->refresh();
    expect($record->v_bdgt_saldomonth1)->toBe(750000)
        ->and($record->v_bdgt_addmonth1)->toBe(250000);
});

test('export excel generates download when data is loaded', function () {
    $this->actingAs($this->user);
    $currentYear = now()->year;

    $component = Livewire::test(PlafondAnggaran::class)
        ->set('tahunAnggaran', $currentYear)
        ->set('organisasi', 'AK0000')
        ->set('sandi', '69A')
        ->set('pon', '902')
        ->set('kontrak', 'Operasional Thn 2000')
        ->call('loadData');

    $response = $component->call('exportExcel');
    expect($response)->not->toBeNull();
});

test('changing status to close opens confirmation modal and can be confirmed', function () {
    $this->actingAs($this->user);
    $currentYear = now()->year;

    $record = TmbdgtPlafond::query()->create([
        'c_source' => 'COL',
        'c_org_id' => 'CO',
        'c_org' => 'AK0000',
        'c_org_contr' => 'AI0000',
        'i_contr' => 'Operasional Thn 2000',
        'c_bdgt_contrstat' => 'A3',
        'c_bdgt_contrinex' => 'I',
        'c_bdgt_anggaran' => $currentYear,
        'c_pgm' => 'GS',
        'c_pgm_sub' => 'COR',
        'c_pgm_ver' => '902',
        'c_coa_dr' => '69A',
        'c_coa_cr' => 'A23',
        'c_cy' => 'IDR',
        'c_bdgt_stat' => 'OPN',
        'v_bdgt_total' => 0,
        'v_bdgt_saldototal' => 0,
        'v_bdgt_plantotal' => 0,
        'v_bdgt_addtotal' => 0,
    ]);

    $component = Livewire::test(PlafondAnggaran::class)
        ->set('tahunAnggaran', $currentYear)
        ->set('organisasi', 'AK0000')
        ->set('sandi', '69A')
        ->set('pon', '902')
        ->set('kontrak', 'Operasional Thn 2000')
        ->call('loadData')
        ->set('status', 'CLOSE')
        ->assertDispatched('open-modal', id: 'confirm-close-status');

    $component->call('confirmCloseStatus')
        ->assertDispatched('close-modal', id: 'confirm-close-status')
        ->assertNotified('Plafond Anggaran ditutup');

    $record->refresh();
    expect($record->c_bdgt_stat)->toBe('CLS');
});

test('cancelling close status reverts status to open and notifies user', function () {
    $this->actingAs($this->user);
    $currentYear = now()->year;

    $record = TmbdgtPlafond::query()->create([
        'c_source' => 'COL',
        'c_org_id' => 'CO',
        'c_org' => 'AK0000',
        'c_org_contr' => 'AI0000',
        'i_contr' => 'Operasional Thn 2000',
        'c_bdgt_contrstat' => 'A3',
        'c_bdgt_contrinex' => 'I',
        'c_bdgt_anggaran' => $currentYear,
        'c_pgm' => 'GS',
        'c_pgm_sub' => 'COR',
        'c_pgm_ver' => '902',
        'c_coa_dr' => '69A',
        'c_coa_cr' => 'A23',
        'c_cy' => 'IDR',
        'c_bdgt_stat' => 'OPN',
        'v_bdgt_total' => 0,
        'v_bdgt_saldototal' => 0,
        'v_bdgt_plantotal' => 0,
        'v_bdgt_addtotal' => 0,
    ]);

    $component = Livewire::test(PlafondAnggaran::class)
        ->set('tahunAnggaran', $currentYear)
        ->set('organisasi', 'AK0000')
        ->set('sandi', '69A')
        ->set('pon', '902')
        ->set('kontrak', 'Operasional Thn 2000')
        ->call('loadData')
        ->set('status', 'CLOSE')
        ->call('cancelCloseStatus')
        ->assertSet('status', 'OPEN')
        ->assertDispatched('close-modal', id: 'confirm-close-status')
        ->assertNotified('Perubahan status dibatalkan');

    $record->refresh();
    expect($record->c_bdgt_stat)->toBe('OPN');
});
