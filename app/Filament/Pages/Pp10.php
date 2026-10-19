<?php

namespace App\Filament\Pages;

use App\Services\Pp10Service;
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
 * Form PP10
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

    /** @var array<int, array{c_type: string, v_emp_prdpay: mixed, d_start: mixed, d_finish: mixed}> */
    public array $gridRows = [];

    public bool $nikTerkunci = false;

    public function getTitle(): string
    {
        return 'PP10';
    }

    public function mount(): void
    {
        $this->form->fill([
            'i_emp' => '',
            'n_emp' => '',
            'c_org_cur' => '',
            'n_emp_pl' => '',
            'n_bank_pl' => '',
            'i_acct_pl' => '',
        ]);

        $this->gridRows = [self::emptyGridRow()];
        $this->nikTerkunci = false;
    }

    /**
     * @return array{c_type: string, v_emp_prdpay: null, d_start: null, d_finish: null}
     */
    protected static function emptyGridRow(): array
    {
        return [
            'c_type' => '',
            'v_emp_prdpay' => null,
            'd_start' => null,
            'd_finish' => null,
        ];
    }

    public function tambahBaris(): void
    {
        if ($this->nikTerkunci) {
            return;
        }

        $this->gridRows[] = self::emptyGridRow();
    }

    public function hapusBaris(int $index): void
    {
        if ($this->nikTerkunci) {
            return;
        }

        unset($this->gridRows[$index]);
        $this->gridRows = array_values($this->gridRows);

        if (empty($this->gridRows)) {
            $this->gridRows = [self::emptyGridRow()];
        }
    }

    public function updatedDataIEmp(?string $value): void
    {
        $service = app(Pp10Service::class);

        // Setiap ganti NIK, state turunan di-reset agar tidak tercampur.
        $this->data['n_emp'] = '';
        $this->data['c_org_cur'] = '';
        $this->data['n_emp_pl'] = '';
        $this->data['n_bank_pl'] = '';
        $this->data['i_acct_pl'] = '';
        $this->gridRows = [self::emptyGridRow()];
        $this->nikTerkunci = false;

        if (blank($value)) {
            return;
        }

        $found = $service->lookupEmployee($value);

        $this->data['n_emp'] = $found?->n_emp ?? '';
        $this->data['c_org_cur'] = $found?->c_org_cur ?? '';

        $rows = $service->getRowsByNik($value);

        if ($rows->isEmpty()) {
            return;
        }

        // Satu penerima per form: header diambil dari baris pertama.
        $first = $rows->first();
        $this->data['n_emp_pl'] = (string) ($first->nama_pl ?? '');
        $this->data['n_bank_pl'] = (string) ($first->bank ?? '');
        $this->data['i_acct_pl'] = (string) ($first->no_rekening ?? '');

        $this->gridRows = $rows
            ->map(fn ($row) => Pp10Service::mapRowToGrid($row))
            ->values()
            ->all();

        $this->nikTerkunci = true;

        Notification::make()
            ->title('Data ditemukan')
            ->body(count($this->gridRows).' baris dimuat dan dikunci. Ubah NIK atau Cancel untuk input baru.')
            ->success()
            ->send();
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data PP10')
                    ->schema([
                        Grid::make(12)->schema([
                            TextInput::make('i_emp')
                                ->label('NIK Karyawan')
                                ->required()
                                ->maxLength(10)
                                ->live(onBlur: true)
                                ->columnSpan(3),

                            TextInput::make('n_emp')
                                ->label('Nama Karyawan')
                                ->disabled()
                                ->maxLength(100)
                                ->columnSpan(6),

                            TextInput::make('c_org_cur')
                                ->label('Unit')
                                ->disabled()
                                ->maxLength(10)
                                ->columnSpan(3),
                        ]),

                        Grid::make(12)->schema([
                            TextInput::make('n_emp_pl')
                                ->label('Nama Penerima')
                                ->required()
                                ->maxLength(100)
                                ->disabled(fn () => $this->nikTerkunci)
                                ->columnSpan(5),

                            TextInput::make('n_bank_pl')
                                ->label('Bank')
                                ->required()
                                ->maxLength(3)
                                ->disabled(fn () => $this->nikTerkunci)
                                ->columnSpan(2),

                            TextInput::make('i_acct_pl')
                                ->label('No. Rekening Penerima')
                                ->required()
                                ->maxLength(20)
                                ->disabled(fn () => $this->nikTerkunci)
                                ->columnSpan(5),
                        ]),
                    ]),
            ])
            ->statePath('data');
    }

    public function ok(): void
    {
        if ($this->nikTerkunci) {
            Notification::make()
                ->title('Data tidak dirubah.')
                ->warning()
                ->send();

            return;
        }

        $header = $this->form->getState();

        try {
            $count = app(Pp10Service::class)->createRows($header, $this->gridRows);

            $this->mount();

            Notification::make()
                ->title('Data PP10 berhasil disimpan')
                ->body("{$count} baris tersimpan.")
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
