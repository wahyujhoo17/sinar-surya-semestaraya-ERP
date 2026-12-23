<?php

namespace App\Observers;

use App\Models\PembayaranHutang;

/**
 * Menjaga jurnal pembayaran hutang selalu mengikuti datanya.
 *
 * Kegagalan jurnal sengaja diteruskan sebagai exception supaya transaksi
 * database dibatalkan. Dulu kegagalan hanya ditulis ke log, sehingga ada
 * pembayaran yang tersimpan tanpa mengurangi hutang di neraca.
 */
class PembayaranHutangObserver
{
    public function created(PembayaranHutang $pembayaranHutang)
    {
        $this->buatJurnal($pembayaranHutang);
    }

    public function updated(PembayaranHutang $pembayaranHutang)
    {
        // Jurnal dibuat ulang jika nilai, tanggal, atau sumber dananya berubah
        if ($pembayaranHutang->isDirty(['jumlah', 'metode_pembayaran', 'tanggal', 'kas_id', 'rekening_id'])) {
            $pembayaranHutang->deleteJournalEntries();
            $this->buatJurnal($pembayaranHutang);
        }
    }

    public function deleted(PembayaranHutang $pembayaranHutang)
    {
        $pembayaranHutang->deleteJournalEntries();
    }

    private function buatJurnal(PembayaranHutang $pembayaranHutang): void
    {
        if (!$pembayaranHutang->createAutomaticJournal()) {
            throw new \RuntimeException(
                'Jurnal pembayaran tidak bisa dibuat, jadi pembayaran belum disimpan. ' .
                'Pastikan kas atau rekening yang dipilih sudah terhubung ke Akun Akuntansi.'
            );
        }
    }
}
