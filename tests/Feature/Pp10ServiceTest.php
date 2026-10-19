<?php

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
        'c_type' => 'GAJI',
        'v_emp_prdpay' => 1500000.0,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ]);
});
