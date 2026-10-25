<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\CollectingGaji\GenerateCollectingGajiPdfAction;
use App\Services\CollectingGajiService;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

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

    private const MODAL_PREVIEW = 'preview-pdf-gaji';

    private const MODAL_NON_CORPORATE = 'gaji-non-corporate';

    private const MODAL_DAFTAR_BUKTI = 'daftar-bukti-gaji';

    private const MODAL_POTONGAN = 'data-potongan-karyawan';

    private const EVENT_FORM_RESET = 'form-direset';

    private ?CollectingGajiService $service = null;

    private ?GenerateCollectingGajiPdfAction $pdfAction = null;

    /*
    |--------------------------------------------------------------------------
    | Service & Action (business layer)
    |--------------------------------------------------------------------------
    */

    public function boot(
        CollectingGajiService $service,
        GenerateCollectingGajiPdfAction $pdfAction,
    ): void {
        $this->service = $service;
        $this->pdfAction = $pdfAction;
    }

    private function getService(): CollectingGajiService
    {
        return $this->service ??= app(CollectingGajiService::class);
    }

    private function getPdfAction(): GenerateCollectingGajiPdfAction
    {
        return $this->pdfAction ??= app(GenerateCollectingGajiPdfAction::class);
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
    | Preview PDF ditampilkan inline di modal yang sama (iframe),
    | tidak membuka tab baru. Unduhan hanya terjadi ketika user
    | menekan tombol Unduh PDF.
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
    | Preview PDF (inline di modal, tanpa tab baru)
    |--------------------------------------------------------------------------
    |
    | PDF disimpan di cache dengan token agar request tidak perlu
    | mengirim filter sensitif lewat query string. iframe preview memakai
    | route preview-pdf; tombol unduh memakai route download-pdf.
    |
    */

    public ?string $previewToken = null;

    public ?string $previewUrl = null;

    public ?string $downloadUrl = null;

    public ?string $previewFilename = null;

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
    | Daftar Bukti Gaji (modal pemilih No. Bukti)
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
    | Data Potongan Karyawan (popup tombol Show)
    |--------------------------------------------------------------------------
    |
    | Baris berasal dari TMEMPPL join TPRRMEMPII, difilter per tipe dan
    | periode aktif pada tanggal proses. NIK dan nomor rekening disimpan
    | sebagai string agar nol di depan tidak hilang.
    |
    */

    public string $tipePotongan = 'GAJI';

    /**
     * @var array<int, array{
     *     nik: string,
     *     nama: string,
     *     org: string,
     *     nama_penerima: string,
     *     no_rekening: string,
     *     bank: string,
     *     nilai_potongan: float
     * }>
     */
    public array $daftarPotongan = [];

    /**
     * Token agar state Alpine di modal selalu diinisialisasi ulang
     * dengan data terbaru setiap popup dibuka.
     */
    public int $potonganKey = 0;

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
    | Detail Karyawan (modal Rincian)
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
            $this->resetPreview();
            $this->refreshRekap();

            return;
        }

        /*
         * Sanitasi via service: hanya angka/huruf/slash,
         * upper-case, maksimal 14 karakter.
         */
        $clean = CollectingGajiService::sanitizeNoBuktiGaji($raw);

        if ($clean !== $raw) {
            $this->noBuktiGaji = $clean;
        }

        /*
         * Refresh eksplisit di sini (tidak mengandalkan hook susulan
         * dari setter di atas) agar ketikan yang tersanitasi langsung
         * memuat ulang rekap.
         */
        $this->resetPreview();
        $this->refreshRekap();
    }

    public function updatedBankKas(): void
    {
        if ($this->suspendAutoRefresh) {
            return;
        }

        $this->resetPreview();
        $this->refreshRekap();
    }

    public function updatedLokasi(): void
    {
        if ($this->suspendAutoRefresh) {
            return;
        }

        $this->resetPreview();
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
            && ! CollectingGajiService::isTanggalProsesValid((string) $this->tanggalProsesGaji)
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
            $this->resetStateTanggal();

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

            /*
             * Beri tahu user bila tanggal valid tetapi tidak ada data
             * di kedua sumber, supaya dropdown kosong tidak membingungkan.
             */
            if (
                $this->noBuktiOptions === []
                && $this->bankKasOptions === []
                && $this->lokasiOptions === []
            ) {
                Notification::make()
                    ->warning()
                    ->title('Tidak ada data gaji untuk tanggal ini.')
                    ->body('Pilih tanggal proses gaji lain yang memiliki data.')
                    ->send();
            }
        } finally {
            $this->suspendAutoRefresh = false;
        }

        /*
         * Auto load: tanggal saja menampilkan seluruh rekap.
         */
        $this->refreshRekap();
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
        $error = $this->getService()->validateTanggalTerisi($this->tanggalProsesGaji);

        if ($error !== null) {
            $this->notifyGuard($error);

            return;
        }

        $this->refreshRekap();
    }

    /*
    |--------------------------------------------------------------------------
    | Tombol Show: refresh rekap + buka popup potongan karyawan.
    |--------------------------------------------------------------------------
    |
    | Dipakai HANYA oleh tombol Show di blade. Alur insert()/delete()
    | tetap memanggil showRekapCostCenter() agar popup potongan
    | tidak ikut muncul saat insert/delete.
    |
    */

    public function tampilPotonganKaryawan(): void
    {
        $error = $this->getService()->validateTanggalTerisi($this->tanggalProsesGaji);

        if ($error !== null) {
            $this->notifyGuard($error);

            return;
        }

        $this->refreshRekap();
        $this->bukaPotonganKaryawan();
    }

    /*
    |--------------------------------------------------------------------------
    | Popup Data Potongan Karyawan (sumber: TMEMPPL join TPRRMEMPII)
    |--------------------------------------------------------------------------
    */

    public function bukaPotonganKaryawan(): void
    {
        $this->tipePotongan = 'GAJI';
        $this->muatUlangPotongan();

        $this->dispatch('open-modal', id: self::MODAL_POTONGAN);
    }

    /**
     * Dropdown Tipe Potongan di dalam popup bersifat live: setiap ganti
     * tipe, baris dimuat ulang dari TMEMPPL join TPRRMEMPII. Hapusan
     * tombol minus ikut ter-reset karena sumber kebenaran kembali ke
     * database.
     */
    public function updatedTipePotongan(): void
    {
        $this->muatUlangPotongan();
    }

    private function muatUlangPotongan(): void
    {
        if (blank($this->tanggalProsesGaji)) {
            $this->daftarPotongan = [];
            $this->potonganKey++;

            return;
        }

        $this->daftarPotongan = $this->getService()->getDataPotonganKaryawan(
            $this->tipePotongan,
            (string) $this->tanggalProsesGaji
        );
        $this->potonganKey++;
    }

    /**
     * Handler sementara tombol OK: hanya notifikasi, tanpa penyimpanan
     * ke THEMPPL maupun daftar gaji.
     */
    public function okPotonganKaryawan(int $jumlah = 0): void
    {
        Notification::make()
            ->info()
            ->title('Data potongan siap diproses (simulasi)')
            ->body("{$jumlah} baris tipe {$this->tipePotongan}. Belum disimpan ke database.")
            ->send();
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
        $error = $this->getService()->validateTanggalTerisi($this->tanggalProsesGaji);

        if ($error !== null) {
            $this->notifyGuard($error);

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
        $nomorBukti = CollectingGajiService::stripKutipanBukti($nomorBukti);

        $this->suspendAutoRefresh = true;

        try {
            $this->noBuktiGaji = $nomorBukti !== '' ? $nomorBukti : null;
            $this->bankKas = trim($bankKas) !== '' ? trim($bankKas) : null;
            $this->lokasi = trim($lokasi) !== '' ? trim($lokasi) : null;
        } finally {
            $this->suspendAutoRefresh = false;
        }

        $this->resetPreview();

        $this->refreshRekap();

        $this->dispatch('close-modal', id: self::MODAL_DAFTAR_BUKTI);
    }

    /*
    |--------------------------------------------------------------------------
    | Rincian - Lihat Daftar Karyawan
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
         * Ambil detail karyawan berdasarkan tanggal proses, unit
         * organisasi, bank/kas, lokasi, dan nomor bukti.
         */
        $detail = $this->getService()->getDetailKaryawan(
            tanggalProsesGaji: (string) $this->tanggalProsesGaji,
            orgCur: (string) $row['org_cur'],
            bankKas: $this->bankKas,
            lokasi: $this->lokasi,
            nomorBukti: $this->noBuktiGaji,
        );

        /*
         * Informasi header modal Rincian.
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
         * Buka modal Rincian.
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
    | Membuka modal pilihan print: memuat daftar otorisator dan
    | originator, mereset pilihan serta preview, lalu membuka modal.
    |
    */

    public function print(): void
    {
        $error = $this->getService()->validateTanggalTerisi($this->tanggalProsesGaji);

        if ($error !== null) {
            $this->notifyGuard($error);

            return;
        }

        $this->daftarOtorisator = $this->getService()->getOtorisator();
        $this->daftarOriginator = $this->getService()->getOriginator();

        $this->jenisPrint = 'rincian';
        $this->otorisatorNIK = null;
        $this->otorisatorNama = null;
        $this->originatorNIK = null;
        $this->originatorNama = null;

        $this->resetPreview();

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
        /*
         * Seluruh keputusan validasi ada di service. Page hanya
         * menampilkan hasilnya sebagai notifikasi.
         *
         * Modal sengaja TIDAK ditutup: hasil PDF ditampilkan inline
         * di modal yang sama lewat iframe, tanpa membuka tab baru.
         */
        $rekapCetak = $this->rekapCetakPerBank();

        $error = $this->getService()->validatePrint(
            $this->otorisatorNIK,
            $this->originatorNIK,
            $this->dataLoaded,
            $rekapCetak,
        );

        if ($error !== null) {
            $this->notifyGuard($error);

            return;
        }

        $preview = $this->getPdfAction()->preparePreview(
            [
                'tanggalProsesGaji' => (string) $this->tanggalProsesGaji,
                'bankKas' => $this->bankKas,
                'lokasi' => $this->lokasi,
                'nomorBukti' => $this->noBuktiGaji,
            ],
            $rekapCetak,
            $this->jenisPrint,
            $this->otorisatorNIK,
            $this->otorisatorNama,
            $this->originatorNIK,
            $this->originatorNama,
            $this->daftarOtorisator,
        );

        $this->previewToken = $preview['token'];
        $this->previewUrl = $preview['previewUrl'];
        $this->downloadUrl = $preview['downloadUrl'];
        $this->previewFilename = $preview['filename'];

        /*
         * Alihkan ke modal preview terpisah yang hampir fullscreen:
         * modal form ditutup agar PDF mendapat viewport maksimal.
         */
        $this->dispatch('close-modal', id: self::MODAL_PRINT);
        $this->dispatch('open-modal', id: self::MODAL_PREVIEW);

        Notification::make()
            ->success()
            ->title('Preview PDF siap dilihat.')
            ->body('Periksa dahulu di modal preview, lalu tekan Unduh PDF bila sudah sesuai.')
            ->send();
    }

    /*
    |--------------------------------------------------------------------------
    | Preview PDF (modal terpisah)
    |--------------------------------------------------------------------------
    |
    | resetPreview() dipakai setiap kali filter berubah supaya PDF
    | basi tidak lagi ditampilkan. kembaliKePilihan() menutup modal
    | preview dan membuka kembali form pilihan (pilihan dipertahankan).
    |
    */

    public function tutupPreview(): void
    {
        $this->resetPreview();
        $this->dispatch('close-modal', id: self::MODAL_PREVIEW);
    }

    public function kembaliKePilihan(): void
    {
        $this->resetPreview();
        $this->dispatch('close-modal', id: self::MODAL_PREVIEW);
        $this->dispatch('open-modal', id: self::MODAL_PRINT);
    }

    /*
     * Reset seluruh state yang bergantung pada tanggal / filter.
     * Dipakai updatedTanggalProsesGaji() dan cancel().
     */
    private function resetStateTanggal(): void
    {
        $this->noBuktiGaji = null;
        $this->bankKas = null;
        $this->lokasi = null;
        $this->rekapCostCenter = [];
        $this->dataLoaded = false;
        $this->dataSudahAda = false;

        $this->resetPreview();

        $this->orgEselonInput = null;
        $this->orgCurTujuan = null;

        $this->costCenterAktif = null;
        $this->namaDivisiAktif = null;
        $this->karyawanRincian = [];
        $this->totalBesarGaji = 0;
        $this->totalPihakLain = 0;
        $this->totalYangBersangkutan = 0;
    }

    /*
     * Dataset khusus cetak.
     *
     * Bank tidak dipilih = semua bank ikut tercetak, jadi agregatnya harus
     * dipecah per c_bank_gaji lebih dulu; kalau tidak, nominal BNI dan BRI
     * menyatu di SQL dan tidak bisa dipisahkan saat render.
     *
     * Bank dipilih = rekapCostCenter layar dipakai apa adanya, tanpa query
     * ulang, sehingga hasil cetak sama dengan tampilan biasa.
     *
     * @return array<int, array<string, mixed>>
     */
    private function rekapCetakPerBank(): array
    {
        if (filled($this->bankKas)) {
            return $this->rekapCostCenter;
        }

        return $this->getService()->getRekapCostCenter(
            tanggalProsesGaji: (string) $this->tanggalProsesGaji,
            bankKas: null,
            lokasi: $this->lokasi,
            nomorBukti: $this->noBuktiGaji,
            daftarEselon: $this->parseOrgEselon(),
            grupkanBank: true,
        )['rows'];
    }

    private function resetPreview(): void
    {
        $this->previewToken = null;
        $this->previewUrl = null;
        $this->downloadUrl = null;
        $this->previewFilename = null;
    }

    /**
     * Tampilkan penolakan guard dari service sebagai notifikasi.
     *
     * @param  array{title: string, body: ?string}  $error
     */
    private function notifyGuard(array $error): void
    {
        $notification = Notification::make()
            ->warning()
            ->title($error['title']);

        if (filled($error['body'])) {
            $notification->body($error['body']);
        }

        $notification->send();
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
        $error = $this->getService()->validateInsert(
            $this->dataLoaded,
            $this->rekapCostCenter,
            $this->dataSudahAda,
        );

        if ($error !== null) {
            $this->notifyGuard($error);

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
        $orgGaji = $this->parseOrgEselon();

        $error = $this->getService()->validateUpdate(
            $this->dataLoaded,
            $this->dataSudahAda,
            $this->orgCurTujuan,
            $orgGaji,
        );

        if ($error !== null) {
            $this->notifyGuard($error);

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
        $error = $this->getService()->validateDelete(
            $this->dataLoaded,
            $this->dataSudahAda,
        );

        if ($error !== null) {
            $this->notifyGuard($error);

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
            $this->noBuktiOptions = [];
            $this->bankKasOptions = [];
            $this->lokasiOptions = [];
            $this->daftarBuktiGaji = [];

            $this->resetStateTanggal();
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

    /*
    |--------------------------------------------------------------------------
    | Total Rekap (footer tabel)
    |--------------------------------------------------------------------------
    |
    | Komputasi dipusatkan di sini agar Blade hanya menampilkan.
    |
    */

    public function sumRekap(string $kolom): float
    {
        return (float) collect($this->rekapCostCenter)->sum($kolom);
    }
}
