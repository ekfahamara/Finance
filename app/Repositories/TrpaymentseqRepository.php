<?php

namespace App\Repositories;

use App\Models\Trpaymentseq;

class TrpaymentseqRepository
{
    /**
     * Mendapatkan nomor sequence berikutnya untuk preview.
     * Sequence berkelanjutan lintas periode bulanan.
     * Sequence dipisahkan berdasarkan prefix TR dan BB.
     */
    public function getNextSequence(
        string $dInvPayrecpt,
        string $orgId = 'CO',
        string $prefix = 'BB'
    ): string {
        $yymm = date('ym', strtotime($dInvPayrecpt));

        $lastSequence = Trpaymentseq::query()
            ->where('c_org_id', $orgId)
            ->where('c_genseq', 'like', $prefix . '-%')
            ->max('i_genseq');

        $nextVal = ((int) $lastSequence) + 1;

        return sprintf('%s-%s-%05d', $prefix, $yymm, $nextVal);
    }

    /**
     * Generate nomor bukti dengan sequence berkelanjutan
     * lintas periode bulanan.
     *
     * Harus dipanggil di dalam DB transaction.
     */
    
    public function generateNextNoBukti(
        string $dInvPayrecpt,
        string $orgId = 'CO',
        string $prefix = 'BB'
    ): string {
        $yymm = date('ym', strtotime($dInvPayrecpt));

        $cGenSeq = $prefix . '-' . date(
            'Ym',
            strtotime($dInvPayrecpt)
        );

        // Kunci seluruh sequence untuk organisasi ini.
        // Pastikan pemanggilan berada di dalam DB transaction.
        Trpaymentseq::query()
            ->where('c_org_id', $orgId)
            ->orderBy('c_genseq')
            ->lockForUpdate()
            ->get();

        // Ambil sequence berdasarkan prefix.
        $sequenceRows = Trpaymentseq::query()
            ->where('c_org_id', $orgId)
            ->where('c_genseq', 'like', $prefix . '-%')
            ->orderBy('c_genseq')
            ->get();

        // Sequence berlanjut lintas bulan.
        $lastSequence = (int) $sequenceRows->max('i_genseq');
        $nextVal = $lastSequence + 1;

        $currentMonth = $sequenceRows->firstWhere(
            'c_genseq',
            $cGenSeq
        );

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
