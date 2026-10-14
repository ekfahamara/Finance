<?php

namespace App\Filament\Pages;

use App\Models\Tmemppl;
use App\Models\Tprrmempii;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Throwable;
use UnitEnum;

/**
 * Form polosan PP10 (TMEMPPL).
 *
 * TODO(PP10): proses bisnis (update/delete/print) menyusul setelah
 * definisi proses bisnis dan kebutuhan voucher/cetak ditetapkan.
 *
 * @property Schema $form
 */
class Pp10 extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';

    protected static string|UnitEnum|null $navigationGroup = 'Cash Out';

    protected static ?string $navigationLabel = 'PP10';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'cash-out/pp10';

    protected string $view = 'filament.pages.pp10';

    public ?array $data = [];

    public function getTitle(): string
    {
        return 'PP10';
    }

    public function mount(): void
    {
        $this->form->fill([
            'i_emp' => '',
            'n_emp' => '',
            'n_emp_pl' => '',
            'i_acct_pl' => '',
            'n_bank_pl' => '',
            'c_type' => '',
            'v_emp_prdpay' => null,
            'd_start' => null,
            'd_finish' => null,
        ]);
    }

    public function updatedDataIEmp(?string $value): void
    {
        $nik = strtoupper(trim((string) $value));

        $found = $nik !== ''
            ? Tprrmempii::query()->whereRaw('UPPER(i_emp) = ?', [$nik])->first()
            : null;

        $this->data['n_emp'] = $found?->n_emp ?? '';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data PP10')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('i_emp')
                                ->label('NIK Karyawan')
                                ->required()
                                ->maxLength(10)
                                ->live(onBlur: true),

                            TextInput::make('n_emp')
                                ->label('Nama Karyawan')
                                ->disabled()
                                ->maxLength(100),

                            TextInput::make('n_emp_pl')
                                ->label('Nama Penerima')
                                ->required()
                                ->maxLength(100),

                            TextInput::make('i_acct_pl')
                                ->label('No. Rekening Penerima')
                                ->required()
                                ->maxLength(20),

                            TextInput::make('n_bank_pl')
                                ->label('Bank Penerima')
                                ->required()
                                ->maxLength(3),

                            Select::make('c_type')
                                ->label('Tipe')
                                ->options([
                                    'GAJI' => 'GAJI',
                                    'THR' => 'THR',
                                    'TBP' => 'TBP',
                                ])
                                ->required()
                                ->native(false),

                            TextInput::make('v_emp_prdpay')
                                ->label('Nilai')
                                ->required()
                                ->numeric()
                                ->minValue(0),

                            DatePicker::make('d_start')
                                ->label('Tanggal Mulai')
                                ->displayFormat('d-m-Y')
                                ->required(),

                            DatePicker::make('d_finish')
                                ->label('Tanggal Selesai')
                                ->displayFormat('d-m-Y')
                                ->required(),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function print(): void
    {
        // TODO(PP10): isi voucher/cetak menyusul setelah proses bisnis ditetapkan.
        Notification::make()
            ->title('Cetak PP10 menyusul')
            ->body('Definisi voucher/cetak PP10 belum ditetapkan.')
            ->warning()
            ->send();
    }

    public function insert(): void
    {
        $state = $this->form->getState();

        if (blank($this->data['n_emp'] ?? null)) {
            Notification::make()
                ->title('Gagal menyimpan')
                ->body('NIK karyawan tidak terdaftar di TPRRMEMPII.')
                ->danger()
                ->send();

            return;
        }

        try {
            Tmemppl::query()->create([
                'i_emp' => trim((string) ($state['i_emp'] ?? '')),
                'n_emp_pl' => trim((string) ($state['n_emp_pl'] ?? '')),
                'i_acct_pl' => trim((string) ($state['i_acct_pl'] ?? '')),
                'n_bank_pl' => trim((string) ($state['n_bank_pl'] ?? '')),
                'c_type' => trim((string) ($state['c_type'] ?? '')),
                'v_emp_prdpay' => (float) ($state['v_emp_prdpay'] ?? 0),
                'd_start' => $state['d_start'],
                'd_finish' => $state['d_finish'],
            ]);

            Notification::make()
                ->title('Data PP10 berhasil disimpan')
                ->success()
                ->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()
                ->title('Gagal menyimpan data PP10')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function update(): void
    {
        // TODO(PP10): tanpa primary key belum ada cara mengidentifikasi baris yang diubah.
        Notification::make()
            ->title('Ubah PP10 menyusul')
            ->body('Proses bisnis ubah data PP10 belum ditetapkan.')
            ->warning()
            ->send();
    }

    public function delete(): void
    {
        // TODO(PP10): tanpa primary key belum ada cara mengidentifikasi baris yang dihapus.
        Notification::make()
            ->title('Hapus PP10 menyusul')
            ->body('Proses bisnis hapus data PP10 belum ditetapkan.')
            ->warning()
            ->send();
    }

    public function cancel(): void
    {
        $this->mount();
        Notification::make()->title('Form PP10 di-reset')->warning()->send();
    }

    public function close(): void
    {
        $this->redirect(filament()->getHomeUrl());
    }
}
