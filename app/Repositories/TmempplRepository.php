<?php

namespace App\Repositories;

use App\Models\Tmemppl;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Akses tabel TMEMPPL (data potongan karyawan) dengan nama karyawan
 * dari TPRRMEMPII dan nama unit dari TRORG.
 */
class TmempplRepository
{
    /**
     * Data potongan karyawan untuk popup, per tipe yang aktif pada
     * tanggal proses gaji.
     *
     * Sumber: TMEMPPL join TPRRMEMPII (nama karyawan). Query hasil
     * porting dari Oracle ke MySQL: tanpa prefix skema DBADMSI, tanpa
     * TO_CHAR, satu klausa WHERE digabung AND, pembanding memakai `=`.
     *
     * @return Collection<int, Tmemppl>
     */
    public function findPotonganByType(
        string $cType,
        string $tanggalProsesGaji
    ): Collection {
        return Tmemppl::query()
            ->from('tmemppl as a')
            ->join('tprrmempii as b', 'b.i_emp', '=', 'a.i_emp')
            ->where('a.c_type', $cType)
            ->whereDate('a.d_start', '<=', $tanggalProsesGaji)
            ->whereDate('a.d_finish', '>=', $tanggalProsesGaji)
            ->orderBy('a.i_emp')
            ->selectRaw('
                a.i_emp as nik,
                b.n_emp as nama,
                a.c_org_cur as org,
                a.n_emp_pl as nama_penerima,
                a.i_acct_pl as no_rekening,
                a.n_bank_pl as bank,
                a.v_emp_prdpay as nilai_potongan
            ')
            ->get();
    }

    /**
     * Tipe potongan yang tersedia di TMEMPPL untuk dropdown popup.
     *
     * @return Collection<int, uppercase-string>
     */
    // public function findDistinctTypes(): Collection
    // {
    //     return Tmemppl::query()
    //         ->select('c_type')
    //         ->distinct()
    //         ->orderBy('c_type')
    //         ->pluck('c_type')
    //         ->filter(fn ($value): bool => filled($value))
    //         ->map(fn ($value): string => strtoupper(trim((string) $value)))
    //         ->unique()
    //         ->values();
    // }

    public function create(array $data): Tmemppl
    {
        return Tmemppl::query()->create($data);
    }

    /**
     * Hapus satu baris berdasarkan snapshot kolom
     * (tabel tanpa primary key, jadi pencocokan memakai seluruh nilai kolom).
     *
     * @param  array<string, mixed>  $row
     */
    public function deleteBySnapshot(string $nik, array $row): int
    {
        $nik = strtoupper(trim($nik));

        if ($nik === '') {
            return 0;
        }

        return Tmemppl::query()
            ->whereRaw('UPPER(i_emp) = ?', [$nik])
            ->where('n_emp_pl', $row['n_emp_pl'] ?? '')
            ->where('n_bank_pl', $row['n_bank_pl'] ?? '')
            ->where('i_acct_pl', $row['i_acct_pl'] ?? '')
            ->where('c_type', $row['c_type'] ?? '')
            ->where('v_emp_prdpay', $row['v_emp_prdpay'] ?? 0)
            ->where('d_start', $row['d_start'] ?? null)
            ->where('d_finish', $row['d_finish'] ?? null)
            ->limit(1)
            ->delete();
    }

    /**
     * Perbarui tanggal satu baris berdasarkan snapshot kolom
     * (tabel tanpa primary key).
     *
     * @param  array<string, mixed>  $original
     */
    public function updateTanggalBySnapshot(string $nik, array $original, mixed $dStart, mixed $dFinish): int
    {
        $nik = strtoupper(trim($nik));

        if ($nik === '') {
            return 0;
        }

        return Tmemppl::query()
            ->whereRaw('UPPER(i_emp) = ?', [$nik])
            ->where('n_emp_pl', $original['n_emp_pl'] ?? '')
            ->where('n_bank_pl', $original['n_bank_pl'] ?? '')
            ->where('i_acct_pl', $original['i_acct_pl'] ?? '')
            ->where('c_type', $original['c_type'] ?? '')
            ->where('v_emp_prdpay', $original['v_emp_prdpay'] ?? 0)
            ->where('d_start', $original['d_start'] ?? null)
            ->where('d_finish', $original['d_finish'] ?? null)
            ->limit(1)
            ->update([
                'd_start' => $dStart,
                'd_finish' => $dFinish,
            ]);
    }

    /**
     * Daftar baris PP10 beserta nama karyawan dan nama unit.
     *
     * @return Collection<int, Tmemppl>
     */
    public function getDaftar(): Collection
    {
        return $this->baseQuery()
            ->orderBy('a.i_emp')
            ->orderBy('a.d_start')
            ->get();
    }

    /**
     * Seluruh baris PP10 milik satu NIK (untuk muat-otomatis form).
     *
     * @return Collection<int, Tmemppl>
     */
    public function getByNik(string $nik): Collection
    {
        $nik = strtoupper(trim($nik));

        if ($nik === '') {
            return collect();
        }

        return $this->baseQuery()
            ->whereRaw('UPPER(a.i_emp) = ?', [$nik])
            ->orderBy('a.d_start')
            ->get();
    }

    /** @return Collection<int, string> */
    public function findDistinctTypes(): Collection
    {
    return Tmemppl::query()
        ->select('c_type')
        ->where('c_type', '<>', '')
        ->distinct()
        ->orderBy('c_type')
        ->pluck('c_type')
        ->map(fn ($type) => trim((string) $type))
        ->values();
    }
    /**
     * Query dasar baris TMEMPPL beserta nama karyawan dan nama unit.
     *
     * @return Builder<Tmemppl>
     */
    protected function baseQuery()
    {
        return Tmemppl::query()
            ->from('tmemppl as a')
            ->leftJoin('tprrmempii as b', 'a.i_emp', '=', 'b.i_emp')
            ->leftJoin('trorg as c', 'a.c_org_cur', '=', 'c.c_org_cur')
            ->selectRaw('a.i_emp as nik')
            ->selectRaw('COALESCE(b.n_emp, a.i_emp) as nama_karyawan')
            ->selectRaw('a.n_emp_pl as nama_pl')
            ->selectRaw('a.i_acct_pl as no_rekening')
            ->selectRaw('a.n_bank_pl as bank')
            ->selectRaw('a.c_type as tipe')
            ->selectRaw('a.v_emp_prdpay as nilai')
            ->selectRaw('a.d_start as tgl_mulai')
            ->selectRaw('a.d_finish as tgl_selesai')
            ->selectRaw('a.c_org_cur as unit_kode')
            ->selectRaw('COALESCE(c.n_org, a.c_org_cur) as unit_nama');
    }
}
