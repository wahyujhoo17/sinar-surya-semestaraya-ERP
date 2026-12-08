<x-app-layout>
    @php
        // Helper function to get status color
        function invoiceStatusColor($status)
        {
            switch ($status) {
                case 'belum_bayar':
                    return 'red';
                case 'sebagian':
                    return 'amber';
                case 'lunas':
                    return 'emerald';
                default:
                    return 'gray';
            }
        }

        // Get the badge color for the current status
        $statusBgColor =
            'bg-' .
            invoiceStatusColor($invoice->status) .
            '-100 dark:bg-' .
            invoiceStatusColor($invoice->status) .
            '-900/30';
        $statusTextColor =
            'text-' .
            invoiceStatusColor($invoice->status) .
            '-800 dark:text-' .
            invoiceStatusColor($invoice->status) .
            '-300';
    @endphp

    @push('styles')
        <style>
            .card {
                transition: all 0.2s ease;
                box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
            }

            .card:hover {
                box-shadow: 0 4px 6px rgba(0, 0, 0, 0.12);
            }

            .table-wrapper {
                border-radius: 0.5rem;
                overflow: hidden;
            }
        </style>
    @endpush

    <div class="max-w-full mx-auto py-6 px-4 sm:px-6 lg:px-8">
        <!-- Breadcrumb Navigation -->
        <div class="mb-6">
            <nav class="flex" aria-label="Breadcrumb">
                <ol class="inline-flex items-center space-x-1 md:space-x-3 text-sm">
                    <li class="inline-flex items-center">
                        <a href="{{ route('dashboard') }}"
                            class="inline-flex items-center text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-white">
                            <svg class="w-4 h-4 mr-2" fill="currentColor" viewBox="0 0 20 20">
                                <path
                                    d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z">
                                </path>
                            </svg>
                            Dashboard
                        </a>
                    </li>
                    <li>
                        <div class="flex items-center">
                            <svg class="w-6 h-6 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <a href="{{ route('penjualan.invoice.index') }}"
                                class="ml-1 text-gray-500 hover:text-gray-700 md:ml-2 dark:text-gray-400 dark:hover:text-white">
                                Invoice
                            </a>
                        </div>
                    </li>
                    <li aria-current="page">
                        <div class="flex items-center">
                            <svg class="w-6 h-6 text-gray-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span
                                class="ml-1 font-medium text-gray-500 md:ml-2 dark:text-gray-400">{{ $invoice->nomor }}</span>
                        </div>
                    </li>
                </ol>
            </nav>
        </div>

        <!-- Header with Status and Action Buttons -->
        <div class="md:flex md:items-center md:justify-between border-b border-gray-200 dark:border-gray-700 pb-5 mb-6">
            <div>
                <div class="flex items-center gap-3 mb-2">
                    <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">
                        Invoice #{{ $invoice->nomor }}
                    </h1>
                    <div class="flex items-center px-3 py-1 rounded-full {{ $statusBgColor }} {{ $statusTextColor }}">
                        <span
                            class="flex w-2 h-2 mr-1.5 rounded-full bg-{{ invoiceStatusColor($invoice->status) }}-500"></span>
                        <span class="text-sm font-medium">
                            @if ($invoice->status === 'belum_bayar')
                                Belum Bayar
                            @elseif($invoice->status === 'sebagian')
                                Bayar Sebagian
                            @elseif($invoice->status === 'lunas')
                                Lunas
                            @else
                                {{ ucfirst($invoice->status) }}
                            @endif
                        </span>
                    </div>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Dibuat oleh {{ $invoice->user->name }} pada
                    {{ \Carbon\Carbon::parse($invoice->created_at)->format('d M Y, H:i') }}
                </p>
            </div>

            <!-- Action Buttons - Grid Layout 3 Columns -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 mt-4 md:mt-0">
                {{-- <a href="{{ route('penjualan.invoice.print', $invoice->id) }}" target="_blank"
                    class="inline-flex items-center px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-sm font-medium">
                    <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak
                </a> --}}

                <!-- Row 1, Col 1 -->
                <button type="button" onclick="openPrintModal()"
                    class="inline-flex items-center justify-center px-4 py-2 bg-purple-600 hover:bg-purple-700 text-white rounded-lg text-sm font-medium">
                    <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak Template
                </button>

                <!-- Row 1, Col 2 -->
                <button type="button" onclick="openPrintModalNonPpn()"
                    class="inline-flex items-center justify-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg text-sm font-medium">
                    <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                    </svg>
                    Cetak Non PPN
                </button>

                <!-- Row 1, Col 3 - Multi-Template PDF Export Dropdown -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" type="button"
                        class="w-full inline-flex items-center justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg text-sm font-medium">
                        <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                        Export PDF
                        <svg class="ml-1 h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div x-show="open" @click.outside="open = false"
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute right-0 z-50 mt-1 w-56 bg-white dark:bg-gray-800 rounded-md shadow-lg border border-gray-200 dark:border-gray-700">
                        <div class="py-1">
                            <button type="button" onclick="openExportPdfModal('sinar-surya')"
                                class="w-full flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-blue-50 dark:hover:bg-blue-900/20">
                                <div class="w-3 h-3 bg-blue-500 rounded-full mr-3"></div>
                                PT Sinar Surya Semestaraya
                            </button>
                            <button type="button" onclick="openExportPdfModal('atsaka')"
                                class="w-full flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-red-50 dark:hover:bg-red-900/20">
                                <div class="w-3 h-3 bg-red-500 rounded-full mr-3"></div>
                                PT Indo Atsaka Industri
                            </button>
                            <button type="button" onclick="openExportPdfModal('hidayah')"
                                class="w-full flex items-center px-4 py-2 text-sm text-gray-700 dark:text-gray-300 hover:bg-green-50 dark:hover:bg-green-900/20">
                                <div class="w-3 h-3 bg-green-500 rounded-full mr-3"></div>
                                PT Hidayah Cahaya Berkah
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Row 2, Col 1 - Edit Button -->
                @if (auth()->user()->hasPermission('invoice.edit') && $invoice->status !== 'lunas')
                    <a href="{{ route('penjualan.invoice.edit', $invoice->id) }}"
                        class="inline-flex items-center justify-center px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-white rounded-lg text-sm font-medium">
                        <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
                        </svg>
                        Edit
                    </a>
                @endif

                <!-- Row 2, Col 2 - Delete Button -->
                @if (auth()->user()->hasPermission('invoice.edit') && $invoice->status !== 'lunas')
                    @if (auth()->user()->hasPermission('invoice.delete'))
                        <form action="{{ route('penjualan.invoice.destroy', $invoice->id) }}" method="POST"
                            onsubmit="return confirm('Anda yakin ingin menghapus invoice ini?');">
                            @csrf
                            @method('DELETE')
                            <button type="submit"
                                class="w-full inline-flex items-center justify-center px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded-lg text-sm font-medium">
                                <svg class="h-4 w-4 mr-1.5" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                                Hapus
                            </button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

        <!-- Invoice Information Grid -->
        @php
            $customer = $invoice->customer;
            $so = $invoice->salesOrder;

            // Jatuh tempo
            $jatuhTempo = \Carbon\Carbon::parse($invoice->jatuh_tempo)->startOfDay();
            $sisaHari = (int) round(now()->startOfDay()->diffInDays($jatuhTempo, false));
            $isLunas = strtolower($invoice->status ?? '') === 'lunas';
            if ($isLunas) {
                $jatuhTempoNote = ['Sudah lunas', 'text-emerald-600 dark:text-emerald-400'];
            } elseif ($sisaHari < 0) {
                $jatuhTempoNote = ['Lewat ' . abs($sisaHari) . ' hari', 'text-red-600 dark:text-red-400'];
            } elseif ($sisaHari === 0) {
                $jatuhTempoNote = ['Jatuh tempo hari ini', 'text-amber-600 dark:text-amber-400'];
            } else {
                $jatuhTempoNote = [$sisaHari . ' hari lagi', $sisaHari <= 7 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-500 dark:text-gray-400'];
            }

            // Customer
            $customerName = $customer ? ($customer->company ?: $customer->nama) : null;
            $customerAlamat = $customer
                ? ($customer->alamat ?: collect([$customer->jalan, $customer->kota, $customer->provinsi, $customer->kode_pos])->filter()->implode(', '))
                : null;
            // Rapikan koma ganda / spasi berlebih dari data alamat
            $customerAlamat = $customerAlamat ? trim(preg_replace(['/\s*,(\s*,)+/', '/\s+/'], [',', ' '], $customerAlamat), " ,") : null;
            $customerPhones = $customer
                ? collect([$customer->telepon, $customer->no_hp_kontak])->filter()->map(fn($p) => trim($p))->unique()->values()
                : collect();
            $customerSales = $customer ? (optional($customer->sales)->name ?: $customer->sales_name) : null;
            $customerTags = $customer ? collect([$customer->group, $customer->tipe, $customer->industri])->filter()->unique()->values() : collect();
            $canViewCustomer = $customer && auth()->user()->hasPermission('pelanggan.view');

            // Sales Order: progres invoice
            $soTotalInvoiced = $so ? (float) $so->invoices()->sum('total') : 0;
            $soInvoiceCount = $so ? $so->invoices()->count() : 0;
            $soProgress = $so && $so->total > 0 ? min(100, round($soTotalInvoiced / $so->total * 100)) : 0;
            $soStatusMap = [
                'fully_invoiced' => ['Ter-invoice penuh', 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20'],
                'partially_invoiced' => ['Sebagian ter-invoice', 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20'],
                'not_invoiced' => ['Belum ter-invoice', 'bg-gray-50 text-gray-600 ring-gray-500/20 dark:bg-gray-500/10 dark:text-gray-300 dark:ring-gray-500/20'],
            ];
            $soStatus = $so ? ($soStatusMap[$so->status_invoice] ?? null) : null;
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Invoice Details -->
            <div
                class="group relative overflow-hidden bg-white dark:bg-gray-800 rounded-xl border border-gray-200/80 dark:border-gray-700 shadow-sm">
                <div class="p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-8 h-8 rounded-lg bg-blue-50/80 dark:bg-blue-500/10 ring-1 ring-blue-100 dark:ring-blue-500/20 flex items-center justify-center">
                                <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Informasi Invoice</p>
                                <p class="text-sm font-semibold text-gray-900 dark:text-white">{{ $invoice->nomor }}</p>
                            </div>
                        </div>
                        <span
                            class="inline-flex items-center whitespace-nowrap px-2.5 py-1 rounded-full text-xs font-medium {{ $invoice->status_pembayaran_class }}">
                            {{ $invoice->status_display }}
                        </span>
                    </div>

                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-xl bg-gray-50 dark:bg-gray-700/40 p-3">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Tanggal</p>
                            <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">
                                {{ \Carbon\Carbon::parse($invoice->tanggal)->format('d/m/Y') }}</p>
                        </div>
                        <div class="rounded-xl bg-gray-50 dark:bg-gray-700/40 p-3">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Jatuh Tempo</p>
                            <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">
                                {{ $jatuhTempo->format('d/m/Y') }}</p>
                            <p class="mt-0.5 text-xs font-medium {{ $jatuhTempoNote[1] }}">{{ $jatuhTempoNote[0] }}</p>
                        </div>
                    </div>

                    <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 flex items-center gap-3">
                        <div
                            class="w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center text-xs font-semibold text-gray-600 dark:text-gray-300">
                            {{ mb_strtoupper(mb_substr(optional($invoice->user)->name ?? '-', 0, 1)) }}
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs text-gray-500 dark:text-gray-400">Dibuat oleh</p>
                            <p class="text-sm font-medium text-gray-900 dark:text-white truncate">
                                {{ optional($invoice->user)->name ?? '-' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Customer Information -->
            <div
                class="group relative overflow-hidden bg-white dark:bg-gray-800 rounded-xl border border-gray-200/80 dark:border-gray-700 shadow-sm">
                <div class="p-5">
                    <div class="flex items-center gap-3">
                        <div
                            class="flex-shrink-0 w-8 h-8 rounded-lg bg-emerald-50 dark:bg-emerald-500/10 ring-1 ring-emerald-100 dark:ring-emerald-500/20 flex items-center justify-center">
                            <svg class="w-4 h-4 text-emerald-600 dark:text-emerald-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                Customer</p>
                            @if ($customer && $canViewCustomer)
                                <a href="{{ route('master.pelanggan.show', $customer->id) }}" target="_blank"
                                    class="block text-sm font-semibold text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors truncate">
                                    {{ $customerName }}
                                </a>
                            @elseif ($customer)
                                <p class="text-sm font-semibold text-gray-900 dark:text-white truncate">{{ $customerName }}
                                </p>
                            @else
                                <p class="text-sm font-semibold text-gray-400">-</p>
                            @endif
                        </div>
                    </div>

                    @if ($customer)
                        <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                            {{ collect([$customer->kode])->merge($customerTags)->implode(' · ') }}
                        </p>

                        <dl class="mt-4 space-y-2.5 text-[13px]">
                            @if ($customer->kontak_person)
                                <div class="flex items-start gap-3">
                                    <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-gray-400" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    <div class="min-w-0">
                                        <dt class="sr-only">Kontak</dt>
                                        <dd class="text-gray-900 dark:text-white">{{ $customer->kontak_person }}</dd>
                                    </div>
                                </div>
                            @endif
                            @foreach ($customerPhones as $phone)
                                <div class="flex items-start gap-3">
                                    <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-gray-400" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                    </svg>
                                    <div class="min-w-0">
                                        <dt class="sr-only">Telepon</dt>
                                        <dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"
                                                class="text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400">{{ $phone }}</a>
                                        </dd>
                                    </div>
                                </div>
                            @endforeach
                            @if ($customer->email)
                                <div class="flex items-start gap-3">
                                    <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-gray-400" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                    </svg>
                                    <div class="min-w-0">
                                        <dt class="sr-only">Email</dt>
                                        <dd class="truncate"><a href="mailto:{{ $customer->email }}"
                                                class="text-gray-900 dark:text-white hover:text-emerald-600 dark:hover:text-emerald-400">{{ $customer->email }}</a>
                                        </dd>
                                    </div>
                                </div>
                            @endif
                            @if ($customerAlamat)
                                <div class="flex items-start gap-3">
                                    <svg class="w-4 h-4 mt-0.5 flex-shrink-0 text-gray-400" fill="none"
                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                            d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <div class="min-w-0">
                                        <dt class="sr-only">Alamat</dt>
                                        <dd class="text-gray-600 dark:text-gray-300 leading-relaxed">{{ $customerAlamat }}</dd>
                                    </div>
                                </div>
                            @endif
                            @if (!$customer->kontak_person && $customerPhones->isEmpty() && !$customer->email && !$customerAlamat)
                                <p class="text-gray-400 dark:text-gray-500 italic">Belum ada data kontak & alamat</p>
                            @endif
                        </dl>

                        @if ($customer->npwp || $customerSales)
                            <div
                                class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700 grid grid-cols-2 gap-3 text-sm">
                                @if ($customer->npwp)
                                    <div class="min-w-0">
                                        <p class="text-xs text-gray-500 dark:text-gray-400">NPWP</p>
                                        <p class="mt-0.5 font-medium text-gray-900 dark:text-white truncate">
                                            {{ $customer->npwp }}</p>
                                    </div>
                                @endif
                                @if ($customerSales)
                                    <div class="min-w-0">
                                        <p class="text-xs text-gray-500 dark:text-gray-400">Sales</p>
                                        <p class="mt-0.5 font-medium text-gray-900 dark:text-white truncate">
                                            {{ $customerSales }}</p>
                                    </div>
                                @endif
                            </div>
                        @endif
                    @else
                        <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Data customer tidak ditemukan</p>
                    @endif
                </div>
            </div>

            <!-- Sales Order Information -->
            <div
                class="group relative overflow-hidden bg-white dark:bg-gray-800 rounded-xl border border-gray-200/80 dark:border-gray-700 shadow-sm">
                <div class="p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div
                                class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-500/10 ring-1 ring-indigo-100 dark:ring-indigo-500/20 flex items-center justify-center">
                                <svg class="w-4 h-4 text-indigo-600 dark:text-indigo-400" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                            </div>
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                    Sales Order</p>
                                @if ($so)
                                    <a href="{{ route('penjualan.sales-order.show', $so->id) }}" target="_blank"
                                        class="inline-flex items-center gap-1 text-sm font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300">
                                        {{ $so->nomor }}
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                            stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                                        </svg>
                                    </a>
                                @else
                                    <p class="text-sm font-semibold text-gray-400">-</p>
                                @endif
                            </div>
                        </div>
                        @if ($soStatus)
                            <span
                                class="inline-flex items-center whitespace-nowrap px-2.5 py-1 rounded-full text-xs font-medium ring-1 ring-inset {{ $soStatus[1] }}">
                                {{ $soStatus[0] }}
                            </span>
                        @endif
                    </div>

                    @if ($so)
                        <div class="mt-4 grid grid-cols-2 gap-3">
                            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/40 p-3">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Tanggal SO</p>
                                <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-white">
                                    {{ \Carbon\Carbon::parse($so->tanggal)->format('d/m/Y') }}</p>
                            </div>
                            <div class="rounded-xl bg-gray-50 dark:bg-gray-700/40 p-3 min-w-0">
                                <p class="text-xs text-gray-500 dark:text-gray-400">No. PO Customer</p>
                                <p class="mt-1 text-sm font-semibold text-gray-900 dark:text-white truncate">
                                    {{ $so->nomor_po ?: '-' }}</p>
                            </div>
                        </div>

                        <div class="mt-4 pt-4 border-t border-gray-100 dark:border-gray-700">
                            <div class="flex items-baseline justify-between">
                                <p class="text-xs text-gray-500 dark:text-gray-400">Total SO</p>
                                <p class="text-base font-semibold text-gray-900 dark:text-white">
                                    Rp {{ number_format($so->total, 0, ',', '.') }}</p>
                            </div>
                            <div class="mt-3 h-2 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-indigo-500 to-violet-500"
                                    style="width: {{ $soProgress }}%"></div>
                            </div>
                            <div class="mt-2 flex items-center justify-between text-xs text-gray-500 dark:text-gray-400">
                                <span>Ter-invoice Rp {{ number_format($soTotalInvoiced, 0, ',', '.') }}
                                    ({{ $soInvoiceCount }} invoice)</span>
                                <span class="font-medium text-gray-700 dark:text-gray-300">{{ $soProgress }}%</span>
                            </div>
                        </div>
                    @else
                        <p class="mt-5 text-sm text-gray-500 dark:text-gray-400">Tidak ada data Sales Order</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Invoice Items -->
        <div
            class="bg-white dark:bg-gray-800 shadow-sm rounded-lg border border-gray-200 dark:border-gray-700 mb-6 card">
            <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 bg-amber-100 dark:bg-amber-900/30 rounded-lg flex items-center justify-center">
                        <svg class="w-4 h-4 text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Detail Item</h3>
                </div>
            </div>

            <div class="table-wrapper">
                <div class="overflow-x-auto">
                    <table class="min-w-full">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    No</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Produk</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Deskripsi</th>
                                <th
                                    class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Qty</th>
                                <th
                                    class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Satuan</th>
                                <th
                                    class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Harga</th>
                                <th
                                    class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Diskon</th>
                                <th
                                    class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @if ($invoice->details->isEmpty())
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center">
                                            <svg class="w-12 h-12 text-gray-400 mb-4" fill="none"
                                                viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                                            </svg>
                                            <p class="text-gray-500 dark:text-gray-400">Tidak ada data item</p>
                                        </div>
                                    </td>
                                </tr>
                            @else
                                @php $no = 1; @endphp
                                @foreach ($invoice->details as $detail)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700 {{ ($detail->item_type === 'bundle' || $detail->is_bundle_item) ? 'bg-gray-50 dark:bg-gray-800/50' : '' }}">
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                                            {{ $no++ }}</td>
                                        <td class="px-6 py-4 {{ ($detail->is_bundle_item && $detail->parent_detail_id) ? 'pl-10' : '' }}">
                                            <div class="text-sm font-medium text-gray-900 dark:text-white">
                                                @if($detail->item_type === 'bundle')
                                                    <span class="mr-1 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-300">
                                                        Bundle
                                                    </span>
                                                @endif
                                                @if($detail->is_bundle_item && $detail->parent_detail_id)
                                                    <span class="mr-1 text-gray-400">↳</span>
                                                @endif
                                                {{ $detail->produk->nama ?? $detail->deskripsi ?? 'Produk tidak ditemukan' }}
                                            </div>
                                            @if($detail->produk && ($detail->produk->kode || $detail->produk->product_sku))
                                                <div class="text-xs text-gray-500 dark:text-gray-400 font-mono mt-0.5">
                                                    {{ $detail->produk->kode ?? $detail->produk->product_sku }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-600 dark:text-gray-400">
                                            {{ $detail->deskripsi ?? '-' }}</td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-900 dark:text-white">
                                            {{ number_format($detail->quantity, 2, ',', '.') }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                            {{ $detail->satuan->nama ?? '-' }}</td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-900 dark:text-white">
                                            @if(!$detail->is_bundle_item || !$detail->parent_detail_id)
                                                Rp {{ number_format($detail->harga, 0, ',', '.') }}
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-right text-sm text-gray-900 dark:text-white">
                                            @if(!$detail->is_bundle_item || !$detail->parent_detail_id)
                                                @if ($detail->diskon_persen > 0 || $detail->diskon_nominal > 0)
                                                    <div class="flex flex-col items-end gap-1">
                                                        @if ($detail->diskon_persen > 0)
                                                            <span
                                                                class="inline-block px-2 py-0.5 text-xs bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300 rounded-full font-semibold">
                                                                {{ number_format($detail->diskon_persen, 1, ',', '.') }}%
                                                            </span>
                                                        @endif
                                                        @if ($detail->diskon_nominal > 0)
                                                            <span
                                                                class="inline-block text-xs text-red-600 dark:text-red-400 font-medium">
                                                                Rp
                                                                {{ number_format($detail->diskon_nominal, 0, ',', '.') }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                @else
                                                    <span class="text-gray-400 dark:text-gray-500">-</span>
                                                @endif
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-green-600 dark:text-green-400">
                                            @if(!$detail->is_bundle_item || !$detail->parent_detail_id)
                                                Rp {{ number_format($detail->subtotal, 0, ',', '.') }}
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Summary and Notes -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <!-- Notes -->
            <div
                class="bg-white dark:bg-gray-800 shadow-sm rounded-lg border border-gray-200 dark:border-gray-700 p-6 card">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-8 h-8 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                        <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Catatan</h3>
                </div>
                <div class="p-4 bg-gray-50 dark:bg-gray-700/50 rounded-lg border-l-4 border-blue-500 min-h-[100px]">
                    <p class="text-gray-700 dark:text-gray-300 text-sm leading-relaxed">
                        {{ $invoice->catatan ?? 'Tidak ada catatan' }}
                    </p>
                </div>
            </div>

            <!-- Financial Summary -->
            <div
                class="bg-white dark:bg-gray-800 shadow-sm rounded-lg border border-gray-200 dark:border-gray-700 p-6 card">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-8 h-8 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                        <svg class="w-4 h-4 text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z" />
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Ringkasan Biaya</h3>
                </div>

                <div class="space-y-3">
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                        <span class="font-medium text-gray-900 dark:text-white">Rp
                            {{ number_format($invoice->subtotal, 0, ',', '.') }}</span>
                    </div>

                    @if ($invoice->diskon_persen > 0 || $invoice->diskon_nominal > 0)
                        <div class="flex justify-between">
                            <span class="text-red-600 dark:text-red-400">
                                Diskon
                                @if ($invoice->diskon_persen > 0)
                                    <span
                                        class="ml-1 px-2 py-0.5 text-xs bg-red-200 dark:bg-red-800 rounded-full">{{ number_format($invoice->diskon_persen, 1, ',', '.') }}%</span>
                                @endif
                            </span>
                            <span class="font-medium text-red-600 dark:text-red-400">- Rp
                                {{ number_format($invoice->diskon_nominal, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Ongkos Kirim</span>
                        <span class="font-medium text-gray-900 dark:text-white">Rp
                            {{ number_format($invoice->ongkos_kirim ?? 0, 0, ',', '.') }}</span>
                    </div>

                    @if ($invoice->ppn > 0)
                        <div class="flex justify-between">
                            <span class="text-blue-600 dark:text-blue-400">
                                PPN <span
                                    class="ml-1 px-2 py-0.5 text-xs bg-blue-200 dark:bg-blue-800 rounded-full">{{ setting('tax_percentage', 11) }}%</span>
                            </span>
                            <span class="font-medium text-blue-600 dark:text-blue-400">Rp
                                {{ number_format($invoice->ppn, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    <div class="border-t border-gray-200 dark:border-gray-600 pt-3 mt-3">
                        <div class="flex justify-between">
                            <span class="text-lg font-bold text-gray-900 dark:text-white">Total</span>
                            <span class="text-lg font-bold text-green-600 dark:text-green-400">Rp
                                {{ number_format($invoice->total, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    {{-- Potongan dan sisa tagihan --}}
                    @if ($invoice->uang_muka_terapkan > 0 || $invoice->kredit_terapkan > 0 || $invoice->pembayaranPiutang->count() > 0)
                        <div class="border-t border-gray-200 dark:border-gray-600 pt-3 mt-3">
                            <h4 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Potongan &
                                Pembayaran</h4>

                            @if ($invoice->uang_muka_terapkan > 0)
                                <div class="flex justify-between">
                                    <span class="text-blue-600 dark:text-blue-400">Uang Muka Diterapkan</span>
                                    <span class="font-medium text-blue-600 dark:text-blue-400">- Rp
                                        {{ number_format($invoice->uang_muka_terapkan, 0, ',', '.') }}</span>
                                </div>
                            @endif

                            @if ($invoice->kredit_terapkan > 0)
                                <div class="flex justify-between">
                                    <span class="text-green-600 dark:text-green-400">Nota Kredit Diterapkan</span>
                                    <span class="font-medium text-green-600 dark:text-green-400">- Rp
                                        {{ number_format($invoice->kredit_terapkan, 0, ',', '.') }}</span>
                                </div>
                            @endif

                            @if ($invoice->pembayaranPiutang->count() > 0)
                                <div class="flex justify-between">
                                    <span class="text-purple-600 dark:text-purple-400">Total Pembayaran</span>
                                    <span class="font-medium text-purple-600 dark:text-purple-400">- Rp
                                        {{ number_format($invoice->pembayaranDetails()->sum('jumlah'), 0, ',', '.') }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="border-t border-gray-200 dark:border-gray-600 pt-3 mt-3">
                            <div class="flex justify-between">
                                <span class="text-lg font-bold text-gray-900 dark:text-white">Sisa Tagihan</span>
                                @if ($invoice->sisa_piutang > 0)
                                    <span class="text-lg font-bold text-red-600 dark:text-red-400">Rp
                                        {{ number_format($invoice->sisa_piutang, 0, ',', '.') }}</span>
                                @else
                                    <span class="text-lg font-bold text-green-600 dark:text-green-400">Lunas</span>
                                @endif
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Uang Muka Terapkan -->
        @if ($appliedAdvances->count() > 0)
            <div
                class="bg-white dark:bg-gray-800 shadow-sm rounded-lg border border-gray-200 dark:border-gray-700 card mb-6">
                <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-8 h-8 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center">
                            <svg class="w-4 h-4 text-blue-600 dark:text-blue-400" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Uang Muka Terapkan</h3>
                    </div>
                </div>

                <div class="table-wrapper">
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Tanggal Aplikasi</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        No. Uang Muka</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Tanggal Uang Muka</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Keterangan</th>
                                    <th
                                        class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($appliedAdvances as $advance)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                            {{ \Carbon\Carbon::parse($advance->tanggal_aplikasi)->format('d/m/Y') }}
                                        </td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                            {{ $advance->uangMukaPenjualan->nomor ?? '-' }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                            {{ $advance->uangMukaPenjualan->tanggal ? \Carbon\Carbon::parse($advance->uangMukaPenjualan->tanggal)->format('d/m/Y') : '-' }}
                                        </td>
                                        <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">
                                            {{ $advance->keterangan ?? '-' }}</td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-blue-600 dark:text-blue-400">
                                            Rp {{ number_format($advance->jumlah_aplikasi, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach

                                <!-- Summary Row -->
                                <tr
                                    class="bg-blue-50 dark:bg-blue-900/20 border-t border-blue-200 dark:border-blue-700">
                                    <td colspan="4"
                                        class="px-6 py-4 text-right text-sm font-medium text-blue-800 dark:text-blue-200">
                                        Total Uang Muka Terapkan:</td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-blue-600 dark:text-blue-400">
                                        Rp {{ number_format($appliedAdvances->sum('jumlah_aplikasi'), 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <!-- Payment History -->
        @if ($invoice->pembayaranPiutang->count() > 0)
            <div
                class="bg-white dark:bg-gray-800 shadow-sm rounded-lg border border-gray-200 dark:border-gray-700 card mt-6">
                <div class="p-6 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex items-center gap-3">
                        <div
                            class="w-8 h-8 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center">
                            <svg class="w-4 h-4 text-green-600 dark:text-green-400" fill="none"
                                viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Riwayat Pembayaran</h3>
                    </div>
                </div>

                <div class="table-wrapper">
                    <div class="overflow-x-auto">
                        <table class="min-w-full">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        No</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Tanggal</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Metode</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Referensi</th>
                                    <th
                                        class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Catatan</th>
                                    <th
                                        class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                        Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @php
                                    $no = 1;
                                    $totalPembayaran = 0;
                                @endphp
                                @foreach ($invoice->pembayaranPiutang as $pembayaran)
                                    @php
                                        $allocatedAmount = $pembayaran->pivot->jumlah ?? $pembayaran->jumlah;
                                        $totalPembayaran += $allocatedAmount;
                                    @endphp
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-white">
                                            {{ $no++ }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                            {{ date('d/m/Y', strtotime($pembayaran->tanggal)) }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                            {{ $pembayaran->metode_pembayaran }}</td>
                                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                            {{ $pembayaran->no_referensi ?? '-' }}</td>
                                        <td class="px-6 py-4 text-sm text-gray-900 dark:text-white">
                                            {{ $pembayaran->pivot->catatan ?? ($pembayaran->catatan ?? '-') }}</td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-green-600 dark:text-green-400">
                                            Rp {{ number_format($allocatedAmount, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endforeach

                                <!-- Summary Rows -->
                                <tr class="bg-gray-100 dark:bg-gray-700 border-t border-gray-200 dark:border-gray-600">
                                    <td colspan="5"
                                        class="px-6 py-4 text-right text-sm font-medium text-gray-900 dark:text-white">
                                        Total Pembayaran:</td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-green-600 dark:text-green-400">
                                        Rp {{ number_format($totalPembayaran, 0, ',', '.') }}
                                    </td>
                                </tr>

                                @if ($invoice->kredit_terapkan > 0)
                                    <tr
                                        class="bg-purple-50 dark:bg-purple-900/20 border-t border-purple-200 dark:border-purple-700">
                                        <td colspan="5"
                                            class="px-6 py-4 text-right text-sm font-medium text-purple-800 dark:text-purple-200">
                                            Kredit Terapkan:</td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-purple-600 dark:text-purple-400">
                                            Rp {{ number_format($invoice->kredit_terapkan, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endif

                                @if ($invoice->uang_muka_terapkan > 0)
                                    <tr
                                        class="bg-blue-50 dark:bg-blue-900/20 border-t border-blue-200 dark:border-blue-700">
                                        <td colspan="5"
                                            class="px-6 py-4 text-right text-sm font-medium text-blue-800 dark:text-blue-200">
                                            Uang Muka Terapkan:</td>
                                        <td
                                            class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-blue-600 dark:text-blue-400">
                                            Rp {{ number_format($invoice->uang_muka_terapkan, 0, ',', '.') }}
                                        </td>
                                    </tr>
                                @endif

                                <tr
                                    class="bg-green-50 dark:bg-green-900/20 border-t-2 border-green-200 dark:border-green-700">
                                    <td colspan="5"
                                        class="px-6 py-4 text-right text-sm font-medium text-green-800 dark:text-green-200">
                                        Total Pembayaran + Kredit + Uang Muka:</td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium text-green-600 dark:text-green-400">
                                        @php $totalSeluruhPembayaran = $totalPembayaran + ($invoice->kredit_terapkan ?? 0) + ($invoice->uang_muka_terapkan ?? 0); @endphp
                                        Rp {{ number_format($totalSeluruhPembayaran, 0, ',', '.') }}
                                    </td>
                                </tr>

                                <tr class="bg-gray-100 dark:bg-gray-700 border-t border-gray-200 dark:border-gray-600">
                                    <td colspan="5"
                                        class="px-6 py-4 text-right text-sm font-medium text-gray-900 dark:text-white">
                                        Sisa Pembayaran:</td>
                                    <td
                                        class="px-6 py-4 whitespace-nowrap text-right text-base font-bold {{ $invoice->sisa_piutang > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }}">
                                        Rp {{ number_format($invoice->sisa_piutang, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <!-- Modal Pilih Jenis Cetak -->
    <div id="printModal" class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white dark:bg-gray-800">
            <div class="mt-3">
                <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white mb-4">
                    Pilih Jenis Cetak Invoice
                </h3>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pilih Rekening Bank (Opsional)</label>
                    <select id="bank_id_ppn" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-800 dark:text-white">
                        <option value="">-- Default / Sesuai Pengaturan --</option>
                        @foreach($rekeningBanks as $bank)
                            <option value="{{ $bank->id }}">{{ $bank->nama_bank }} - {{ $bank->nomor_rekening }} (a.n. {{ $bank->atas_nama }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-4">
                    <!-- Opsi 1: Invoice Normal -->
                    <button type="button" onclick="printNormal()"
                        class="w-full flex items-center justify-between p-4 border-2 border-gray-300 dark:border-gray-600 rounded-lg hover:border-purple-500 hover:bg-purple-50 dark:hover:bg-purple-900/20 transition-all">
                        <div class="flex items-center">
                            <svg class="h-6 w-6 text-purple-600 mr-3" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <div class="text-left">
                                <div class="font-semibold text-gray-900 dark:text-white">Invoice Normal</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Cetak tanpa DP</div>
                            </div>
                        </div>
                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>

                    <!-- Opsi 2: Invoice dengan DP -->
                    <button type="button" onclick="showDPForm()"
                        class="w-full flex items-center justify-between p-4 border-2 border-gray-300 dark:border-gray-600 rounded-lg hover:border-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-all">
                        <div class="flex items-center">
                            <svg class="h-6 w-6 text-blue-600 mr-3" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="text-left">
                                <div class="font-semibold text-gray-900 dark:text-white">Invoice dengan DP</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Cetak dengan down payment</div>
                            </div>
                        </div>
                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>

                <!-- Form DP (hidden by default) -->
                <div id="dpForm" class="hidden mt-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <h4 class="font-medium text-gray-900 dark:text-white mb-3">Input DP</h4>

                    <!-- Toggle Input Type -->
                    <div class="flex gap-2 mb-3">
                        <button type="button" onclick="setDPType('percent')" id="btnPercent"
                            class="flex-1 px-3 py-2 text-sm font-medium rounded-md bg-blue-600 text-white">
                            Persentase (%)
                        </button>
                        <button type="button" onclick="setDPType('nominal')" id="btnNominal"
                            class="flex-1 px-3 py-2 text-sm font-medium rounded-md bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300">
                            Nominal (Rp)
                        </button>
                    </div>

                    <!-- Input Persentase -->
                    <div id="percentInput" class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Persentase DP
                        </label>
                        <div class="relative">
                            <input type="number" id="dpPercent" min="0" max="100" step="0.01"
                                value="30"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-800 dark:text-white"
                                placeholder="Contoh: 30">
                            <span class="absolute right-3 top-2 text-gray-500">%</span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Total Invoice: Rp {{ number_format($invoice->total, 0, ',', '.') }}
                        </p>
                        <p class="text-sm font-medium text-blue-600 dark:text-blue-400" id="dpPreview">
                            DP: Rp <span id="dpAmount">0</span>
                        </p>
                    </div>

                    <!-- Input Nominal -->
                    <div id="nominalInput" class="space-y-2 hidden">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Nominal DP
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-2 text-gray-500">Rp</span>
                            <input type="text" id="dpNominal"
                                class="w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-800 dark:text-white"
                                placeholder="Contoh: 1.000.000">
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Total Invoice: Rp {{ number_format($invoice->total, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="mt-4 flex gap-2">
                        <button type="button" onclick="printWithDP()"
                            class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md text-sm font-medium">
                            Cetak dengan DP
                        </button>
                        <button type="button" onclick="hideDPForm()"
                            class="px-4 py-2 bg-gray-300 hover:bg-gray-400 dark:bg-gray-600 dark:hover:bg-gray-500 text-gray-700 dark:text-gray-200 rounded-md text-sm font-medium">
                            Batal
                        </button>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="button" onclick="closePrintModal()"
                        class="w-full px-4 py-2 bg-gray-300 hover:bg-gray-400 dark:bg-gray-600 dark:hover:bg-gray-500 text-gray-700 dark:text-gray-200 rounded-md text-sm font-medium">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Pilih Jenis Cetak Non-PPN -->
    <div id="printModalNonPpn"
        class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white dark:bg-gray-800">
            <div class="mt-3">
                <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white mb-4">
                    Pilih Jenis Cetak Invoice Non-PPN
                </h3>

                <div class="mb-4">
                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Pilih Rekening Bank (Opsional)</label>
                    <select id="bank_id_non_ppn" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-800 dark:text-white">
                        <option value="">-- Default / Sesuai Pengaturan --</option>
                        @foreach($rekeningBanks as $bank)
                            <option value="{{ $bank->id }}">{{ $bank->nama_bank }} - {{ $bank->nomor_rekening }} (a.n. {{ $bank->atas_nama }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-4">
                    <!-- Opsi 1: Invoice Normal Non-PPN -->
                    <button type="button" onclick="printNormalNonPpn()"
                        class="w-full flex items-center justify-between p-4 border-2 border-gray-300 dark:border-gray-600 rounded-lg hover:border-indigo-500 hover:bg-indigo-50 dark:hover:bg-indigo-900/20 transition-all">
                        <div class="flex items-center">
                            <svg class="h-6 w-6 text-indigo-600 mr-3" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <div class="text-left">
                                <div class="font-semibold text-gray-900 dark:text-white">Invoice Normal</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Cetak tanpa DP (Non-PPN)</div>
                            </div>
                        </div>
                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>

                    <!-- Opsi 2: Invoice dengan DP Non-PPN -->
                    <button type="button" onclick="showDPFormNonPpn()"
                        class="w-full flex items-center justify-between p-4 border-2 border-gray-300 dark:border-gray-600 rounded-lg hover:border-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-all">
                        <div class="flex items-center">
                            <svg class="h-6 w-6 text-blue-600 mr-3" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="text-left">
                                <div class="font-semibold text-gray-900 dark:text-white">Invoice dengan DP</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Cetak dengan down payment
                                    (Non-PPN)</div>
                            </div>
                        </div>
                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>

                <!-- Form DP Non-PPN (hidden by default) -->
                <div id="dpFormNonPpn" class="hidden mt-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <h4 class="font-medium text-gray-900 dark:text-white mb-3">Input DP (Non-PPN)</h4>

                    <!-- Toggle Input Type -->
                    <div class="flex gap-2 mb-3">
                        <button type="button" onclick="setDPTypeNonPpn('percent')" id="btnPercentNonPpn"
                            class="flex-1 px-3 py-2 text-sm font-medium rounded-md bg-blue-600 text-white">
                            Persentase (%)
                        </button>
                        <button type="button" onclick="setDPTypeNonPpn('nominal')" id="btnNominalNonPpn"
                            class="flex-1 px-3 py-2 text-sm font-medium rounded-md bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300">
                            Nominal (Rp)
                        </button>
                    </div>

                    <!-- Input Persentase -->
                    <div id="percentInputNonPpn" class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Persentase DP
                        </label>
                        <div class="relative">
                            <input type="number" id="dpPercentNonPpn" min="0" max="100" step="0.01"
                                value="30"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-800 dark:text-white"
                                placeholder="Contoh: 30">
                            <span class="absolute right-3 top-2 text-gray-500">%</span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Total Invoice: Rp {{ number_format($invoice->total, 0, ',', '.') }}
                        </p>
                        <p class="text-sm font-medium text-blue-600 dark:text-blue-400" id="dpPreviewNonPpn">
                            DP: Rp <span id="dpAmountNonPpn">0</span>
                        </p>
                    </div>

                    <!-- Input Nominal -->
                    <div id="nominalInputNonPpn" class="space-y-2 hidden">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Nominal DP
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-2 text-gray-500">Rp</span>
                            <input type="text" id="dpNominalNonPpn"
                                class="w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-800 dark:text-white"
                                placeholder="Contoh: 1.000.000">
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Total Invoice: Rp {{ number_format($invoice->total, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="flex gap-2 mt-4">
                        <button type="button" onclick="printWithDPNonPpn()"
                            class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md font-medium">
                            Cetak
                        </button>
                        <button type="button" onclick="closePrintModalNonPpn()"
                            class="flex-1 px-4 py-2 bg-gray-300 dark:bg-gray-600 hover:bg-gray-400 dark:hover:bg-gray-500 text-gray-700 dark:text-white rounded-md font-medium">
                            Batal
                        </button>
                    </div>
                </div>

                <!-- Tombol Close (muncul jika form DP belum ditampilkan) -->
                <div id="closeButtonNonPpn" class="mt-4">
                    <button type="button" onclick="closePrintModalNonPpn()"
                        class="w-full px-4 py-2 bg-gray-300 dark:bg-gray-600 hover:bg-gray-400 dark:hover:bg-gray-500 text-gray-700 dark:text-white rounded-md font-medium">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Export PDF -->
    <div id="exportPdfModal"
        class="hidden fixed inset-0 bg-gray-600 bg-opacity-50 overflow-y-auto h-full w-full z-50">
        <div class="relative top-20 mx-auto p-5 border w-full max-w-md shadow-lg rounded-md bg-white dark:bg-gray-800">
            <div class="mt-3">
                <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white mb-4">
                    Pilih Jenis Export PDF - <span id="exportTemplateName"></span>
                </h3>

                <div class="space-y-4">
                    <!-- Opsi 1: Invoice Normal -->
                    <button type="button" onclick="exportPdfNormal()"
                        class="w-full flex items-center justify-between p-4 border-2 border-gray-300 dark:border-gray-600 rounded-lg hover:border-purple-500 hover:bg-purple-50 dark:hover:bg-purple-900/20 transition-all">
                        <div class="flex items-center">
                            <svg class="h-6 w-6 text-purple-600 mr-3" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <div class="text-left">
                                <div class="font-semibold text-gray-900 dark:text-white">Invoice Normal</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Export tanpa DP</div>
                            </div>
                        </div>
                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>

                    <!-- Opsi 2: Invoice dengan DP -->
                    <button type="button" onclick="showExportDPForm()"
                        class="w-full flex items-center justify-between p-4 border-2 border-gray-300 dark:border-gray-600 rounded-lg hover:border-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 transition-all">
                        <div class="flex items-center">
                            <svg class="h-6 w-6 text-blue-600 mr-3" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="text-left">
                                <div class="font-semibold text-gray-900 dark:text-white">Invoice dengan DP</div>
                                <div class="text-sm text-gray-500 dark:text-gray-400">Export dengan down payment</div>
                            </div>
                        </div>
                        <svg class="h-5 w-5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>

                <!-- Form DP Export (hidden by default) -->
                <div id="exportDpForm" class="hidden mt-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                    <h4 class="font-medium text-gray-900 dark:text-white mb-3">Input DP</h4>

                    <!-- Toggle Input Type -->
                    <div class="flex gap-2 mb-3">
                        <button type="button" onclick="setExportDPType('percent')" id="btnExportPercent"
                            class="flex-1 px-3 py-2 text-sm font-medium rounded-md bg-blue-600 text-white">
                            Persentase (%)
                        </button>
                        <button type="button" onclick="setExportDPType('nominal')" id="btnExportNominal"
                            class="flex-1 px-3 py-2 text-sm font-medium rounded-md bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300">
                            Nominal (Rp)
                        </button>
                    </div>

                    <!-- Input Persentase -->
                    <div id="exportPercentInput" class="space-y-2">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Persentase DP
                        </label>
                        <div class="relative">
                            <input type="number" id="dpExportPercent" min="0" max="100" step="0.01"
                                value="30"
                                class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-800 dark:text-white"
                                placeholder="Contoh: 30">
                            <span class="absolute right-3 top-2 text-gray-500">%</span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Total Invoice: Rp {{ number_format($invoice->total, 0, ',', '.') }}
                        </p>
                        <p class="text-sm font-medium text-blue-600 dark:text-blue-400" id="exportDpPreview">
                            DP: Rp <span id="dpExportAmount">0</span>
                        </p>
                    </div>

                    <!-- Input Nominal -->
                    <div id="exportNominalInput" class="space-y-2 hidden">
                        <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                            Nominal DP
                        </label>
                        <div class="relative">
                            <span class="absolute left-3 top-2 text-gray-500">Rp</span>
                            <input type="text" id="dpExportNominal"
                                class="w-full pl-10 pr-3 py-2 border border-gray-300 dark:border-gray-600 rounded-md focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-800 dark:text-white"
                                placeholder="Contoh: 1.000.000">
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400">
                            Total Invoice: Rp {{ number_format($invoice->total, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="flex gap-2 mt-4">
                        <button type="button" onclick="exportPdfWithDP()"
                            class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-md font-medium">
                            Export
                        </button>
                        <button type="button" onclick="closeExportPdfModal()"
                            class="flex-1 px-4 py-2 bg-gray-300 dark:bg-gray-600 hover:bg-gray-400 dark:hover:bg-gray-500 text-gray-700 dark:text-white rounded-md font-medium">
                            Batal
                        </button>
                    </div>
                </div>

                <!-- Tombol Close (muncul jika form DP belum ditampilkan) -->
                <div id="exportCloseButton" class="mt-4">
                    <button type="button" onclick="closeExportPdfModal()"
                        class="w-full px-4 py-2 bg-gray-300 dark:bg-gray-600 hover:bg-gray-400 dark:hover:bg-gray-500 text-gray-700 dark:text-white rounded-md font-medium">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        <script>
            const invoiceId = {{ $invoice->id }};
            const invoiceTotal = {{ $invoice->total }};
            let dpType = 'percent'; // 'percent' or 'nominal'
            let dpTypeNonPpn = 'percent'; // for Non-PPN modal
            let dpTypeExport = 'percent'; // for Export PDF modal
            let selectedTemplate = ''; // Store selected template

            function openPrintModal() {
                document.getElementById('printModal').classList.remove('hidden');
            }

            function closePrintModal() {
                document.getElementById('printModal').classList.add('hidden');
                hideDPForm();
            }

            function printNormal() {
                const bankId = document.getElementById('bank_id_ppn').value;
                let url = '{{ route('penjualan.invoice.print-template', $invoice->id) }}';
                if (bankId) {
                    url += '?bank_id=' + bankId;
                }
                window.open(url, '_blank');
                closePrintModal();
            }

            function showDPForm() {
                document.getElementById('dpForm').classList.remove('hidden');
                calculateDPAmount();
            }

            function hideDPForm() {
                document.getElementById('dpForm').classList.add('hidden');
            }

            function setDPType(type) {
                dpType = type;

                // Update button styles
                if (type === 'percent') {
                    document.getElementById('btnPercent').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-blue-600 text-white';
                    document.getElementById('btnNominal').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300';
                    document.getElementById('percentInput').classList.remove('hidden');
                    document.getElementById('nominalInput').classList.add('hidden');
                } else {
                    document.getElementById('btnNominal').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-blue-600 text-white';
                    document.getElementById('btnPercent').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300';
                    document.getElementById('nominalInput').classList.remove('hidden');
                    document.getElementById('percentInput').classList.add('hidden');
                }
            }

            function calculateDPAmount() {
                const percent = parseFloat(document.getElementById('dpPercent').value) || 0;
                const dpAmount = (invoiceTotal * percent) / 100;
                // Bulatkan DP amount agar sama dengan yang tampil di PDF
                const roundedDPAmount = Math.round(dpAmount);
                document.getElementById('dpAmount').textContent = new Intl.NumberFormat('id-ID').format(roundedDPAmount);
            }

            function formatNominalInput(input) {
                let value = input.value.replace(/\D/g, '');
                input.value = new Intl.NumberFormat('id-ID').format(value);
            }

            function printWithDP() {
                let dpAmount = 0;

                if (dpType === 'percent') {
                    const percent = parseFloat(document.getElementById('dpPercent').value);
                    if (!percent || percent <= 0 || percent > 100) {
                        alert('Masukkan persentase DP yang valid (1-100)');
                        return;
                    }
                    dpAmount = (invoiceTotal * percent) / 100;
                } else {
                    const nominalStr = document.getElementById('dpNominal').value.replace(/\D/g, '');
                    dpAmount = parseFloat(nominalStr);
                    if (!dpAmount || dpAmount <= 0) {
                        alert('Masukkan nominal DP yang valid');
                        return;
                    }
                    if (dpAmount > invoiceTotal) {
                        alert('Nominal DP tidak boleh lebih besar dari total invoice');
                        return;
                    }
                }

                // Buka URL dengan parameter DP
                let url = '{{ route('penjualan.invoice.print-template', $invoice->id) }}' + '?dp_amount=' + Math.round(dpAmount);
                const bankId = document.getElementById('bank_id_ppn').value;
                if (bankId) {
                    url += '&bank_id=' + bankId;
                }
                window.open(url, '_blank');
                closePrintModal();
            }

            // Event listeners
            document.getElementById('dpPercent').addEventListener('input', calculateDPAmount);
            document.getElementById('dpNominal').addEventListener('input', function() {
                formatNominalInput(this);
            });

            // Close modal when clicking outside
            document.getElementById('printModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closePrintModal();
                }
            });

            // ===== FUNGSI UNTUK MODAL NON-PPN =====

            function openPrintModalNonPpn() {
                document.getElementById('printModalNonPpn').classList.remove('hidden');
            }

            function closePrintModalNonPpn() {
                document.getElementById('printModalNonPpn').classList.add('hidden');
                hideDPFormNonPpn();
            }

            function printNormalNonPpn() {
                const bankId = document.getElementById('bank_id_non_ppn').value;
                let url = '{{ route('penjualan.invoice.print-template-non-ppn', $invoice->id) }}';
                if (bankId) {
                    url += '?bank_id=' + bankId;
                }
                window.open(url, '_blank');
                closePrintModalNonPpn();
            }

            function showDPFormNonPpn() {
                document.getElementById('dpFormNonPpn').classList.remove('hidden');
                document.getElementById('closeButtonNonPpn').classList.add('hidden');
                calculateDPAmountNonPpn();
            }

            function hideDPFormNonPpn() {
                document.getElementById('dpFormNonPpn').classList.add('hidden');
                document.getElementById('closeButtonNonPpn').classList.remove('hidden');
            }

            function setDPTypeNonPpn(type) {
                dpTypeNonPpn = type;

                // Update button styles
                if (type === 'percent') {
                    document.getElementById('btnPercentNonPpn').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-blue-600 text-white';
                    document.getElementById('btnNominalNonPpn').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300';
                    document.getElementById('percentInputNonPpn').classList.remove('hidden');
                    document.getElementById('nominalInputNonPpn').classList.add('hidden');
                } else {
                    document.getElementById('btnNominalNonPpn').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-blue-600 text-white';
                    document.getElementById('btnPercentNonPpn').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300';
                    document.getElementById('nominalInputNonPpn').classList.remove('hidden');
                    document.getElementById('percentInputNonPpn').classList.add('hidden');
                }
            }

            function calculateDPAmountNonPpn() {
                const percent = parseFloat(document.getElementById('dpPercentNonPpn').value) || 0;
                const dpAmount = (invoiceTotal * percent) / 100;
                // Bulatkan DP amount agar sama dengan yang tampil di PDF
                const roundedDPAmount = Math.round(dpAmount);
                document.getElementById('dpAmountNonPpn').textContent = new Intl.NumberFormat('id-ID').format(roundedDPAmount);
            }

            function formatNominalInputNonPpn(input) {
                let value = input.value.replace(/\D/g, '');
                input.value = new Intl.NumberFormat('id-ID').format(value);
            }

            function printWithDPNonPpn() {
                let dpAmount = 0;

                if (dpTypeNonPpn === 'percent') {
                    const percent = parseFloat(document.getElementById('dpPercentNonPpn').value);
                    if (!percent || percent <= 0 || percent > 100) {
                        alert('Masukkan persentase DP yang valid (1-100)');
                        return;
                    }
                    dpAmount = (invoiceTotal * percent) / 100;
                } else {
                    const nominalStr = document.getElementById('dpNominalNonPpn').value.replace(/\D/g, '');
                    dpAmount = parseFloat(nominalStr);
                    if (!dpAmount || dpAmount <= 0) {
                        alert('Masukkan nominal DP yang valid');
                        return;
                    }
                    if (dpAmount > invoiceTotal) {
                        alert('Nominal DP tidak boleh lebih besar dari total invoice');
                        return;
                    }
                }

                // Buka URL dengan parameter DP
                let url = '{{ route('penjualan.invoice.print-template-non-ppn', $invoice->id) }}' + '?dp_amount=' + Math.round(dpAmount);
                const bankId = document.getElementById('bank_id_non_ppn').value;
                if (bankId) {
                    url += '&bank_id=' + bankId;
                }
                window.open(url, '_blank');
                closePrintModalNonPpn();
            }

            // Event listeners untuk Non-PPN
            document.getElementById('dpPercentNonPpn').addEventListener('input', calculateDPAmountNonPpn);
            document.getElementById('dpNominalNonPpn').addEventListener('input', function() {
                formatNominalInputNonPpn(this);
            });

            // Close modal when clicking outside
            document.getElementById('printModalNonPpn').addEventListener('click', function(e) {
                if (e.target === this) {
                    closePrintModalNonPpn();
                }
            });

            // ===== FUNGSI UNTUK MODAL EXPORT PDF =====

            function openExportPdfModal(template) {
                selectedTemplate = template;
                const templateNames = {
                    'sinar-surya': 'PT Sinar Surya Semestaraya',
                    'atsaka': 'PT Indo Atsaka Industri',
                    'hidayah': 'PT Hidayah Cahaya Berkah'
                };
                document.getElementById('exportTemplateName').textContent = templateNames[template] || template;
                document.getElementById('exportPdfModal').classList.remove('hidden');
            }

            function closeExportPdfModal() {
                document.getElementById('exportPdfModal').classList.add('hidden');
                hideExportDPForm();
            }

            function exportPdfNormal() {
                const url = '{{ route('penjualan.invoice.export-pdf', $invoice->id) }}' + '?template=' + selectedTemplate;
                window.open(url, '_blank');
                closeExportPdfModal();
            }

            function showExportDPForm() {
                document.getElementById('exportDpForm').classList.remove('hidden');
                document.getElementById('exportCloseButton').classList.add('hidden');
                calculateExportDPAmount();
            }

            function hideExportDPForm() {
                document.getElementById('exportDpForm').classList.add('hidden');
                document.getElementById('exportCloseButton').classList.remove('hidden');
            }

            function setExportDPType(type) {
                dpTypeExport = type;

                // Update button styles
                if (type === 'percent') {
                    document.getElementById('btnExportPercent').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-blue-600 text-white';
                    document.getElementById('btnExportNominal').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300';
                    document.getElementById('exportPercentInput').classList.remove('hidden');
                    document.getElementById('exportNominalInput').classList.add('hidden');
                } else {
                    document.getElementById('btnExportNominal').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-blue-600 text-white';
                    document.getElementById('btnExportPercent').className =
                        'flex-1 px-3 py-2 text-sm font-medium rounded-md bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-300';
                    document.getElementById('exportNominalInput').classList.remove('hidden');
                    document.getElementById('exportPercentInput').classList.add('hidden');
                }
            }

            function calculateExportDPAmount() {
                const percent = parseFloat(document.getElementById('dpExportPercent').value) || 0;
                const dpAmount = (invoiceTotal * percent) / 100;
                const roundedDPAmount = Math.round(dpAmount);
                document.getElementById('dpExportAmount').textContent = new Intl.NumberFormat('id-ID').format(roundedDPAmount);
            }

            function formatExportNominalInput(input) {
                let value = input.value.replace(/\D/g, '');
                input.value = new Intl.NumberFormat('id-ID').format(value);
            }

            function exportPdfWithDP() {
                let dpAmount = 0;

                if (dpTypeExport === 'percent') {
                    const percent = parseFloat(document.getElementById('dpExportPercent').value);
                    if (!percent || percent <= 0 || percent > 100) {
                        alert('Masukkan persentase DP yang valid (1-100)');
                        return;
                    }
                    dpAmount = (invoiceTotal * percent) / 100;
                } else {
                    const nominalStr = document.getElementById('dpExportNominal').value.replace(/\D/g, '');
                    dpAmount = parseFloat(nominalStr);
                    if (!dpAmount || dpAmount <= 0) {
                        alert('Masukkan nominal DP yang valid');
                        return;
                    }
                    if (dpAmount > invoiceTotal) {
                        alert('Nominal DP tidak boleh lebih besar dari total invoice');
                        return;
                    }
                }

                // Buka URL dengan parameter DP
                const url = '{{ route('penjualan.invoice.export-pdf', $invoice->id) }}' +
                    '?template=' + selectedTemplate +
                    '&dp_amount=' + Math.round(dpAmount);
                window.open(url, '_blank');
                closeExportPdfModal();
            }

            // Event listeners untuk Export PDF
            document.getElementById('dpExportPercent').addEventListener('input', calculateExportDPAmount);
            document.getElementById('dpExportNominal').addEventListener('input', function() {
                formatExportNominalInput(this);
            });

            // Close modal when clicking outside
            document.getElementById('exportPdfModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeExportPdfModal();
                }
            });
        </script>
    @endpush

</x-app-layout>
