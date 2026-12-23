<?php

use App\Filament\Pages\Pp10;
use App\Models\Tmemppl;
use App\Models\Tprrmempii;
use App\Models\User;
use App\Services\Pp10Service;
use Database\Seeders\Tmpp10Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(Tmpp10Seeder::class);

    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    Tprrmempii::query()->create(['i_emp' => 'EMP001', 'n_emp' => 'KARYAWAN TEST']);
});

function pp10Header(): array
{
    return [
        'i_emp' => 'EMP001',
    ];
}

function pp10Row(string $type = 'GAJI', int $nilai = 1500000, ?array $penerima = null): array
{
    return array_merge([
        'n_emp_pl' => 'PL TEST',
        'n_bank_pl' => 'BCA',
        'i_acct_pl' => '1234567890',
        'c_type' => $type,
        'v_emp_prdpay' => $nilai,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ], $penerima ?? []);
}

it('renders the pp10 page with grid and ok cancel close actions', function () {
    Livewire::test(Pp10::class)
        ->assertSuccessful()
        ->assertSee('PP10')
        ->assertSee('Data PP10')
        ->assertSee('Rincian PP10')
        ->assertSee('Nama Penerima')
        ->assertSee('No. Rekening')
        ->assertSee('OK');
});

it('shows pp10 type options from the tmpp10 table', function () {
    Livewire::test(Pp10::class)
        ->assertSet('tipePp10Options', ['GAJI', 'KOPERASI', 'TBP', 'THR'])
        ->assertSee('KOPERASI')
        ->assertSee('TBP');
});

it('starts with one empty grid row', function () {
    Livewire::test(Pp10::class)
        ->assertCount('gridRows', 1)
        ->assertSet('barisTersimpan', 0);
});

it('adds and removes grid rows', function () {
    Livewire::test(Pp10::class)
        ->call('tambahBaris')
        ->assertCount('gridRows', 2)
        ->call('hapusBaris', index: 0)
        ->assertCount('gridRows', 1);
});

it('fills employee name when a registered nik is typed', function () {
    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertSet('data.n_emp', 'KARYAWAN TEST');
});

it('saves every grid row on ok', function () {
    $component = Livewire::test(Pp10::class);

    foreach (pp10Header() as $key => $value) {
        $component->set("data.{$key}", $value);
    }

    $component
        ->set('gridRows.0', pp10Row('GAJI', 1500000))
        ->call('tambahBaris')
        ->set('gridRows.1', pp10Row('THR', 2000000))
        ->call('ok');

    expect(Tmemppl::query()->count())->toBe(2);
    expect(Tmemppl::query()->where('c_type', 'GAJI')->first()->v_emp_prdpay)->toEqual(1500000.00);
    expect(Tmemppl::query()->where('c_type', 'THR')->first()->v_emp_prdpay)->toEqual(2000000.00);
    expect(Tmemppl::query()->where('c_type', 'THR')->first()->n_emp_pl)->toBe('PL TEST');
});

it('blocks ok when nik is not registered', function () {
    $component = Livewire::test(Pp10::class);

    foreach (pp10Header() as $key => $value) {
        $component->set("data.{$key}", $value);
    }

    $component
        ->set('data.i_emp', 'XXXX')
        ->assertSet('data.n_emp', '')
        ->set('gridRows.0', pp10Row())
        ->call('ok');

    expect(Tmemppl::query()->count())->toBe(0);
});

it('blocks ok when no grid row is filled', function () {
    $component = Livewire::test(Pp10::class);

    foreach (pp10Header() as $key => $value) {
        $component->set("data.{$key}", $value);
    }

    $component->call('ok');

    expect(Tmemppl::query()->count())->toBe(0);
});

it('rolls back all rows when one grid row is invalid', function () {
    $component = Livewire::test(Pp10::class);

    foreach (pp10Header() as $key => $value) {
        $component->set("data.{$key}", $value);
    }

    $component
        ->set('gridRows.0', pp10Row('GAJI'))
        ->call('tambahBaris')
        ->set('gridRows.1', array_merge(pp10Row('THR'), [
            'd_start' => '2026-12-31',
            'd_finish' => '2026-01-01',
        ]))
        ->call('ok');

    expect(Tmemppl::query()->count())->toBe(0);
});

it('resets form and grid on cancel', function () {
    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->set('gridRows.0', pp10Row())
        ->call('tambahBaris')
        ->assertCount('gridRows', 2)
        ->call('cancel')
        ->assertSet('data.i_emp', '')
        ->assertSet('nikTerkunci', false)
        ->assertSet('barisTersimpan', 0)
        ->assertCount('gridRows', 1);
});

it('loads saved data and locks the form on a known nik', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [
        pp10Row('GAJI', 1500000),
        pp10Row('THR', 2000000),
    ]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertSet('nikTerkunci', true)
        ->assertSet('barisTersimpan', 2)
        ->assertCount('gridRows', 2)
        ->assertSet('gridRows.0.n_emp_pl', 'PL TEST')
        ->assertSet('gridRows.0.n_bank_pl', 'BCA')
        ->assertSet('gridRows.0.i_acct_pl', '1234567890')
        ->assertSet('gridRows.0.c_type', 'GAJI')
        ->assertSet('gridRows.1.c_type', 'THR');
});

it('marks expired saved rows as gray and prevents deleting them', function () {
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-22 12:00:00'));
    app(Pp10Service::class)->createRows(pp10Header(), [
        pp10Row('GAJI', 1500000, ['d_finish' => '2026-12-21']),
    ]);

    $component = Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertDontSee('Status')
        ->assertDontSee('Kedaluwarsa')
        ->assertSeeHtml('bg-gray-100/80')
        ->assertSeeHtml('disabled')
        ->call('hapusBaris', index: 0)
        ->assertCount('gridRows', 1)
        ->assertSet('barisDihapus', []);

    expect(Tmemppl::query()->count())->toBe(1);
});

it('keeps a row active through its finish date', function () {
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-22 12:00:00'));
    app(Pp10Service::class)->createRows(pp10Header(), [
        pp10Row('GAJI', 1500000, ['d_finish' => '2026-12-22']),
    ]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->call('hapusBaris', index: 0)
        ->assertCount('gridRows', 1)
        ->assertSet('barisDihapus.0.c_type', 'GAJI');
});

it('ignores date edits to expired saved rows', function () {
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-22 12:00:00'));
    app(Pp10Service::class)->createRows(pp10Header(), [
        pp10Row('GAJI', 1500000, ['d_finish' => '2026-12-21']),
    ]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->set('gridRows.0.d_start', '2026-01-02')
        ->call('ok')
        ->assertSet('gridRows.0.d_start', '2026-01-01');

    $row = Tmemppl::query()->first();

    expect($row->d_start->format('Y-m-d'))->toBe('2026-01-01');
});

it('notifies instead of saving on ok when locked without changes', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row()]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertSet('nikTerkunci', true)
        ->call('ok');

    expect(Tmemppl::query()->count())->toBe(1);
});

it('clears and unlocks when nik is changed to an unknown one', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row()]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertSet('nikTerkunci', true)
        ->set('data.i_emp', 'XXXX')
        ->assertSet('nikTerkunci', false)
        ->assertSet('barisTersimpan', 0)
        ->assertSet('gridRows.0.n_emp_pl', '')
        ->assertSet('data.n_emp', '')
        ->assertCount('gridRows', 1);
});

it('prefills the recipient data on a new row while locked', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row()]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->call('tambahBaris')
        ->assertCount('gridRows', 2)
        ->assertSet('gridRows.1.n_emp_pl', 'PL TEST')
        ->assertSet('gridRows.1.n_bank_pl', 'BCA')
        ->assertSet('gridRows.1.i_acct_pl', '1234567890')
        ->assertSet('gridRows.1.c_type', '');
});

it('removes a saved row from the grid and deletes it on ok', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [
        pp10Row('GAJI', 1500000),
        pp10Row('THR', 2000000),
    ]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertSet('barisTersimpan', 2)
        ->call('hapusBaris', index: 0)
        ->assertCount('gridRows', 1)
        ->assertSet('barisTersimpan', 1)
        ->assertSet('barisDihapus.0.c_type', 'GAJI')
        ->call('ok');

    expect(Tmemppl::query()->count())->toBe(1);
    expect(Tmemppl::query()->where('c_type', 'GAJI')->count())->toBe(0);
    expect(Tmemppl::query()->where('c_type', 'THR')->count())->toBe(1);
});

it('discards pending deletions on cancel', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row()]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->call('hapusBaris', index: 0)
        ->assertSet('barisDihapus.0.c_type', 'GAJI')
        ->call('cancel')
        ->assertSet('barisDihapus', []);

    expect(Tmemppl::query()->count())->toBe(1);
});

it('deletes saved rows and inserts new rows in one save', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row('GAJI', 1500000)]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->call('hapusBaris', index: 0)
        ->assertCount('gridRows', 1)
        ->call('tambahBaris')
        ->set('gridRows.1', pp10Row('TBP', 750000))
        ->call('ok');

    expect(Tmemppl::query()->count())->toBe(1);
    expect(Tmemppl::query()->where('c_type', 'GAJI')->count())->toBe(0);
    expect(Tmemppl::query()->where('c_type', 'TBP')->count())->toBe(1);
});

it('updates the dates of a saved row on ok', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row('GAJI', 1500000)]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertSet('barisAwal.0.d_start', '2026-01-01')
        ->set('gridRows.0.d_start', '2026-02-01')
        ->set('gridRows.0.d_finish', '2026-11-30')
        ->call('ok');

    $row = Tmemppl::query()->where('c_type', 'GAJI')->first();

    expect(Tmemppl::query()->count())->toBe(1);
    expect($row->d_start->format('Y-m-d'))->toBe('2026-02-01');
    expect($row->d_finish->format('Y-m-d'))->toBe('2026-11-30');
});

it('rejects an invalid date range on a saved row and keeps the old dates', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row('GAJI', 1500000)]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->set('gridRows.0.d_start', '2026-12-31')
        ->set('gridRows.0.d_finish', '2026-01-01')
        ->call('ok');

    $row = Tmemppl::query()->where('c_type', 'GAJI')->first();

    expect(Tmemppl::query()->count())->toBe(1);
    expect($row->d_start->format('Y-m-d'))->toBe('2026-01-01');
    expect($row->d_finish->format('Y-m-d'))->toBe('2026-12-31');
});

it('discards date edits on cancel', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row('GAJI', 1500000)]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->set('gridRows.0.d_start', '2026-02-01')
        ->call('cancel')
        ->assertSet('barisAwal', []);

    $row = Tmemppl::query()->where('c_type', 'GAJI')->first();

    expect($row->d_start->format('Y-m-d'))->toBe('2026-01-01');
});

it('deletes a saved row using its original snapshot after dates are edited', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row('GAJI', 1500000)]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->set('gridRows.0.d_start', '2026-02-01')
        ->call('hapusBaris', index: 0)
        ->assertSet('barisDihapus.0.d_start', '2026-01-01')
        ->call('ok');

    expect(Tmemppl::query()->count())->toBe(0);
});

it('updates dates and inserts new rows in one save', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row('GAJI', 1500000)]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->set('gridRows.0.d_finish', '2026-10-31')
        ->call('tambahBaris')
        ->set('gridRows.1', pp10Row('THR', 2000000))
        ->call('ok');

    expect(Tmemppl::query()->count())->toBe(2);
    expect(Tmemppl::query()->where('c_type', 'GAJI')->first()->d_finish->format('Y-m-d'))->toBe('2026-10-31');
    expect(Tmemppl::query()->where('c_type', 'THR')->count())->toBe(1);
});

it('appends new rows while locked and saves only the new rows', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row('GAJI', 1500000)]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertSet('barisTersimpan', 1)
        ->call('tambahBaris')
        ->set('gridRows.1', pp10Row('THR', 2000000))
        ->call('ok');

    expect(Tmemppl::query()->count())->toBe(2);
    expect(Tmemppl::query()->where('c_type', 'GAJI')->count())->toBe(1);
    expect(Tmemppl::query()->where('c_type', 'THR')->count())->toBe(1);
});

it('auto-reloads the same nik and stays locked after adding rows', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row('GAJI', 1500000)]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->call('tambahBaris')
        ->set('gridRows.1', pp10Row('THR', 2000000))
        ->call('ok')
        ->assertSet('data.i_emp', 'EMP001')
        ->assertSet('nikTerkunci', true)
        ->assertSet('barisTersimpan', 2)
        ->assertCount('gridRows', 2)
        ->assertSet('gridRows.1.n_emp_pl', 'PL TEST');
});

it('blocks ok when a new row is missing recipient data', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row()]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->call('tambahBaris')
        ->set('gridRows.1', pp10Row('THR', 2000000, [
            'n_emp_pl' => '',
            'n_bank_pl' => '',
            'i_acct_pl' => '',
        ]))
        ->call('ok');

    expect(Tmemppl::query()->count())->toBe(1);
});

it('truncates a saved period when a new row uses the same finish date', function () {
    app(Pp10Service::class)->createRow(array_merge(['i_emp' => 'EMP001'], pp10Row('GAJI', 1500000, [
        'd_start' => '2026-10-28',
        'd_finish' => '2028-10-28',
    ])));

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->call('tambahBaris')
        ->set('gridRows.1', pp10Row('GAJI', 1500000, [
            'd_start' => '2026-12-01',
            'd_finish' => '2028-10-28',
        ]))
        ->call('ok')
        ->assertSuccessful();

    $rows = Tmemppl::query()->where('c_type', 'GAJI')->orderBy('d_start')->get();

    expect($rows)->toHaveCount(2);
    expect($rows[0]->d_start->format('Y-m-d'))->toBe('2026-10-28');
    expect($rows[0]->d_finish->format('Y-m-d'))->toBe('2026-11-01');
    expect($rows[1]->d_start->format('Y-m-d'))->toBe('2026-12-01');
    expect($rows[1]->d_finish->format('Y-m-d'))->toBe('2028-10-28');
});

it('closes a containing saved period before the new row and keeps it active', function () {
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row()]);

    $component = Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->call('tambahBaris')
        ->set('gridRows.1', pp10Row('GAJI', 1500000, [
            'd_start' => '2026-03-01',
            'd_finish' => '2026-06-30',
        ]))
        ->call('ok');

    $component
        ->assertDontSee('NONAKTIF')
        ->assertSet('barisNonaktif', []);

    $lama = Tmemppl::query()->where('d_start', '2026-01-01')->first();

    expect($lama->d_finish->format('Y-m-d'))->toBe('2026-02-01');

    $component
        ->set('data.i_emp', 'emp001')
        ->assertDontSee('NONAKTIF');
});

it('deletes a nonaktif row and clears its marker', function () {
    $this->travelTo(\Illuminate\Support\Carbon::parse('2026-01-01 12:00:00'));
    app(Pp10Service::class)->createRows(pp10Header(), [pp10Row()]);

    $component = Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->call('tambahBaris')
        ->set('gridRows.1', pp10Row('GAJI', 1500000, [
            'd_start' => '2026-03-01',
            'd_finish' => '2026-06-30',
        ]))
        ->call('ok');

    $component->call('hapusBaris', 0)->call('ok')
        ->assertSet('barisNonaktif', [])
        ->assertDontSee('NONAKTIF');

    expect(Tmemppl::query()->count())->toBe(1);
    expect(Tmemppl::query()->first()->d_start->format('Y-m-d'))->toBe('2026-03-01');
});
