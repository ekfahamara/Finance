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
use Illuminate\Support\Facades\Auth;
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

    /** @var array<int, array{n_emp_pl: string, n_bank_pl: string, i_acct_pl: string, c_type: string, v_emp_prdpay: mixed, d_start: mixed, d_finish: mixed}> */
    public array $gridRows = [];

    public bool $nikTerkunci = false;

    public int $barisTersimpan = 0;

    /** @var array<int, array<string, mixed>> Baris tersimpan yang ditandai hapus (diproses saat OK). */
    public array $barisDihapus = [];

    /** @var array<int, array<string, mixed>> Snapshot asli baris tersimpan (untuk deteksi perubahan tanggal). */
    public array $barisAwal = [];

    /** @var array<int, string> Key snapshot baris tersimpan yang ditandai nonaktif. */
    public array $barisNonaktif = [];

    /** @var array<int, string> Opsi tipe PP10 dari tabel TMPP10. */
    public array $tipePp10Options = [];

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
        ]);

        $this->tipePp10Options = app(Pp10Service::class)->getTipeOptions();

        $this->gridRows = [self::emptyGridRow()];
        $this->nikTerkunci = false;
        $this->barisTersimpan = 0;
        $this->barisDihapus = [];
        $this->barisAwal = [];
        $this->barisNonaktif = [];
    }

    /**
     * @return array{n_emp_pl: string, n_bank_pl: string, i_acct_pl: string, c_type: string, v_emp_prdpay: null, d_start: null, d_finish: null}
     */
    protected static function emptyGridRow(): array
    {
        return [
            'n_emp_pl' => '',
            'n_bank_pl' => '',
            'i_acct_pl' => '',
            'c_type' => '',
            'v_emp_prdpay' => null,
            'd_start' => null,
            'd_finish' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected static function barisTerisi(array $row): bool
    {
        foreach (['n_emp_pl', 'n_bank_pl', 'i_acct_pl', 'c_type', 'v_emp_prdpay', 'd_start', 'd_finish'] as $key) {
            if (filled($row[$key] ?? null)) {
                return true;
            }
        }

        return false;
    }

    public function tambahBaris(): void
    {
        $row = self::emptyGridRow();

        // Saat data tersimpan terkunci, baris baru mewarisi data penerima
        // dari baris tersimpan terakhir (umumnya penerima sama).
        if ($this->nikTerkunci && $this->barisTersimpan > 0) {
            $last = $this->gridRows[$this->barisTersimpan - 1] ?? null;

            if ($last) {
                $row['n_emp_pl'] = (string) ($last['n_emp_pl'] ?? '');
                $row['n_bank_pl'] = (string) ($last['n_bank_pl'] ?? '');
                $row['i_acct_pl'] = (string) ($last['i_acct_pl'] ?? '');
            }
        }

        $this->gridRows[] = $row;
    }

    public function hapusBaris(int $index): void
    {
        // Baris tersimpan: catat snapshot ASLI (bukan nilai grid yang mungkin
        // sudah diedit tanggalnya) untuk dihapus saat OK.
        if ($this->nikTerkunci && $index < $this->barisTersimpan) {
            $row = $this->gridRows[$index] ?? [];

            if (Pp10Service::isExpired($row)) {
                Notification::make()
                    ->title('Baris tidak dapat dihapus')
                    ->body('Periode baris ini sudah berakhir.')
                    ->warning()
                    ->send();

                return;
            }

            $this->barisDihapus[] = $this->barisAwal[$index] ?? $this->gridRows[$index];
            array_splice($this->barisAwal, $index, 1);
            $this->barisTersimpan--;
        }

        unset($this->gridRows[$index]);
        $this->gridRows = array_values($this->gridRows);

        if (empty($this->gridRows)) {
            $this->gridRows = [self::emptyGridRow()];
        }
    }

    public function updatedDataIEmp(?string $value): void
    {
        // Setiap ganti NIK, state turunan di-reset agar tidak tercampur.
        $this->data['n_emp'] = '';
        $this->data['c_org_cur'] = '';
        $this->gridRows = [self::emptyGridRow()];
        $this->nikTerkunci = false;
        $this->barisTersimpan = 0;
        $this->barisDihapus = [];
        $this->barisAwal = [];
        $this->barisNonaktif = [];

        if (blank($value)) {
            return;
        }

        $this->muatBerdasarkanNik((string) $value);
    }

    /**
     * Muat data tersimpan milik satu NIK ke form + grid (mode terkunci).
     */
    protected function muatBerdasarkanNik(string $nik, bool $beriNotifikasi = true): void
    {
        $service = app(Pp10Service::class);

        $found = $service->lookupEmployee($nik);

        $this->data['n_emp'] = $found?->n_emp ?? '';
        $this->data['c_org_cur'] = $found?->c_org_cur ?? '';

        $rows = $service->getRowsByNik($nik);

        if ($rows->isEmpty()) {
            $this->barisNonaktif = [];

            return;
        }

        $this->gridRows = $rows
            ->map(fn ($row) => Pp10Service::mapRowToGrid($row))
            ->values()
            ->all();

        $this->barisTersimpan = count($this->gridRows);
        $this->nikTerkunci = true;
        $this->barisDihapus = [];
        $this->barisAwal = $this->gridRows;
        $this->barisNonaktif = $this->muatNonaktifDariSession($nik, $this->barisAwal);

        if (! $beriNotifikasi) {
            return;
        }

        Notification::make()
            ->title('Data ditemukan')
            ->body($this->barisTersimpan.' baris dimuat dan dikunci. Klik + untuk menambah baris baru, atau ubah NIK untuk input baru.')
            ->success()
            ->send();
    }

    /**
     * Muat key snapshot nonaktif milik satu NIK dari session, dibatasi pada
     * baris yang masih ada di database.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return array<int, string>
     */
    protected function muatNonaktifDariSession(string $nik, array $rows): array
    {
        $tersedia = array_map(fn ($row) => Pp10Service::snapshotKey($row), $rows);
        $keys = array_values(array_intersect($this->sessionNonaktif($nik), $tersedia));

        $this->simpanSessionNonaktif($nik, $keys);

        return $keys;
    }

    /**
     * Simpan marker nonaktif hasil penyimpanan terakhir, sekaligus membuang
     * marker untuk baris yang dihapus.
     *
     * @param  array<int, string>  $baru
     */
    protected function simpanHasilNonaktif(string $nik, array $baru, bool $replace = false): void
    {
        $dihapus = array_map(
            fn ($row) => Pp10Service::snapshotKey($row),
            $this->barisDihapus
        );

        $keys = $replace ? $baru : array_merge($this->barisNonaktif, $baru);
        $keys = array_values(array_diff(array_unique($keys), $dihapus));

        $this->simpanSessionNonaktif($nik, $keys);
    }

    /**
     * @return array<int, string>
     */
    protected function sessionNonaktif(string $nik): array
    {
        $items = (array) session($this->sessionKeyNonaktif($nik), []);

        return array_values(array_filter($items, fn ($item) => is_string($item)));
    }

    /**
     * @param  array<int, string>  $keys
     */
    protected function simpanSessionNonaktif(string $nik, array $keys): void
    {
        session([$this->sessionKeyNonaktif($nik) => array_values(array_unique($keys))]);
    }

    protected function sessionKeyNonaktif(string $nik): string
    {
        return 'pp10.nonaktif.'.(auth()->id() ?? 'guest').'.'.strtoupper(trim($nik));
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
                                ->maxLength(6)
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
                    ]),
            ])
            ->statePath('data');
    }

    public function ok(): void
    {
        $header = $this->form->getState();

        try {
            if ($this->nikTerkunci) {
                // Baris baru = di luar baris tersimpan; hanya yang terisi disimpan.
                $barisBaru = array_values(array_filter(
                    array_slice($this->gridRows, $this->barisTersimpan),
                    fn ($row) => self::barisTerisi($row)
                ));

                // Deteksi perubahan tanggal pada baris tersimpan.
                $perubahanTanggal = [];
                $tanggalKedaluwarsaDiubah = false;

                for ($i = 0; $i < $this->barisTersimpan; $i++) {
                    $awal = $this->barisAwal[$i] ?? null;

                    if (! $awal) {
                        continue;
                    }

                    $now = $this->gridRows[$i] ?? [];

                    if (Pp10Service::isExpired($awal)) {
                        if (($awal['d_start'] ?? null) != ($now['d_start'] ?? null)
                            || ($awal['d_finish'] ?? null) != ($now['d_finish'] ?? null)) {
                            $this->gridRows[$i]['d_start'] = $awal['d_start'] ?? null;
                            $this->gridRows[$i]['d_finish'] = $awal['d_finish'] ?? null;
                            $tanggalKedaluwarsaDiubah = true;
                        }

                        continue;
                    }

                    if (($awal['d_start'] ?? null) != ($now['d_start'] ?? null)
                        || ($awal['d_finish'] ?? null) != ($now['d_finish'] ?? null)) {
                        $perubahanTanggal[] = [
                            'original' => $awal,
                            'd_start' => $now['d_start'] ?? null,
                            'd_finish' => $now['d_finish'] ?? null,
                        ];
                    }
                }
         
                $result = app(Pp10Service::class)->applyChanges(
                    $header,
                    $barisBaru,
                    $this->barisDihapus,
                    $perubahanTanggal,
                    $this->barisTersimpan,
                    $this->barisNonaktif,
                    reconcileExisting: true,
                );

                $this->simpanHasilNonaktif((string) $header['i_emp'], $result['nonaktif'], replace: true);

                // Muat ulang NIK yang sama: seluruh baris tampil terkunci,
                // siap menambah baris baru lagi.
                $this->muatBerdasarkanNik((string) $header['i_emp'], beriNotifikasi: false);

                if ($result['catatan'] !== []) {
                    Notification::make()
                        ->title('Penyesuaian tanggal otomatis')
                        ->body(implode(' ', $result['catatan']))
                        ->warning()
                        ->send();
                }

                if ($result['inserted'] === 0 && $result['deleted'] === 0 && $result['updated'] === 0) {
                    if ($tanggalKedaluwarsaDiubah) {
                        Notification::make()
                            ->title('Perubahan diabaikan')
                            ->body('Tanggal pada baris yang sudah kedaluwarsa tidak dapat diubah.')
                            ->warning()
                            ->send();
                    }

                    Notification::make()
                        ->title('Data tidak dirubah.')
                        ->warning()
                        ->send();

                    return;
                }

                Notification::make()
                    ->title('Data PP10 berhasil disimpan')
                    ->body("{$result['inserted']} baris tersimpan, {$result['deleted']} baris dihapus, {$result['updated']} baris diperbarui.")
                    ->success()
                    ->send();

                if ($tanggalKedaluwarsaDiubah) {
                    Notification::make()
                        ->title('Perubahan diabaikan')
                        ->body('Tanggal pada baris yang sudah kedaluwarsa tidak dapat diubah.')
                        ->warning()
                        ->send();
                }

                return;
            }

            $count = app(Pp10Service::class)->createRows($header, $this->gridRows);

            // Muat ulang NIK yang sama: seluruh baris tampil terkunci,
            // siap menambah baris baru lagi.
            $this->muatBerdasarkanNik((string) $header['i_emp'], beriNotifikasi: false);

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
