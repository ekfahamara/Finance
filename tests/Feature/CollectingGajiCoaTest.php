<?php

use App\Filament\Pages\CollectingGaji;
use App\Models\Thempsalref;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

const COA_TANGGAL = '2025-03-21';
const COA_TANGGAL_LAIN = '2025-02-21';
const COA_KODE = '50A';
const COA_KOSONG = '65Z';
const COA_LAMA = 'XXX';
const COA_BUKTI = '25/03/BG/00001';

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);
    $this->actingAs(User::first());
});

function coaMakeThempsalref(
    string $tanggal,
    string $iEmp,
    string $orgLoan = 'OLD001',
    string $cost = COA_LAMA,
    float $netGaji = 1,
): void {
    DB::table('thempsalref')->insert([
        'd_proc_gaji' => $tanggal,
        'i_emp' => $iEmp,
        'c_org_cur' => 'ORG001',
        'i_pgm' => '01',
        'c_cost_cntl' => '-',
        'c_emp_pay' => '-',
        'c_emp_paylocket' => '---',
        'c_emp_payloc' => 'KP2',
        'i_crnote_bankacct' => '12345678901234567',
        'c_data_status' => '-',
        'i_jour' => COA_BUKTI,
        'i_entry' => 'TEST',
        'd_entry_time' => now(),
        'c_cost' => $cost,
        'c_org_loan' => $orgLoan,
        'v_emp_netgaji' => $netGaji,
        'c_org_id' => 'CO',
    ]);
}

function coaMakeVempSalPayEmp(
    string $tanggal,
    string $iEmp,
    string $orgCur,
    float $tunjangan,
    float $potongan,
    string $cost = COA_KOSONG,
    string $jour = COA_BUKTI,
): void {
    DB::table('vempsalpayemp')->insert([
        'i_emp' => $iEmp,
        'd_proc_gaji' => $tanggal,
        'i_jour' => $jour,
        'c_org_asal' => 'ORG',
        'c_org_cur' => $orgCur,
        'c_cost' => $cost,
        'c_emp_pay' => 1,
        'c_bank_gaji' => 'BBD',
        'c_emp_payloc' => 'KP2',
        'v_emp_tunjgaji' => $tunjangan,
        'v_emp_potgaji' => $potongan,
    ]);
}

function coaPage(): \Livewire\Features\SupportTesting\Testable
{
    return Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', COA_TANGGAL);
}

test('opsi coa diambil dari trchartacct secara unik', function () {
    coaPage()->assertSet('coaOptions', function (array $options) {
        expect($options)->toHaveKey('65Z');
        expect($options['65Z'])->toContain('65Z');
        expect($options['65Z'])->toContain('BIAYA PREMI');

        return true;
    });
});

test('memilih coa membuka modal konfirmasi ya atau tidak', function () {
    coaPage()
        ->set('coa', COA_KODE)
        ->assertDispatched('open-modal', id: 'konfirmasi-coa');
});

test('menekan tidak membatalkan pemilihan coa', function () {
    coaPage()
        ->set('coa', COA_KODE)
        ->call('batalKonfirmasiCoa')
        ->assertDispatched('close-modal', id: 'konfirmasi-coa')
        ->assertNotDispatched('open-modal', id: 'proses-coa')
        ->assertSet('coa', null);
});

test('coa dengan data vempsalpay memberi peringatan dan tidak diproses', function () {
    coaPage()
        ->set('coa', COA_KODE)
        ->call('konfirmasiPilihCoa')
        ->assertNotified()
        ->assertNotDispatched('open-modal', id: 'proses-coa')
        ->assertSet('coa', null);
});

test('coa tanpa data vempsalpay membuka modal proses', function () {
    coaPage()
        ->set('coa', COA_KOSONG)
        ->call('konfirmasiPilihCoa')
        ->assertDispatched('close-modal', id: 'konfirmasi-coa')
        ->assertDispatched('open-modal', id: 'proses-coa');
});

test('yes ditolak bila data vempsalpay sudah tersedia', function () {
    coaMakeVempSalPayEmp(COA_TANGGAL, '000001', 'ORG001', 1000, 100, COA_KODE);
    coaMakeThempsalref(COA_TANGGAL, '000001');

    coaPage()
        ->set('coa', COA_KODE)
        ->call('prosesCoa')
        ->assertNotified()
        ->assertSet('coa', null);

    expect(Thempsalref::query()->where('i_emp', '000001')->value('c_cost'))
        ->toBe(COA_LAMA);
});

test('yes memproses update thempsalref dari vempsalpayemp', function () {
    coaMakeVempSalPayEmp(COA_TANGGAL, '000001', 'ORG001', 1000, 100);
    coaMakeVempSalPayEmp(COA_TANGGAL, '000001', 'ORG001', 500, 0);
    coaMakeVempSalPayEmp(COA_TANGGAL, '000002', 'ORG002', 800, 50);
    coaMakeVempSalPayEmp(COA_TANGGAL_LAIN, '000003', 'ORG003', 700, 0);

    coaMakeThempsalref(COA_TANGGAL, '000001', 'OLD001', COA_LAMA, 1);
    coaMakeThempsalref(COA_TANGGAL, '000002', 'OLD002', COA_LAMA, 1);
    coaMakeThempsalref(COA_TANGGAL_LAIN, '000003', 'OLD003', COA_LAMA, 1);
    coaMakeThempsalref(COA_TANGGAL, '000004', 'OLD004', COA_LAMA, 1);

    coaPage()
        ->set('coa', COA_KOSONG)
        ->call('konfirmasiPilihCoa')
        ->call('prosesCoa')
        ->assertNotified()
        ->assertDispatched('close-modal', id: 'proses-coa');

    $satu = Thempsalref::query()
        ->whereDate('d_proc_gaji', COA_TANGGAL)
        ->where('i_emp', '000001')
        ->first();

    $dua = Thempsalref::query()
        ->whereDate('d_proc_gaji', COA_TANGGAL)
        ->where('i_emp', '000002')
        ->first();

    $tglLain = Thempsalref::query()
        ->whereDate('d_proc_gaji', COA_TANGGAL_LAIN)
        ->where('i_emp', '000003')
        ->first();

    $tanpaVemp = Thempsalref::query()
        ->whereDate('d_proc_gaji', COA_TANGGAL)
        ->where('i_emp', '000004')
        ->first();

    expect($satu->c_cost)->toBe(COA_KOSONG)
        ->and($satu->c_org_loan)->toBe('ORG001')
        ->and((float) $satu->v_emp_netgaji)->toBe(1400.0)
        ->and($dua->c_cost)->toBe(COA_KOSONG)
        ->and($dua->c_org_loan)->toBe('ORG002')
        ->and((float) $dua->v_emp_netgaji)->toBe(750.0)
        ->and($tglLain->c_cost)->toBe(COA_LAMA)
        ->and($tglLain->c_org_loan)->toBe('OLD003')
        ->and($tanpaVemp->c_cost)->toBe(COA_LAMA)
        ->and($tanpaVemp->c_org_loan)->toBe('OLD004');
});

test('no membatalkan proses dan mengembalikan coa aktif', function () {
    coaMakeVempSalPayEmp(COA_TANGGAL, '000001', 'ORG001', 1000, 100);
    coaMakeThempsalref(COA_TANGGAL, '000001');

    $component = coaPage()
        ->set('coa', COA_KOSONG)
        ->call('konfirmasiPilihCoa');

    $component->call('batalProsesCoa')
        ->assertDispatched('close-modal', id: 'proses-coa')
        ->assertSet('coa', null);

    expect(Thempsalref::query()->where('i_emp', '000001')->value('c_cost'))
        ->toBe(COA_LAMA);
});

test('update coa tanpa baris thempsalref memberi peringatan', function () {
    coaMakeVempSalPayEmp(COA_TANGGAL, '000009', 'ORG009', 1000, 100);

    coaPage()
        ->set('coa', COA_KOSONG)
        ->call('konfirmasiPilihCoa')
        ->call('prosesCoa')
        ->assertNotified()
        ->assertSet('coa', null);
});

test('ganti tanggal mereset pilihan coa', function () {
    coaPage()
        ->set('coa', COA_KODE)
        ->set('tanggalProsesGaji', COA_TANGGAL_LAIN)
        ->assertSet('coa', null)
        ->assertSet('coaAktif', null);
});

test('coa terpilih tetap tersimpan setelah update berhasil', function () {
    coaMakeVempSalPayEmp(COA_TANGGAL, '000001', 'ORG001', 1000, 100);
    coaMakeThempsalref(COA_TANGGAL, '000001');

    coaPage()
        ->set('coa', COA_KOSONG)
        ->call('konfirmasiPilihCoa')
        ->call('prosesCoa')
        ->assertSet('coa', COA_KOSONG)
        ->assertSet('coaAktif', COA_KOSONG);
});
