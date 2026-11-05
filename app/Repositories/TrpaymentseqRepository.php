<?php

namespace App\Repositories;

use App\Models\Trpaymentseq;

class TrpaymentseqRepository
{
    /**
     * Mendapatkan nomor sequence berikutnya untuk preview.
     * Sequence berkelanjutan lintas periode bulanan.
     */
    public function getNextSequence(
        string $dInvPayrecpt,
        string $orgId = 'CO'
    ): string {
        $yymm = date('ym', strtotime($dInvPayrecpt));

        $lastSequence = Trpaymentseq::query()
            ->where('c_org_id', $orgId)
            ->max('i_genseq');

        $nextVal = ((int) $lastSequence) + 1;

        return sprintf('BB-%s-%05d', $yymm, $nextVal);
    }

    /**
     * Generate nomor bukti dengan sequence berkelanjutan
     * lintas periode bulanan.
     *
     * Harus dipanggil di dalam DB transaction.
     */
    public function generateNextNoBukti(
        string $dInvPayrecpt,
        string $orgId = 'CO'
    ): string {
        $yymm = date('ym', strtotime($dInvPayrecpt));
        $cGenSeq = 'BB-' . date('Ym', strtotime($dInvPayrecpt));

        // Lock seluruh sequence organisasi agar proses
        // generate tidak mengambil nomor yang sama.
        $sequenceRows = Trpaymentseq::query()
            ->where('c_org_id', $orgId)
            ->orderBy('c_genseq')
            ->lockForUpdate()
            ->get();

        // Ambil sequence terbesar dari seluruh periode.
        $lastSequence = (int) $sequenceRows->max('i_genseq');
        $nextVal = $lastSequence + 1;

        // Periksa apakah periode bulan ini sudah tersedia.
        $currentMonth = $sequenceRows->firstWhere(
            'c_genseq',
            $cGenSeq
        );

        if ($currentMonth) {
            // Periode sudah ada: update, bukan insert.
            Trpaymentseq::query()
                ->where('c_org_id', $orgId)
                ->where('c_genseq', $cGenSeq)
                ->update([
                    'i_genseq' => $nextVal,
                ]);
        } else {
            // Periode belum ada: buat record baru.
            Trpaymentseq::query()->create([
                'c_org_id' => $orgId,
                'c_genseq' => $cGenSeq,
                'i_genseq' => $nextVal,
            ]);
        }

        return sprintf('BB-%s-%05d', $yymm, $nextVal);
    }
}
