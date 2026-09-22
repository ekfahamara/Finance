<?php

namespace App\Repositories;

use App\Dtos\PlafondAnggaranDto;
use App\Models\TmbdgtPlafond;

final class TmbdgtPlafondRepository
{
    public function findForUpdate(PlafondAnggaranDto|TmbdgtPlafond $p): ?TmbdgtPlafond
    {
        $tahun = $p instanceof TmbdgtPlafond ? $p->c_bdgt_anggaran : $p->tahun;
        $org = $p instanceof TmbdgtPlafond ? $p->c_org : $p->org;
        $pon = $p instanceof TmbdgtPlafond ? $p->c_pgm_ver : $p->pon;
        $sandi = $p instanceof TmbdgtPlafond ? $p->c_coa_dr : $p->sandi;
        $iContr = $p instanceof TmbdgtPlafond ? $p->i_contr : $p->iContr;
        $pgm = $p instanceof TmbdgtPlafond ? $p->c_pgm : $p->pgm;
        $pgmSub = $p instanceof TmbdgtPlafond ? $p->c_pgm_sub : $p->pgmSub;

        $q = TmbdgtPlafond::query()
            ->where('c_bdgt_anggaran', $tahun)
            ->where('c_org', $org)
            ->where('c_pgm_ver', $pon)
            ->where('c_coa_dr', $sandi)
            ->where('i_contr', $iContr);

        if (! empty($pgm)) {
            $q->where('c_pgm', $pgm);
        }
        if (! empty($pgmSub)) {
            $q->where('c_pgm_sub', $pgmSub);
        }

        return $q->lockForUpdate()->first();
    }

    public function findExisting(PlafondAnggaranDto $p): ?TmbdgtPlafond
    {
        $q = TmbdgtPlafond::query()
            ->where('c_bdgt_anggaran', $p->tahun)
            ->where('c_org', $p->org)
            ->where('c_pgm_ver', $p->pon)
            ->where('c_coa_dr', $p->sandi)
            ->where('i_contr', $p->iContr);

        if (! empty($p->pgm)) {
            $q->where('c_pgm', $p->pgm);
        }
        if (! empty($p->pgmSub)) {
            $q->where('c_pgm_sub', $p->pgmSub);
        }

        return $q->first();
    }

    /** @return array{saldoAwal: array<int, int>, addMonth: array<int, int>} */
    public function monthlyState(TmbdgtPlafond $record): array
    {
        $saldoAwal = $addMonth = [];
        for ($i = 1; $i <= 12; $i++) {
            $saldoAwal[$i - 1] = (int) ($record->{'v_bdgt_saldomonth'.$i} ?? 0);
            $addMonth[$i - 1] = (int) ($record->{'v_bdgt_addmonth'.$i} ?? 0);
        }

        return ['saldoAwal' => $saldoAwal, 'addMonth' => $addMonth];
    }

    public function insertRecord(PlafondAnggaranDto $p): TmbdgtPlafond
    {
        $data = array_merge(
            $this->buildHeader($p),
            $this->buildSaldoMonthRows($p->saldoMonth),
            $this->buildAddMonthRows($p->addMonth),
            $this->buildMonthRows($p->saldoMonth),
            $this->buildPlanMonthRows($p->saldoMonth),
            [
                'v_bdgt_saldototal' => $this->sumMonthly($p->saldoMonth),
                'v_bdgt_addtotal' => $this->sumMonthly($p->addMonth),
                'v_bdgt_total' => $this->sumMonthly($p->saldoMonth),
                'v_bdgt_plantotal' => $this->sumMonthly($p->saldoMonth),
            ],
        );

        return TmbdgtPlafond::query()->create($data);
    }

    public function updateRecord(TmbdgtPlafond $record, PlafondAnggaranDto $p): bool
    {
        $data = array_merge(
            $this->buildSaldoMonthRows($p->saldoMonth),
            $this->buildAddMonthRows($p->addMonth),
            $this->buildMonthRows($p->saldoMonth),
            $this->buildPlanMonthRows($p->saldoMonth),
            [
                'v_bdgt_saldototal' => $this->sumMonthly($p->saldoMonth),
                'v_bdgt_addtotal' => $this->sumMonthly($p->addMonth),
                'v_bdgt_total' => $this->sumMonthly($p->saldoMonth),
                'v_bdgt_plantotal' => $this->sumMonthly($p->saldoMonth),
            ],
        );

        $affected = TmbdgtPlafond::query()
            ->where('c_bdgt_anggaran', $record->c_bdgt_anggaran)
            ->where('c_org', $record->c_org)
            ->where('c_org_id', $record->c_org_id ?? 'CO')
            ->where('c_pgm_ver', $record->c_pgm_ver)
            ->where('c_coa_dr', $record->c_coa_dr)
            ->where('i_contr', $record->i_contr)
            ->update($data);

        return $affected >= 0;
    }

    public function updateStat(TmbdgtPlafond $record, string $stat): int
    {
        return TmbdgtPlafond::query()
            ->where('c_bdgt_anggaran', $record->c_bdgt_anggaran)
            ->where('c_org', $record->c_org)
            ->where('c_org_id', $record->c_org_id ?? 'CO')
            ->where('c_pgm_ver', $record->c_pgm_ver)
            ->where('c_coa_dr', $record->c_coa_dr)
            ->where('i_contr', $record->i_contr)
            ->update(['c_bdgt_stat' => $stat]);
    }

    /** @return array<string, mixed> */
    private function buildHeader(PlafondAnggaranDto $p): array
    {
        return [
            'c_source' => 'COL',
            'c_org_id' => 'CO',
            'c_org' => $p->org,
            'c_org_contr' => $p->orgContr,
            'i_contr' => $p->iContr,
            'c_bdgt_contrstat' => 'A3',
            'c_bdgt_contrinex' => 'I',
            'c_bdgt_anggaran' => $p->tahun,
            'c_pgm' => $p->pgm,
            'c_pgm_sub' => $p->pgmSub,
            'c_pgm_ver' => $p->pon,
            'c_coa_dr' => $p->sandi,
            'c_coa_cr' => 'A23',
            'c_cy' => 'IDR',
            'c_bdgt_stat' => 'OPN',
            'i_entry' => $p->entry,
            'd_entry' => now(),
            'c_org_center' => $p->orgCenter,
        ];
    }

    /** @param  array<int, int>  $monthly */
    private function sumMonthly(array $monthly): int
    {
        $sum = 0;
        for ($i = 0; $i < 12; $i++) {
            $sum += max(0, (int) ($monthly[$i] ?? 0));
        }

        return $sum;
    }

    /** @param  array<int, int>  $saldoMonth
     * @return array<string, int>
     */
    private function buildSaldoMonthRows(array $saldoMonth): array
    {
        $rows = [];
        for ($i = 0; $i < 12; $i++) {
            $rows['v_bdgt_saldomonth'.($i + 1)] = max(0, (int) ($saldoMonth[$i] ?? 0));
        }

        return $rows;
    }

    /** @param  array<int, int>  $addMonth
     * @return array<string, int>
     */
    private function buildAddMonthRows(array $addMonth): array
    {
        $rows = [];
        for ($i = 0; $i < 12; $i++) {
            $rows['v_bdgt_addmonth'.($i + 1)] = max(0, (int) ($addMonth[$i] ?? 0));
        }

        return $rows;
    }

    /** @param  array<int, int>  $monthly
     * @return array<string, int>
     */
    private function buildMonthRows(array $monthly): array
    {
        $rows = [];
        for ($i = 0; $i < 12; $i++) {
            $rows['v_bdgt_month'.($i + 1)] = max(0, (int) ($monthly[$i] ?? 0));
        }

        return $rows;
    }

    /** @param  array<int, int>  $monthly
     * @return array<string, int>
     */
    private function buildPlanMonthRows(array $monthly): array
    {
        $rows = [];
        for ($i = 0; $i < 12; $i++) {
            $rows['v_bdgt_planmonth'.($i + 1)] = max(0, (int) ($monthly[$i] ?? 0));
        }

        return $rows;
    }
}
