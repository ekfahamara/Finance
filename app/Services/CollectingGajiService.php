<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\ThempplRepository;
use App\Repositories\ThempSalRefRepository;
use App\Repositories\TmempplRepository;
use App\Repositories\TmempSalPayRepository;
use App\Repositories\TmownerRepository;
use App\Repositories\TrchartacctRepository;
use App\Repositories\TrorgRepository;
use App\Repositories\VempSalPayEmpRepository;
use App\Repositories\VempSalPayRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class CollectingGajiService
{
    /*
     * Nama bank sesuai FD:
     * CASE BBD = BANK MANDIRI, BNI = BANK NEGARA INDONESIA,
     *      BRI = BANK RAKYAT INDONESIA
     *
     * Satu peta untuk dropdown maupun PDF supaya keduanya tidak berbeda isi.
     * Kode di luar peta (mis. KAS) ditampilkan apa adanya sebagai fallback.
     */
    private const BANK_NAMES = [
        'BBD' => 'BANK MANDIRI',
        'BNI' => 'BANK NEGARA INDONESIA',
        'BRI' => 'BANK RAKYAT INDONESIA',
    ];

    /**
     * Prefix I_EMP_REF default untuk baris potongan yang diproses.
     * Format lengkap: 0001/001.01/KU0000/{MM dua digit}/{YY dua digit}.
     */
    private const EMP_REF_PREFIX = '0001/001.01/KU0000';

    public function __construct(
        private readonly VempSalPayRepository $repo,
        private readonly TmempSalPayRepository $tmemSalPayRepo,
        private readonly VempSalPayEmpRepository $vempSalPayEmpRepo,
        private readonly ThempSalRefRepository $thempSalRefRepo,
        private readonly TmownerRepository $tmOwnerRepo,
        private readonly TrorgRepository $trorgRepo,
        private readonly TrchartacctRepository $trchartacctRepo,
        private readonly TmempplRepository $tmempplRepo,
        private readonly ThempplRepository $thempplRepo,
    ) {}

    /**
     * Opsi dropdown filter: gabungan VEMPSALPAY (sumber preview,
     * diisi manual) dan TMEMPSALPAY (data yang sudah di-collecting).
     *
     * Tanggal yang datanya sudah di-collecting tetapi sumber preview
     * kosong tetap bisa difilter — tanpa fallback ke VEMPSALPAYEMP.
     * Tanggal tanpa baris di kedua sumber menghasilkan opsi kosong.
     *
     * @return array{
     *     noBukti: array<int, string>,
     *     bankKas: array<string, string>,
     *     lokasi: array<string, string>
     * }
     */
    public function getDropdownOptions(
        string $tanggalProsesGaji
    ): array {
        $noBukti = self::mergeDistinct(
            $this->repo->findDistinctNoBukti($tanggalProsesGaji),
            $this->tmemSalPayRepo->findDistinctNoBukti($tanggalProsesGaji),
        );

        $bankKas = self::mergeDistinct(
            $this->repo->findDistinctBankGaji($tanggalProsesGaji),
            $this->tmemSalPayRepo->findDistinctBankGaji($tanggalProsesGaji),
        );

        $lokasi = self::mergeDistinct(
            $this->repo->findDistinctLokasi($tanggalProsesGaji),
            $this->tmemSalPayRepo->findDistinctLokasi($tanggalProsesGaji),
        );

        return [
            'noBukti' => $noBukti,

            'bankKas' => collect($bankKas)
                ->mapWithKeys(
                    fn ($value) => [
                        $value => self::bankDropdownLabel($value),
                    ]
                )
                ->all(),

            'lokasi' => collect($lokasi)
                ->mapWithKeys(
                    fn ($value) => [
                        $value => $value,
                    ]
                )
                ->all(),
        ];
    }

    /** @return array<string, string> */
    public function getCoaOptions(): array
    {
        return $this->trchartacctRepo->distinctCostOptions();
    }

    public function countVempSalPayForCoa(
        string $tanggalProsesGaji,
        string $coa,
    ): int {
        return $this->repo->countByPeriodeAndCost(
            tanggalProsesGaji: $tanggalProsesGaji,
            coa: $coa,
        );
    }

    /**
     * Gabung dua daftar distinct: buang duplikat, urutkan.
     *
     * @param  array<int, string>  $a
     * @param  array<int, string>  $b
     * @return array<int, string>
     */
    private static function mergeDistinct(array $a, array $b): array
    {
        return collect($a)
            ->concat($b)
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Daftar Bukti Gaji untuk modal pemilih (FD No. 4,5,6).
     *
     * Sumber tunggal VEMPSALPAY: DISTINCT i_jour/bank/lokasi untuk
     * periode bulan + filter organisasi, ORDER BY 1,2,3.
     *
     * @param  array<int, string>|null  $orgEselon
     */
    public function getDaftarBukti(
        string $tanggalProsesGaji,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?array $orgEselon = null,
    ): Collection {
        return $this->repo->findByPeriode(
            periode: substr($tanggalProsesGaji, 0, 7),
            orgEselon: $orgEselon,
            bankKas: $bankKas,
            lokasi: $lokasi,
        );
    }

    /**
     * Rekap Cost Center (FD tabel Rekap: TMEMPSALPAY, fallback VEMPSALPAY).
     *
     * @param  array<int, string>|null  $daftarEselon  FD: SUBSTR(c_org_cur,1,2) IN (:daftar_eselon)
     * @param  bool  $grupkanBank  Pecah agregat per c_bank_gaji. Hanya untuk jalur
     *                             print tanpa filter bank; $sudahAda tidak berubah.
     * @param  bool  $grupkanKode  Pecah agregat per c_cost agar cetak bisa
     *                             dipisah per kode.
     * @return array{
     *     sudah_ada: bool,
     *     rows: array<int, array{
     *         org_echl: mixed,
     *         org_cur: mixed,
     *         cost_center: mixed,
     *         lokasi: mixed,
     *         bank_gaji: ?string,
     *         c_cost: ?string,
     *         besar_gaji: float,
     *         pihak_lain: float,
     *         yang_bersangkutan: float
     *     }>
     * }
     */
    public function getRekapCostCenter(
        string $tanggalProsesGaji,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?string $nomorBukti = null,
        ?array $daftarEselon = null,
        bool $grupkanBank = false,
        bool $grupkanKode = false,
    ): array {
        $sudahAda = $this->tmemSalPayRepo->existsForFilter(
            tanggalProsesGaji: $tanggalProsesGaji,
            bankKas: $bankKas,
            lokasi: $lokasi,
            nomorBukti: $nomorBukti,
            daftarEselon: $daftarEselon,
        );

        if ($sudahAda) {
            $rows = $this->tmemSalPayRepo
                ->findRekapCostCenter(
                    tanggalProsesGaji: $tanggalProsesGaji,
                    bankKas: $bankKas,
                    lokasi: $lokasi,
                    nomorBukti: $nomorBukti,
                    daftarEselon: $daftarEselon,
                    grupkanBank: $grupkanBank,
                    grupkanKode: $grupkanKode,
                );

            return [
                'sudah_ada' => true,
                'rows' => self::mapRekapRows($rows),
            ];
        }

        // Satu-satunya sumber preview adalah VEMPSALPAY (diisi manual).
        // VEMPSALPAY kosong = rekap kosong; tanpa fallback ke VEMPSALPAYEMP.
        $rows = $this->repo->findRekapCostCenter(
            tanggalProsesGaji: $tanggalProsesGaji,
            nomorGaji: $nomorBukti,
            bankGaji: $bankKas,
            lokasiBayar: $lokasi,
            grupkanBank: $grupkanBank,
            grupkanKode: $grupkanKode,
        );

        return [
            'sudah_ada' => false,
            'rows' => self::mapRekapRows($rows),
        ];
    }

    /**
     * @param  Collection<int, mixed>  $rows
     * @return array<int, array<string, mixed>>
     */
    private static function mapRekapRows($rows): array
    {
        return $rows
            ->map(fn ($row) => [
                'org_echl' => $row->org_echl,
                'org_cur' => $row->org_cur,
                'cost_center' => $row->cost_center,
                'lokasi' => $row->lokasi,
                /*
                 * Hanya ada saat repository dipanggil dengan $grupkanBank = true;
                 * kolom tidak di-select pada jalur layar.
                 */
                'bank_gaji' => self::kodeBankRekap($row),
                'c_cost' => self::kodeCostRekap($row),
                'besar_gaji' => (float) $row->besar_gaji,
                'pihak_lain' => (float) $row->pihak_lain,
                'yang_bersangkutan' => (float) $row->yang_bersangkutan,
            ])
            ->values()
            ->all();
    }

    /**
     * Baca c_bank_gaji dari baris rekap bila repository dipanggil dengan
     * $grupkanBank = true; null pada jalur layar yang tidak me-select kolom.
     */
    private static function kodeBankRekap($row): ?string
    {
        $kode = trim((string) data_get($row, 'bank_gaji', ''));

        return $kode === '' ? null : $kode;
    }

    /**
     * Baca c_cost dari baris rekap bila repository dipanggil dengan
     * $grupkanKode = true; null pada jalur layar yang tidak me-select kolom.
     */
    private static function kodeCostRekap($row): ?string
    {
        $kode = trim((string) data_get($row, 'c_cost', ''));

        return $kode === '' ? null : $kode;
    }

    /**
     * Pola LIKE tunggal untuk No. Bukti Gaji.
     *
     * Dipakai bersama oleh tampilan, guard Insert/Delete, rincian Ri,
     * dan print — ketikan parsial dibungkus %...% agar match realtime,
     * nilai exact (mis. dipilih dari autocomplete) tetap match,
     * pola yang sudah mengandung % diteruskan apa adanya.
     */
    public function nomorBuktiPattern(?string $value): ?string
    {
        $keyword = trim((string) $value);

        if ($keyword === '') {
            return null;
        }

        return str_contains($keyword, '%') ? $keyword : "%{$keyword}%";
    }

    /**
     * Rekap reactive untuk filter halaman (ketikan parsial didukung).
     *
     * Setiap filter yang kosong diabaikan sehingga tanggal saja
     * menampilkan seluruh rekap.
     *
     * @param  array<int, string>|null  $daftarEselon
     * @return array{sudah_ada: bool, rows: array<int, array<string, mixed>>}
     */
    public function getRekapReactive(
        string $tanggalProsesGaji,
        ?string $noBukti = null,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?array $daftarEselon = null,
    ): array {
        return $this->getRekapCostCenter(
            tanggalProsesGaji: $tanggalProsesGaji,
            bankKas: blank($bankKas) ? null : $bankKas,
            lokasi: blank($lokasi) ? null : $lokasi,
            nomorBukti: $this->nomorBuktiPattern($noBukti),
            daftarEselon: $daftarEselon,
        );
    }

    /**
     * Dataset khusus cetak Rekap.
     *
     * Bank tidak dipilih = semua bank ikut tercetak, jadi agregatnya harus
     * dipecah per c_bank_gaji lebih dulu; kalau tidak, nominal BNI dan BRI
     * menyatu di SQL dan tidak bisa dipisahkan saat render.
     *
     * Cetak selalu memakai query khusus (SELECT) agar baris memuat c_cost
     * untuk pemecahan per kode dan bank_gaji saat bank tidak dipilih.
     * Walaupun bank/lokasi sudah dipilih, query tetap dijalankan supaya
     * kode yang berbeda pada bank/lokasi yang sama tetap terpisah.
     *
     * @param  array<int, array<string, mixed>>  $rekapLayar  dipertahankan untuk
     *                                                        kompatibilitas pemanggil
     * @return array<int, array<string, mixed>>
     */
    public function getRekapCetak(
        string $tanggalProsesGaji,
        ?string $bankKas,
        ?string $lokasi,
        ?string $nomorBukti,
        ?array $daftarEselon,
        array $rekapLayar,
    ): array {
        return $this->getRekapCostCenter(
            tanggalProsesGaji: $tanggalProsesGaji,
            bankKas: blank($bankKas) ? null : $bankKas,
            lokasi: blank($lokasi) ? null : $lokasi,
            nomorBukti: $this->nomorBuktiPattern($nomorBukti),
            daftarEselon: $daftarEselon,
            grupkanBank: blank($bankKas),
            grupkanKode: true,
        )['rows'];
    }

    /**
     * Apakah rekap filter aktif berasal dari TMEMPSALPAY.
     *
     * @param  array<int, string>|null  $daftarEselon
     */
    public function isRekapFromTmempsalpay(
        string $tanggalProsesGaji,
        ?string $nomorBukti = null,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?array $daftarEselon = null,
    ): bool {
        return $this->tmemSalPayRepo->existsForFilter(
            tanggalProsesGaji: $tanggalProsesGaji,
            bankKas: blank($bankKas) ? null : $bankKas,
            lokasi: blank($lokasi) ? null : $lokasi,
            nomorBukti: $this->nomorBuktiPattern($nomorBukti),
            daftarEselon: $daftarEselon,
        );
    }

    /**
     * Resolve E_COST untuk judul Rekapitulasi FD.
     *
     * Sumber: DISTINCT c_cost dari tabel rekap aktif (TMEMPSALPAY bila
     * sudah collecting, else VEMPSALPAY) untuk filter persis, dipetakan
     * ke TRCHARTACCT.E_COST. Kode tanpa master memakai kodenya sendiri;
     * beberapa kode digabung ' / '; tanpa kode mengembalikan '-'.
     */
    public function resolveECost(
        string $tanggalProsesGaji,
        ?string $nomorBukti = null,
        ?string $bankKas = null,
        ?string $lokasi = null,
        bool $sudahAda = false,
    ): string {
        $polaBukti = $this->nomorBuktiPattern($nomorBukti);

        $codes = $sudahAda
            ? $this->tmemSalPayRepo->findDistinctCostCodes($tanggalProsesGaji, $polaBukti, $bankKas, $lokasi)
            : $this->repo->findDistinctCostCodes($tanggalProsesGaji, $polaBukti, $bankKas, $lokasi);

        if ($codes === []) {
            return '-';
        }

        return collect($codes)
            ->map(fn ($code) => $this->resolveKodeLabel(trim((string) $code)))
            ->unique()
            ->sort()
            ->values()
            ->implode(' / ');
    }

    /**
     * Label kode untuk judul PDF: e_cost dari TRCHARTACCT bila ada,
     * fallback ke c_cost apa adanya.
     */
    private function resolveKodeLabel(string $kode): string
    {
        $master = $this->trchartacctRepo->findByCost($kode);

        return trim((string) ($master->e_cost ?? $kode)) ?: $kode;
    }

    /**
     * @param  array<int, string>|null  $daftarEselon
     */
    public function insertCollectingGaji(
        string $tanggalProsesGaji,
        string $nomorBukti,
        string $bankKas,
        string $lokasi,
        string $iUser,
        ?array $daftarEselon = null,
    ): int {
        // Pola LIKE disamakan dengan tampilan agar guard dan baris
        // yang di-insert konsisten dengan rekap yang terlihat.
        $polaBukti = $this->nomorBuktiPattern($nomorBukti) ?? $nomorBukti;

        if (
            $this->tmemSalPayRepo
                ->existsForFilter(
                    tanggalProsesGaji: $tanggalProsesGaji,
                    bankKas: $bankKas,
                    lokasi: $lokasi,
                    nomorBukti: $polaBukti,
                    daftarEselon: $daftarEselon,
                )
        ) {
            throw new \RuntimeException(
                'Data untuk filter ini sudah pernah di-collecting. Gunakan Update.'
            );
        }

        // Satu-satunya sumber INSERT adalah VEMPSALPAY (diisi manual).
        // Tanpa fallback ke VEMPSALPAYEMP.
        $jumlahBaris = $this->tmemSalPayRepo
            ->insertFromVempSalPay(
                periodeGaji: $tanggalProsesGaji,
                nomorBuktiGaji: $polaBukti,
                bankGaji: $bankKas,
                lokasiBayar: $lokasi,
                iUser: $iUser,
            );

        /*
         * VEMPSALPAY kosong: tolak dengan pesan jelas
         * daripada notifikasi sukses palsu.
         */
        if ($jumlahBaris === 0) {
            throw new \RuntimeException(
                'Tidak ada baris VEMPSALPAY yang cocok dengan filter ini sehingga tidak ada yang di-insert.'
            );
        }

        return $jumlahBaris;
    }

    /**
     * @param  array<int, string>  $orgGaji
     */
    public function updateThempSalRef(
        string $tanggalProsesGaji,
        string $orgCur,
        array $orgGaji,
    ): int {
        return $this->thempSalRefRepo
            ->updateOrgPayrecpt(
                periodeGaji: $tanggalProsesGaji,
                orgCur: $orgCur,
                orgGaji: $orgGaji,
            );
    }

    public function updateCoaThempSalRef(
        string $tanggalProsesGaji,
        string $coa,
    ): int {
        return DB::transaction(function () use ($tanggalProsesGaji, $coa): int {
            /*
             * Cek ulang di dalam transaksi: mencegah proses ganda bila
             * VEMPSALPAY sudah terisi sejak konfirmasi dibuka.
             */
            if ($this->countVempSalPayForCoa($tanggalProsesGaji, $coa) > 0) {
                throw new \RuntimeException(
                    'Data VEMPSALPAY untuk COA ini sudah tersedia. Proses dibatalkan.'
                );
            }

            $rows = $this->vempSalPayEmpRepo
                ->findNetGajiByPeriodeAndCost(
                    tanggalProsesGaji: $tanggalProsesGaji,
                    coa: $coa,
                );

            if ($rows->isEmpty()) {
                throw new \RuntimeException(
                    'Tidak ada data VEMPSALPAYEMP untuk tanggal dan COA ini sehingga THEMPSALREF tidak di-update.'
                );
            }

            $jumlahBaris = 0;

            foreach ($rows as $row) {
                $jumlahBaris += $this->thempSalRefRepo->updateCoaPerEmployee(
                    periodeGaji: $tanggalProsesGaji,
                    coa: $coa,
                    iEmp: trim((string) $row->i_emp),
                    orgLoan: trim((string) $row->c_org_cur),
                    netGaji: (float) $row->v_emp_netgaji,
                );
            }

            return $jumlahBaris;
        });
    }

    /**
     * @param  array<int, string>|null  $daftarEselon
     */
    public function deleteCollectingGaji(
        string $tanggalProsesGaji,
        string $nomorBukti,
        string $bankKas,
        string $lokasi,
        ?array $daftarEselon = null,
    ): int {
        // Pola LIKE disamakan dengan tampilan (lihat insertCollectingGaji).
        $polaBukti = $this->nomorBuktiPattern($nomorBukti) ?? $nomorBukti;

        if (
            ! $this->tmemSalPayRepo
                ->existsForFilter(
                    tanggalProsesGaji: $tanggalProsesGaji,
                    bankKas: $bankKas,
                    lokasi: $lokasi,
                    nomorBukti: $polaBukti,
                    daftarEselon: $daftarEselon,
                )
        ) {
            throw new \RuntimeException(
                'Data untuk filter ini belum ada di TMEMPSALPAY.'
            );
        }

        return $this->tmemSalPayRepo
            ->deleteByFilter(
                periodeGaji: $tanggalProsesGaji,
                nomorBuktiGaji: $polaBukti,
                bankGaji: $bankKas,
                lokasiBayar: $lokasi,
            );
    }

    /**
     * @return array{
     *     rows: array<int, array{
     *         nik: mixed,
     *         nama: mixed,
     *         unit_org: mixed,
     *         via: mixed,
     *         lokasi: mixed,
     *         besar_gaji: float,
     *         pihak_lain: float,
     *         yang_bersangkutan: float
     *     }>,
     *     total_besar_gaji: float,
     *     total_pihak_lain: float,
     *     total_yang_bersangkutan: float
     * }
     */
    public function getDetailKaryawan(
        string $tanggalProsesGaji,
        string $orgCur,
        ?string $bankKas = null,
        ?string $lokasi = null,
        ?string $nomorBukti = null,
        ?string $cCost = null,
    ): array {
        $rows = $this->vempSalPayEmpRepo
            ->findByCostCenter(
                tanggalProsesGaji: $tanggalProsesGaji,
                orgCur: $orgCur,
                bankKas: $bankKas,
                lokasi: $lokasi,
                nomorBukti: $this->nomorBuktiPattern($nomorBukti) ?? $nomorBukti,
                cCost: $cCost,
            );

        $mapped = $rows
            ->map(fn ($row) => [
                'nik' => $row->nik,
                'nama' => $row->nama,
                'unit_org' => $row->unit_org,
                'via' => $row->via,
                'lokasi' => $row->lokasi,
                'besar_gaji' => (float) $row->besar_gaji,
                'pihak_lain' => (float) $row->pihak_lain,
                'yang_bersangkutan' => (float) $row->yang_bersangkutan,
            ])
            ->values();

        return [
            'rows' => $mapped->all(),
            'total_besar_gaji' => (float) $mapped->sum('besar_gaji'),
            'total_pihak_lain' => (float) $mapped->sum('pihak_lain'),
            'total_yang_bersangkutan' => (float) $mapped->sum('yang_bersangkutan'),
        ];
    }

    /**
     * @return array<int, array{nik: string, nama: string, jabatan: string}>
     */
    public function getOtorisator(): array
    {
        return $this->tmOwnerRepo->findOtorisator()
            ->map(fn ($item) => [
                'nik' => (string) ($item->i_emp_own1 ?? ''),
                'nama' => (string) ($item->n_emp_own1 ?? ''),
                'jabatan' => (string) ($item->e_pos_own1 ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{nik: string, nama: string}>
     */
    public function getOriginator(): array
    {
        return $this->tmOwnerRepo->findOriginator()
            ->map(fn ($item) => [
                'nik' => (string) ($item->i_emp_own2 ?? ''),
                'nama' => (string) ($item->n_emp_own2 ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array{nik: string, nama: string}>
     */
    public function getDisetujui(): array
    {
        return $this->tmOwnerRepo->findDisetujui()
            ->map(fn ($item) => [
                'nik' => (string) ($item->i_emp_own2 ?? ''),
                'nama' => (string) ($item->n_emp_own2 ?? ''),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<string, string> c_org_echl => e_org_echl
     */
    public function getEselonNameMap(): array
    {
        return $this->trorgRepo->eselonNameMap();
    }

    public static function bankFullName(?string $bankKas): string
    {
        $kode = trim((string) $bankKas);

        if ($kode === '') {
            return '-';
        }

        return self::BANK_NAMES[$kode] ?? $kode;
    }

    /**
     * Label dropdown: "BNI - BANK NEGARA INDONESIA".
     */
    private static function bankDropdownLabel(?string $bankKas): string
    {
        $kode = trim((string) $bankKas);

        if ($kode === '') {
            return '-';
        }

        return isset(self::BANK_NAMES[$kode])
            ? $kode.' - '.self::BANK_NAMES[$kode]
            : $kode;
    }

    /**
     * Label untuk judul PDF saat bank tidak dipilih. Daftar nama bank
     * sengaja tidak dicantumkan; identitas bank tampil di judul tiap
     * lembar yang memang dipecah per bank.
     */
    public static function bankGroupLabel(): string
    {
        return 'SEMUA BANK';
    }

    /**
     * @return array<int, string>
     */
    private static function daftarBulanIndonesia(): array
    {
        return [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];
    }

    public function namaBulanIndonesia(
        string $tanggal
    ): string {
        $carbon = Carbon::parse($tanggal);

        return $this->bulanIndonesia((int) $carbon->format('n'))
            .' '
            .$carbon->format('Y');
    }

    public function bulanIndonesia(
        int $bulan
    ): string {
        return self::daftarBulanIndonesia()[$bulan] ?? '-';
    }

    /**
     * @return array<int, string>
     */
    public function parseOrgEselon(?string $orgEselonInput): array
    {
        if (blank($orgEselonInput)) {
            return [];
        }

        $values = preg_split(
            '/[\s,;]+/',
            trim((string) $orgEselonInput)
        );

        if ($values === false) {
            return [];
        }

        return collect($values)
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @param  array<string, string>  $eselonNames
     * @return array<int, array<string, mixed>>
     */
    public function buildRekapPdfRows(array $rekapCostCenter, array $eselonNames): array
    {
        $rows = [];
        $no = 1;

        foreach (
            collect($rekapCostCenter)->groupBy('org_echl') as $echl => $items
        ) {
            $kode = $echl === '' ? '-' : (string) $echl;

            $rows[] = [
                'no' => $no++,
                'kd_esl' => $kode,
                'nama_eselon' => $eselonNames[$kode] ?? $kode,
                'besar_gaji' => (float) $items->sum('besar_gaji'),
                'potongan' => (float) $items->sum('pihak_lain'),
                'jumlah_dibayar' => (float) $items->sum('yang_bersangkutan'),
            ];
        }

        $rows = collect($rows)->sortBy('kd_esl')->values()->all();

        foreach ($rows as $i => &$r) {
            $r['no'] = $i + 1;
        }

        unset($r);

        return $rows;
    }

    /**
     * @param  array{tanggalProsesGaji: string, bankKas: ?string, lokasi: ?string, nomorBukti: ?string, cCost?: ?string}  $filter
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @return array<int, array<string, mixed>>
     */
    public function buildRincianPdfRows(array $filter, array $rekapCostCenter): array
    {
        $rows = [];

        foreach ($rekapCostCenter as $rekap) {
            $detail = $this->getDetailKaryawan(
                tanggalProsesGaji: (string) $filter['tanggalProsesGaji'],
                orgCur: (string) $rekap['org_cur'],
                /*
                 * Saat rekap dipecah per bank, baris ini hanya mewakili satu
                 * bank. Tanpa filter ini satu cost center akan tercetak blok
                 * ganda karena getDetailKaryawan() menarik semua bank.
                 * bank_gaji selalu ada di baris layar (null saat bank tidak
                 * dipecah), jadi null harus jatuh ke filter bank terpilih.
                 */
                bankKas: filled($rekap['bank_gaji'] ?? null)
                    ? $rekap['bank_gaji']
                    : $filter['bankKas'],
                lokasi: $filter['lokasi'],
                nomorBukti: $filter['nomorBukti'],
                cCost: filled($rekap['c_cost'] ?? null)
                    ? $rekap['c_cost']
                    : ($filter['cCost'] ?? null),
            );

            $rows[] = [
                'bank_gaji' => $rekap['bank_gaji'] ?? null,
                'cost_center' => (string) $rekap['cost_center'],
                'items' => $detail['rows'],
            ];
        }

        return $rows;
    }

    /**
     * Pecah baris rekap mentah menjadi grup print per kode + bank + lokasi.
     *
     * - Kode selalu dipecah agar satu lembar hanya memuat satu kode.
     * - Bank/lokasi yang tidak difilter memakai nilai tiap baris.
     * - Bank/lokasi yang difilter dipakai sebagai nilai tetap semua grup.
     *
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @return array<int, array{kode: string, kode_raw: string, bank: string, lokasi: string, rows: array<int, array<string, mixed>>}>
     */
    private function groupRekapRowsForPrint(
        array $rekapCostCenter,
        bool $perBank,
        bool $perLokasi,
        ?string $bankTerpilih = null,
        ?string $lokasiTerpilih = null,
        bool $perKode = true,
    ): array {
        $grup = [];
        $labelKode = $this->kodeLabelMap($rekapCostCenter);

        foreach ($rekapCostCenter as $row) {
            $kodeRaw = $perKode
                ? (self::kodeCostRekap($row) ?? '')
                : '';
            $kode = $kodeRaw !== ''
                ? ($labelKode[$kodeRaw] ?? $kodeRaw)
                : '';

            $bank = $perBank
                ? (self::kodeBankRekap($row) ?? '')
                : trim((string) $bankTerpilih);

            if ($perBank && $bank === '') {
                continue;
            }

            $lokasi = $perLokasi
                ? trim((string) ($row['lokasi'] ?? ''))
                : trim((string) $lokasiTerpilih);

            $key = $kodeRaw.'|'.$bank.'|'.$lokasi;

            if (! isset($grup[$key])) {
                $grup[$key] = [
                    'kode' => $kode,
                    'kode_raw' => $kodeRaw,
                    'bank' => $bank,
                    'lokasi' => $lokasi,
                    'rows' => [],
                ];
            }

            $grup[$key]['rows'][] = $row;
        }

        uasort(
            $grup,
            static fn (array $a, array $b): int => [$a['kode_raw'], $a['bank'], $a['lokasi']]
                <=> [$b['kode_raw'], $b['bank'], $b['lokasi']],
        );

        return array_values($grup);
    }

    /**
     * Peta c_cost mentah ke label judul (e_cost bila ada di master).
     *
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @return array<string, string>
     */
    private function kodeLabelMap(array $rekapCostCenter): array
    {
        return collect($rekapCostCenter)
            ->map(fn (array $row): ?string => self::kodeCostRekap($row))
            ->filter()
            ->unique()
            ->mapWithKeys(fn (string $kode): array => [
                $kode => $this->resolveKodeLabel($kode),
            ])
            ->all();
    }

    /**
     * Rekap PDF dikelompokkan per kode + bank + lokasi. Setiap grup memakai
     * builder lama sehingga perhitungan per eselon identik dengan mode satu
     * lembar; nomor urut direstart 1..n per grup.
     *
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @param  array<string, string>  $eselonNames
     * @return array<int, array{kode: string, kode_raw: string, bank: string, bank_nama: string, lokasi: string, rows: array<int, array<string, mixed>>, total: array{besar_gaji: float, potongan: float, jumlah_dibayar: float}}>
     */
    public function buildRekapPdfRowsPerGroup(
        array $rekapCostCenter,
        array $eselonNames,
        bool $perBank,
        bool $perLokasi,
        ?string $bankTerpilih = null,
        ?string $lokasiTerpilih = null,
        bool $perKode = true,
    ): array {
        return collect(
            $this->groupRekapRowsForPrint(
                $rekapCostCenter,
                $perBank,
                $perLokasi,
                $bankTerpilih,
                $lokasiTerpilih,
                $perKode,
            )
        )
            ->map(function (array $grup) use ($eselonNames): array {
                $rows = $this->buildRekapPdfRows($grup['rows'], $eselonNames);

                return [
                    'kode' => $grup['kode'],
                    'kode_raw' => $grup['kode_raw'],
                    'bank' => $grup['bank'],
                    'bank_nama' => self::bankFullName($grup['bank']),
                    'lokasi' => $grup['lokasi'],
                    'rows' => $rows,
                    'total' => [
                        'besar_gaji' => (float) collect($rows)->sum('besar_gaji'),
                        'potongan' => (float) collect($rows)->sum('potongan'),
                        'jumlah_dibayar' => (float) collect($rows)->sum('jumlah_dibayar'),
                    ],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Rincian PDF dikelompokkan per kode + bank + lokasi; di dalam tiap grup
     * tetap per cost center seperti mode satu lembar.
     *
     * @param  array{tanggalProsesGaji: string, bankKas: ?string, lokasi: ?string, nomorBukti: ?string, cCost?: ?string}  $filter
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @return array<int, array{kode: string, kode_raw: string, bank: string, bank_nama: string, lokasi: string, rows: array<int, array<string, mixed>>, total: array{besar_gaji: float, potongan: float, jumlah_dibayar: float}}>
     */
    public function buildRincianPdfRowsPerGroup(
        array $filter,
        array $rekapCostCenter,
        bool $perBank,
        bool $perLokasi,
        bool $perKode = true,
    ): array {
        return collect(
            $this->groupRekapRowsForPrint(
                $rekapCostCenter,
                $perBank,
                $perLokasi,
                $filter['bankKas'] ?? null,
                $filter['lokasi'] ?? null,
                $perKode,
            )
        )
            ->map(function (array $grup) use ($filter): array {
                $filterGrup = array_merge($filter, [
                    'bankKas' => $grup['bank'] !== '' ? $grup['bank'] : ($filter['bankKas'] ?? null),
                    'lokasi' => $grup['lokasi'] !== '' ? $grup['lokasi'] : ($filter['lokasi'] ?? null),
                    'cCost' => $grup['kode_raw'] !== '' ? $grup['kode_raw'] : null,
                ]);

                $rows = $this->buildRincianPdfRows($filterGrup, $grup['rows']);
                $items = collect($rows)->flatMap(fn (array $row) => $row['items']);

                return [
                    'kode' => $grup['kode'],
                    'kode_raw' => $grup['kode_raw'],
                    'bank' => $grup['bank'],
                    'bank_nama' => self::bankFullName($grup['bank']),
                    'lokasi' => $grup['lokasi'],
                    'rows' => $rows,
                    'total' => [
                        'besar_gaji' => (float) $items->sum('besar_gaji'),
                        'potongan' => (float) $items->sum('pihak_lain'),
                        'jumlah_dibayar' => (float) $items->sum('yang_bersangkutan'),
                    ],
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Rekap PDF dikelompokkan per bank. Wrapper lama dipertahankan agar
     * pemanggil dan test yang sudah ada tetap kompatibel.
     *
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @param  array<string, string>  $eselonNames
     * @return array<int, array{bank: string, bank_nama: string, lokasi: string, rows: array<int, array<string, mixed>>, total: array{besar_gaji: float, potongan: float, jumlah_dibayar: float}}>
     */
    public function buildRekapPdfRowsPerBank(array $rekapCostCenter, array $eselonNames): array
    {
        return $this->buildRekapPdfRowsPerGroup(
            $rekapCostCenter,
            $eselonNames,
            perBank: true,
            perLokasi: false,
        );
    }

    /**
     * Rincian PDF dikelompokkan per bank. Wrapper lama dipertahankan agar
     * pemanggil dan test yang sudah ada tetap kompatibel.
     *
     * @param  array{tanggalProsesGaji: string, bankKas: ?string, lokasi: ?string, nomorBukti: ?string}  $filter
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @return array<int, array{bank: string, bank_nama: string, lokasi: string, rows: array<int, array<string, mixed>>, total: array{besar_gaji: float, potongan: float, jumlah_dibayar: float}}>
     */
    public function buildRincianPdfRowsPerBank(array $filter, array $rekapCostCenter): array
    {
        return $this->buildRincianPdfRowsPerGroup(
            $filter,
            $rekapCostCenter,
            perBank: true,
            perLokasi: false,
        );
    }

    /*
     * Guard validasi (dipakai Page sebelum eksekusi aksi). Mengembalikan
     * null bila aksi boleh jalan, atau array title + body bila ditolak —
     * page hanya menampilkan hasilnya, seluruh keputusan ada di sini.
     */

    /**
     * Guard tanggal wajib terisi (dipakai Show / Pilih Bukti / Print).
     *
     * @return array{title: string, body: ?string}|null
     */
    public function validateTanggalTerisi(
        ?string $tanggalProsesGaji,
    ): ?array {
        if (blank($tanggalProsesGaji)) {
            return [
                'title' => 'Tanggal Proses Gaji harus dipilih terlebih dahulu.',
                'body' => null,
            ];
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @return array{title: string, body: ?string}|null
     */
    public function validateInsert(
        bool $dataLoaded,
        array $rekapCostCenter,
        bool $dataSudahAda,
    ): ?array {
        if (! $dataLoaded) {
            return [
                'title' => 'Pilih Tanggal Proses Gaji terlebih dahulu sebelum Insert.',
                'body' => null,
            ];
        }

        if ($rekapCostCenter === []) {
            return [
                'title' => 'Tidak ada data rekap untuk filter saat ini sehingga tidak ada yang di-insert.',
                'body' => null,
            ];
        }

        if ($dataSudahAda) {
            return [
                'title' => 'Data untuk filter ini sudah ada di TMEMPSALPAY.',
                'body' => 'Gunakan Update untuk data yang sudah ada.',
            ];
        }

        return null;
    }

    /**
     * @param  array<int, string>  $orgGaji
     * @return array{title: string, body: ?string}|null
     */
    public function validateUpdate(
        bool $dataLoaded,
        bool $dataSudahAda,
        ?string $orgCurTujuan,
        array $orgGaji,
    ): ?array {
        if (! $dataLoaded || ! $dataSudahAda) {
            return [
                'title' => 'Update hanya untuk data yang sudah ada di TMEMPSALPAY.',
                'body' => 'Pilih Tanggal Proses Gaji dahulu.',
            ];
        }

        if (blank($orgCurTujuan)) {
            return [
                'title' => 'Organisasi tujuan untuk Update belum tersedia.',
                'body' => null,
            ];
        }

        if ($orgGaji === []) {
            return [
                'title' => 'Daftar organisasi/eselon untuk Update belum tersedia.',
                'body' => null,
            ];
        }

        return null;
    }

    /**
     * @return array{title: string, body: ?string}|null
     */
    public function validateDelete(
        bool $dataLoaded,
        bool $dataSudahAda,
    ): ?array {
        if (! $dataLoaded || ! $dataSudahAda) {
            return [
                'title' => 'Delete hanya untuk data yang sudah ada di TMEMPSALPAY.',
                'body' => 'Pilih Tanggal Proses Gaji dahulu.',
            ];
        }

        return null;
    }

    /**
     * @param  array<int, array<string, mixed>>  $rekapCostCenter
     * @return array{title: string, body: ?string}|null
     */
    public function validatePrint(
        ?string $otorisatorNIK,
        ?string $originatorNIK,
        ?string $disetujuiNIK,
        bool $dataLoaded,
        array $rekapCostCenter,
    ): ?array {
        if (
            blank($otorisatorNIK)
            || blank($originatorNIK)
            || blank($disetujuiNIK)
        ) {
            return [
                'title' => 'Pilih Otorisator, Originator, dan Disetujui terlebih dahulu.',
                'body' => 'Double click baris yang dimaksud.',
            ];
        }

        if (! $dataLoaded || $rekapCostCenter === []) {
            return [
                'title' => 'Pilih Tanggal Proses Gaji terlebih dahulu untuk memuat rekap.',
                'body' => null,
            ];
        }

        return null;
    }

    /**
     * Validasi ketikan manual tanggal: hanya YYYY-MM-DD kalender
     * valid yang diteruskan ke query.
     */
    public static function isTanggalProsesValid(string $value): bool
    {
        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return false;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
    }

    /**
     * Sanitasi ketikan No. Bukti Gaji: hanya angka, huruf, dan
     * slash (/); upper-case; maksimal 14 karakter.
     *
     * Contoh: 25/03/BG/00001
     */
    public static function sanitizeNoBuktiGaji(string $value): string
    {
        $clean = preg_replace('/[^0-9A-Za-z\/]/', '', $value);

        return substr(strtoupper((string) $clean), 0, 14);
    }

    /**
     * Lepas kutip pembungkus ('...' / "...") dari nilai tempelan.
     */
    public static function stripKutipanBukti(string $value): string
    {
        return (string) preg_replace(
            '/^[\'"]+|[\'"]+$/',
            '',
            trim($value)
        );
    }

    /**
     * Daftar potongan karyawan untuk popup Data Potongan Karyawan.
     *
     * NIK dan nomor rekening dikembalikan sebagai string (trim) agar
     * nol di depan tidak hilang.
     *
     * @return array<int, array{
     *     nik: string,
     *     nama: string,
     *     org: string,
     *     nama_penerima: string,
     *     no_rekening: string,
     *     bank: string,
     *     nilai_potongan: float
     * }>
     */
    public function getDataPotonganKaryawan(
        string $tipePotongan,
        string $tanggalProsesGaji
    ): array {
        return $this->tmempplRepo->findPotonganByType(
            strtoupper(trim($tipePotongan)),
            $tanggalProsesGaji
        )->map(
            fn ($row) => [
                'nik' => trim((string) ($row->nik ?? '')),
                'nama' => trim((string) ($row->nama ?? '')),
                'org' => trim((string) ($row->org ?? '')),
                'nama_penerima' => trim((string) ($row->nama_penerima ?? '')),
                'no_rekening' => trim((string) ($row->no_rekening ?? '')),
                'bank' => trim((string) ($row->bank ?? '')),
                'nilai_potongan' => (float) ($row->nilai_potongan ?? 0),
            ]
        )->all();
    }

    /**
     * Pilihan Tipe Potongan untuk popup, diambil dari data TMEMPPL.
     *
     * @return array<int, string>
     */
    public function getTipePotonganOptions(): array
    {
        return $this->tmempplRepo->findDistinctTypes()->all();
    }

    /**
     * I_EMP_REF default: 0001/001.01/KU0000/{MM}/{YY} dari tanggal
     * proses gaji. Contoh 24-03-2025 => 0001/001.01/KU0000/03/25.
     */
    public function buildIEmpRef(string $tanggalProsesGaji): string
    {
        $carbon = Carbon::parse($tanggalProsesGaji);

        return sprintf(
            '%s/%02d/%02d',
            self::EMP_REF_PREFIX,
            (int) $carbon->format('n'),
            (int) $carbon->format('y'),
        );
    }

    /**
     * Guard tombol OK popup potongan: popup tidak boleh kosong dan
     * tidak boleh memuat NIK yang untuk tanggal proses gaji yang sama
     * sudah pernah diproses (THEMPL tidak menyimpan tipe potongan,
     * jadi kaidah duplikatnya tanggal + NIK).
     *
     * @param  array<int, array<string, mixed>>  $baris
     * @return array{title: string, body: ?string}|null
     */
    public function validatePotongan(
        array $baris,
        string $tanggalProsesGaji
    ): ?array {
        if ($baris === []) {
            return [
                'title' => 'Tidak ada data potongan untuk disimpan.',
                'body' => null,
            ];
        }

        $sudahAda = $this->thempplRepo->existingNiks(
            $tanggalProsesGaji,
            collect($baris)
                ->map(fn (array $row): string => (string) ($row['nik'] ?? ''))
                ->values()
                ->all(),
        );

        if ($sudahAda !== []) {
            $contoh = implode(', ', collect($sudahAda)->take(5)->values()->all());

            return [
                'title' => 'Potongan sudah pernah diproses.',
                'body' => count($sudahAda) > 5
                    ? $contoh.' dst. sudah ada di THEMPPL untuk tanggal proses gaji ini.'
                    : $contoh.' sudah ada di THEMPPL untuk tanggal proses gaji ini.',
            ];
        }

        return null;
    }

    /**
     * Simpan baris potongan yang tersisa di popup ke THEMPL
     * (all-or-nothing lewat repository).
     *
     * Mapping FD:
     * d_proc_gaji  = tanggal proses gaji,
     * i_emp        = NIK karyawan,
     * i_emp_ref    = default 0001/001.01/KU0000/{MM}/{YY},
     * i_bank_acct  = nomor rekening,
     * n_emp_pl     = nama penerima,
     * n_bank       = kode bank,
     * a_bank       = '-',
     * v_emp_prdpay = nilai potongan,
     * c_org_cur    = org,
     * c_sal_paystat / c_org_payrecpt / i_inv_payrecpt = '-'.
     *
     * @param  array<int, array<string, mixed>>  $baris
     */
    public function simpanPotonganKaryawan(
        array $baris,
        string $tanggalProsesGaji
    ): int {
        $iEmpRef = $this->buildIEmpRef($tanggalProsesGaji);

        $rows = [];

        foreach ($baris as $row) {
            $rows[] = [
                'd_proc_gaji' => $tanggalProsesGaji,
                'i_emp' => strtoupper(trim((string) ($row['nik'] ?? ''))),
                'i_emp_ref' => $iEmpRef,
                'i_bank_acct' => trim((string) ($row['no_rekening'] ?? '')),
                'n_emp_pl' => trim((string) ($row['nama_penerima'] ?? '')),
                'n_bank' => trim((string) ($row['bank'] ?? '')),
                'a_bank' => '-',
                'v_emp_prdpay' => (float) ($row['nilai_potongan'] ?? 0),
                'c_org_cur' => trim((string) ($row['org'] ?? '')),
                'c_sal_paystat' => '-',
                'c_org_payrecpt' => '-',
                'i_inv_payrecpt' => '-',
            ];
        }

        return $this->thempplRepo->insertRows($rows);
    }
}
