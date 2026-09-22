<?php

namespace App\Repositories;

use App\Models\Trpaymentseq;

class TrpaymentseqRepository
{
    /**
     * Mendapatkan nomor sequence berikutnya dari TRPAYMENTSEQ untuk preview.
     * Sesuai Query FD No. 33 (1).
     */
    public function getNextSequence(string $dInvPayrecpt, string $orgId = 'CO'): string
    {
        $yymm = date('ym', strtotime($dInvPayrecpt));
        $cGenSeq = 'BB-'.date('Ym', strtotime($dInvPayrecpt));

        $seq = Trpaymentseq::query()
            ->where('c_org_id', $orgId)
            ->where('c_genseq', $cGenSeq)
            ->first();

        $nextVal = $seq ? ($seq->i_genseq + 1) : 1;

        return sprintf('BB-%s-%05d', $yymm, $nextVal);
    }

    /**
     * Mengunci row sequence, melakukan increment (atau insert jika belum ada),
     * dan mengembalikan nomor bukti kas keluar yang dihasilkan.
     */
    public function generateNextNoBukti(string $dInvPayrecpt, string $orgId = 'CO'): string
    {
        $yymm = date('ym', strtotime($dInvPayrecpt));
        $cGenSeq = 'BB-'.date('Ym', strtotime($dInvPayrecpt));

        $seq = Trpaymentseq::query()
            ->where('c_org_id', $orgId)
            ->where('c_genseq', $cGenSeq)
            ->lockForUpdate()
            ->first();

        if (! $seq) {
            $seq = Trpaymentseq::query()->create([
                'c_org_id' => $orgId,
                'c_genseq' => $cGenSeq,
                'i_genseq' => 1,
            ]);
            $nextVal = 1;
        } else {
            $seq->increment('i_genseq');
            $nextVal = $seq->i_genseq;
        }

        return sprintf('BB-%s-%05d', $yymm, $nextVal);
    }
}
