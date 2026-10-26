<?php

namespace App\Services;

use App\Models\Tmemppl;
use App\Models\Tprrmempii;
use App\Repositories\TmempplRepository;
use App\Repositories\TprrmempiiRepository;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Pp10Service
{
    public const TYPES = ['GAJI', 'THR', 'TBP', 'KOPERASI'];

    public function __construct(
        protected TmempplRepository $tmempplRepo,
        protected TprrmempiiRepository $employees,
    ) {}

    public function lookupEmployee(?string $nik): ?Tprrmempii
    {
        return $this->employees->findByNik($nik);
    }

    /**
     * Simpan satu baris PP10. NIK wajib terdaftar di TPRRMEMPII;
     * unit diambil dari form bila diisi, bila kosong memakai snapshot unit karyawan.
     *
     * @param  array<string, mixed>  $state
     */
    public function createRow(array $state): Tmemppl
    {
        $employee = $this->lookupEmployee($state['i_emp'] ?? null);

        if (! $employee) {
            throw new RuntimeException('NIK karyawan tidak terdaftar di TPRRMEMPII.');
        }

        $unit = trim((string) ($state['c_org_cur'] ?? ''));

        return $this->tmempplRepo->create([
            'i_emp' => strtoupper(trim((string) ($state['i_emp'] ?? ''))),
            'n_emp_pl' => trim((string) ($state['n_emp_pl'] ?? '')),
            'c_org_cur' => $unit !== '' ? $unit : $employee->c_org_cur,
            'i_acct_pl' => trim((string) ($state['i_acct_pl'] ?? '')),
            'n_bank_pl' => trim((string) ($state['n_bank_pl'] ?? '')),
            'c_type' => trim((string) ($state['c_type'] ?? '')),
            'v_emp_prdpay' => (float) ($state['v_emp_prdpay'] ?? 0),
            'd_start' => $state['d_start'] ?? null,
            'd_finish' => $state['d_finish'] ?? null,
        ]);
    }

    /**
     * Simpan banyak baris PP10 sekaligus (satu header + N baris grid).
     * Gagal satu baris = semua batal (transaksi).
     *
     * @param  array<string, mixed>  $header
     * @param  array<int, array<string, mixed>>  $rows
     * @param  int  $nomorAwal  nomor baris awal untuk pesan validasi (offset saat append)
     * @return int jumlah baris tersimpan
     */
    public function createRows(array $header, array $rows, int $nomorAwal = 0): int
    {
        $rows = array_values(array_filter(
            $rows,
            fn ($row) => filled($row['n_emp_pl'] ?? null)
                || filled($row['n_bank_pl'] ?? null)
                || filled($row['i_acct_pl'] ?? null)
                || filled($row['c_type'] ?? null)
                || filled($row['v_emp_prdpay'] ?? null)
                || filled($row['d_start'] ?? null)
                || filled($row['d_finish'] ?? null)
        ));

        if (empty($rows)) {
            throw new RuntimeException('Tabel belum ada baris terisi. Tambah minimal 1 baris.');
        }

        return DB::transaction(function () use ($header, $rows, $nomorAwal) {
            $count = 0;

            foreach ($rows as $index => $row) {
                $this->validateGridRow($row, $nomorAwal + $index + 1);
                $this->createRow($header + $row);
                $count++;
            }

            return $count;
        });
    }

    /**
     * Terapkan perubahan pada data tersimpan milik satu NIK:
     * perbarui tanggal, hapus baris yang ditandai, lalu simpan baris baru
     * (satu transaksi).
     *
     * @param  array<string, mixed>  $header
     * @param  array<int, array<string, mixed>>  $newRows
     * @param  array<int, array<string, mixed>>  $deletedRows
     * @param  array<int, array{original: array<string, mixed>, d_start: mixed, d_finish: mixed}>  $tanggalUpdates
     * @return array{inserted: int, deleted: int, updated: int}
     */
    public function applyChanges(array $header, array $newRows, array $deletedRows, array $tanggalUpdates = [], int $nomorAwal = 0): array
    {
        return DB::transaction(function () use ($header, $newRows, $deletedRows, $tanggalUpdates, $nomorAwal) {
            $nik = (string) ($header['i_emp'] ?? '');

            foreach ($tanggalUpdates as $index => $item) {
                $this->validateGridRow(
                    array_merge($item['original'], [
                        'd_start' => $item['d_start'],
                        'd_finish' => $item['d_finish'],
                    ]),
                    $nomorAwal + $index + 1
                );
            }

            $deleted = 0;

            foreach ($deletedRows as $row) {
                $deleted += $this->tmempplRepo->deleteBySnapshot($nik, $row);
            }

            $updated = 0;

            foreach ($tanggalUpdates as $item) {
                $updated += $this->tmempplRepo->updateTanggalBySnapshot(
                    $nik,
                    $item['original'],
                    $item['d_start'],
                    $item['d_finish'],
                );
            }

            $inserted = $newRows === []
                ? 0
                : $this->createRows($header, $newRows, $nomorAwal);

            return ['inserted' => $inserted, 'deleted' => $deleted, 'updated' => $updated];
        });
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function validateGridRow(array $row, int $no): void
    {
        if (blank($row['n_emp_pl'] ?? null)) {
            throw new RuntimeException("Baris {$no}: nama penerima wajib diisi.");
        }

        if (blank($row['n_bank_pl'] ?? null)) {
            throw new RuntimeException("Baris {$no}: bank wajib diisi.");
        }

        if (blank($row['i_acct_pl'] ?? null)) {
            throw new RuntimeException("Baris {$no}: no. rekening wajib diisi.");
        }

        if (! in_array($row['c_type'] ?? null, self::TYPES, true)) {
            throw new RuntimeException("Baris {$no}: tipe harus GAJI, THR, atau TBP.");
        }

        if (! is_numeric($row['v_emp_prdpay'] ?? null) || (float) $row['v_emp_prdpay'] < 0) {
            throw new RuntimeException("Baris {$no}: nilai harus angka ≥ 0.");
        }

        if (blank($row['d_start'] ?? null) || blank($row['d_finish'] ?? null)) {
            throw new RuntimeException("Baris {$no}: tanggal mulai dan tanggal akhir wajib diisi.");
        }

        if (strtotime((string) $row['d_finish']) < strtotime((string) $row['d_start'])) {
            throw new RuntimeException("Baris {$no}: tanggal akhir tidak boleh sebelum tanggal mulai.");
        }
    }

    /**
     * Seluruh baris tersimpan milik satu NIK (untuk muat-otomatis form).
     *
     * @return Collection<int, object>
     */
    public function getRowsByNik(?string $nik): Collection
    {
        if (blank($nik)) {
            return collect();
        }

        return $this->tmempplRepo->getByNik((string) $nik);
    }

    /**
     * Petakan satu baris tersimpan ke bentuk baris grid
     * (tanggal diformat Y-m-d untuk input date).
     *
     * @param  object{tipe: string, nilai: mixed, tgl_mulai: mixed, tgl_selesai: mixed, nama_pl: mixed, no_rekening: mixed, bank: mixed}  $row
     * @return array{n_emp_pl: string, n_bank_pl: string, i_acct_pl: string, c_type: string, v_emp_prdpay: float, d_start: ?string, d_finish: ?string}
     */
    public static function mapRowToGrid(object $row): array
    {
        return [
            'n_emp_pl' => (string) ($row->nama_pl ?? ''),
            'n_bank_pl' => (string) ($row->bank ?? ''),
            'i_acct_pl' => (string) ($row->no_rekening ?? ''),
            'c_type' => (string) ($row->tipe ?? ''),
            'v_emp_prdpay' => (float) ($row->nilai ?? 0),
            'd_start' => $row->tgl_mulai instanceof \DateTimeInterface
                ? $row->tgl_mulai->format('Y-m-d')
                : ($row->tgl_mulai ? (string) $row->tgl_mulai : null),
            'd_finish' => $row->tgl_selesai instanceof \DateTimeInterface
                ? $row->tgl_selesai->format('Y-m-d')
                : ($row->tgl_selesai ? (string) $row->tgl_selesai : null),
        ];
    }

    /**
     * @return Collection<int, object>
     */
    public function getDaftarPp10(): Collection
    {
        return $this->tmempplRepo->getDaftar();
    }
}
