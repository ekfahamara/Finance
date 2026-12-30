<?php

namespace App\Repositories;

use App\Models\Trpaymentseq;

class TrpaymentseqRepository
{
    /**
     * Mendapatkan nomor sequence berikutnya untuk preview.
     * Sequence direset per bulan dan dipisahkan berdasarkan prefix.
     */
    public function getNextSequence(
        string $dInvPayrecpt,
        string $orgId = 'CO',
        string $prefix = 'BB'
    ): string {
        $prefix = strtoupper(trim($prefix));
        $yymm = date('ym', strtotime($dInvPayrecpt));
        $cGenSeq = $prefix . $yymm;

        $lastSequence = Trpaymentseq::query()
            ->where('c_org_id', $orgId)
            ->where('c_genseq', $cGenSeq)
            ->max('i_genseq');

        $nextVal = ((int) $lastSequence) + 1;

        return sprintf('%s-%s-%05d', $prefix, $yymm, $nextVal);
    }

    /**
     * Generate nomor bukti dengan kunci prefix + YYMM sesuai struktur Oracle.
     *
     * Harus dipanggil di dalam DB transaction.
     */
    
    public function generateNextNoBukti(
        string $dInvPayrecpt,
        string $orgId = 'CO',
        string $prefix = 'BB'
    ): string {
        $yymm = date('ym', strtotime($dInvPayrecpt));
        $prefix = strtoupper(trim($prefix));
        $cGenSeq = $prefix . $yymm;

        // Kunci seluruh sequence untuk organisasi ini.
        // Pastikan pemanggilan berada di dalam DB transaction.
        Trpaymentseq::query()
            ->where('c_org_id', $orgId)
            ->orderBy('c_genseq')
            ->lockForUpdate()
            ->get();

        // Ambil sequence untuk prefix dan bulan yang sedang diproses.
        $sequenceRows = Trpaymentseq::query()
            ->where('c_org_id', $orgId)
            ->where('c_genseq', 'like', $prefix . '%')
            ->orderBy('c_genseq')
            ->get();

        $currentMonth = $sequenceRows->firstWhere(
            'c_genseq',
            $cGenSeq
        );
        $nextVal = ($currentMonth ? (int) $currentMonth->i_genseq : 0) + 1;

        if ($currentMonth) {
            Trpaymentseq::query()
                ->where('c_org_id', $orgId)
                ->where('c_genseq', $cGenSeq)
                ->update([
                    'i_genseq' => $nextVal,
                ]);
        } else {
            Trpaymentseq::query()->create([
                'c_org_id' => $orgId,
                'c_genseq' => $cGenSeq,
                'i_genseq' => $nextVal,
            ]);
        }

        return sprintf(
            '%s-%s-%05d',
            $prefix,
            $yymm,
            $nextVal
        );
    }
}
