<?php

use App\Models\Tmemppl;
use App\Models\Tprrmempii;
use App\Models\Trorg;
use App\Services\Pp10Service;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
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
})->throws(RuntimeException::class, 'Baris 1: nama penerima wajib diisi.');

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
})->throws(RuntimeException::class, 'Baris 5: tanggal akhir tidak boleh sebelum tanggal mulai.');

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

    expect($result)->toBe(['inserted' => 1, 'deleted' => 1, 'updated' => 0]);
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

    expect($result)->toBe(['inserted' => 0, 'deleted' => 1, 'updated' => 0]);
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

    expect($result)->toBe(['inserted' => 0, 'deleted' => 0, 'updated' => 1]);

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
