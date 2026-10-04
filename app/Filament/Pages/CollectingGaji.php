<?php

namespace App\Filament\Pages;

use App\Actions\CollectingGaji\GenerateCollectingGajiPdfAction;
use App\Services\CollectingGajiService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;

class CollectingGaji extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationLabel = 'Collecting Gaji';

    protected static ?string $title = 'Proses Gaji / Collecting Data Gaji';

    protected static ?string $slug = 'collecting-gaji';

    protected string $view = 'filament.pages.collecting-gaji';

    private const FALLBACK_USER = 'SYSTEM';

    private const MODAL_RINCIAN = 'daftar-gaji-karyawan';

    private const MODAL_PRINT = 'print-transaksi-gaji';

    private const MODAL_NON_CORPORATE = 'gaji-non-corporate';

    private const MODAL_DAFTAR_BUKTI = 'daftar-bukti-gaji';

    private const EVENT_FORM_RESET = 'form-direset';

    private ?CollectingGajiService $service = null;

    /*
    |--------------------------------------------------------------------------
    | Service
    |--------------------------------------------------------------------------
    */

    public function boot(CollectingGajiService $service): void
    {
        $this->service = $service;
    }

    private function getService(): CollectingGajiService
    {
        return $this->service ??= app(CollectingGajiService::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Filter Utama
    |--------------------------------------------------------------------------
    */

    public ?string $tanggalProsesGaji = null;

    public ?string $noBuktiGaji = null;

    public ?string $bankKas = null;

    public ?string $lokasi = null;

    /*
    |--------------------------------------------------------------------------
    | Print
    |--------------------------------------------------------------------------
    |
    | State ini tetap dipertahankan karena mungkin masih digunakan
    | oleh bagian lain dari halaman / backend.
    |
    */

    public string $jenisPrint = 'rincian';

    public ?string $otorisatorNIK = null;

    public ?string $otorisatorNama = null;

    public ?string $originatorNIK = null;

    public ?string $originatorNama = null;

    /**
     * @var array<int, array{
     *     nik: string,
     *     nama: string,
     *     jabatan: string
     * }>
     */
    public array $daftarOtorisator = [];

    /**
     * @var array<int, array{
     *     nik: string,
     *     nama: string
     * }>
     */
    public array $daftarOriginator = [];

    /*
    |--------------------------------------------------------------------------
    | Dropdown Options
    |--------------------------------------------------------------------------
    */

    /**
     * @var array<int, string>
     */
    public array $noBuktiOptions = [];

    /**
     * @var array<string, string>
     */
    public array $bankKasOptions = [];

    /**
     * @var array<string, string>
     */
    public array $lokasiOptions = [];

    /*
    |--------------------------------------------------------------------------
    | Daftar Bukti Gaji (modal pemilih ...)
    |--------------------------------------------------------------------------
    */

    /**
     * @var array<int, array{
     *     nomor_bukti: string,
     *     dibayar_via: string,
     *     lokasi: string
     * }>
     */
    public array $daftarBuktiGaji = [];

    /*
    |--------------------------------------------------------------------------
    | Rekap Cost Center
    |--------------------------------------------------------------------------
    */

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $rekapCostCenter = [];

    /**
     * Menandakan rekap sudah ter-load otomatis (filter tanggal terisi).
     */
    public bool $dataLoaded = false;

    /**
     * Menandakan data untuk filter saat ini
     * sudah tersedia di TMEMPSALPAY.
     */
    public bool $dataSudahAda = false;

    /*
    |--------------------------------------------------------------------------
    | State Internal Organisasi
    |--------------------------------------------------------------------------
    |
    | Digunakan untuk kebutuhan UPDATE THEMPSALREF.
    |
    | Field ini tidak perlu ditampilkan sebagai input teknis
    | di halaman utama.
    |
    */

    public ?string $orgEselonInput = null;

    public ?string $orgCurTujuan = null;

    /*
    |--------------------------------------------------------------------------
    | Detail Karyawan / Ri
    |--------------------------------------------------------------------------
    */

    public ?string $costCenterAktif = null;

    public ?string $namaDivisiAktif = null;

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $karyawanRincian = [];

    public float $totalBesarGaji = 0;

    public float $totalPihakLain = 0;

    public float $totalYangBersangkutan = 0;

    /*
    |--------------------------------------------------------------------------
    | Mount
    |--------------------------------------------------------------------------
    */

    public function mount(): void
    {
        //
    }

    /*
    |--------------------------------------------------------------------------
    | Reactive Filters
    |--------------------------------------------------------------------------
    |
    | Seluruh filter (tanggal, no. bukti, bank/kas, lokasi) bersifat live.
    | Setiap perubahan menjalankan ulang query rekap secara otomatis
    | tanpa tombol Show / modal / tombol Pilih.
    |
    */

    private bool $suspendAutoRefresh = false;

    /*
     * Public agar bertahan antar-request Livewire (private tidak
     * ikut snapshot sehingga revert tanggal invalid selalu null).
     */
    public ?string $tanggalValidTerakhir = null;

    /*
    |--------------------------------------------------------------------------
    | No. Bukti Gaji (searchable, realtime)
    |--------------------------------------------------------------------------
    */

    public function updatedNoBuktiGaji(): void
    {
        if ($this->suspendAutoRefresh) {
            return;
        }

        $raw = $this->noBuktiGaji ?? '';

        if ($raw === '') {
            $this->refreshRekap();

            return;
        }

        /*
         * No. Bukti Gaji hanya boleh mengandung:
         * - angka
         * - huruf
         * - slash (/)
         *
         * Contoh:
         * 25/03/BG/00001
         */
        $clean = preg_replace(
            '/[^0-9A-Za-z\/]/',
            '',
            $raw
        );

        $clean = strtoupper((string) $clean);

        /*
         * Batas panjang mengikuti format No. Bukti Gaji
         * yang digunakan pada halaman.
         */
        $clean = substr($clean, 0, 14);

        if ($clean !== $raw) {
            $this->noBuktiGaji = $clean;
        }

        // Refresh eksplisit di sini (tidak mengandalkan hook susulan
        // dari setter di atas) agar ketikan yang tersanitasi langsung
        // memuat ulang rekap.
        $this->refreshRekap();
    }

    public function updatedBankKas(): void
    {
        if ($this->suspendAutoRefresh) {
            return;
        }

        $this->refreshRekap();
    }

    public function updatedLokasi(): void
    {
        if ($this->suspendAutoRefresh) {
            return;
        }

        $this->refreshRekap();
    }

    /*
    |--------------------------------------------------------------------------
    | Ketika Tanggal Proses Gaji Berubah
    |--------------------------------------------------------------------------
    */

    public function updatedTanggalProsesGaji(): void
    {
        /*
         * Validasi ketikan manual: hanya YYYY-MM-DD kalender valid
         * yang diteruskan. Nilai invalid dikembalikan ke tanggal
         * valid terakhir tanpa menjalankan query.
         */
        if (
            filled($this->tanggalProsesGaji)
            && ! self::isTanggalValid((string) $this->tanggalProsesGaji)
        ) {
            Notification::make()
                ->warning()
                ->title('Format Tanggal Proses Gaji tidak valid. Gunakan YYYY-MM-DD.')
                ->send();

            $this->suspendAutoRefresh = true;

            try {
                $this->tanggalProsesGaji = $this->tanggalValidTerakhir;
            } finally {
                $this->suspendAutoRefresh = false;
            }

            $this->dispatch('tanggal-ditolak');

            return;
        }

        $this->suspendAutoRefresh = true;

        try {
            /*
             * Reset seluruh state yang bergantung pada tanggal.
             */
            $this->noBuktiGaji = null;
            $this->bankKas = null;
            $this->lokasi = null;
            $this->rekapCostCenter = [];
            $this->dataLoaded = false;
            $this->dataSudahAda = false;

            /*
             * Reset state internal organisasi.
             */
            $this->orgEselonInput = null;
            $this->orgCurTujuan = null;

            /*
             * Reset detail Ri.
             */
            $this->costCenterAktif = null;
            $this->namaDivisiAktif = null;
            $this->karyawanRincian = [];
            $this->totalBesarGaji = 0;
            $this->totalPihakLain = 0;
            $this->totalYangBersangkutan = 0;

            /*
             * Kalau tanggal dikosongkan,
             * semua dropdown dikosongkan.
             */
            if (blank($this->tanggalProsesGaji)) {
                $this->noBuktiOptions = [];
                $this->bankKasOptions = [];
                $this->lokasiOptions = [];
                $this->daftarBuktiGaji = [];

                return;
            }

            /*
             * Dropdown:
             * No Bukti (sumber autocomplete)
             * Bank/Kas
             * Lokasi
             *
             * semuanya diambil melalui service.
             */
            $options = $this->getService()->getDropdownOptions(
                (string) $this->tanggalProsesGaji
            );

            $this->noBuktiOptions = $options['noBukti'];
            $this->bankKasOptions = $options['bankKas'];
            $this->lokasiOptions = $options['lokasi'];

            $this->tanggalValidTerakhir = (string) $this->tanggalProsesGaji;
        } finally {
            $this->suspendAutoRefresh = false;
        }

        // Auto load: tanggal saja menampilkan seluruh rekap.
        $this->refreshRekap();
    }

    private static function isTanggalValid(string $value): bool
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /*
    |--------------------------------------------------------------------------
    | Rekap (auto load + tombol Show manual)
    |--------------------------------------------------------------------------
    */

    protected function refreshRekap(): void
    {
        if (blank($this->tanggalProsesGaji)) {
            $this->rekapCostCenter = [];
            $this->dataLoaded = false;
            $this->dataSudahAda = false;

            return;
        }

        /*
         * Query kombinasi filter yang aktif via service.
         * Filter kosong = seluruh data sesuai tanggal.
         *
         * Service yang menentukan:
         *
         * 1. Jika data filter sudah ada di TMEMPSALPAY
         *    -> gunakan TMEMPSALPAY.
         *
         * 2. Jika belum ada
         *    -> fallback ke VEMPSALPAY.
         */
        $result = $this->getService()->getRekapReactive(
            tanggalProsesGaji: (string) $this->tanggalProsesGaji,
            noBukti: blank($this->noBuktiGaji) ? null : (string) $this->noBuktiGaji,
            bankKas: $this->bankKas,
            lokasi: $this->lokasi,
            daftarEselon: $this->parseOrgEselon(),
        );

        $this->dataSudahAda = $result['sudah_ada'];
        $this->rekapCostCenter = $result['rows'];
        $this->dataLoaded = true;
    }

    public function showRekapCostCenter(): void
    {
        if (blank($this->tanggalProsesGaji)) {
            Notification::make()
                ->warning()
                ->title('Tanggal Proses Gaji harus dipilih terlebih dahulu.')
                ->send();

            return;
        }

        $this->refreshRekap();
    }

    /*
    |--------------------------------------------------------------------------
    | Pilih No. Bukti Gaji (tombol ... + modal)
    |--------------------------------------------------------------------------
    |
    | Jalan pintas mengisi 3 filter sekaligus. Rekap ikut ter-refresh
    | otomatis lewat pola LIKE yang sama dengan filter reactive.
    |
    */

    public function pilihNoBukti(): void
    {
        if (blank($this->tanggalProsesGaji)) {
            Notification::make()
                ->warning()
                ->title('Tanggal Proses Gaji harus dipilih terlebih dahulu.')
                ->send();

            return;
        }

        $this->daftarBuktiGaji = $this->getService()
            ->getDaftarBukti(
                tanggalProsesGaji: (string) $this->tanggalProsesGaji,
                bankKas: $this->bankKas,
                lokasi: $this->lokasi,
                orgEselon: $this->parseOrgEselon(),
            )
            ->map(
                fn ($row) => [
                    'nomor_bukti' => trim((string) ($row->nomor_bukti_gaji ?? '')),
                    'dibayar_via' => trim((string) ($row->dibayar_via ?? '')),
                    'lokasi' => trim((string) ($row->lokasi ?? '')),
                ]
            )
            ->values()
            ->all();

        $this->dispatch('open-modal', id: self::MODAL_DAFTAR_BUKTI);
    }

    public function pilihBaris(
        string $nomorBukti,
        string $bankKas,
        string $lokasi
    ): void {
        $nomorBukti = (string) preg_replace(
            '/^[\'"]+|[\'"]+$/',
            '',
            trim($nomorBukti)
        );

        $this->suspendAutoRefresh = true;

        try {
            $this->noBuktiGaji = $nomorBukti !== '' ? $nomorBukti : null;
            $this->bankKas = trim($bankKas) !== '' ? trim($bankKas) : null;
            $this->lokasi = trim($lokasi) !== '' ? trim($lokasi) : null;
        } finally {
            $this->suspendAutoRefresh = false;
        }

        $this->refreshRekap();

        $this->dispatch('close-modal', id: self::MODAL_DAFTAR_BUKTI);
    }

    /*
    |--------------------------------------------------------------------------
    | RI - Lihat Daftar Karyawan
    |--------------------------------------------------------------------------
    */

    public function lihatDaftarKaryawan(int $rowIndex): void
    {
        /*
         * Ambil baris yang diklik.
         */
        $row = $this->rekapCostCenter[$rowIndex] ?? null;

        if (
            ! $row
            || blank($this->tanggalProsesGaji)
        ) {
            return;
        }

        /*
         * Ambil detail karyawan berdasarkan:
         *
         * tanggal proses
         * unit organisasi
         * bank/kas
         * lokasi
         * nomor bukti
         */
        $detail = $this->getService()->getDetailKaryawan(
            tanggalProsesGaji: (string) $this->tanggalProsesGaji,
            orgCur: (string) $row['org_cur'],
            bankKas: $this->bankKas,
            lokasi: $this->lokasi,
            nomorBukti: $this->noBuktiGaji,
        );

        /*
         * Informasi header modal Ri.
         */
        $this->costCenterAktif = (string) $row['cost_center'];
        $this->namaDivisiAktif = (string) $row['lokasi'];

        /*
         * Detail karyawan.
         */
        $this->karyawanRincian = $detail['rows'];

        /*
         * Total.
         */
        $this->totalBesarGaji = $detail['total_besar_gaji'];
        $this->totalPihakLain = $detail['total_pihak_lain'];
        $this->totalYangBersangkutan = $detail['total_yang_bersangkutan'];

        /*
         * Buka modal Ri.
         */
        $this->dispatch('open-modal', id: self::MODAL_RINCIAN);
    }

    /*
    |--------------------------------------------------------------------------
    | Kembali dari Detail Karyawan
    |--------------------------------------------------------------------------
    */

    public function kembaliKeRekapGaji(): void
    {
        $this->dispatch('close-modal', id: self::MODAL_RINCIAN);
    }

    /*
    |--------------------------------------------------------------------------
    | Gaji Non Corporate
    |--------------------------------------------------------------------------
    */

    public function jumlahGajiNonCorporate(): void
    {
        $this->dispatch('open-modal', id: self::MODAL_NON_CORPORATE);
    }

    /*
    |--------------------------------------------------------------------------
    | PRINT
    |--------------------------------------------------------------------------
    |
    | Method ini dipertahankan dari coding sebelumnya.
    | Kalau tombol Print di Blade dibuat non-functional,
    | method ini tidak akan dipanggil.
    |
    */

    public function print(): void
    {
        if (blank($this->tanggalProsesGaji)) {
            Notification::make()
                ->warning()
                ->title('Tanggal Proses Gaji harus dipilih terlebih dahulu.')
                ->send();

            return;
        }

        $this->daftarOtorisator = $this->getService()->getOtorisator();
        $this->daftarOriginator = $this->getService()->getOriginator();

        $this->jenisPrint = 'rincian';
        $this->otorisatorNIK = null;
        $this->otorisatorNama = null;
        $this->originatorNIK = null;
        $this->originatorNama = null;

        $this->dispatch('open-modal', id: self::MODAL_PRINT);
    }

    public function pilihOtorisator(
        string $nik,
        string $nama
    ): void {
        $this->otorisatorNIK = $nik;
        $this->otorisatorNama = $nama;
    }

    public function pilihOriginator(
        string $nik,
        string $nama
    ): void {
        $this->originatorNIK = $nik;
        $this->originatorNama = $nama;
    }

    public function konfirmasiCetak(): void
    {
        if (
            blank($this->otorisatorNIK)
            || blank($this->originatorNIK)
        ) {
            Notification::make()
                ->warning()
                ->title('Pilih Otorisator dan Originator terlebih dahulu.')
                ->body('Double click baris yang dimaksud.')
                ->send();

            return;
        }

        $this->dispatch('close-modal', id: self::MODAL_PRINT);

        /*
         * Guard: rekap wajib sudah ter-load (otomatis saat filter dipilih)
         * supaya file tidak kosong.
         */
        if (! $this->dataLoaded || empty($this->rekapCostCenter)) {
            Notification::make()
                ->warning()
                ->title('Pilih Tanggal Proses Gaji terlebih dahulu untuk memuat rekap.')
                ->send();

            return;
        }

        $out = app(GenerateCollectingGajiPdfAction::class)->handle(
            [
                'tanggalProsesGaji' => (string) $this->tanggalProsesGaji,
                'bankKas' => $this->bankKas,
                'lokasi' => $this->lokasi,
                'nomorBukti' => $this->noBuktiGaji,
            ],
            $this->rekapCostCenter,
            $this->jenisPrint,
            $this->otorisatorNIK,
            $this->otorisatorNama,
            $this->originatorNIK,
            $this->originatorNama,
            $this->daftarOtorisator,
            auth()->user()?->name ?? self::FALLBACK_USER,
        );

        $previewToken = (string) Str::uuid();
        cache()->put("collecting_gaji_pdf_{$previewToken}", [
            'pdf' => base64_encode($out['pdf']),
            'filename' => $out['filename'],
        ], now()->addMinutes(30));

        $previewUrl  = route('collecting-gaji.preview-pdf', ['token' => $previewToken]);
        $downloadUrl = route('collecting-gaji.download-pdf', ['token' => $previewToken]);

        /*
         * Buka tab preview langsung via JS injeksi browser (Livewire 3).
         * dispatch() hanya mengirim Livewire event — tidak akan ditangkap
         * x-on:*.window. Maka pakai $this->js() untuk memastikan
         * window.open() benar-benar dipanggil di sisi browser.
         */
        $safeUrl = addslashes($previewUrl);
        $this->js("window.open('{$safeUrl}', '_blank')");
        $this->dispatch('buka-tab-baru', url: $previewUrl);

        Notification::make()
            ->success()
            ->title('Preview Print Terbuka di Tab Baru')
            ->body('Jika tab tidak muncul, klik tombol di bawah (popup blocker mungkin aktif).')
            ->actions([
                Action::make('buka_preview')
                    ->label('Buka Preview')
                    ->url($previewUrl, shouldOpenInNewTab: true),
                Action::make('download_langsung')
                    ->label('Download PDF')
                    ->color('gray')
                    ->url($downloadUrl, shouldOpenInNewTab: false),
            ])
            ->send();
    }

    /*
    |--------------------------------------------------------------------------
    | INSERT
    |--------------------------------------------------------------------------
    |
    | INSERT:
    | TMEMPSALPAY
    |
    */

    public function insert(): void
    {
        /*
         * Rekap wajib sudah ter-load otomatis (filter tanggal terisi).
         */
        if (! $this->dataLoaded) {
            Notification::make()
                ->warning()
                ->title('Pilih Tanggal Proses Gaji terlebih dahulu sebelum Insert.')
                ->send();

            return;
        }

        if (empty($this->rekapCostCenter)) {
            Notification::make()
                ->warning()
                ->title('Tidak ada data rekap untuk filter saat ini sehingga tidak ada yang di-insert.')
                ->send();

            return;
        }

        /*
         * Kalau data sudah ada di TMEMPSALPAY,
         * jangan INSERT lagi.
         */
        if ($this->dataSudahAda) {
            Notification::make()
                ->warning()
                ->title('Data untuk filter ini sudah ada di TMEMPSALPAY.')
                ->body('Gunakan Update untuk data yang sudah ada.')
                ->send();

            return;
        }

        try {
            $jumlahBaris = $this->getService()->insertCollectingGaji(
                tanggalProsesGaji: (string) $this->tanggalProsesGaji,
                nomorBukti: $this->noBuktiGaji ?? '%',
                bankKas: $this->bankKas ?? '%',
                lokasi: $this->lokasi ?? '%',
                iUser: (string) (
                    auth()->user()?->getAuthIdentifier()
                    ?? self::FALLBACK_USER
                ),
                daftarEselon: $this->parseOrgEselon(),
            );
        } catch (\RuntimeException $e) {
            Notification::make()
                ->danger()
                ->title($e->getMessage())
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title("Insert berhasil, {$jumlahBaris} baris tersimpan ke TMEMPSALPAY.")
            ->send();

        /*
         * Jalankan SHOW kembali.
         *
         * Setelah INSERT:
         * dataSudahAda = true
         * sehingga tabel sekarang membaca TMEMPSALPAY.
         */
        $this->showRekapCostCenter();
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    |
    | UPDATE:
    | THEMPSALREF
    |
    */

    public function update(): void
    {
        /*
         * Update hanya boleh dilakukan setelah rekap ter-load otomatis
         * dan data memang sudah ada di TMEMPSALPAY.
         */
        if (
            ! $this->dataLoaded
            || ! $this->dataSudahAda
        ) {
            Notification::make()
                ->warning()
                ->title('Update hanya untuk data yang sudah ada di TMEMPSALPAY.')
                ->body('Pilih Tanggal Proses Gaji dahulu.')
                ->send();

            return;
        }

        /*
         * OrgCur tujuan wajib tersedia.
         */
        if (blank($this->orgCurTujuan)) {
            Notification::make()
                ->warning()
                ->title('Organisasi tujuan untuk Update belum tersedia.')
                ->send();

            return;
        }

        /*
         * Daftar organisasi/eselon wajib tersedia.
         */
        $orgGaji = $this->parseOrgEselon();

        if (empty($orgGaji)) {
            Notification::make()
                ->warning()
                ->title('Daftar organisasi/eselon untuk Update belum tersedia.')
                ->send();

            return;
        }

        try {
            $jumlahBaris = $this->getService()->updateThempSalRef(
                tanggalProsesGaji: (string) $this->tanggalProsesGaji,
                orgCur: (string) $this->orgCurTujuan,
                orgGaji: $orgGaji,
            );
        } catch (\RuntimeException $e) {
            Notification::make()
                ->danger()
                ->title($e->getMessage())
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title("Update berhasil, {$jumlahBaris} baris THEMPSALREF diperbarui.")
            ->send();
    }

    /**
     * @return array<int, string>
     */
    private function parseOrgEselon(): array
    {
        return $this->getService()->parseOrgEselon($this->orgEselonInput);
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE
    |--------------------------------------------------------------------------
    |
    | DELETE:
    | TMEMPSALPAY
    |
    */

    public function delete(): void
    {
        /*
         * Delete hanya boleh dilakukan terhadap data
         * yang memang sudah ada di TMEMPSALPAY.
         */
        if (
            ! $this->dataLoaded
            || ! $this->dataSudahAda
        ) {
            Notification::make()
                ->warning()
                ->title('Delete hanya untuk data yang sudah ada di TMEMPSALPAY.')
                ->body('Pilih Tanggal Proses Gaji dahulu.')
                ->send();

            return;
        }

        try {
            $jumlahBaris = $this->getService()->deleteCollectingGaji(
                tanggalProsesGaji: (string) $this->tanggalProsesGaji,
                nomorBukti: $this->noBuktiGaji ?? '%',
                bankKas: $this->bankKas ?? '%',
                lokasi: $this->lokasi ?? '%',
                daftarEselon: $this->parseOrgEselon(),
            );
        } catch (\RuntimeException $e) {
            Notification::make()
                ->danger()
                ->title($e->getMessage())
                ->send();

            return;
        }

        if ($jumlahBaris === 0) {
            Notification::make()
                ->warning()
                ->title('Tidak ada baris TMEMPSALPAY yang cocok dengan filter.')
                ->body('Pastikan Tanggal, No. Bukti, Bank/Kas, dan Lokasi sesuai data periode ini.')
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title("Delete berhasil, {$jumlahBaris} baris TMEMPSALPAY dihapus.")
            ->send();

        /*
         * SHOW kembali.
         *
         * Setelah DELETE, TMEMPSALPAY tidak lagi mempunyai
         * data untuk filter tersebut.
         *
         * Service akan fallback kembali ke VEMPSALPAY.
         */
        $this->showRekapCostCenter();
    }

    /*
    |--------------------------------------------------------------------------
    | CANCEL
    |--------------------------------------------------------------------------
    */

    public function cancel(): void
    {
        $this->suspendAutoRefresh = true;

        try {
            $this->tanggalProsesGaji = null;
            $this->tanggalValidTerakhir = null;
            $this->noBuktiGaji = null;
            $this->bankKas = null;
            $this->lokasi = null;
            $this->noBuktiOptions = [];
            $this->bankKasOptions = [];
            $this->lokasiOptions = [];
            $this->daftarBuktiGaji = [];
            $this->rekapCostCenter = [];
            $this->dataLoaded = false;
            $this->dataSudahAda = false;
            $this->orgEselonInput = null;
            $this->orgCurTujuan = null;
            $this->costCenterAktif = null;
            $this->namaDivisiAktif = null;
            $this->karyawanRincian = [];
            $this->totalBesarGaji = 0;
            $this->totalPihakLain = 0;
            $this->totalYangBersangkutan = 0;
        } finally {
            $this->suspendAutoRefresh = false;
        }

        /*
         * Beritahu Blade/Alpine bahwa form sudah di-reset.
         */
        $this->dispatch(self::EVENT_FORM_RESET);
    }

    /*
    |--------------------------------------------------------------------------
    | CLOSE
    |--------------------------------------------------------------------------
    */

    public function close(): void
    {
        $this->redirect(
            Filament::getCurrentOrDefaultPanel()->getUrl()
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Nama Bulan Indonesia
    |--------------------------------------------------------------------------
    */

    public function namaBulanIndonesia(
        string $tanggal
    ): string {
        return $this->getService()->namaBulanIndonesia($tanggal);
    }
}
