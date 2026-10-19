<?php

use App\Filament\Pages\Pp10;
use App\Models\Tmemppl;
use App\Models\Tprrmempii;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->actingAs($this->user);

    Tprrmempii::query()->create(['i_emp' => 'EMP001', 'n_emp' => 'KARYAWAN TEST']);
});

function pp10Header(): array
{
    return [
        'i_emp' => 'EMP001',
        'n_emp_pl' => 'PL TEST',
        'n_bank_pl' => 'BCA',
        'i_acct_pl' => '1234567890',
    ];
}

function pp10Row(string $type = 'GAJI', int $nilai = 1500000): array
{
    return [
        'c_type' => $type,
        'v_emp_prdpay' => $nilai,
        'd_start' => '2026-01-01',
        'd_finish' => '2026-12-31',
    ];
}

it('renders the pp10 page with grid and ok cancel close actions', function () {
    Livewire::test(Pp10::class)
        ->assertSuccessful()
        ->assertSee('PP10')
        ->assertSee('Data PP10')
        ->assertSee('Rincian PP10')
        ->assertSee('OK');
});

it('starts with one empty grid row', function () {
    Livewire::test(Pp10::class)
        ->assertCount('gridRows', 1);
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
        ->assertCount('gridRows', 1);
});

it('loads saved data and locks the form on a known nik', function () {
    app(\App\Services\Pp10Service::class)->createRows(pp10Header(), [
        pp10Row('GAJI', 1500000),
        pp10Row('THR', 2000000),
    ]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertSet('nikTerkunci', true)
        ->assertSet('data.n_emp_pl', 'PL TEST')
        ->assertSet('data.n_bank_pl', 'BCA')
        ->assertSet('data.i_acct_pl', '1234567890')
        ->assertCount('gridRows', 2)
        ->assertSet('gridRows.0.c_type', 'GAJI')
        ->assertSet('gridRows.1.c_type', 'THR');
});

it('notifies instead of saving on ok when locked without changes', function () {
    app(\App\Services\Pp10Service::class)->createRows(pp10Header(), [pp10Row()]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertSet('nikTerkunci', true)
        ->call('ok');

    expect(Tmemppl::query()->count())->toBe(1);
});

it('clears and unlocks when nik is changed to an unknown one', function () {
    app(\App\Services\Pp10Service::class)->createRows(pp10Header(), [pp10Row()]);

    Livewire::test(Pp10::class)
        ->set('data.i_emp', 'EMP001')
        ->assertSet('nikTerkunci', true)
        ->set('data.i_emp', 'XXXX')
        ->assertSet('nikTerkunci', false)
        ->assertSet('data.n_emp_pl', '')
        ->assertSet('data.n_emp', '')
        ->assertCount('gridRows', 1);
});
