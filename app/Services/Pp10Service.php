<?php

namespace App\Services;

use App\Models\Tmemppl;
use App\Models\Tprrmempii;
use App\Repositories\TmempplRepository;
use App\Repositories\Tmpp10Repository;
use App\Repositories\TprrmempiiRepository;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Pp10Service
{
    /** @var array<int, string>|null */
    protected ?array $tipeValidCache = null;

    public function __construct(
        protected TmempplRepository $tmempplRepo,
        protected TprrmempiiRepository $employees,
        protected Tmpp10Repository $tipePp10,
    ) {}

    public function lookupEmployee(?string $nik): ?Tprrmempii
    {
        return $this->employees->findByNik($nik);
    }

    /**
     * Tipe PP10 yang tersedia (dropdown dan validasi), dari tabel TMPP10.
     *
     * @return array<int, string>
     */
    public function getTipeOptions(): array
    {
        return $this->tipeValid();
    }

    /**
     * @param  array<string, mixed>  $row
     */
    public static function isExpired(array $row): bool
    {
        $tanggalAkhir = substr(trim((string) ($row['d_finish'] ?? '')), 0, 10);

        return $tanggalAkhir !== '' && $tanggalAkhir < now()->toDateString();
    }

    /**
     * @return array<int, string>
     */
    protected function tipeValid(): array
    {
        return $this->tipeValidCache ??= $this->tipePp10->findDistinctTypes();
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
            $nik = (string) ($header['i_emp'] ?? '');

            foreach ($rows as $index => $row) {
                $this->validateGridRow($row, $nomorAwal + $index + 1);
            }

            usort($rows, fn ($a, $b) => strcmp((string) $a['d_start'], (string) $b['d_start']));

            foreach ($rows as $row) {
                $hasil = $this->resolveOverlaps($nik, [$row], [], [], [], false);

                foreach ($hasil['tanggalUpdates'] as $item) {
                    $this->updateTanggal($nik, $item);
                }

                $this->createRow($header + $row);
                $count++;
            }

            return $count;
        });
    }

    /**
     * Terapkan perubahan pada data tersimpan milik satu NIK:
     * perbarui tanggal, hapus baris yang ditandai, lalu simpan baris baru
     * (satu transaksi). Bentrok tanggal antarbaris dengan tipe yang sama
     * diselesaikan otomatis dengan mengakhiri periode sebelumnya satu bulan
     * sebelum periode baru dimulai.
     *
     * @param  array<string, mixed>  $header
     * @param  array<int, array<string, mixed>>  $newRows
     * @param  array<int, array<string, mixed>>  $deletedRows
     * @param  array<int, array{original: array<string, mixed>, d_start: mixed, d_finish: mixed}>  $tanggalUpdates
     * @param  array<int, string>  $nonaktif  key snapshot baris tersimpan yang sudah nonaktif
     * @param  bool  $reconcileExisting  perbaiki bentrok antarriwayat yang sudah tersimpan
     * @return array{inserted: int, deleted: int, updated: int, catatan: array<int, string>, nonaktif: array<int, string>}
     */
    public function applyChanges(array $header, array $newRows, array $deletedRows, array $tanggalUpdates = [], int $nomorAwal = 0, array $nonaktif = [], bool $reconcileExisting = false): array
    {
        return DB::transaction(function () use ($header, $newRows, $deletedRows, $tanggalUpdates, $nomorAwal, $nonaktif, $reconcileExisting) {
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

            foreach ($newRows as $index => $row) {
                $this->validateGridRow($row, $nomorAwal + $index + 1);
            }

            usort($newRows, fn ($a, $b) => strcmp((string) $a['d_start'], (string) $b['d_start']));

            $hasil = $this->resolveOverlaps(
                $nik,
                [],
                $deletedRows,
                $tanggalUpdates,
                $nonaktif,
                $reconcileExisting,
            );

            $deleted = 0;

            foreach ($deletedRows as $row) {
                $deleted += $this->tmempplRepo->deleteBySnapshot($nik, $row);
            }

            $updated = 0;

            foreach ($hasil['tanggalUpdates'] as $item) {
                $updated += $this->updateTanggal($nik, $item);
            }

            $inserted = 0;
            $catatan = $hasil['catatan'];
            $nonaktifBaru = $hasil['nonaktif'];

            foreach ($newRows as $row) {
                $penyesuaian = $this->resolveOverlaps(
                    $nik,
                    [$row],
                    [],
                    [],
                    $reconcileExisting ? [] : $nonaktif,
                    $reconcileExisting,
                );

                foreach ($penyesuaian['tanggalUpdates'] as $item) {
                    $updated += $this->updateTanggal($nik, $item);
                }

                $this->createRow($header + $row);
                $inserted++;
                $catatan = array_merge($catatan, $penyesuaian['catatan']);
                $nonaktifBaru = array_merge($nonaktifBaru, $penyesuaian['nonaktif']);
            }

            return [
                'inserted' => $inserted,
                'deleted' => $deleted,
                'updated' => $updated,
                'catatan' => $catatan,
                'nonaktif' => array_values(array_unique($nonaktifBaru)),
            ];
        });
    }

    /**
     * @param  array{original: array<string, mixed>, d_start: mixed, d_finish: mixed}  $item
     */
    protected function updateTanggal(string $nik, array $item): int
    {
        $updated = $this->tmempplRepo->updateTanggalBySnapshot(
            $nik,
            $item['original'],
            $item['d_start'],
            $item['d_finish'],
        );

        if ($updated === 0) {
            throw new RuntimeException('Baris PP10 yang akan diperbarui tidak ditemukan. Muat ulang data, lalu coba lagi.');
        }

        return $updated;
    }

    /**
     * Deteksi bentrok rentang tanggal antarbaris dengan c_type yang sama
     * milik satu NIK. Baris baru (atau baris tersimpan yang tanggalnya
     * diedit) menang atas baris tersimpan lain; riwayat yang saling tumpang
     * tindih tanpa perubahan baru dapat dirapikan saat diminta.
     *
     * @param  array<int, array<string, mixed>>  $newRows
     * @param  array<int, array<string, mixed>>  $deletedRows
     * @param  array<int, array{original: array<string, mixed>, d_start: mixed, d_finish: mixed}>  $tanggalUpdates
     * @param  array<int, string>  $nonaktif
     * @return array{tanggalUpdates: array<int, array{original: array<string, mixed>, d_start: string, d_finish: string}>, nonaktif: array<int, string>, catatan: array<int, string>}
     */
    protected function resolveOverlaps(
        string $nik,
        array $newRows,
        array $deletedRows,
        array $tanggalUpdates,
        array $nonaktif,
        bool $reconcileExisting,
    ): array {
        $kosong = ['tanggalUpdates' => [], 'nonaktif' => [], 'catatan' => []];

        if (trim($nik) === '') {
            return $kosong;
        }

        $hapusKeys = array_map(
            fn ($row) => self::snapshotKey($row),
            $deletedRows
        );

        $nonaktifKeys = $reconcileExisting ? [] : array_values(array_unique($nonaktif));

        /** @var array<string, array{original: array<string, mixed>, d_start: string, d_finish: string, diedit: bool}> $tersimpan */
        $tersimpan = [];

        foreach ($this->tmempplRepo->getByNik($nik) as $row) {
            $grid = self::mapRowToGrid($row);
            $key = self::snapshotKey($grid);

            if (in_array($key, $hapusKeys, true) || in_array($key, $nonaktifKeys, true)) {
                continue;
            }

            $tersimpan[$key] = [
                'original' => $grid,
                'd_start' => (string) ($grid['d_start'] ?? ''),
                'd_finish' => (string) ($grid['d_finish'] ?? ''),
                'diedit' => false,
            ];
        }

        // Terapkan perubahan tanggal dari user sebelum pengecekan bentrok.
        foreach ($tanggalUpdates as $item) {
            $key = self::snapshotKey($item['original']);

            if (! isset($tersimpan[$key])) {
                continue;
            }

            $tersimpan[$key]['d_start'] = (string) ($item['d_start'] ?? '');
            $tersimpan[$key]['d_finish'] = (string) ($item['d_finish'] ?? '');
            $tersimpan[$key]['diedit'] = true;
        }

        $catatan = [];
        $nonaktifBaru = [];

        // Urutan pemenang: baris tersimpan yang diedit, lalu baris baru.
        $incoming = [];

        foreach ($tersimpan as $key => $item) {
            if (! $item['diedit']) {
                continue;
            }

            $incoming[] = [
                'key' => $key,
                'c_type' => (string) ($item['original']['c_type'] ?? ''),
                'd_start' => $item['d_start'],
                'd_finish' => $item['d_finish'],
            ];
        }

        foreach ($newRows as $row) {
            $incoming[] = [
                'key' => null,
                'c_type' => (string) ($row['c_type'] ?? ''),
                'd_start' => (string) ($row['d_start'] ?? ''),
                'd_finish' => (string) ($row['d_finish'] ?? ''),
            ];
        }

        foreach ($incoming as $menang) {
            $menangMulai = self::tanggal($menang['d_start']);
            $menangAkhir = self::tanggal($menang['d_finish']);

            if (! $menangMulai || ! $menangAkhir) {
                continue;
            }

            $previousKey = null;

            if ($menang['key'] === null) {
                foreach ($tersimpan as $key => $item) {
                    if ($item['original']['c_type'] !== $menang['c_type']) {
                        continue;
                    }

                    $start = self::tanggal($item['d_start']);

                    $previousStart = $previousKey === null
                        ? null
                        : self::tanggal($tersimpan[$previousKey]['d_start']);

                    if ($start && $start->lessThan($menangMulai)
                        && ($previousStart === null || $start->greaterThan($previousStart))) {
                        $previousKey = $key;
                    }
                }
            }

            foreach ($tersimpan as $key => &$kalah) {
                if ($key === $menang['key'] || $kalah['original']['c_type'] !== $menang['c_type']) {
                    continue;
                }

                if ($menang['key'] === null && $previousKey !== null && $key !== $previousKey) {
                    $candidateStart = self::tanggal($kalah['d_start']);

                    if ($candidateStart && $candidateStart->lessThan($menangMulai)) {
                        continue;
                    }
                }

                if (in_array($key, $nonaktifBaru, true)) {
                    continue;
                }

                $kalahMulai = self::tanggal($kalah['d_start']);
                $kalahAkhir = self::tanggal($kalah['d_finish']);

                if (! $kalahMulai || ! $kalahAkhir) {
                    continue;
                }

                if ($menang['key'] === null && $key === $previousKey) {
                    if ($kalahAkhir->lessThan($menangMulai)) {
                        continue;
                    }

                    $akhirLama = $kalah['d_finish'];
                    $akhirBaru = $menangMulai->copy()->subMonthNoOverflow()->toDateString();

                    if ($akhirBaru < $kalahMulai->toDateString()) {
                        throw new RuntimeException(sprintf(
                            'Periode %s sebelumnya terlalu singkat untuk ditutup satu bulan sebelum %s.',
                            $menang['c_type'],
                            self::formatTanggal($menang['d_start']),
                        ));
                    }

                    if ($akhirBaru !== $akhirLama) {
                        $kalah['d_finish'] = $akhirBaru;
                        $catatan[] = sprintf(
                            '%s %s s.d. %s: tanggal akhir diubah menjadi %s sebelum periode baru mulai %s.',
                            $kalah['original']['c_type'],
                            self::formatTanggal($kalah['d_start']),
                            self::formatTanggal($akhirLama),
                            self::formatTanggal($akhirBaru),
                            self::formatTanggal($menang['d_start']),
                        );
                    }

                    continue;
                }

                if (! self::beririsan($menangMulai, $menangAkhir, $kalahMulai, $kalahAkhir)) {
                    continue;
                }

                if ($menangMulai->greaterThan($kalahMulai)) {
                    $akhirLama = $kalah['d_finish'];
                    $akhirBaru = $menangMulai->copy()->subMonthNoOverflow()->toDateString();

                    if ($akhirBaru < $kalahMulai->toDateString()) {
                        throw new RuntimeException(sprintf(
                            'Periode %s sebelumnya terlalu singkat untuk ditutup satu bulan sebelum %s.',
                            $menang['c_type'],
                            self::formatTanggal($menang['d_start']),
                        ));
                    }

                    $kalah['d_finish'] = $akhirBaru;

                    $catatan[] = sprintf(
                        '%s %s s.d. %s: tanggal akhir diubah menjadi %s (duplikat dengan %s %s s.d. %s).',
                        $kalah['original']['c_type'],
                        self::formatTanggal($kalah['d_start']),
                        self::formatTanggal($akhirLama),
                        self::formatTanggal($kalah['d_finish']),
                        $menang['c_type'],
                        self::formatTanggal($menang['d_start']),
                        self::formatTanggal($menang['d_finish']),
                    );

                    continue;
                }

                if ($menangAkhir->lessThan($kalahAkhir) && $menangMulai->lessThanOrEqualTo($kalahMulai)) {
                    $awalLama = $kalah['d_start'];
                    $kalah['d_start'] = $menangAkhir->copy()->addDay()->toDateString();

                    $catatan[] = sprintf(
                        '%s %s s.d. %s: tanggal mulai diubah menjadi %s (bentrok  dengan %s %s s.d. %s).',
                        $kalah['original']['c_type'],
                        self::formatTanggal($awalLama),
                        self::formatTanggal($kalah['d_finish']),
                        self::formatTanggal($kalah['d_start']),
                        $menang['c_type'],
                        self::formatTanggal($menang['d_start']),
                        self::formatTanggal($menang['d_finish']),
                    );

                    continue;
                }

                $nonaktifBaru[] = $key;

                $catatan[] = sprintf(
                    '%s %s s.d. %s: ditandai nonaktif (tertimpa %s %s s.d. %s).',
                    $kalah['original']['c_type'],
                    self::formatTanggal($kalah['d_start']),
                    self::formatTanggal($kalah['d_finish']),
                    $menang['c_type'],
                    self::formatTanggal($menang['d_start']),
                    self::formatTanggal($menang['d_finish']),
                );
            }
            unset($kalah);
        }

        if ($reconcileExisting) {
            $byType = [];

            foreach ($tersimpan as $key => $item) {
                $byType[(string) ($item['original']['c_type'] ?? '')][$key] = $item;
            }

            foreach ($byType as $items) {
                uasort($items, fn ($a, $b) => [$a['d_start'], $a['d_finish']] <=> [$b['d_start'], $b['d_finish']]);
                $items = array_keys($items);

                for ($i = 1, $count = count($items); $i < $count; $i++) {
                    $olderKey = $items[$i - 1];
                    $newerKey = $items[$i];
                    $olderStart = self::tanggal($tersimpan[$olderKey]['d_start']);
                    $olderEnd = self::tanggal($tersimpan[$olderKey]['d_finish']);
                    $newerStart = self::tanggal($tersimpan[$newerKey]['d_start']);

                    if (! $olderStart || ! $olderEnd || ! $newerStart
                        || ! self::beririsan($olderStart, $olderEnd, $newerStart, $newerStart)) {
                        continue;
                    }

                    $akhirLama = $tersimpan[$olderKey]['d_finish'];
                    $akhirBaru = $newerStart->copy()->subMonthNoOverflow()->toDateString();

                    if ($akhirBaru < $olderStart->toDateString()) {
                        $nonaktifBaru[] = $olderKey;
                        $catatan[] = sprintf(
                            '%s %s s.d. %s: ditandai nonaktif karena tidak dapat ditutup satu bulan sebelum periode mulai %s.',
                            $tersimpan[$olderKey]['original']['c_type'],
                            self::formatTanggal($tersimpan[$olderKey]['d_start']),
                            self::formatTanggal($akhirLama),
                            self::formatTanggal($tersimpan[$newerKey]['d_start']),
                        );

                        continue;
                    }

                    $tersimpan[$olderKey]['d_finish'] = $akhirBaru;
                    $catatan[] = sprintf(
                        '%s %s s.d. %s: tanggal akhir diubah menjadi %s karena tumpang tindih dengan riwayat mulai %s.',
                        $tersimpan[$olderKey]['original']['c_type'],
                        self::formatTanggal($tersimpan[$olderKey]['d_start']),
                        self::formatTanggal($akhirLama),
                        self::formatTanggal($akhirBaru),
                        self::formatTanggal($tersimpan[$newerKey]['d_start']),
                    );
                }
            }
        }

        $updates = [];

        foreach ($tersimpan as $key => $item) {
            if (in_array($key, $nonaktifBaru, true)) {
                continue;
            }

            $asliMulai = substr((string) ($item['original']['d_start'] ?? ''), 0, 10);
            $asliAkhir = substr((string) ($item['original']['d_finish'] ?? ''), 0, 10);

            if ($item['d_start'] === $asliMulai && $item['d_finish'] === $asliAkhir) {
                continue;
            }

            $updates[] = [
                'original' => $item['original'],
                'd_start' => $item['d_start'],
                'd_finish' => $item['d_finish'],
            ];
        }

        return [
            'tanggalUpdates' => $updates,
            'nonaktif' => $nonaktifBaru,
            'catatan' => $catatan,
        ];
    }

    /**
     * Key normalisasi satu baris untuk mencocokkan snapshot grid
     * dengan baris tersimpan (tabel tanpa primary key).
     *
     * @param  array<string, mixed>  $row
     */
    public static function snapshotKey(array $row): string
    {
        return implode('|', [
            trim((string) ($row['n_emp_pl'] ?? '')),
            trim((string) ($row['n_bank_pl'] ?? '')),
            trim((string) ($row['i_acct_pl'] ?? '')),
            trim((string) ($row['c_type'] ?? '')),
            number_format((float) ($row['v_emp_prdpay'] ?? 0), 2, '.', ''),
            substr((string) ($row['d_start'] ?? ''), 0, 10),
            substr((string) ($row['d_finish'] ?? ''), 0, 10),
        ]);
    }

    protected static function tanggal(mixed $value): ?Carbon
    {
        $raw = substr((string) $value, 0, 10);

        if ($raw === '' || strtotime($raw) === false) {
            return null;
        }

        return Carbon::parse($raw)->startOfDay();
    }

    protected static function formatTanggal(mixed $value): string
    {
        return self::tanggal($value)?->format('d-m-Y') ?? '-';
    }

    protected static function beririsan(Carbon $aStart, Carbon $aEnd, Carbon $bStart, Carbon $bEnd): bool
    {
        return $aStart->lessThanOrEqualTo($bEnd) && $aEnd->greaterThanOrEqualTo($bStart);
    }

    /**
     * @param  array<string, mixed>  $row
     */
    protected function validateGridRow(array $row, int $no): void
    {
        if (blank($row['n_emp_pl'] ?? null)) {
            throw new RuntimeException("Baris {$no}: Nama Penerima wajib diisi.");
        }

        if (blank($row['n_bank_pl'] ?? null)) {
            throw new RuntimeException("Baris {$no}: Bank wajib diisi.");
        }

        if (blank($row['i_acct_pl'] ?? null)) {
            throw new RuntimeException("Baris {$no}: No. Rekening wajib diisi.");
        }

        if (! in_array($row['c_type'] ?? null, $this->tipeValid(), true)) {
            throw new RuntimeException("Baris {$no}: Tipe PP10 tidak valid.");
        }

        if (! is_numeric($row['v_emp_prdpay'] ?? null) || (float) $row['v_emp_prdpay'] < 0) {
            throw new RuntimeException("Baris {$no}: Nilai harus angka ≥ 0.");
        }

        if (blank($row['d_start'] ?? null) || blank($row['d_finish'] ?? null)) {
            throw new RuntimeException("Baris {$no}: Tanggal mulai dan tanggal akhir wajib diisi.");
        }

        if (strtotime((string) $row['d_finish']) < strtotime((string) $row['d_start'])) {
            throw new RuntimeException("Baris {$no}: Tanggal akhir tidak boleh sebelum tanggal mulai.");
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
            'c_type' => strtoupper(trim((string) ($row->tipe ?? ''))),
            'v_emp_prdpay' => (float) ($row->nilai ?? 0),
            'd_start' => $row->tgl_mulai instanceof \DateTimeInterface
                ? $row->tgl_mulai->format('Y-m-d')
                : ($row->tgl_mulai ? substr((string) $row->tgl_mulai, 0, 10) : null),
            'd_finish' => $row->tgl_selesai instanceof \DateTimeInterface
                ? $row->tgl_selesai->format('Y-m-d')
                : ($row->tgl_selesai ? substr((string) $row->tgl_selesai, 0, 10) : null),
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
