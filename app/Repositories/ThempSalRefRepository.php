<?php

namespace App\Repositories;

use Illuminate\Support\Facades\DB;

class ThempSalRefRepository
{
    /**
     * @param  array<int, string>  $orgGaji
     */
    public function updateOrgPayrecpt(
        string $periodeGaji,
        string $orgCur,
        array $orgGaji,
    ): int {
        if (empty($orgGaji)) {
            return 0;
        }

        $placeholders = implode(
            ',',
            array_fill(
                0,
                count($orgGaji),
                '?'
            )
        );

        return DB::update(
            "UPDATE thempsalref
             SET c_org_payrecpt = ?
             WHERE d_proc_gaji = ?
               AND SUBSTR(c_org_loan, 1, 2)
                   IN ({$placeholders})",
            [
                $orgCur,
                $periodeGaji,
                ...$orgGaji,
            ]
        );
    }

    public function updateCoaPerEmployee(
        string $periodeGaji,
        string $coa,
        string $iEmp,
        string $orgLoan,
        float $netGaji,
    ): int {
        return DB::table('thempsalref')
            ->where('d_proc_gaji', $periodeGaji)
            ->where('i_emp', $iEmp)
            ->update([
                'c_cost' => $coa,
                'c_org_loan' => $orgLoan,
                'v_emp_netgaji' => $netGaji,
            ]);
    }
}
