<?php

use App\Filament\Pages\CollectingGaji;
use App\Models\Themppl;
use App\Models\Tmemppl;
use App\Models\Tprrmempii;
use App\Models\User;
use App\Services\CollectingGajiService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

uses(RefreshDatabase::class);

/*
 * Tanggal dipilih dari periode yang sudah ada datanya di
 * VEMPSALPAY/TMEMPSALPAY hasil seeder, supaya hook updatedTanggalProsesGaji
 * tidak memunculkan peringatan "tidak ada data gaji" di tengah uji potongan.
 */
const TANGGAL_PROSES_GAJI = '2025-03-21';

const I_EMP_REF_MARET_2025 = '0001/001.01/KU0000/03/25';

beforeEach(function () {
    /*
     * DatabaseSeeder memastikan master trorg (CF6300 dst.) tersedia
     * sebelum baris potongan uji dibuat (FK tmemppl -> trorg).
     */
    $this->seed(DatabaseSeeder::class);

    $this->user = User::first();
    $this->actingAs($this->user);
});

/**
 * Baris potongan TMEMPPL tipe GAJI aktif pada tanggal proses gaji.
 * NIK memakai karyawan hasil DatabaseSeeder (EMP001..EMP100 di TPRRMEMPII)
 * karena tmemppl.c_org_cur dan popup bergantung join ke tabel itu.
 */
function buatPotongan(string $nik, float $nilai, string $tipe = 'GAJI'): void
{
    Tmemppl::query()->create([
        'i_emp' => $nik,
        'n_emp_pl' => "PENERIMA {$nik}",
        'c_org_cur' => 'CF6300',
        'i_acct_pl' => "1234567890{$nik}",
        'n_bank_pl' => 'BBD',
        'c_type' => $tipe,
        'v_emp_prdpay' => $nilai,
        'd_start' => '2025-01-01',
        'd_finish' => '2025-12-31',
    ]);
}

function bukaPopupPotongan(Testable $component): Testable
{
    return $component
        ->set('tanggalProsesGaji', TANGGAL_PROSES_GAJI)
        ->call('bukaPotonganKaryawan');
}

test('opsi tipe potongan diambil dari data tmemppl dan bisa difilter', function () {
    buatPotongan('EMP001', 150000, 'GAJI');
    buatPotongan('EMP002', 175000, 'THR');
    buatPotongan('EMP003', 200000, 'PENDIDIKAN');

    bukaPopupPotongan(Livewire::test(CollectingGaji::class))
        ->assertSet('tipePotonganOptions', ['GAJI', 'PENDIDIKAN', 'THR'])
        ->assertSet('tipePotongan', 'GAJI')
        ->assertSet('daftarPotongan', fn ($rows) => count($rows) === 1 && $rows[0]['nik'] === 'EMP001')
        ->set('tipePotongan', 'THR')
        ->assertSet('daftarPotongan', fn ($rows) => count($rows) === 1 && $rows[0]['nik'] === 'EMP002');
});

test('ok potongan menyimpan baris yang tersisa ke themppl dengan mapping lengkap', function () {
    buatPotongan('EMP001', 150000);
    buatPotongan('EMP002', 125000);

    bukaPopupPotongan(Livewire::test(CollectingGaji::class))
        ->assertSet('daftarPotongan', fn ($rows) => count($rows) === 2)
        ->call('okPotonganKaryawan')
        ->assertDispatched('close-modal', id: 'data-potongan-karyawan');

    expect(Themppl::query()->count())->toBe(2);

    $baris = Themppl::query()->where('i_emp', 'EMP001')->first();

    expect($baris)->not->toBeNull()
        ->and($baris->d_proc_gaji->format('Y-m-d'))->toBe(TANGGAL_PROSES_GAJI)
        ->and($baris->i_emp_ref)->toBe(I_EMP_REF_MARET_2025)
        ->and($baris->i_bank_acct)->toBe('1234567890EMP001')
        ->and($baris->n_emp_pl)->toBe('PENERIMA EMP001')
        ->and($baris->n_bank)->toBe('BBD')
        ->and($baris->a_bank)->toBe('-')
        ->and((string) $baris->v_emp_prdpay)->toBe('150000.00')
        ->and($baris->c_org_cur)->toBe('CF6300')
        ->and($baris->c_sal_paystat)->toBe('-')
        ->and($baris->c_org_payrecpt)->toBe('-')
        ->and($baris->i_inv_payrecpt)->toBe('-');
});

test('baris yang dihapus lewat tombol minus tidak ikut disimpan', function () {
    buatPotongan('EMP001', 150000);
    buatPotongan('EMP002', 125000);
    buatPotongan('EMP003', 100000);

    $component = bukaPopupPotongan(Livewire::test(CollectingGaji::class))
        ->assertSet('daftarPotongan', fn ($rows) => count($rows) === 3);

    $nikDihapus = $component->daftarPotongan[1]['nik'];

    $component
        ->call('hapusBarisPotongan', index: 1)
        ->assertSet('daftarPotongan', fn ($rows) => count($rows) === 2)
        ->call('okPotonganKaryawan');

    expect(Themppl::query()->count())->toBe(2)
        ->and(Themppl::query()->where('i_emp', $nikDihapus)->exists())->toBeFalse()
        ->and(Themppl::query()->orderBy('i_emp')->pluck('i_emp')->all())->toBe(['EMP001', 'EMP003']);
});

test('ok dengan popup kosong ditolak dan modal tetap terbuka', function () {
    // Tanpa baris TMEMPPL untuk tanggal ini: daftarPotongan kosong.

    Livewire::test(CollectingGaji::class)
        ->set('tanggalProsesGaji', TANGGAL_PROSES_GAJI)
        ->call('okPotonganKaryawan')
        ->assertNotified('Tidak ada data potongan untuk disimpan.')
        ->assertNotDispatched('close-modal', id: 'data-potongan-karyawan');

    expect(Themppl::query()->count())->toBe(0);
});

test('ok ulang untuk tanggal yang sama ditolak tanpa menambah baris', function () {
    buatPotongan('EMP001', 150000);
    buatPotongan('EMP002', 125000);

    $component = bukaPopupPotongan(Livewire::test(CollectingGaji::class))
        ->call('okPotonganKaryawan');

    expect(Themppl::query()->count())->toBe(2);

    // Popup dibuka lagi: TMEMPPL tetap menampilkan seluruh baris,
    // jadi OK kedua harus ditolak oleh guard tanggal + NIK.
    $component
        ->call('bukaPotonganKaryawan')
        ->call('okPotonganKaryawan')
        ->assertNotified('Potongan sudah pernah diproses.')
        ->assertNotDispatched('close-modal', id: 'data-potongan-karyawan');

    expect(Themppl::query()->count())->toBe(2);
});

test('buildIEmpRef mengikuti pola KU0000 MM YY dari tanggal gaji', function () {
    $service = app(CollectingGajiService::class);

    expect($service->buildIEmpRef('2025-03-21'))->toBe(I_EMP_REF_MARET_2025)
        ->and($service->buildIEmpRef('2025-03-24'))->toBe(I_EMP_REF_MARET_2025)
        ->and($service->buildIEmpRef('2025-12-01'))->toBe('0001/001.01/KU0000/12/25');
});
