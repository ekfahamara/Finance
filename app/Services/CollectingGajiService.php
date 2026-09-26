<?php

namespace App\Services;

use App\Repositories\ThempSalRefRepository;
use App\Repositories\TmempSalPayRepository;
use App\Repositories\TmownerRepository;
use App\Repositories\VempSalPayEmpRepository;
use App\Repositories\VempSalPayRepository;
use App\Models\Trorgechl;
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
        return [
            'noBukti' => $this->repo
                ->findDistinctNoBukti($tanggalProsesGaji),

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

        return $this->repo->findByPeriode(
            periode: $periode,
            bankKas: $bankKas,
            lokasi: $lokasi,
        );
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

        return $this->tmemSalPayRepo
            ->insertFromVempSalPay(
                periodeGaji: $tanggalProsesGaji,
                nomorBuktiGaji: $nomorBukti,
                bankGaji: $bankKas,
                lokasiBayar: $lokasi,
                iUser: $iUser,
            );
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
        return Trorgechl::query()
            ->pluck('e_org_echl', 'c_org_echl')
            ->map(fn ($value) => trim((string) $value))
            ->all();
    }
}
