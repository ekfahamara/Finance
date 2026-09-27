<?php

namespace App\Services;

use App\Repositories\ThempSalRefRepository;
use App\Repositories\TmempSalPayRepository;
use App\Repositories\TmownerRepository;
use App\Repositories\TrorgRepository;
use App\Repositories\VempSalPayEmpRepository;
use App\Repositories\VempSalPayRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

final class CollectingGajiService
{
    private const BANK_LABELS = [
        'BBD' => 'BBD - BANK MANDIRI',
        'BNI' => 'BNI - BANK NEGARA INDONESIA',
        'BRI' => 'BRI - BANK RAKYAT INDONESIA',
    ];

    public function __construct(
        private readonly VempSalPayRepository $repo,
        private readonly TmempSalPayRepository $tmemSalPayRepo,
        private readonly VempSalPayEmpRepository $vempSalPayEmpRepo,
        private readonly ThempSalRefRepository $thempSalRefRepo,
        private readonly TmownerRepository $tmOwnerRepo,
        private readonly TrorgRepository $trorgRepo,
    ) {}

    /**
     * @return array{
     *     noBukti: array<int, string>,
     *     bankKas: array<string, string>,
     *     lokasi: array<string, string>
     * }
     */
    public function getDropdownOptions(
        string $tanggalProsesGaji
    ): array {
        $noBukti = $this->repo
            ->findDistinctNoBukti($tanggalProsesGaji);

        if (! empty($noBukti)) {
            return [
                'noBukti' => $noBukti,
                'bankKas' => collect(
                    $this->repo->findDistinctBankGaji(
                        $tanggalProsesGaji
                    )
                )
                    ->mapWithKeys(
                        fn ($value) => [
                            $value => self::BANK_LABELS[$value] ?? $value,
                        ]
                    )
                    ->all(),

                'lokasi' => collect(
                    $this->repo->findDistinctLokasi(
                        $tanggalProsesGaji
                    )
                )
                    ->mapWithKeys(
                        fn ($value) => [
                            $value => $value,
                        ]
                    )
                    ->all(),
            ];
        }

        /*
         * Fallback tingkat-3: tanggal tanpa VEMPSALPAY memakai
         * VEMPSALPAYEMP. Pemicu cukup noBukti kosong — bila tanggal
         * tak punya baris vempsalpay, ketiganya kosong bersama
         * sehingga satu tanggal selalu satu sumber.
         */
        return [
            'noBukti' => $this->vempSalPayEmpRepo
                ->findDistinctNoBukti($tanggalProsesGaji),

            'bankKas' => collect(
                $this->vempSalPayEmpRepo
                    ->findDistinctBankGaji($tanggalProsesGaji)
            )
                ->mapWithKeys(
                    fn ($value) => [
                        $value => self::BANK_LABELS[$value] ?? $value,
                    ]
                )
                ->all(),

            'lokasi' => collect(
                $this->vempSalPayEmpRepo
                    ->findDistinctLokasi($tanggalProsesGaji)
            )
                ->mapWithKeys(
                    fn ($value) => [
                        $value => $value,
                    ]
                )
                ->all(),
        ];
    }

    public function getDaftarBukti(
        string $tanggalProsesGaji,
        ?string $bankKas = null,
        ?string $lokasi = null,
    ): Collection {
        $periode = substr(
            $tanggalProsesGaji,
            0,
            7
        );

        $result = $this->repo->findByPeriode(
            periode: $periode,
            bankKas: $bankKas,
            lokasi: $lokasi,
        );

        if ($result->isEmpty()) {
            return $this->vempSalPayEmpRepo->findDaftarBukti(
                periode: $periode,
                bankKas: $bankKas,
                lokasi: $lokasi,
            );
        }

        return $result;
    }

    /**
     * @return array{
     *     sudah_ada: bool,
     *     rows: array<int, array{
     *         org_echl: mixed,
     *         org_cur: mixed,
     *         cost_center: mixed,
     *         lokasi: mixed,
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
    ): array {
        $sudahAda = $this->tmemSalPayRepo->existsForFilter(
            tanggalProsesGaji: $tanggalProsesGaji,
            bankKas: $bankKas,
            lokasi: $lokasi,
            nomorBukti: $nomorBukti,
        );

        if ($sudahAda) {
            $rows = $this->tmemSalPayRepo
                ->findRekapCostCenter(
                    tanggalProsesGaji: $tanggalProsesGaji,
                    bankKas: $bankKas,
                    lokasi: $lokasi,
                    nomorBukti: $nomorBukti,
                );

            return [
                'sudah_ada' => true,
                'rows' => $rows
                    ->map(fn ($row) => [
                        'org_echl' => $row->org_echl,
                        'org_cur' => $row->org_cur,
                        'cost_center' => $row->cost_center,
                        'lokasi' => $row->lokasi,
                        'besar_gaji' => (float) $row->besar_gaji,
                        'pihak_lain' => (float) $row->pihak_lain,
                        'yang_bersangkutan' => (float) $row->yang_bersangkutan,
                    ])
                    ->values()
                    ->all(),
            ];
        }

        $rows = $this->repo->findRekapCostCenter(
            tanggalProsesGaji: $tanggalProsesGaji,
            nomorGaji: $nomorBukti,
            bankGaji: $bankKas,
            lokasiBayar: $lokasi,
        );

        /*
         * Fallback tingkat-3: bila TMEMPSALPAY maupun VEMPSALPAY
         * kosong untuk filter ini, agregasi dari VEMPSALPAYEMP.
         */
        if ($rows->isEmpty()) {
            $rows = $this->vempSalPayEmpRepo->findRekapFallback(
                tanggalProsesGaji: $tanggalProsesGaji,
                bankKas: $bankKas,
                lokasi: $lokasi,
                nomorBukti: $nomorBukti,
            );
        }

        return [
            'sudah_ada' => false,
            'rows' => $rows
                ->map(fn ($row) => [
                    'org_echl' => $row->org_echl,
                    'org_cur' => $row->org_cur,
                    'cost_center' => $row->cost_center,
                    'lokasi' => $row->lokasi,
                    'besar_gaji' => (float) $row->besar_gaji,
                    'pihak_lain' => (float) $row->pihak_lain,
                    'yang_bersangkutan' => (float) $row->yang_bersangkutan,
                ])
                ->values()
                ->all(),
        ];
    }

    public function insertCollectingGaji(
        string $tanggalProsesGaji,
        string $nomorBukti,
        string $bankKas,
        string $lokasi,
        string $iUser,
    ): int {
        if (
            $this->tmemSalPayRepo
                ->existsForFilter(
                    tanggalProsesGaji: $tanggalProsesGaji,
                    bankKas: $bankKas,
                    lokasi: $lokasi,
                    nomorBukti: $nomorBukti,
                )
        ) {
            throw new \RuntimeException(
                'Data untuk filter ini sudah pernah di-collecting. Gunakan Update.'
            );
        }

        $jumlahBaris = $this->tmemSalPayRepo
            ->insertFromVempSalPay(
                periodeGaji: $tanggalProsesGaji,
                nomorBuktiGaji: $nomorBukti,
                bankGaji: $bankKas,
                lokasiBayar: $lokasi,
                iUser: $iUser,
            );

        /*
         * Fallback tingkat-3: bila VEMPSALPAY kosong untuk filter
         * ini, sisipkan dari VEMPSALPAYEMP. Prioritas tetap
         * vempsalpay dulu.
         */
        if ($jumlahBaris === 0) {
            $jumlahBaris = $this->tmemSalPayRepo
                ->insertFromVempSalPayEmp(
                    periodeGaji: $tanggalProsesGaji,
                    nomorBuktiGaji: $nomorBukti,
                    bankGaji: $bankKas,
                    lokasiBayar: $lokasi,
                    iUser: $iUser,
                );
        }

        /*
         * Kedua sumber kosong: tolak dengan pesan jelas
         * daripada notifikasi sukses palsu.
         */
        if ($jumlahBaris === 0) {
            throw new \RuntimeException(
                'Tidak ada baris sumber (VEMPSALPAY maupun VEMPSALPAYEMP) yang cocok dengan filter ini sehingga tidak ada yang di-insert.'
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

    public function deleteCollectingGaji(
        string $tanggalProsesGaji,
        string $nomorBukti,
        string $bankKas,
        string $lokasi,
    ): int {
        if (
            ! $this->tmemSalPayRepo
                ->existsForFilter(
                    tanggalProsesGaji: $tanggalProsesGaji,
                    bankKas: $bankKas,
                    lokasi: $lokasi,
                    nomorBukti: $nomorBukti,
                )
        ) {
            throw new \RuntimeException(
                'Data untuk filter ini belum ada di TMEMPSALPAY.'
            );
        }

        return $this->tmemSalPayRepo
            ->deleteByFilter(
                periodeGaji: $tanggalProsesGaji,
                nomorBuktiGaji: $nomorBukti,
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
    ): array {
        $rows = $this->vempSalPayEmpRepo
            ->findByCostCenter(
                tanggalProsesGaji: $tanggalProsesGaji,
                orgCur: $orgCur,
                bankKas: $bankKas,
                lokasi: $lokasi,
                nomorBukti: $nomorBukti,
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
     * @return array<string, string> c_org_echl => e_org_echl
     */
    public function getEselonNameMap(): array
    {
        return $this->trorgRepo->eselonNameMap();
    }

    public static function bankFullName(?string $bankKas): string
    {
        $bankNames = [
            'BBD' => 'BANK MANDIRI',
            'BNI' => 'BANK NEGARA INDONESIA',
            'BRI' => 'BANK RAKYAT INDONESIA',
        ];

        return $bankNames[$bankKas ?? ''] ?? ($bankKas ?? '-');
    }

    public function namaBulanIndonesia(
        string $tanggal
    ): string {
        $bulanIndonesia = [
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

        $carbon = Carbon::parse($tanggal);

        return $bulanIndonesia[(int) $carbon->format('n')]
            .' '
            .$carbon->format('Y');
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
            $kode = $echl === '' || $echl === null ? '-' : (string) $echl;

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
     * @param  array{tanggalProsesGaji: string, bankKas: ?string, lokasi: ?string, nomorBukti: ?string}  $filter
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
                bankKas: $filter['bankKas'],
                lokasi: $filter['lokasi'],
                nomorBukti: $filter['nomorBukti'],
            );

            $rows[] = [
                'cost_center' => (string) $rekap['cost_center'],
                'items' => $detail['rows'],
                'sub_besar' => $detail['total_besar_gaji'],
                'sub_pot' => $detail['total_pihak_lain'],
                'sub_bayar' => $detail['total_yang_bersangkutan'],
            ];
        }

        return $rows;
    }
}
