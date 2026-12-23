{{-- Rincian akibat pembatalan PO. Butuh: $purchaseOrder, $penerimaanAktif, $nilaiPenerimaan, $pembayaranPo --}}
@php
    $rupiah = fn($nilai) => 'Rp ' . number_format($nilai, 0, ',', '.');
    $pembayaran = $pembayaranPo;
    $sisaHutang = $purchaseOrder->total - $pembayaran->sum('jumlah');
    $penerimaanBatal = $purchaseOrder->penerimaan->where('status', 'batal');
@endphp

@if ($penerimaanAktif->isNotEmpty())
    <div
        class="p-3 bg-red-50/80 dark:bg-red-900/20 border border-red-200 dark:border-red-700/50 rounded-lg text-left text-sm text-red-700 dark:text-red-300">
        <p class="font-medium">PO ini belum bisa dibatalkan karena barangnya sudah diterima.</p>
        <p class="mt-1">Stok dan hutang dari penerimaan berikut harus dibersihkan dulu. Buka penerimaannya untuk melihat
            rincian, lalu pilih Batalkan Penerimaan:</p>
        <ul class="mt-2 space-y-1">
            @foreach ($penerimaanAktif as $penerimaan)
                <li class="flex justify-between gap-4">
                    <span>
                        <a href="{{ route('pembelian.penerimaan-barang.show', $penerimaan->id) }}"
                            class="font-medium underline">{{ $penerimaan->nomor }}</a>
                        ({{ \Carbon\Carbon::parse($penerimaan->tanggal)->format('d M Y') }})
                    </span>
                    <span class="whitespace-nowrap">{{ $rupiah($nilaiPenerimaan[$penerimaan->id] ?? 0) }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@else
    <div
        class="p-3 border border-gray-200 dark:border-gray-700 rounded-lg text-left text-sm text-gray-600 dark:text-gray-300">
        <p class="font-medium text-gray-900 dark:text-white">Yang akan berubah</p>
        <ul class="mt-1 list-disc pl-5 space-y-1">
            <li>{{ $purchaseOrder->nomor }} berstatus Dibatalkan dan barangnya tidak bisa diterima lagi.</li>
            @if ($purchaseOrder->status !== 'draft' && $sisaHutang > 0)
                <li>Sisa hutang {{ $rupiah($sisaHutang) }} tidak lagi dihitung, dan PO ini keluar dari laporan pembelian.
                </li>
            @endif
            @if ($purchaseOrder->purchaseRequest && $purchaseOrder->purchaseRequest->status === 'selesai')
                <li>Permintaan {{ $purchaseOrder->purchaseRequest->nomor }} dibuka lagi jika itemnya jadi belum terpenuhi.
                </li>
            @endif
        </ul>

        <p class="mt-3 font-medium text-gray-900 dark:text-white">Yang tidak berubah</p>
        <ul class="mt-1 list-disc pl-5 space-y-1">
            @if ($penerimaanBatal->isNotEmpty())
                <li>Stok dan neraca, karena sudah disesuaikan saat {{ $penerimaanBatal->pluck('nomor')->implode(', ') }}
                    dibatalkan.</li>
            @else
                <li>Stok dan neraca, karena belum ada barang yang diterima.</li>
            @endif
            <li>Data PO dan itemnya tetap tersimpan sebagai riwayat.</li>
        </ul>
    </div>

    @if ($pembayaran->isNotEmpty())
        <div
            class="mt-2 p-3 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/30 rounded-lg text-left text-sm text-amber-800 dark:text-amber-300">
            <p class="font-medium">Pembayaran tidak ikut dibatalkan</p>
            <p class="mt-1">Uang yang sudah keluar tetap tercatat di kas/bank dan perlu diurus terpisah:</p>
            <ul class="mt-1 space-y-1">
                @foreach ($pembayaran as $bayar)
                    <li class="flex justify-between gap-4">
                        <span>{{ $bayar->nomor }}</span>
                        <span class="whitespace-nowrap">{{ $rupiah($bayar->jumlah) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endif
