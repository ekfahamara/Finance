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
     * Data potongan karyawan terbaru yang aktif untuk popup, per tipe
     * dan NIK pada tanggal proses gaji.
     *
     * Sumber: TMEMPPL join TPRRMEMPII (nama karyawan). Nama tabel
     * menggunakan skema Oracle dari konfigurasi koneksi; whereDate
     * dikompilasi oleh grammar Oracle untuk membandingkan tanggal saja.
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
            ->whereRaw('TRIM(a.c_type) = ?', [$cType])
            ->whereDate('a.d_start', '<=', $tanggalProsesGaji)
            ->whereDate('a.d_finish', '>=', $tanggalProsesGaji)
            ->whereNotExists(function ($query) use ($tanggalProsesGaji) {
                $query->selectRaw('1')
                    ->from('tmemppl as newer')
                    ->whereColumn('newer.i_emp', 'a.i_emp')
                    ->whereRaw('TRIM(newer.c_type) = TRIM(a.c_type)')
                    ->whereDate('newer.d_start', '<=', $tanggalProsesGaji)
                    ->whereDate('newer.d_finish', '>=', $tanggalProsesGaji)
                    ->whereColumn('newer.d_start', '>', 'a.d_start');
            })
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

        return $this->queryBySnapshot($nik, $row)->delete();
    }

    /**
     * Perbarui tanggal satu baris berdasarkan snapshot kolom
     * (tabel tanpa primary key).
     *
     * @param  array<string, mixed>  $original
     */
    public function updateTanggalBySnapshot(
        string $nik,
        array $original,
        mixed $dStart,
        mixed $dFinish
    ): int {
        $nik = strtoupper(trim($nik));

        if ($nik === '') {
            return 0;
        }

        return $this->queryBySnapshot($nik, $original)
            ->update([
                'd_start' => $dStart,
                'd_finish' => $dFinish,
            ]);
    }

    /**
     * @param  array<string, mixed>  $row
     * @return Builder<Tmemppl>
     */
    private function queryBySnapshot(string $nik, array $row): Builder
    {
        return $this->satuBaris(Tmemppl::query())
            ->whereRaw('TRIM(UPPER(i_emp)) = ?', [$nik])
            ->whereRaw('TRIM(n_emp_pl) = ?', [trim((string) ($row['n_emp_pl'] ?? ''))])
            ->whereRaw('TRIM(n_bank_pl) = ?', [trim((string) ($row['n_bank_pl'] ?? ''))])
            ->whereRaw('TRIM(i_acct_pl) = ?', [trim((string) ($row['i_acct_pl'] ?? ''))])
            ->whereRaw('TRIM(c_type) = ?', [trim((string) ($row['c_type'] ?? ''))])
            ->where('v_emp_prdpay', $row['v_emp_prdpay'] ?? 0)
            ->whereDate('d_start', $row['d_start'] ?? null)
            ->whereDate('d_finish', $row['d_finish'] ?? null);
    }

    /**
     * Daftar baris PP10 beserta nama karyawan dan nama unit.
     *
     * @return Collection<int, Tmemppl>
     */
    public function getDaftar(): Collection
    {
        return $this->baseQuery()
            ->orderBy('nik')
            ->orderBy('tgl_mulai')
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

        return Tmemppl::query()
            ->selectRaw('n_emp_pl as nama_pl')
            ->selectRaw('i_acct_pl as no_rekening')
            ->selectRaw('n_bank_pl as bank')
            ->selectRaw('TRIM(c_type) as tipe')
            ->selectRaw('v_emp_prdpay as nilai')
            ->selectRaw('d_start as tgl_mulai')
            ->selectRaw('d_finish as tgl_selesai')
            ->whereRaw('TRIM(UPPER(i_emp)) = ?', [$nik])
            ->distinct()
            ->orderBy('tgl_mulai')
            ->orderBy('tipe')
            ->orderBy('nama_pl')
            ->orderBy('no_rekening')
            ->get();
    }

    /** @return Collection<int, string> */
    public function findDistinctTypes(): Collection
    {
        return Tmemppl::query()
            ->selectRaw('TRIM(c_type) as c_type')
            ->distinct()
            ->orderBy('c_type')
            ->pluck('c_type')
            ->map(fn ($type) => trim((string) $type))
            ->values();
    }

    /**
     * Batasi delete/update ke satu baris. Grammar Oracle mengabaikan limit(1),
     * sehingga semua baris kembar ikut terhapus; di sana dipakai ROWNUM.
     *
     * @param  Builder<Tmemppl>  $query
     * @return Builder<Tmemppl>
     */
    private function satuBaris(Builder $query): Builder
    {
        return $query->getConnection()->getDriverName() === 'oracle'
            ? $query->whereRaw('ROWNUM = 1')
            : $query->limit(1);
    }

    /**
     * Query dasar baris TMEMPPL beserta nama karyawan dan nama unit.
     *
     * @return Builder<Tmemppl>
     */
    protected function baseQuery(): Builder
    {
        return Tmemppl::query()
            ->from('tmemppl as a')
            ->leftJoin('tprrmempii as b', 'a.i_emp', '=', 'b.i_emp')
            ->leftJoin('trorg as c', 'a.c_org_cur', '=', 'c.c_org_cur')
            ->distinct()
            ->selectRaw('a.i_emp as nik')
            ->selectRaw('COALESCE(b.n_emp, a.i_emp) as nama_karyawan')
            ->selectRaw('a.n_emp_pl as nama_pl')
            ->selectRaw('a.i_acct_pl as no_rekening')
            ->selectRaw('a.n_bank_pl as bank')
            ->selectRaw('TRIM(a.c_type) as tipe')
            ->selectRaw('a.v_emp_prdpay as nilai')
            ->selectRaw('a.d_start as tgl_mulai')
            ->selectRaw('a.d_finish as tgl_selesai')
            ->selectRaw('a.c_org_cur as unit_kode')
            ->selectRaw('COALESCE(c.n_org, a.c_org_cur) as unit_nama');
    }
}
