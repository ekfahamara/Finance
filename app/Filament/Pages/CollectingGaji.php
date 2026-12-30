<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Actions\CollectingGaji\GenerateCollectingGajiPdfAction;
use App\Services\CollectingGajiService;
use App\Support\Actor;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;

class CollectingGaji extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationLabel = 'Collecting Gaji';

    protected static ?string $title = 'Proses Gaji / Collecting Data Gaji';

    protected static ?string $slug = 'collecting-gaji';

    protected string $view = 'filament.pages.collecting-gaji';

    private const MODAL_RINCIAN = 'daftar-gaji-karyawan';

    private const MODAL_PRINT = 'print-transaksi-gaji';

    private const MODAL_PREVIEW = 'preview-pdf-gaji';

    private const MODAL_NON_CORPORATE = 'gaji-non-corporate';

    private const MODAL_DAFTAR_BUKTI = 'daftar-bukti-gaji';

    private const MODAL_POTONGAN = 'data-potongan-karyawan';

    private const MODAL_KONFIRMASI_COA = 'konfirmasi-coa';

    private const MODAL_PROSES_COA = 'proses-coa';

    private const EVENT_FORM_RESET = 'form-direset';

    private ?CollectingGajiService $service = null;

    private ?GenerateCollectingGajiPdfAction $pdfAction = null;

    /*
     * Service & Action (business layer) — Page hanya menampilkan
     * hasilnya sebagai state Blade/Livewire.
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

    public function mount(): void
    {
        $this->coaOptions = $this->getService()->getCoaOptions();
    }

    // Filter utama halaman.

    public ?string $tanggalProsesGaji = null;

    public ?string $coa = null;

    public ?string $noBuktiGaji = null;

    public ?string $bankKas = null;

    public ?string $lokasi = null;

    /*
     * Print Transaksi Gaji.
     * Preview PDF ditampilkan inline di modal yang sama (iframe) tanpa
     * tab baru; unduhan hanya saat user menekan tombol Unduh PDF.
     */

    public string $jenisPrint = 'rincian';

    public ?string $otorisatorNIK = null;

    public ?string $otorisatorNama = null;

    public ?string $originatorNIK = null;

    public ?string $originatorNama = null;

    public ?string $disetujuiNIK = null;

    public ?string $disetujuiNama = null;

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

    /**
     * @var array<int, array{
     *     nik: string,
     *     nama: string
     * }>
     */
    public array $daftarDisetujui = [];

    /*
     * Preview PDF. PDF disimpan di cache dengan token agar request tidak
     * mengirim filter sensitif lewat query string. iframe memakai route
     * preview-pdf; tombol unduh memakai route download-pdf.
     */

    public ?string $previewToken = null;

    public ?string $previewUrl = null;

    public ?string $downloadUrl = null;

    public ?string $previewFilename = null;

    // Opsi dropdown filter (diisi saat Tanggal Proses Gaji berubah).

    /**
     * @var array<string, string>
     */
    public array $coaOptions = [];

    public ?string $coaAktif = null;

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

    // Modal pemilih No. Bukti Gaji.

    /**
     * @var array<int, array{
     *     nomor_bukti: string,
     *     dibayar_via: string,
     *     lokasi: string
     * }>
     */
    public array $daftarBuktiGaji = [];

    // Rekap Cost Center (tabel utama).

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
     * Data Potongan Karyawan (popup tombol Show).
     * Baris berasal dari TMEMPPL join TPRRMEMPII per tipe dan periode
     * aktif pada tanggal proses. NIK/nomor rekening sebagai string agar
     * nol di depan tidak hilang.
     */

    public ?string $tipePotongan = null;

    /**
     * Opsi Tipe Potongan dari data TMEMPPL.
     *
     * @var array<int, string>
     */
    public array $tipePotonganOptions = [];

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

    // State internal organisasi untuk UPDATE THEMPSALREF
    // (tidak tampil sebagai input di halaman utama).

    public ?string $orgEselonInput = null;

    public ?string $orgCurTujuan = null;

    // Modal Rincian (detail karyawan per cost center).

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
     * Seluruh filter (tanggal, no. bukti, bank/kas, lokasi) bersifat live;
     * setiap perubahan menjalankan ulang query rekap tanpa tombol Show.
     */

    private bool $suspendAutoRefresh = false;

    /*
     * Public agar bertahan antar-request Livewire (private tidak
     * ikut snapshot sehingga revert tanggal invalid selalu null).
     */
    public ?string $tanggalValidTerakhir = null;

    // No. Bukti Gaji: searchable realtime.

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

    public function updatedCoa(): void
    {
        if (blank($this->coa)) {
            return;
        }

        $this->dispatch('open-modal', id: self::MODAL_KONFIRMASI_COA);
    }

    public function batalKonfirmasiCoa(): void
    {
        $this->coa = $this->coaAktif;
        $this->dispatch('close-modal', id: self::MODAL_KONFIRMASI_COA);
    }

    public function konfirmasiPilihCoa(): void
    {
        $error = $this->getService()->validateTanggalTerisi($this->tanggalProsesGaji);

        if ($error !== null) {
            $this->dispatch('close-modal', id: self::MODAL_KONFIRMASI_COA);
            $this->notifyGuard($error);

            return;
        }

        if (blank($this->coa)) {
            Notification::make()
                ->warning()
                ->title('COA belum dipilih.')
                ->send();

            return;
        }

        $jumlah = $this->getService()->countVempSalPayForCoa(
            (string) $this->tanggalProsesGaji,
            (string) $this->coa,
        );

        $this->dispatch('close-modal', id: self::MODAL_KONFIRMASI_COA);

        /*
         * Data VEMPSALPAY sudah ada = COA ini sudah pernah diproses
         * untuk tanggal tersebut; proses tidak dilanjutkan.
         */
        if ($jumlah > 0) {
            $this->coa = $this->coaAktif;

            Notification::make()
                ->warning()
                ->title('Data VEMPSALPAY untuk COA ini sudah tersedia.')
                ->body('Periksa data terlebih dahulu. Proses tidak dilanjutkan.')
                ->send();

            return;
        }

        $this->dispatch('open-modal', id: self::MODAL_PROSES_COA);
    }

    public function batalProsesCoa(): void
    {
        $this->coa = $this->coaAktif;
        $this->dispatch('close-modal', id: self::MODAL_PROSES_COA);
    }

    public function prosesCoa(): void
    {
        $error = $this->getService()->validateTanggalTerisi($this->tanggalProsesGaji);

        if ($error !== null) {
            $this->dispatch('close-modal', id: self::MODAL_PROSES_COA);
            $this->notifyGuard($error);

            return;
        }

        if (blank($this->coa)) {
            $this->dispatch('close-modal', id: self::MODAL_PROSES_COA);

            Notification::make()
                ->warning()
                ->title('COA belum dipilih.')
                ->send();

            return;
        }

        try {
            $jumlahBaris = $this->getService()->updateCoaThempSalRef(
                (string) $this->tanggalProsesGaji,
                (string) $this->coa,
            );
        } catch (\RuntimeException $e) {
            $this->dispatch('close-modal', id: self::MODAL_PROSES_COA);
            $this->coa = $this->coaAktif;

            Notification::make()
                ->danger()
                ->title($e->getMessage())
                ->send();

            return;
        } catch (\Throwable $e) {
            report($e);

            $this->dispatch('close-modal', id: self::MODAL_PROSES_COA);
            $this->coa = $this->coaAktif;

            Notification::make()
                ->danger()
                ->title('Proses update COA gagal. Tidak ada data yang diubah.')
                ->body('Hubungi administrator jika masalah berlanjut.')
                ->send();

            return;
        }

        $this->dispatch('close-modal', id: self::MODAL_PROSES_COA);

        if ($jumlahBaris === 0) {
            $this->coa = $this->coaAktif;

            Notification::make()
                ->warning()
                ->title('Tidak ada baris THEMPSALREF yang cocok untuk di-update.')
                ->body('Pastikan data THEMPSALREF untuk tanggal dan karyawan pada COA ini tersedia.')
                ->send();

            return;
        }

        $this->coaAktif = $this->coa;

        Notification::make()
            ->success()
            ->title("Update COA berhasil, {$jumlahBaris} baris THEMPSALREF diperbarui.")
            ->send();
    }

    // Tanggal Proses Gaji berubah.

    public function updatedTanggalProsesGaji(): void
    {
        /*
         * Validasi ketikan manual: hanya YYYY-MM-DD kalender valid yang
         * diteruskan; nilai invalid dikembalikan ke tanggal valid
         * terakhir tanpa menjalankan query.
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

    // Rekap: auto load + tombol Show manual.

    protected function refreshRekap(): void
    {
        if (blank($this->tanggalProsesGaji)) {
            $this->rekapCostCenter = [];
            $this->dataLoaded = false;
            $this->dataSudahAda = false;

            return;
        }

        /*
         * Query kombinasi filter aktif via service; filter kosong = seluruh
         * data sesuai tanggal. Service menentukan sumbernya: data sudah
         * ada di TMEMPSALPAY -> pakai itu; belum -> fallback VEMPSALPAY.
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
     * Tombol Show khusus blade: refresh rekap + buka popup potongan.
     * insert()/delete() tetap memanggil showRekapCostCenter() agar popup
     * potongan tidak ikut muncul.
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

    // Popup Data Potongan Karyawan (sumber: TMEMPPL join TPRRMEMPII).

    public function bukaPotonganKaryawan(): void
    {
        $this->tipePotonganOptions = $this->getService()->getTipePotonganOptions();

        if (
            blank($this->tipePotongan)
            || ! in_array($this->tipePotongan, $this->tipePotonganOptions, true)
        ) {
            $this->tipePotongan = $this->tipePotonganOptions[0] ?? null;
        }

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
        if (blank($this->tanggalProsesGaji) || blank($this->tipePotongan)) {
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
     * Tombol minus popup: hapus satu baris di sisi server supaya OK
     * hanya menyimpan baris yang tersisa. Sumber kebenaran tetap
     * database: daftar tampil utuh kembali saat popup dimuat ulang.
     */
    public function hapusBarisPotongan(int $index): void
    {
        unset($this->daftarPotongan[$index]);

        $this->daftarPotongan = array_values($this->daftarPotongan);

        /*
         * Key naik supaya state Alpine di modal diinisialisasi ulang
         * dengan daftar terbaru.
         */
        $this->potonganKey++;
    }

    /**
     * Tombol OK popup: simpan baris yang tersisa ke THEMPL.
     *
     * Seluruh keputusan validasi ada di service; sumber baris adalah
     * $daftarPotongan milik server (hapus minus juga di sisi server).
     * Popup ditutup setelah sukses; buka ulang memuat data terbaru.
     */
    public function okPotonganKaryawan(): void
    {
        $error = blank($this->tanggalProsesGaji)
            ? $this->getService()->validateTanggalTerisi($this->tanggalProsesGaji)
            : $this->getService()->validatePotongan(
                $this->daftarPotongan,
                (string) $this->tanggalProsesGaji,
            );

        if ($error !== null) {
            $this->notifyGuard($error);

            return;
        }

        try {
            $jumlah = $this->getService()->simpanPotonganKaryawan(
                $this->daftarPotongan,
                (string) $this->tanggalProsesGaji,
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
            ->title("OK, {$jumlah} baris potongan tersimpan ke THEMPL.")
            ->send();

        $this->dispatch('close-modal', id: self::MODAL_POTONGAN);
    }

    /*
     * Pilih No. Bukti Gaji (tombol ... + modal): jalan pintas mengisi
     * 3 filter sekaligus. Rekap ter-refresh dengan pola LIKE yang sama
     * dengan filter reactive.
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

    // Rincian: lihat daftar karyawan per cost center.

    public function lihatDaftarKaryawan(int $rowIndex): void
    {
        $row = $this->rekapCostCenter[$rowIndex] ?? null;

        if (
            ! $row
            || blank($this->tanggalProsesGaji)
        ) {
            return;
        }

        $detail = $this->getService()->getDetailKaryawan(
            tanggalProsesGaji: (string) $this->tanggalProsesGaji,
            orgCur: (string) $row['org_cur'],
            bankKas: $this->bankKas,
            lokasi: $this->lokasi,
            nomorBukti: $this->noBuktiGaji,
        );

        $this->costCenterAktif = (string) $row['cost_center'];
        $this->namaDivisiAktif = (string) $row['lokasi'];

        $this->karyawanRincian = $detail['rows'];
        $this->totalBesarGaji = $detail['total_besar_gaji'];
        $this->totalPihakLain = $detail['total_pihak_lain'];
        $this->totalYangBersangkutan = $detail['total_yang_bersangkutan'];

        $this->dispatch('open-modal', id: self::MODAL_RINCIAN);
    }

    public function kembaliKeRekapGaji(): void
    {
        $this->dispatch('close-modal', id: self::MODAL_RINCIAN);
    }

    // Gaji non-corporate.

    public function jumlahGajiNonCorporate(): void
    {
        $this->dispatch('open-modal', id: self::MODAL_NON_CORPORATE);
    }

    /*
     * Print: muat daftar otorisator/originator, reset pilihan & preview,
     * lalu buka modal pilihan print.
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
        $this->daftarDisetujui = $this->getService()->getDisetujui();

        $this->jenisPrint = 'rincian';
        $this->otorisatorNIK = null;
        $this->otorisatorNama = null;
        $this->originatorNIK = null;
        $this->originatorNama = null;
        $this->disetujuiNIK = null;
        $this->disetujuiNama = null;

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

    public function pilihDisetujui(
        string $nik,
        string $nama
    ): void {
        $this->disetujuiNIK = $nik;
        $this->disetujuiNama = $nama;
    }

    public function konfirmasiCetak(): void
    {
        /*
         * Validasi & keputusan ada di service; page hanya menampilkan
         * hasilnya sebagai notifikasi. Modal sengaja TIDAK ditutup:
         * PDF ditampilkan inline lewat iframe di modal preview terpisah.
         */
        $rekapCetak = $this->getService()->getRekapCetak(
            tanggalProsesGaji: (string) $this->tanggalProsesGaji,
            bankKas: $this->bankKas,
            lokasi: $this->lokasi,
            nomorBukti: $this->noBuktiGaji,
            daftarEselon: $this->parseOrgEselon(),
            rekapLayar: $this->rekapCostCenter,
        );

        $error = $this->getService()->validatePrint(
            $this->otorisatorNIK,
            $this->originatorNIK,
            $this->disetujuiNIK,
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
            $this->disetujuiNIK,
            $this->disetujuiNama,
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
     * Preview PDF (modal terpisah). resetPreview() dipakai setiap filter
     * berubah supaya PDF basi tidak tampil; kembaliKePilihan() membuka
     * kembali form pilihan dengan pilihan dipertahankan.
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
        $this->coa = null;
        $this->coaAktif = null;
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

    // INSERT TMEMPSALPAY.

    public function insert(): void
    {
        $coa = blank($this->coa) ? null : (string) $this->coa;
        $dataUntukCoaSudahAda = $this->dataLoaded
            && $coa !== null
            && $this->getService()->hasCollectingGajiForCoa(
                (string) $this->tanggalProsesGaji,
                $coa,
            );

        $error = $this->getService()->validateInsert(
            $this->dataLoaded,
            $coa,
            $dataUntukCoaSudahAda,
        );

        if ($error !== null) {
            $this->notifyGuard($error);

            return;
        }

        try {
            $jumlahBaris = $this->getService()->insertCollectingGaji(
                tanggalProsesGaji: (string) $this->tanggalProsesGaji,
                coa: (string) $coa,
                iUser: Actor::identifier(),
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
         * SHOW kembali: setelah INSERT dataSudahAda = true sehingga
         * tabel sekarang membaca TMEMPSALPAY.
         */
        $this->showRekapCostCenter();
    }

    // UPDATE THEMPSALREF.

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

    // DELETE TMEMPSALPAY.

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
         * SHOW kembali: TMEMPSALPAY tidak lagi memuat data filter ini,
         * service akan fallback kembali ke VEMPSALPAY.
         */
        $this->showRekapCostCenter();
    }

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

    public function close(): void
    {
        $this->redirect(
            Filament::getCurrentOrDefaultPanel()->getUrl()
        );
    }

    // Dipakai Blade (heading modal Daftar Bukti Gaji).

    public function namaBulanIndonesia(
        string $tanggal
    ): string {
        return $this->getService()->namaBulanIndonesia($tanggal);
    }

    /*
     * Total rekap (footer tabel): komputasi dipusatkan di sini agar
     * Blade hanya menampilkan.
     */

    public function sumRekap(string $kolom): float
    {
        return (float) collect($this->rekapCostCenter)->sum($kolom);
    }
}
