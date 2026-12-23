<?php

use App\Models\Tmemppl;
use App\Models\Tprrmempii;
use App\Models\Trorg;
use App\Services\Pp10Service;
use Database\Seeders\Tmpp10Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(Tmpp10Seeder::class);

    Trorg::query()->create(['c_org_cur' => 'CF0000', 'n_org' => 'Divisi Test']);
    Tprrmempii::query()->create(['i_emp' => 'EMP001', 'n_emp' => 'KARYAWAN TEST', 'c_org_cur' => 'CF0000']);
});

it('finds an employee by nik case-insensitively', function () {
    $service = app(Pp10Service::class);

    expect($service->lookupEmployee('EMP001')?->n_emp)->toBe('KARYAWAN TEST');
    expect($service->lookupEmployee('emp001')?->n_emp)->toBe('KARYAWAN TEST');
    expect($service->lookupEmployee('XXXX'))->toBeNull();
    expect($service->lookupEmployee(''))->toBeNull();
    expect($service->lookupEmployee(null))->toBeNull();
});

it('reads pp10 type options from the tmpp10 table', function () {
    DB::table('tmpp10')->insert(['c_cost' => '50A', 'e_pp10' => 'GAJI']);

    expect(app(Pp10Service::class)->getTipeOptions())
        ->toBe(['GAJI', 'KOPERASI', 'TBP', 'THR']);
});

it('rejects a grid row whose type is not registered in tmpp10', function () {
    app(Pp10Service::class)->createRows(['i_emp' => 'EMP001'], [[
        'n_emp_pl' => 'PL TEST',
        'n_bank_pl' => 'BCA',
        'i_acct_pl' => '1234567890',
        'c_type' => 'BONUS',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]]);
})->throws(RuntimeException::class, 'Baris 1: Tipe PP10 tidak valid.');

it('rejects a date update when the stored type is not registered in tmpp10', function () {
    $service = app(Pp10Service::class);

    $service->createRow([
        'i_emp' => 'EMP001',
        'n_emp_pl' => 'PL TEST',
        'i_acct_pl' => '1234567890',
        'n_bank_pl' => 'BCA',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);

    DB::table('tmemppl')->update(['c_type' => 'LEGACY']);

    $service->applyChanges(['i_emp' => 'EMP001'], [], [], [[
        'original' => [
            'n_emp_pl' => 'PL TEST',
            'n_bank_pl' => 'BCA',
            'i_acct_pl' => '1234567890',
            'c_type' => 'LEGACY',
            'v_emp_prdpay' => 1500000,
            'd_start' => '2026-01-01',
            'd_finish' => '2026-12-31',
        ],
        'd_start' => '2026-02-01',
        'd_finish' => '2026-12-31',
    ]]);
})->throws(RuntimeException::class, 'Baris 1: Tipe PP10 tidak valid.');

it('stores a pp10 row with the employee unit snapshot', function () {
    $row = app(Pp10Service::class)->createRow([
        'i_emp' => 'emp001',
        'n_emp_pl' => 'PL TEST',
        'i_acct_pl' => '1234567890',
        'n_bank_pl' => 'BCA',
        'c_type' => 'THR',
        'v_emp_prdpay' => 2000000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);

    expect($row->i_emp)->toBe('EMP001');
    expect($row->c_type)->toBe('THR');
    expect($row->c_org_cur)->toBe('CF0000');
    expect((float) $row->v_emp_prdpay)->toEqual(2000000.00);
});

it('rejects createRow for an unregistered nik', function () {
    app(Pp10Service::class)->createRow([
        'i_emp' => 'XXXX',
        'n_emp_pl' => 'PL TEST',
        'i_acct_pl' => '1234567890',
        'n_bank_pl' => 'BCA',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1000000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);
})->throws(RuntimeException::class, 'NIK karyawan tidak terdaftar di TPRRMEMPII.');

it('lists pp10 rows with employee and unit names', function () {
    app(Pp10Service::class)->createRow([
        'i_emp' => 'EMP001',
        'n_emp_pl' => 'PL TEST',
        'i_acct_pl' => '1234567890',
        'n_bank_pl' => 'BCA',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);

    $rows = app(Pp10Service::class)->getDaftarPp10();

    expect($rows)->toHaveCount(1);
    expect($rows[0]->nik)->toBe('EMP001');
    expect($rows[0]->nama_karyawan)->toBe('KARYAWAN TEST');
    expect($rows[0]->unit_kode)->toBe('CF0000');
    expect($rows[0]->unit_nama)->toBe('Divisi Test');
});

it('returns saved rows by nik with grid-ready dates', function () {
    $service = app(Pp10Service::class);

    expect($service->getRowsByNik('EMP001'))->toHaveCount(0);
    expect($service->getRowsByNik(''))->toHaveCount(0);

    $service->createRow([
        'i_emp' => 'EMP001',
        'n_emp_pl' => 'PL TEST',
        'i_acct_pl' => '1234567890',
        'n_bank_pl' => 'BCA',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);

    $rows = $service->getRowsByNik('emp001');

    expect($rows)->toHaveCount(1);

    $grid = Pp10Service::mapRowToGrid($rows->first());

    expect($grid)->toBe([
        'n_emp_pl' => 'PL TEST',
        'n_bank_pl' => 'BCA',
        'i_acct_pl' => '1234567890',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000.0,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);
});

it('rejects a grid row when recipient data is missing', function () {
    app(Pp10Service::class)->createRows(['i_emp' => 'EMP001'], [[
        'n_emp_pl' => '',
        'n_bank_pl' => '',
        'i_acct_pl' => '',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]]);
})->throws(RuntimeException::class, 'Baris 1: Nama Penerima wajib diisi.');

it('numbers validation messages from the given row offset', function () {
    app(Pp10Service::class)->createRows(['i_emp' => 'EMP001'], [[
        'n_emp_pl' => 'PL TEST',
        'n_bank_pl' => 'BCA',
        'i_acct_pl' => '1234567890',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-12-31',
        'd_finish' => '2026-01-01',
    ]], 4);
})->throws(RuntimeException::class, 'Baris 5: Tanggal akhir tidak boleh sebelum tanggal mulai.');

it('applies deletions and insertions in one transaction', function () {
    $service = app(Pp10Service::class);

    $service->createRow([
        'i_emp' => 'EMP001',
        'n_emp_pl' => 'PL TEST',
        'i_acct_pl' => '1234567890',
        'n_bank_pl' => 'BCA',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [[
        'n_emp_pl' => 'PL TEST',
        'n_bank_pl' => 'BCA',
        'i_acct_pl' => '1234567890',
        'c_type' => 'THR',
        'v_emp_prdpay' => 2000000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]], [[
        'n_emp_pl' => 'PL TEST',
        'n_bank_pl' => 'BCA',
        'i_acct_pl' => '1234567890',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]]);

    expect($result)->toMatchArray(['inserted' => 1, 'deleted' => 1, 'updated' => 0]);
    expect(Tmemppl::query()->count())->toBe(1);
    expect(Tmemppl::query()->where('c_type', 'THR')->count())->toBe(1);
});

it('deletes saved rows without inserting when no new rows are given', function () {
    $service = app(Pp10Service::class);

    $service->createRow([
        'i_emp' => 'EMP001',
        'n_emp_pl' => 'PL TEST',
        'i_acct_pl' => '1234567890',
        'n_bank_pl' => 'BCA',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [], [[
        'n_emp_pl' => 'PL TEST',
        'n_bank_pl' => 'BCA',
        'i_acct_pl' => '1234567890',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]]);

    expect($result)->toMatchArray(['inserted' => 0, 'deleted' => 1, 'updated' => 0]);
    expect(Tmemppl::query()->count())->toBe(0);
});

it('rolls back deletions when a new row is invalid', function () {
    $service = app(Pp10Service::class);

    $service->createRow([
        'i_emp' => 'EMP001',
        'n_emp_pl' => 'PL TEST',
        'i_acct_pl' => '1234567890',
        'n_bank_pl' => 'BCA',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);

    try {
        $service->applyChanges(['i_emp' => 'EMP001'], [[
            'n_emp_pl' => '',
            'n_bank_pl' => '',
            'i_acct_pl' => '',
            'c_type' => 'THR',
            'v_emp_prdpay' => 2000000,
            'd_start' => '2026-01-01',
            'd_finish' => '2026-12-31',
        ]], [[
            'n_emp_pl' => 'PL TEST',
            'n_bank_pl' => 'BCA',
            'i_acct_pl' => '1234567890',
            'c_type' => 'GAJI',
            'v_emp_prdpay' => 1500000,
            'd_start' => '2026-01-01',
            'd_finish' => '2026-12-31',
        ]]);
    } catch (RuntimeException) {
        // expected
    }

    expect(Tmemppl::query()->count())->toBe(1);
});

it('updates the dates of a saved row by snapshot', function () {
    $service = app(Pp10Service::class);

    $service->createRow([
        'i_emp' => 'EMP001',
        'n_emp_pl' => 'PL TEST',
        'i_acct_pl' => '1234567890',
        'n_bank_pl' => 'BCA',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [], [], [[
        'original' => [
            'n_emp_pl' => 'PL TEST',
            'n_bank_pl' => 'BCA',
            'i_acct_pl' => '1234567890',
            'c_type' => 'GAJI',
            'v_emp_prdpay' => 1500000,
            'd_start' => '2026-01-01',
            'd_finish' => '2026-12-31',
        ],
        'd_start' => '2026-02-01',
        'd_finish' => '2026-11-30',
    ]]);

    expect($result)->toMatchArray(['inserted' => 0, 'deleted' => 0, 'updated' => 1]);

    $row = Tmemppl::query()->where('c_type', 'GAJI')->first();

    expect($row->d_start->format('Y-m-d'))->toBe('2026-02-01');
    expect($row->d_finish->format('Y-m-d'))->toBe('2026-11-30');
});

it('rolls back date updates when the new range is invalid', function () {
    $service = app(Pp10Service::class);

    $service->createRow([
        'i_emp' => 'EMP001',
        'n_emp_pl' => 'PL TEST',
        'i_acct_pl' => '1234567890',
        'n_bank_pl' => 'BCA',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);

    try {
        $service->applyChanges(['i_emp' => 'EMP001'], [], [], [[
            'original' => [
                'n_emp_pl' => 'PL TEST',
                'n_bank_pl' => 'BCA',
                'i_acct_pl' => '1234567890',
                'c_type' => 'GAJI',
                'v_emp_prdpay' => 1500000,
                'd_start' => '2026-01-01',
                'd_finish' => '2026-12-31',
            ],
            'd_start' => '2026-12-31',
            'd_finish' => '2026-01-01',
        ]]);
    } catch (RuntimeException) {
        // expected
    }

    $row = Tmemppl::query()->where('c_type', 'GAJI')->first();

    expect($row->d_start->format('Y-m-d'))->toBe('2026-01-01');
    expect($row->d_finish->format('Y-m-d'))->toBe('2026-12-31');
});

function pp10BentrokRow(array $overrides = []): array
{
    return array_merge([
        'i_emp' => 'EMP001',
        'n_emp_pl' => 'PL TEST',
        'n_bank_pl' => 'BCA',
        'i_acct_pl' => '1234567890',
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ], $overrides);
}

it('truncates the saved finish date when a new row overlaps its tail', function () {
    $service = app(Pp10Service::class);

    $service->createRow(pp10BentrokRow([
        'd_start' => '2026-10-28',
        'd_finish' => '2028-10-28',
    ]));

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [
        pp10BentrokRow([
            'd_start' => '2026-12-01',
            'd_finish' => '2028-10-28',
        ]),
    ], []);

    expect($result['inserted'])->toBe(1)
        ->and($result['updated'])->toBe(1)
        ->and($result['catatan'])->not->toBeEmpty();

    expect($result['catatan'][0])->toContain('tanggal akhir diubah menjadi 01-11-2026');

    $rows = Tmemppl::query()->where('c_type', 'GAJI')->orderBy('d_start')->get();

    expect($rows)->toHaveCount(2);
    expect($rows[0]->d_start->format('Y-m-d'))->toBe('2026-10-28');
    expect($rows[0]->d_finish->format('Y-m-d'))->toBe('2026-11-01');
    expect($rows[1]->d_start->format('Y-m-d'))->toBe('2026-12-01');
    expect($rows[1]->d_finish->format('Y-m-d'))->toBe('2028-10-28');
});

it('updates overlap dates when saved fixed-width values contain Oracle padding', function () {
    DB::table('tmemppl')->insert([
        'i_emp' => 'EMP001',
        'n_emp_pl' => str_pad('PL TEST', 100),
        'c_org_cur' => 'CF0000',
        'i_acct_pl' => str_pad('1234567890', 20),
        'n_bank_pl' => str_pad('BCA', 3),
        'c_type' => str_pad('GAJI', 10),
        'v_emp_prdpay' => 1500000,
        'd_start' => '2018-08-21',
        'd_finish' => '2023-09-21',
    ]);

    $result = app(Pp10Service::class)->applyChanges(['i_emp' => 'EMP001'], [
        pp10BentrokRow([
            'i_acct_pl' => '1234567891',
            'd_start' => '2018-10-03',
            'd_finish' => '2023-09-21',
        ]),
    ], [], [], 0, [], true);

    expect($result['inserted'])->toBe(1)
        ->and($result['updated'])->toBe(1);

    $tanggalAkhir = DB::table('tmemppl')
        ->whereRaw('TRIM(i_acct_pl) = ?', ['1234567890'])
        ->value('d_finish');

    expect(substr((string) $tanggalAkhir, 0, 10))->toBe('2018-09-03');
});

it('truncates the saved start date when a new row overlaps its head', function () {
    $service = app(Pp10Service::class);

    $service->createRow(pp10BentrokRow());

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [
        pp10BentrokRow([
            'd_start' => '2025-06-01',
            'd_finish' => '2026-03-31',
        ]),
    ], []);

    expect($result['updated'])->toBe(1);

    $lama = Tmemppl::query()->where('d_start', '2026-04-01')->first();

    expect($lama)->not->toBeNull();
    expect($lama->d_finish->format('Y-m-d'))->toBe('2026-12-31');
});

it('leaves adjacent ranges and different types untouched', function () {
    $service = app(Pp10Service::class);

    $service->createRow(pp10BentrokRow([
        'd_start' => '2026-01-01',
        'd_finish' => '2026-06-30',
    ]));

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [
        pp10BentrokRow([
            'd_start' => '2026-07-01',
            'd_finish' => '2026-12-31',
        ]),
        pp10BentrokRow([
            'c_type' => 'THR',
            'd_start' => '2026-05-01',
            'd_finish' => '2026-05-31',
        ]),
    ], []);

    expect($result['inserted'])->toBe(2)
        ->and($result['updated'])->toBe(0)
        ->and($result['catatan'])->toBe([]);

    $gaji = Tmemppl::query()->where('c_type', 'GAJI')->orderBy('d_start')->get();

    expect($gaji)->toHaveCount(2);
    expect($gaji[0]->d_finish->format('Y-m-d'))->toBe('2026-06-30');
});

it('closes a containing saved period before the new row', function () {
    $service = app(Pp10Service::class);

    $original = pp10BentrokRow();
    $service->createRow($original);

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [
        pp10BentrokRow([
            'd_start' => '2026-03-01',
            'd_finish' => '2026-06-30',
        ]),
    ], []);

    expect($result['updated'])->toBe(1)
        ->and($result['nonaktif'])->toBe([])
        ->and($result['catatan'])->not->toBeEmpty();

    $lama = Tmemppl::query()->where('d_start', '2026-01-01')->first();

    expect($lama->d_finish->format('Y-m-d'))->toBe('2026-02-01');
});

it('flags a saved row as nonaktif when a new row fully covers it', function () {
    $service = app(Pp10Service::class);

    $original = pp10BentrokRow([
        'd_start' => '2026-03-01',
        'd_finish' => '2026-06-30',
    ]);
    $service->createRow($original);

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [
        pp10BentrokRow(),
    ], []);

    expect($result['updated'])->toBe(0)
        ->and($result['nonaktif'])->toBe([Pp10Service::snapshotKey($original)]);

    $lama = Tmemppl::query()->whereDate('d_start', '2026-03-01')->first();

    expect($lama->d_finish->format('Y-m-d'))->toBe('2026-06-30');
});

it('excludes rows marked for deletion from overlap checks', function () {
    $service = app(Pp10Service::class);

    $lama = pp10BentrokRow();
    $service->createRow($lama);

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [
        pp10BentrokRow([
            'd_start' => '2026-03-01',
            'd_finish' => '2026-06-30',
        ]),
    ], [$lama]);

    expect($result['deleted'])->toBe(1)
        ->and($result['updated'])->toBe(0)
        ->and($result['nonaktif'])->toBe([]);

    $baru = Tmemppl::query()->first();

    expect(Tmemppl::query()->count())->toBe(1);
    expect($baru->d_start->format('Y-m-d'))->toBe('2026-03-01');
    expect($baru->d_finish->format('Y-m-d'))->toBe('2026-06-30');
});

it('applies overlap rules when a saved row date edit collides with another saved row', function () {
    $service = app(Pp10Service::class);

    $a = pp10BentrokRow([
        'd_start' => '2026-01-01',
        'd_finish' => '2026-06-30',
    ]);
    $b = pp10BentrokRow([
        'd_start' => '2026-07-01',
        'd_finish' => '2026-12-31',
    ]);

    $service->createRow($a);
    $service->createRow($b);

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [], [], [[
        'original' => $a,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-08-15',
    ]]);

    expect($result['updated'])->toBe(2)
        ->and($result['catatan'])->not->toBeEmpty();

    $rows = Tmemppl::query()->where('c_type', 'GAJI')->orderBy('d_start')->get();

    expect($rows[0]->d_finish->format('Y-m-d'))->toBe('2026-08-15');
    expect($rows[1]->d_start->format('Y-m-d'))->toBe('2026-08-16');
    expect($rows[1]->d_finish->format('Y-m-d'))->toBe('2026-12-31');
});

it('skips rows that are already marked nonaktif', function () {
    $service = app(Pp10Service::class);

    $lama = pp10BentrokRow();
    $service->createRow($lama);

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [
        pp10BentrokRow([
            'd_start' => '2026-03-01',
            'd_finish' => '2026-06-30',
        ]),
    ], [], [], 0, [Pp10Service::snapshotKey($lama)]);

    expect($result['updated'])->toBe(0)
        ->and($result['nonaktif'])->toBe([]);

    $rows = Tmemppl::query()->where('c_type', 'GAJI')->orderBy('d_start')->get();

    expect($rows)->toHaveCount(2);
    expect($rows[0]->d_finish->format('Y-m-d'))->toBe('2026-12-31');
});

it('keeps a date edit when the row can be closed before a new period', function () {
    $service = app(Pp10Service::class);

    $original = pp10BentrokRow([
        'd_start' => '2026-06-01',
        'd_finish' => '2026-12-31',
    ]);
    $service->createRow($original);

    $result = $service->applyChanges(['i_emp' => 'EMP001'], [
        pp10BentrokRow([
            'd_start' => '2026-03-01',
            'd_finish' => '2026-06-30',
        ]),
    ], [], [[
        'original' => $original,
        'd_start' => '2026-02-01',
        'd_finish' => '2026-12-31',
    ]]);

    expect($result['updated'])->toBe(2)
        ->and($result['inserted'])->toBe(1)
        ->and($result['nonaktif'])->toBe([]);

    $lama = Tmemppl::query()->whereDate('d_start', '2026-02-01')->first();

    expect($lama->d_start->format('Y-m-d'))->toBe('2026-02-01');
    expect($lama->d_finish->format('Y-m-d'))->toBe('2026-02-01');
});
