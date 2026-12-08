<x-app-layout :breadcrumbs="[
    ['label' => 'Inventaris'],
    ['label' => 'Permintaan Barang', 'url' => route('inventaris.permintaan-barang.index')],
    ['label' => 'Detail'],
]" :currentPage="'Detail Permintaan Barang'">
    @php
        $pb = $permintaanBarang;
        $pbStatusMap = [
            'menunggu' => ['Menunggu', 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20'],
            'diproses' => ['Diproses', 'bg-blue-50/80 text-blue-700 ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-500/20'],
            'selesai' => ['Selesai', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20'],
            'dibatalkan' => ['Dibatalkan', 'bg-red-50/80 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-500/20'],
        ];
        $pbStatus = $pbStatusMap[$pb->status] ?? [ucfirst((string) $pb->status), $pbStatusMap['menunggu'][1]];
        $pbAktif = !in_array($pb->status, ['selesai', 'dibatalkan']);
        $itemKurang = $pb->details->filter(fn($d) => $d->jumlah_tersedia < $d->jumlah);
        $totalJumlah = $pb->details->sum('jumlah');
        $pbCustomer = $pb->customer;
    @endphp

    <div class="max-w-full mx-auto py-8 sm:px-6 lg:px-8">
        {{-- Header --}}
        <div class="mb-6 flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
            <div class="min-w-0">
                <a href="{{ route('inventaris.permintaan-barang.index') }}"
                    class="inline-flex items-center gap-1 text-xs font-medium text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    Permintaan Barang
                </a>
                <div class="mt-1 flex flex-wrap items-center gap-3">
                    <h1 class="text-xl md:text-2xl font-semibold text-gray-900 dark:text-white">{{ $pb->nomor }}</h1>
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $pbStatus[1] }}">
                        {{ $pbStatus[0] }}
                    </span>
                </div>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    {{ \Carbon\Carbon::parse($pb->tanggal)->translatedFormat('d F Y') }}
                    @if ($pb->salesOrder)
                        · untuk Sales Order {{ $pb->salesOrder->nomor }}
                    @endif
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($pbAktif)
                    <button type="button" id="openStatusUpdateBtn" data-modal-target="updateStatusModal"
                        data-modal-toggle="updateStatusModal"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                        Update Status
                    </button>
                    <form action="{{ route('inventaris.permintaan-barang.update-stok', $pb->id) }}" method="POST">
                        @csrf
                        <button type="submit" title="Perbarui kolom stok tersedia dari stok gudang saat ini"
                            class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            Update Stok
                        </button>
                    </form>
                @endif
                <a href="{{ route('inventaris.permintaan-barang.pdf', $pb->id) }}"
                    class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-700 text-sm font-medium text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    PDF
                </a>
                @if ($pb->status == 'diproses')
                    <a href="{{ route('inventaris.permintaan-barang.create-do', $pb->id) }}"
                        class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-sm font-medium text-white shadow-sm transition-colors">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1M5 17a2 2 0 104 0m-4 0a2 2 0 114 0m6 0a2 2 0 104 0m-4 0a2 2 0 114 0" />
                        </svg>
                        Buat Delivery Order
                    </a>
                @endif
            </div>
        </div>

        {{-- Kartu informasi --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            {{-- Permintaan --}}
            <div class="rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Permintaan</p>
                <dl class="mt-3 space-y-2.5 text-[13px]">
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">Gudang</dt>
                        <dd class="font-medium text-gray-900 dark:text-white text-right">{{ $pb->gudang->nama ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">Dibuat oleh</dt>
                        <dd class="font-medium text-gray-900 dark:text-white text-right">{{ $pb->user->name ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">Dibuat</dt>
                        <dd class="text-gray-900 dark:text-white text-right">{{ $pb->created_at->format('d/m/Y H:i') }}</dd>
                    </div>
                    <div class="flex justify-between gap-3">
                        <dt class="text-gray-500 dark:text-gray-400">Diperbarui</dt>
                        <dd class="text-gray-900 dark:text-white text-right">{{ $pb->updated_at->format('d/m/Y H:i') }}</dd>
                    </div>
                </dl>
                <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Catatan</p>
                    <p class="mt-1 text-[13px] text-gray-700 dark:text-gray-300 whitespace-pre-line">{{ $pb->catatan ?: '-' }}</p>
                </div>
            </div>

            {{-- Sales Order & Customer --}}
            <div class="rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Sales Order &
                    Customer</p>
                <div class="mt-3">
                    @if ($pb->salesOrder)
                        <a href="{{ route('penjualan.sales-order.show', $pb->sales_order_id) }}"
                            class="text-sm font-semibold text-primary-600 hover:text-primary-700 dark:text-primary-400 hover:underline">
                            {{ $pb->salesOrder->nomor }}
                        </a>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            {{ \Carbon\Carbon::parse($pb->salesOrder->tanggal)->format('d/m/Y') }}
                            @if ($pb->salesOrder->nomor_po)
                                · PO {{ $pb->salesOrder->nomor_po }}
                            @endif
                        </p>
                    @else
                        <p class="text-sm text-gray-400">Tanpa Sales Order</p>
                    @endif
                </div>
                <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                    @if ($pbCustomer)
                        <p class="text-sm font-semibold text-gray-900 dark:text-white">
                            {{ $pbCustomer->company ?: $pbCustomer->nama }}</p>
                        @if ($pbCustomer->company && $pbCustomer->nama && $pbCustomer->nama !== $pbCustomer->company)
                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $pbCustomer->nama }}</p>
                        @endif
                        @php
                            $alamatKirim = optional($pb->salesOrder)->alamat_pengiriman ?: ($pbCustomer->alamat_pengiriman ?: $pbCustomer->alamat);
                        @endphp
                        @if ($alamatKirim)
                            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Alamat pengiriman</p>
                            <p class="text-[13px] text-gray-700 dark:text-gray-300 leading-relaxed">{{ $alamatKirim }}</p>
                        @endif
                    @else
                        <p class="text-sm text-gray-400">-</p>
                    @endif
                </div>
            </div>

            {{-- Ketersediaan stok --}}
            <div class="rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm p-5">
                <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Ketersediaan Stok
                </p>
                <div class="mt-3 grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-gray-50 dark:bg-gray-700/40 p-3">
                        <p class="text-xs text-gray-500 dark:text-gray-400">Produk diminta</p>
                        <p class="mt-1 text-lg font-semibold text-gray-900 dark:text-white">{{ $pb->details->count() }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">total {{ number_format($totalJumlah, 0, ',', '.') }} unit</p>
                    </div>
                    <div class="rounded-xl p-3 {{ $itemKurang->isEmpty() ? 'bg-emerald-50 dark:bg-emerald-500/10' : 'bg-red-50/80 dark:bg-red-500/10' }}">
                        <p class="text-xs {{ $itemKurang->isEmpty() ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-700 dark:text-red-300' }}">
                            Stok kurang</p>
                        <p class="mt-1 text-lg font-semibold {{ $itemKurang->isEmpty() ? 'text-emerald-700 dark:text-emerald-300' : 'text-red-700 dark:text-red-300' }}">
                            {{ $itemKurang->count() }}</p>
                        <p class="text-xs {{ $itemKurang->isEmpty() ? 'text-emerald-700/80 dark:text-emerald-300/80' : 'text-red-700/80 dark:text-red-300/80' }}">
                            {{ $itemKurang->isEmpty() ? 'semua stok mencukupi' : 'produk perlu diadakan' }}</p>
                    </div>
                </div>
                <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
                    Stok tersedia diambil dari {{ $pb->gudang->nama ?? 'gudang' }} saat permintaan dibuat atau terakhir
                    di-update.
                </p>
            </div>
        </div>

        {{-- Rincian produk --}}
        <div class="rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm">
            <div class="flex items-center justify-between px-4 py-3 border-b border-gray-100 dark:border-gray-700">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">Rincian Produk</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">{{ $pb->details->count() }} produk diminta</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/50">
                        <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
                            <th scope="col" class="px-4 py-3 w-12">No</th>
                            <th scope="col" class="px-4 py-3">Produk</th>
                            <th scope="col" class="px-4 py-3">Satuan</th>
                            <th scope="col" class="px-4 py-3 text-right">Diminta</th>
                            <th scope="col" class="px-4 py-3 text-right">Stok Tersedia</th>
                            <th scope="col" class="px-4 py-3">Status Stok</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse ($pb->details as $index => $detail)
                            @php $kurang = $detail->jumlah_tersedia < $detail->jumlah; @endphp
                            <tr class="{{ $kurang ? 'bg-red-50/40 dark:bg-red-500/5' : 'hover:bg-gray-50 dark:hover:bg-gray-700/40' }}">
                                <td class="px-4 py-3 text-gray-400 dark:text-gray-500">{{ $index + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-900 dark:text-white">{{ $detail->produk->nama ?? '-' }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $detail->produk->kode ?? '-' }}</div>
                                </td>
                                <td class="px-4 py-3 whitespace-nowrap text-gray-600 dark:text-gray-300">
                                    {{ $detail->satuan->nama ?? '-' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-right font-medium text-gray-900 dark:text-white">
                                    {{ number_format($detail->jumlah, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-right text-gray-700 dark:text-gray-200">
                                    {{ number_format($detail->jumlah_tersedia, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">
                                    @if ($kurang)
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-red-50/80 text-red-700 ring-1 ring-inset ring-red-600/20 dark:bg-red-500/10 dark:text-red-300">
                                            Kurang {{ number_format($detail->jumlah - $detail->jumlah_tersedia, 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span
                                            class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300">
                                            Cukup
                                        </span>
                                    @endif
                                    @if ($detail->keterangan && $detail->keterangan !== 'Stok kurang')
                                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $detail->keterangan }}</p>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-sm text-gray-500 dark:text-gray-400">
                                    Tidak ada produk yang diminta</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Delivery Orders Section --}}
        <div class="mt-6">
            <div
                class="bg-white dark:bg-gray-800 shadow-sm rounded-xl overflow-hidden border border-gray-200/80 dark:border-gray-700">
                <div class="px-4 py-5 sm:px-6 flex justify-between items-center">
                    <div>
                        <h3
                            class="text-base font-semibold text-gray-900 dark:text-white flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-primary-500" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                            </svg>
                            Delivery Orders
                        </h3>
                        <p class="mt-1 max-w-2xl text-sm text-gray-500 dark:text-gray-400">
                            Daftar delivery order yang terkait dengan permintaan barang ini
                        </p>
                    </div>
                    @if ($permintaanBarang->deliveryOrders->count() > 0)
                        <span
                            class="bg-primary-100 dark:bg-primary-900/30 text-primary-800 dark:text-primary-400 text-xs font-medium py-1 px-2 rounded">
                            {{ $permintaanBarang->deliveryOrders->count() }} DO terkait
                        </span>
                    @endif
                </div>
                <div class="overflow-x-auto">
                    @if ($permintaanBarang->deliveryOrders->count() > 0)
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700/50">
                                <tr>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        No</th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Nomor DO</th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Tanggal</th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Status</th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        User</th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($permintaanBarang->deliveryOrders as $index => $do)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30">
                                        <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                            {{ $index + 1 }}</td>
                                        <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-white">
                                            <a href="{{ route('penjualan.delivery-order.show', $do->id) }}"
                                                class="text-primary-600 hover:text-primary-800 dark:text-primary-400 dark:hover:text-primary-300">
                                                {{ $do->nomor }}
                                            </a>
                                        </td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                            {{ \Carbon\Carbon::parse($do->tanggal)->format('d F Y') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if ($do->status == 'draft')
                                                <span
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-400">Draft</span>
                                            @elseif($do->status == 'dikirim')
                                                <span
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">Dikirim</span>
                                            @elseif($do->status == 'diterima')
                                                <span
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">Diterima</span>
                                            @elseif($do->status == 'dibatalkan')
                                                <span
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400">Dibatalkan</span>
                                            @endif
                                        </td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                            {{ $do->user->name ?? '-' }}
                                        </td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                            <a href="{{ route('penjualan.delivery-order.show', $do->id) }}"
                                                class="text-primary-600 hover:text-primary-800 dark:text-primary-400 dark:hover:text-primary-300">Lihat</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <div class="text-center py-8">
                            <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4" />
                            </svg>
                            <h3 class="mt-2 text-sm font-medium text-gray-900 dark:text-white">Belum ada Delivery Order
                            </h3>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Delivery order akan muncul di sini
                                setelah dibuat dari permintaan barang ini.</p>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Unlinked Delivery Orders Section --}}
        @if (isset($unlinkedDeliveryOrders) && $unlinkedDeliveryOrders->count() > 0)
            <div class="mt-6">
                <div
                    class="bg-amber-50/60 dark:bg-amber-900/10 shadow-sm rounded-xl overflow-hidden border border-amber-200 dark:border-amber-800">
                    <div class="px-4 py-5 sm:px-6 flex justify-between items-center">
                        <div>
                            <h3
                                class="text-base font-semibold text-yellow-800 dark:text-yellow-200 flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-yellow-600"
                                    fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.732 16.5c-.77.833.192 2.5 1.732 2.5z" />
                                </svg>
                                Delivery Orders Belum Terkait
                            </h3>
                            <p class="mt-1 max-w-2xl text-sm text-yellow-700 dark:text-yellow-300">
                                Ada {{ $unlinkedDeliveryOrders->count() }} delivery order untuk sales order ini yang
                                belum terkait dengan permintaan barang manapun.
                            </p>
                        </div>
                        <form action="{{ route('inventaris.permintaan-barang.link-do', $permintaanBarang->id) }}"
                            method="POST" id="linkDoForm">
                            @csrf
                            <button type="submit"
                                class="inline-flex items-center px-4 py-2 border border-transparent rounded-md shadow-sm text-sm font-medium text-white bg-yellow-600 hover:bg-yellow-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-yellow-500">
                                <svg xmlns="http://www.w3.org/2000/svg" class="-ml-1 mr-2 h-5 w-5" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1" />
                                </svg>
                                Hubungkan DO
                            </button>
                        </form>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-yellow-200 dark:divide-yellow-800">
                            <thead class="bg-yellow-100 dark:bg-yellow-900/20">
                                <tr>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-yellow-800 dark:text-yellow-200 uppercase tracking-wider">
                                        <input type="checkbox" id="selectAllUnlinked"
                                            class="rounded border-yellow-300 text-yellow-600 focus:ring-yellow-500">
                                    </th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-yellow-800 dark:text-yellow-200 uppercase tracking-wider">
                                        No</th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-yellow-800 dark:text-yellow-200 uppercase tracking-wider">
                                        Nomor DO</th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-yellow-800 dark:text-yellow-200 uppercase tracking-wider">
                                        Tanggal</th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-yellow-800 dark:text-yellow-200 uppercase tracking-wider">
                                        Status</th>
                                    <th scope="col"
                                        class="px-6 py-3 text-left text-xs font-medium text-yellow-800 dark:text-yellow-200 uppercase tracking-wider">
                                        User</th>
                                </tr>
                            </thead>
                            <tbody
                                class="bg-yellow-50 dark:bg-yellow-900/5 divide-y divide-yellow-200 dark:divide-yellow-800">
                                @foreach ($unlinkedDeliveryOrders as $index => $do)
                                    <tr class="hover:bg-yellow-100 dark:hover:bg-yellow-900/10">
                                        <td class="px-6 py-4">
                                            <input type="checkbox" name="delivery_order_ids[]"
                                                value="{{ $do->id }}"
                                                class="unlinked-checkbox rounded border-yellow-300 text-yellow-600 focus:ring-yellow-500">
                                        </td>
                                        <td class="px-6 py-4 text-sm font-medium text-yellow-900 dark:text-yellow-100">
                                            {{ $index + 1 }}</td>
                                        <td class="px-6 py-4 text-sm font-medium text-yellow-900 dark:text-yellow-100">
                                            <a href="{{ route('penjualan.delivery-order.show', $do->id) }}"
                                                class="text-yellow-700 hover:text-yellow-900 dark:text-yellow-300 dark:hover:text-yellow-100">
                                                {{ $do->nomor }}
                                            </a>
                                        </td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-sm text-yellow-700 dark:text-yellow-300">
                                            {{ \Carbon\Carbon::parse($do->tanggal)->format('d F Y') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap">
                                            @if ($do->status == 'draft')
                                                <span
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-400">Draft</span>
                                            @elseif($do->status == 'dikirim')
                                                <span
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400">Dikirim</span>
                                            @elseif($do->status == 'diterima')
                                                <span
                                                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400">Diterima</span>
                                            @endif
                                        </td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-sm text-yellow-700 dark:text-yellow-300">
                                            {{ $do->user->name ?? '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

    </div>

    <!-- Modal Update Status -->
    <div id="updateStatusModal" tabindex="-1" aria-hidden="true"
        class="hidden overflow-y-auto overflow-x-hidden fixed top-0 right-0 left-0 z-50 items-center justify-center w-full md:inset-0 h-screen max-h-full bg-gray-900 bg-opacity-50">
        <div class="relative p-4 w-full max-w-md max-h-full">
            <div class="relative bg-white rounded-lg shadow dark:bg-gray-700">
                <div class="flex items-center justify-between p-4 md:p-5 border-b rounded-t dark:border-gray-600">
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">
                        Update Status Permintaan Barang
                    </h3>
                    <button type="button"
                        class="text-gray-400 bg-transparent hover:bg-gray-200 hover:text-gray-900 rounded-lg text-sm w-8 h-8 ms-auto inline-flex justify-center items-center dark:hover:bg-gray-600 dark:hover:text-white"
                        data-modal-hide="updateStatusModal">
                        <svg class="w-3 h-3" aria-hidden="true" xmlns="http://www.w3.org/2000/svg" fill="none"
                            viewBox="0 0 14 14">
                            <path stroke="currentColor" stroke-linecap="round" stroke-linejoin="round"
                                stroke-width="2" d="m1 1 6 6m0 0 6 6M7 7l6-6M7 7l-6 6" />
                        </svg>
                        <span class="sr-only">Close modal</span>
                    </button>
                </div>
                <form action="{{ route('inventaris.permintaan-barang.update-status', $permintaanBarang->id) }}"
                    method="POST">
                    @csrf
                    @method('PUT')
                    <div class="p-4 md:p-5">
                        <div class="mb-4">
                            <label for="status"
                                class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Status <span
                                    class="text-red-500">*</span></label>
                            <select id="status" name="status" required
                                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-primary-500 focus:border-primary-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-primary-500 dark:focus:border-primary-500">
                                <option value="menunggu"
                                    {{ $permintaanBarang->status == 'menunggu' ? 'selected' : '' }}>Menunggu</option>
                                <option value="diproses"
                                    {{ $permintaanBarang->status == 'diproses' ? 'selected' : '' }}>Diproses</option>
                                <option value="selesai"
                                    {{ $permintaanBarang->status == 'selesai' ? 'selected' : '' }}>Selesai</option>
                                <option value="dibatalkan"
                                    {{ $permintaanBarang->status == 'dibatalkan' ? 'selected' : '' }}>Dibatalkan
                                </option>
                            </select>
                        </div>
                        <div class="mb-4">
                            <label for="catatan"
                                class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">Catatan</label>
                            <textarea id="catatan" name="catatan" rows="3"
                                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-primary-500 focus:border-primary-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-primary-500 dark:focus:border-primary-500">{{ $permintaanBarang->catatan }}</textarea>
                        </div>
                        <div class="flex justify-end space-x-3">
                            <button type="button"
                                class="text-gray-500 bg-white hover:bg-gray-100 focus:ring-4 focus:outline-none focus:ring-primary-300 rounded-lg border border-gray-200 text-sm font-medium px-5 py-2.5 hover:text-gray-900 focus:z-10 dark:bg-gray-700 dark:text-gray-300 dark:border-gray-500 dark:hover:text-white dark:hover:bg-gray-600 dark:focus:ring-gray-600 transition-all duration-300"
                                data-modal-hide="updateStatusModal">
                                Batal
                            </button>
                            <button type="submit" id="submitStatusBtn"
                                class="text-white bg-gradient-to-r from-primary-500 to-primary-600 hover:from-primary-600 hover:to-primary-700 focus:ring-4 focus:outline-none focus:ring-primary-300 font-medium rounded-lg text-sm px-5 py-2.5 text-center dark:bg-primary-600 dark:hover:bg-primary-700 dark:focus:ring-primary-800 transition-all duration-300 transform hover:scale-105">
                                Update Status
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>

<script>
    // Handle select all checkbox for unlinked delivery orders
    document.getElementById('selectAllUnlinked')?.addEventListener('change', function() {
        const checkboxes = document.querySelectorAll('.unlinked-checkbox');
        checkboxes.forEach(checkbox => {
            checkbox.checked = this.checked;
        });
    });

    // Handle form submission for linking delivery orders
    document.getElementById('linkDoForm')?.addEventListener('submit', function(e) {
        const checkedBoxes = document.querySelectorAll('.unlinked-checkbox:checked');
        if (checkedBoxes.length === 0) {
            e.preventDefault();
            alert('Pilih minimal satu delivery order untuk dihubungkan.');
            return false;
        }

        if (!confirm(
                'Apakah Anda yakin ingin menghubungkan delivery order yang dipilih ke permintaan barang ini?'
                )) {
            e.preventDefault();
            return false;
        }
    });
</script>

<style>
    /* Animation for modal */
    @keyframes fadeIn {
        from {
            opacity: 0;
        }

        to {
            opacity: 1;
        }
    }

    @keyframes slideIn {
        from {
            transform: translateY(-20px);
            opacity: 0;
        }

        to {
            transform: translateY(0);
            opacity: 1;
        }
    }

    #updateStatusModal.flex {
        animation: fadeIn 0.3s ease forwards;
    }

    #updateStatusModal.flex>div {
        animation: slideIn 0.3s ease forwards;
    }
</style>

<script>
    // Make sure modal toggle functionality works properly
    document.addEventListener('DOMContentLoaded', function() {
        // Add event listener specifically to our update status button
        const updateStatusBtn = document.getElementById('openStatusUpdateBtn');
        const updateModal = document.getElementById('updateStatusModal');

        if (updateStatusBtn && updateModal) {
            updateStatusBtn.addEventListener('click', function() {
                updateModal.classList.remove('hidden');
                updateModal.classList.add('flex');
            });
        }

        // Handle all close buttons
        const closeButtons = document.querySelectorAll('[data-modal-hide]');

        closeButtons.forEach(button => {
            button.addEventListener('click', function() {
                const modalId = this.getAttribute('data-modal-hide');
                const modal = document.getElementById(modalId);

                if (modal) {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                }
            });
        });

        // Handle background click to close modal
        updateModal?.addEventListener('click', function(e) {
            if (e.target === this) {
                this.classList.add('hidden');
                this.classList.remove('flex');
            }
        });

        // Handle submit with confirmation
        const submitStatusBtn = document.getElementById('submitStatusBtn');
        if (submitStatusBtn) {
            submitStatusBtn.addEventListener('click', function(e) {
                e.preventDefault();

                const statusSelect = document.getElementById('status');
                const newStatus = statusSelect.options[statusSelect.selectedIndex].text;

                // Show detailed confirmation dialog
                let confirmMessage =
                    `Apakah Anda yakin ingin mengubah status permintaan barang menjadi "${newStatus}"?`;

                // Add additional context based on status
                if (newStatus === 'Selesai') {
                    confirmMessage +=
                        "\n\nPerubahan status menjadi 'Selesai' menandakan bahwa permintaan barang telah selesai diproses.";
                } else if (newStatus === 'Dibatalkan') {
                    confirmMessage +=
                        "\n\nPerubahan status menjadi 'Dibatalkan' akan membatalkan permintaan barang ini.";
                }

                // If confirmed, submit the form
                if (confirm(confirmMessage)) {
                    this.closest('form').submit();
                }
            });
        }
    });
</script>
