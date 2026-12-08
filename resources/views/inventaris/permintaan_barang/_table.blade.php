@php
    $pbStatusBadge = [
        'menunggu' => ['Menunggu', 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20'],
        'diproses' => ['Diproses', 'bg-blue-50/80 text-blue-700 ring-blue-600/20 dark:bg-blue-500/10 dark:text-blue-300 dark:ring-blue-500/20'],
        'selesai' => ['Selesai', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20'],
        'dibatalkan' => ['Dibatalkan', 'bg-red-50/80 text-red-700 ring-red-600/20 dark:bg-red-500/10 dark:text-red-300 dark:ring-red-500/20'],
    ];
    $canViewPb = auth()->user()->hasPermission('permintaan_barang.view');
    $canCreatePb = auth()->user()->hasPermission('permintaan_barang.create');
    $canViewSo = auth()->user()->hasPermission('sales_order.view') ||
        auth()->user()->hasRole('admin') ||
        auth()->user()->hasRole('manager_penjualan') ||
        auth()->user()->hasRole('admin_penjualan');
@endphp
<table class="min-w-full text-sm">
    <thead class="bg-gray-50 dark:bg-gray-700/50">
        <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-300">
            <th scope="col" class="px-4 py-3 w-12">No</th>
            <th scope="col" class="px-4 py-3">Nomor</th>
            <th scope="col" class="px-4 py-3">Tanggal</th>
            <th scope="col" class="px-4 py-3">Sales Order</th>
            <th scope="col" class="px-4 py-3">Customer</th>
            <th scope="col" class="px-4 py-3">Gudang</th>
            <th scope="col" class="px-4 py-3">Status</th>
            <th scope="col" class="px-4 py-3 text-right">Aksi</th>
        </tr>
    </thead>
    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
        @forelse($permintaanBarang as $index => $pb)
            @php
                $badge = $pbStatusBadge[$pb->status] ?? [ucfirst((string) $pb->status), $pbStatusBadge['menunggu'][1]];
            @endphp
            <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/40 transition-colors">
                <td class="px-4 py-3 whitespace-nowrap text-gray-400 dark:text-gray-500">
                    {{ $permintaanBarang->firstItem() + $index }}</td>
                <td class="px-4 py-3 whitespace-nowrap font-medium">
                    @if ($canViewPb)
                        <a href="{{ route('inventaris.permintaan-barang.show', $pb->id) }}"
                            class="text-primary-600 hover:text-primary-700 dark:text-primary-400 dark:hover:text-primary-300 hover:underline">
                            {{ $pb->nomor }}
                        </a>
                    @else
                        <span class="text-gray-900 dark:text-white">{{ $pb->nomor }}</span>
                    @endif
                </td>
                <td class="px-4 py-3 whitespace-nowrap text-gray-600 dark:text-gray-300">
                    {{ date('d/m/Y', strtotime($pb->tanggal)) }}</td>
                <td class="px-4 py-3 whitespace-nowrap">
                    @if ($pb->salesOrder)
                        @if ($canViewSo)
                            <a href="{{ route('penjualan.sales-order.show', $pb->sales_order_id) }}"
                                class="text-gray-700 dark:text-gray-200 hover:text-primary-600 dark:hover:text-primary-400 hover:underline">
                                {{ $pb->salesOrder->nomor }}
                            </a>
                        @else
                            <span class="text-gray-700 dark:text-gray-200">{{ $pb->salesOrder->nomor }}</span>
                        @endif
                    @else
                        <span class="text-gray-400 dark:text-gray-500">-</span>
                    @endif
                </td>
                <td class="px-4 py-3 text-gray-700 dark:text-gray-200">
                    @if ($pb->customer)
                        <div class="font-medium">{{ $pb->customer->company ?: $pb->customer->nama }}</div>
                        @if ($pb->customer->company && $pb->customer->nama && $pb->customer->nama !== $pb->customer->company)
                            <div class="text-xs text-gray-500 dark:text-gray-400">{{ $pb->customer->nama }}</div>
                        @endif
                    @else
                        <span class="text-gray-400 dark:text-gray-500">-</span>
                    @endif
                </td>
                <td class="px-4 py-3 whitespace-nowrap text-gray-600 dark:text-gray-300">{{ $pb->gudang->nama ?? '-' }}
                </td>
                <td class="px-4 py-3 whitespace-nowrap">
                    <span
                        class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium ring-1 ring-inset {{ $badge[1] }}">
                        {{ $badge[0] }}
                    </span>
                </td>
                <td class="px-4 py-3 whitespace-nowrap text-right">
                    <div class="flex items-center justify-end gap-1.5">
                        @if ($canViewPb)
                            <a href="{{ route('inventaris.permintaan-barang.show', $pb->id) }}"
                                class="inline-flex items-center justify-center h-8 w-8 rounded-lg text-gray-500 hover:text-primary-600 hover:bg-primary-50 dark:text-gray-400 dark:hover:text-primary-400 dark:hover:bg-primary-500/10 transition-colors"
                                title="Lihat Detail">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                            </a>
                        @endif
                        @if ($pb->status == 'diproses' && $canCreatePb)
                            <a href="{{ route('inventaris.permintaan-barang.create-do', $pb->id) }}"
                                class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-lg border border-emerald-200 dark:border-emerald-500/30 text-xs font-medium text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-500/10 transition-colors"
                                title="Buat Delivery Order">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1" />
                                </svg>
                                Buat DO
                            </a>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8" class="px-4 py-12 text-center">
                    <p class="text-sm font-medium text-gray-700 dark:text-gray-200">Tidak ada permintaan barang</p>
                    <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                        @if (request()->hasAny(['search', 'status', 'sales_order_id', 'gudang_id', 'tanggal_awal', 'tanggal_akhir']))
                            Coba ubah atau reset filter.
                        @else
                            Buat permintaan barang dari Sales Order melalui tombol "Otomatis dari Sales Order".
                        @endif
                    </p>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>
