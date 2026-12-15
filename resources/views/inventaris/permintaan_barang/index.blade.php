<x-app-layout :breadcrumbs="[['label' => 'Inventaris'], ['label' => 'Permintaan Barang']]" :currentPage="'Permintaan Barang'">
    <style>
        [x-cloak] {
            display: none !important;
        }

        .tab-transition-enter-active,
        .tab-transition-leave-active {
            transition: all 0.3s ease-out;
        }

        .tab-transition-enter-from,
        .tab-transition-leave-to {
            opacity: 0;
            transform: translateY(10px);
        }

        .tab-transition-enter-to,
        .tab-transition-leave-from {
            opacity: 1;
            transform: translateY(0);
        }
    </style>
    @php
        $pendingCount = isset($pendingSalesOrders) ? count($pendingSalesOrders) : 0;
        $statusCards = [
            'menunggu' => ['Menunggu', 'text-amber-600 dark:text-amber-400', 'bg-amber-500'],
            'diproses' => ['Diproses', 'text-blue-600 dark:text-blue-400', 'bg-blue-500'],
            'selesai' => ['Selesai', 'text-emerald-600 dark:text-emerald-400', 'bg-emerald-500'],
            'dibatalkan' => ['Dibatalkan', 'text-red-600 dark:text-red-400', 'bg-red-500'],
        ];
        $activeStatus = request('status', 'semua');
        $activeFilterCount = collect(['search', 'sales_order_id', 'gudang_id', 'tanggal_awal', 'tanggal_akhir'])
            ->filter(fn($key) => request()->filled($key))
            ->count() + ($activeStatus !== 'semua' && request()->filled('status') ? 1 : 0);
    @endphp

    <div class="max-w-full mx-auto py-8 sm:px-6 lg:px-8 space-y-6">
        {{-- Header --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-xl md:text-2xl font-semibold text-gray-900 dark:text-white">Permintaan Barang</h1>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Permintaan pengambilan barang dari gudang untuk memenuhi Sales Order sebelum dikirim.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if (auth()->user()->hasPermission('permintaan_barang.create'))
                    <button type="button" id="autoCreateBtn"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-medium shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z" />
                        </svg>
                        Otomatis dari Sales Order
                        @if ($pendingCount > 0)
                            <span
                                class="inline-flex items-center justify-center min-w-[1.25rem] px-1.5 py-0.5 rounded-full bg-white/20 text-xs font-semibold">
                                {{ $pendingCount }}
                            </span>
                        @endif
                    </button>
                @else
                    <span title="Tidak ada akses membuat permintaan barang"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-gray-100 dark:bg-gray-700 text-gray-400 text-sm font-medium cursor-not-allowed">
                        Otomatis dari Sales Order
                    </span>
                @endif
            </div>
        </div>

        {{-- Filter --}}
        <div x-data="{
            showFilters: (() => { try { return localStorage.getItem('permintaanBarangFilterState') === 'open'; } catch (e) { return false; } })() || {{ $activeFilterCount > 0 ? 'true' : 'false' }},
            toggleState() {
                this.showFilters = !this.showFilters;
                try { localStorage.setItem('permintaanBarangFilterState', this.showFilters ? 'open' : 'closed'); } catch (e) {}
            }
        }"
            class="rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm">
            <button type="button" @click="toggleState()"
                class="w-full flex justify-between items-center px-4 py-3 text-left">
                <span class="flex items-center gap-2 text-sm font-semibold text-gray-800 dark:text-white">
                    <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                    </svg>
                    Filter
                    @if ($activeFilterCount > 0)
                        <span
                            class="inline-flex items-center px-2 py-0.5 rounded-full bg-primary-50 dark:bg-primary-500/10 text-xs font-medium text-primary-700 dark:text-primary-300">{{ $activeFilterCount }}
                            aktif</span>
                    @endif
                </span>
                <svg class="h-4 w-4 text-gray-400 transition-transform" :class="showFilters ? 'rotate-180' : ''"
                    fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </button>

            <div x-cloak x-show="showFilters" class="border-t border-gray-100 dark:border-gray-700 p-4">
                <form action="{{ route('inventaris.permintaan-barang.index') }}" method="GET" id="filterForm"
                    class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label for="searchInput"
                            class="block text-xs font-medium text-gray-600 dark:text-gray-300">Cari</label>
                        <div class="relative mt-1">
                            <input type="text" id="searchInput" name="search"
                                class="block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white pl-9 pr-3 py-2 text-sm focus:border-primary-500 focus:ring-primary-500"
                                placeholder="Nomor, SO, customer..." value="{{ request('search') }}">
                            <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"
                                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                    </div>

                    <div>
                        <label for="statusFilter"
                            class="block text-xs font-medium text-gray-600 dark:text-gray-300">Status</label>
                        <select id="statusFilter" name="status"
                            class="mt-1 block w-full py-2 text-sm rounded-lg border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:border-primary-500 focus:ring-primary-500">
                            <option value="semua" {{ $activeStatus == 'semua' ? 'selected' : '' }}>Semua Status</option>
                            @foreach ($statusCards as $key => [$label])
                                <option value="{{ $key }}" {{ $activeStatus == $key ? 'selected' : '' }}>{{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    @if (request()->filled('sales_order_id'))
                        {{-- Tetap menjaga filter SO dari tautan lain (mis. dari halaman Sales Order) --}}
                        <input type="hidden" name="sales_order_id" value="{{ request('sales_order_id') }}">
                    @endif

                    <div>
                        <label for="gudangFilter"
                            class="block text-xs font-medium text-gray-600 dark:text-gray-300">Gudang</label>
                        <select id="gudangFilter" name="gudang_id"
                            class="select2-search mt-1 block w-full py-2 text-sm rounded-lg border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:border-primary-500 focus:ring-primary-500">
                            <option value="">Semua Gudang</option>
                            @foreach ($gudangs as $gudang)
                                <option value="{{ $gudang->id }}"
                                    {{ request('gudang_id') == $gudang->id ? 'selected' : '' }}>{{ $gudang->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="periodeFilter"
                            class="block text-xs font-medium text-gray-600 dark:text-gray-300">Periode</label>
                        @php
                            $periodeAwal = request('tanggal_awal');
                            $periodeAkhir = request('tanggal_akhir');
                            $periodeLabel = '';
                            if ($periodeAwal || $periodeAkhir) {
                                $periodeLabel = ($periodeAwal ? \Carbon\Carbon::parse($periodeAwal)->format('d/m/Y') : '...')
                                    . ' - ' . ($periodeAkhir ? \Carbon\Carbon::parse($periodeAkhir)->format('d/m/Y') : '...');
                            }
                        @endphp
                        <div class="relative mt-1">
                            <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"
                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <input type="text" id="periodeFilter" readonly autocomplete="off"
                                value="{{ $periodeLabel }}" placeholder="Semua tanggal"
                                class="block w-full pl-9 pr-3 py-2 text-sm rounded-lg border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:border-primary-500 focus:ring-primary-500 cursor-pointer bg-white">
                        </div>
                        <input type="hidden" id="tanggal_awal" name="tanggal_awal" value="{{ $periodeAwal }}">
                        <input type="hidden" id="tanggal_akhir" name="tanggal_akhir" value="{{ $periodeAkhir }}">
                    </div>

                    <div class="sm:col-span-2 lg:col-span-4 flex items-end justify-end gap-2">
                        <a href="{{ route('inventaris.permintaan-barang.index') }}"
                            class="inline-flex items-center px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 transition-colors">
                            Reset
                        </a>
                        <button type="submit"
                            class="inline-flex items-center px-4 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-sm font-medium text-white shadow-sm transition-colors">
                            Terapkan Filter
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Daftar Permintaan Barang --}}
        {{-- handlePaginationClick dipanggil oleh template vendor.pagination.tailwind-custom --}}
        <div x-data="{
            loading: false,
            async handlePaginationClick(url) {
                if (!url || this.loading) return;
                this.loading = true;
                try {
                    const response = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                    });
                    if (!response.ok) throw new Error('HTTP ' + response.status);
                    const data = await response.json();
                    document.getElementById('table-container').innerHTML = data.table_html;
                    document.getElementById('pagination-container').innerHTML = data.pagination_html;
                    window.history.pushState({}, '', url);
                    this.$el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                } catch (e) {
                    window.location.href = url;
                } finally {
                    this.loading = false;
                }
            }
        }" @popstate.window="window.location.reload()"
            class="rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 px-4 py-3 border-b border-gray-100 dark:border-gray-700">
                <div>
                    <h2 class="text-base font-semibold text-gray-900 dark:text-white">Daftar Permintaan Barang</h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        {{ number_format($permintaanBarang->total(), 0, ',', '.') }} permintaan</p>
                </div>
                <div class="relative">
                    <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-gray-400"
                        xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <input type="text" id="quickSearch"
                        class="block w-full sm:w-64 pl-9 pr-3 py-2 text-sm rounded-lg border-gray-300 dark:bg-gray-700 dark:border-gray-600 dark:text-white focus:border-primary-500 focus:ring-primary-500"
                        placeholder="Cari di halaman ini...">
                </div>
            </div>
            <div id="table-container" class="overflow-x-auto transition-opacity"
                :class="loading ? 'opacity-50 pointer-events-none' : ''">
                @include('inventaris.permintaan_barang._table')
            </div>
            <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-700" id="pagination-container">
                {{ $permintaanBarang->links('vendor.pagination.tailwind-custom') }}
            </div>
        </div>
    </div> <!-- Modal: Auto Create Permintaan Barang -->
    <div id="autoCreateModal" class="fixed inset-0 z-50 overflow-y-auto hidden" aria-labelledby="modal-title"
        role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true"></div> <span
                class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
            <div
                class="inline-block align-bottom bg-white dark:bg-gray-800 rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                <form id="autoCreateForm" action="{{ route('inventaris.permintaan-barang.auto-generate') }}"
                    method="POST" class="{{ count($pendingSalesOrders) == 0 ? 'hidden' : '' }}"> @csrf <div
                        class="bg-white dark:bg-gray-800 px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div
                                class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-green-100 dark:bg-green-900 sm:mx-0 sm:h-10 sm:w-10">
                                <svg class="h-6 w-6 text-green-600 dark:text-green-400"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                </svg>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left w-full">
                                <h3 class="text-lg leading-6 font-medium text-gray-900 dark:text-white"
                                    id="modal-title"> Otomatis Buat Permintaan Barang </h3>
                                <div id="modal-content-container">
                                    @if (isset($pendingSalesOrders) && count($pendingSalesOrders) == 0)
                                        <div class="rounded-md bg-amber-50 dark:bg-yellow-900/30 p-4 mb-4 mt-4">
                                            <div class="flex">
                                                <div class="flex-shrink-0">
                                                    <svg class="h-5 w-5 text-yellow-400"
                                                        xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                                        fill="currentColor">
                                                        <path fill-rule="evenodd"
                                                            d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                                            clip-rule="evenodd" />
                                                    </svg>
                                                </div>
                                                <div class="ml-3">
                                                    <p class="text-sm text-yellow-700 dark:text-yellow-300">
                                                        Tidak ada Sales Order yang tersedia untuk dibuat permintaan
                                                        barang. Sales Order yang sudah memiliki permintaan barang atau
                                                        status pengirimannya sudah selesai tidak ditampilkan.
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                <div class="mt-4 space-y-4">
                                    <div> <label for="autoSalesOrder"
                                            class="block text-sm font-medium text-gray-700 dark:text-gray-300"> Sales
                                            Order <span class="text-red-500">*</span> </label> <select
                                            id="autoSalesOrder" name="sales_order_id"
                                            class="select2-modal mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm rounded-md"
                                            required>
                                            <option value="">-- Pilih Sales Order --</option>
                                            @foreach ($pendingSalesOrders as $so)
                                                <option value="{{ $so['id'] }}">{{ $so['nomor'] }} -
                                                    {{ $so['customer_nama'] }}
                                                    @if ($so['status_pengiriman'] == 'sebagian')
                                                        (Pengiriman Sebagian)
                                                    @endif
                                                </option>
                                            @endforeach
                                        </select> </div>
                                    <div> <label for="autoGudang"
                                            class="block text-sm font-medium text-gray-700 dark:text-gray-300"> Gudang
                                            <span class="text-red-500">*</span> </label> <select id="autoGudang"
                                            name="gudang_id"
                                            class="select2-modal mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white focus:outline-none focus:ring-primary-500 focus:border-primary-500 sm:text-sm rounded-md"
                                            required>
                                            <option value="">-- Pilih Gudang --</option>
                                            @foreach ($gudangs as $gudang)
                                                <option value="{{ $gudang->id }}"
                                                    {{ $gudang->id == 1 ? 'selected' : '' }}>{{ $gudang->nama }}
                                                </option>
                                            @endforeach
                                        </select> </div>
                                    <div class="rounded-md bg-blue-50/80 dark:bg-blue-900/30 p-4">
                                        <div class="flex">
                                            <div class="flex-shrink-0"> <svg class="h-5 w-5 text-blue-400"
                                                    xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                                    fill="currentColor">
                                                    <path fill-rule="evenodd"
                                                        d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                                        clip-rule="evenodd" />
                                                </svg> </div>
                                            <div class="ml-3 flex-1 md:flex md:justify-between">
                                                <p class="text-sm text-blue-700 dark:text-blue-300">
                                                    Terdapat {{ count($pendingSalesOrders) }} sales order yang dapat
                                                    diproses.
                                                    <br>
                                                    Permintaan barang akan otomatis dibuat berdasarkan item pada Sales
                                                    Order yang dipilih.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 dark:bg-gray-700 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse"> <button
                            type="submit"
                            class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2.5 bg-gradient-to-r from-primary-500 to-primary-600 hover:from-primary-600 hover:to-primary-700 text-base font-medium text-white focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:ml-3 sm:w-auto sm:text-sm transition-all duration-300 transform hover:scale-105">
                            Buat Permintaan </button> <button type="button" id="cancelAutoCreate"
                            class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 dark:border-gray-600 shadow-sm px-4 py-2.5 bg-white dark:bg-gray-800 text-base font-medium text-gray-700 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm transition-all duration-300">
                            Batal </button> </div>
                </form>
            </div>
        </div>
    </div> @push('styles')
        <!-- CDN links for required CSS -->
        <!-- jQuery -->
        <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <link rel="stylesheet" type="text/css" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css" />
        <style>
            /* Badge styles */
            .badge {
                @apply inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium;
            }

            .badge-menunggu {
                @apply bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400;
            }

            .badge-diproses {
                @apply bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400;
            }

            .badge-selesai {
                @apply bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400;
            }

            .badge-dibatalkan {
                @apply bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400;
            }

            /* Modal animation */
            .modal-enter-active,
            .modal-leave-active {
                transition: opacity 0.3s;
            }

            .modal-enter-from,
            .modal-leave-to {
                opacity: 0;
            }

            /* Select2 customization for dark mode */
            .select2-container--default .select2-selection--single {
                border-color: #D1D5DB;
                border-radius: 0.375rem;
                height: 38px;
                padding: 4px 2px;
                display: flex;
                align-items: center;
            }

            .dark .select2-container--default .select2-selection--single {
                background-color: #374151;
                border-color: #4B5563;
                color: #F9FAFB;
            }

            .dark .select2-container--default .select2-selection--single .select2-selection__rendered {
                color: #F9FAFB;
            }

            .dark .select2-dropdown {
                background-color: #374151;
                border-color: #4B5563;
                color: #F9FAFB;
            }

            .dark .select2-container--default .select2-results__option {
                color: #F9FAFB;
            }

            .dark .select2-container--default .select2-results__option--highlighted[aria-selected] {
                background-color: #4F46E5;
            }

            /* Filter animation */
            .filter-transition-enter-active,
            .filter-transition-leave-active {
                transition: all 0.3s ease-out;
            }

            .filter-transition-enter-from,
            .filter-transition-leave-to {
                opacity: 0;
                transform: translateY(-10px);
            }

            .filter-transition-enter-to,
            .filter-transition-leave-from {
                opacity: 1;
                transform: translateY(0);
            }
        </style>
    @endpush

    @push('scripts')
        <!-- Required JS libraries in the correct order -->
        <script src="https://cdn.jsdelivr.net/npm/moment/min/moment.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Ensure jQuery is loaded before proceeding
                if (typeof jQuery === 'undefined') {
                    console.error('jQuery is not loaded! Waiting for it to load...');

                    // Try again in a moment - jQuery might be loading asynchronously
                    setTimeout(function checkJquery() {
                        if (typeof jQuery !== 'undefined') {
                            initializeComponents(jQuery);
                        } else {
                            console.error('jQuery still not available. Please check your jQuery inclusion.');
                        }
                    }, 500);
                } else {
                    // jQuery is available, initialize components
                    initializeComponents(jQuery);
                }

                function initializeComponents($) {
                    // Initialize Select2 if available
                    if ($.fn && $.fn.select2) {
                        $('.select2-search').select2({
                            theme: 'default',
                            width: '100%'
                        });
                    } else {
                        console.warn('Select2 plugin not loaded properly');
                    }

                    // Filter periode: satu input date range -> hidden tanggal_awal & tanggal_akhir
                    if ($.fn && $.fn.daterangepicker && typeof moment !== 'undefined') {
                        const $periode = $('#periodeFilter');
                        const $awal = $('#tanggal_awal');
                        const $akhir = $('#tanggal_akhir');

                        if ($periode.length) {
                            $periode.daterangepicker({
                                autoUpdateInput: false,
                                startDate: $awal.val() ? moment($awal.val()) : moment().startOf('month'),
                                endDate: $akhir.val() ? moment($akhir.val()) : moment(),
                                opens: 'left',
                                showDropdowns: true,
                                alwaysShowCalendars: true,
                                ranges: {
                                    'Hari ini': [moment(), moment()],
                                    'Kemarin': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
                                    '7 hari terakhir': [moment().subtract(6, 'days'), moment()],
                                    '30 hari terakhir': [moment().subtract(29, 'days'), moment()],
                                    'Bulan ini': [moment().startOf('month'), moment().endOf('month')],
                                    'Bulan lalu': [moment().subtract(1, 'month').startOf('month'), moment()
                                        .subtract(1, 'month').endOf('month')
                                    ],
                                },
                                locale: {
                                    format: 'DD/MM/YYYY',
                                    separator: ' - ',
                                    applyLabel: 'Terapkan',
                                    cancelLabel: 'Hapus',
                                    customRangeLabel: 'Pilih tanggal',
                                    daysOfWeek: ['Mg', 'Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb'],
                                    monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
                                        'Agustus', 'September', 'Oktober', 'November', 'Desember'
                                    ],
                                    firstDay: 1
                                }
                            });

                            $periode.on('apply.daterangepicker', function(ev, picker) {
                                $periode.val(picker.startDate.format('DD/MM/YYYY') + ' - ' + picker.endDate
                                    .format('DD/MM/YYYY'));
                                $awal.val(picker.startDate.format('YYYY-MM-DD'));
                                $akhir.val(picker.endDate.format('YYYY-MM-DD'));
                            });

                            $periode.on('cancel.daterangepicker', function() {
                                $periode.val('');
                                $awal.val('');
                                $akhir.val('');
                            });
                        }
                    } else {
                        console.warn('DateRangePicker or moment.js not loaded properly');
                    }

                    // Quick search functionality
                    $('#quickSearch').on('keyup', function() {
                        var value = $(this).val().toLowerCase();
                        $("#table-container table tbody tr").filter(function() {
                            $(this).toggle($(this).text().toLowerCase().indexOf(value) > -1);
                        });
                    });

                    // Modal handling
                    $('#autoCreateBtn').on('click', function() {
                        $('#autoCreateModal').removeClass('hidden');

                        // Check if we have pending sales orders
                        const pendingSalesOrdersCount =
                            {{ isset($pendingSalesOrders) ? count($pendingSalesOrders) : 0 }};

                        // Show a message if no pending sales orders are available
                        if (pendingSalesOrdersCount === 0) {
                            $('#modal-content-container').html(`
                                <div class="rounded-md bg-amber-50 dark:bg-yellow-900/30 p-4 mb-4">
                                    <div class="flex">
                                        <div class="flex-shrink-0">
                                            <svg class="h-5 w-5 text-yellow-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                            </svg>
                                        </div>
                                        <div class="ml-3">
                                            <p class="text-sm text-yellow-700 dark:text-yellow-300">
                                                Tidak ada Sales Order yang perlu diproses. Sales Order hanya ditampilkan jika masih ada barang yang belum dikirim dan belum memiliki permintaan barang yang sedang berjalan (menunggu/diproses).
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            `);
                            $('#autoCreateForm').hide();
                        } else {
                            $('#autoCreateForm').show();

                            // Set default gudang to ID 1
                            $("#autoGudang").val("1");
                        }

                        // Initialize Select2 for modal elements with special configuration to prevent modal closing
                        if ($.fn.select2) {
                            $('.select2-modal').select2({
                                width: '100%',
                                dropdownParent: $('#autoCreateModal'),
                                // Prevent the dropdown from closing the modal
                                closeOnSelect: false
                            }).on('select2:opening', function() {
                                // Prevent any propagation that might close the modal
                                $(this).data('select2').$dropdown.find(':input').click(function(e) {
                                    e.stopPropagation();
                                });
                            });
                        }
                    });

                    $('#cancelAutoCreate').on('click', function() {
                        $('#autoCreateModal').addClass('hidden');
                    });

                    // Prevent modal from closing when clicking on select2 dropdown
                    $(document).on('click', '.select2-container, .select2-dropdown, .select2-search, .select2-results',
                        function(e) {
                            e.stopPropagation();
                        });

                    // Close modal when clicking outside
                    $(document).on('mouseup', function(e) {
                        var modal = $(".inline-block.align-bottom");
                        if (modal.length && !modal.is(e.target) && modal.has(e.target).length === 0 &&
                            !$(e.target).hasClass('select2-container') &&
                            !$(e.target).hasClass('select2-dropdown') &&
                            !$(e.target).closest('.select2-container, .select2-dropdown').length) {
                            $('#autoCreateModal').addClass('hidden');
                        }
                    });

                    // Auto process Sales Order buttons
                    $('.auto-process-btn').on('click', function() {
                        const salesOrderId = $(this).data('so-id');
                        const salesOrderNomor = $(this).data('so-nomor');
                        const statusPengiriman = $(this).closest('tr').find('td:nth-child(4)').text().trim();

                        // Konfirmasi gudang yang akan digunakan
                        Swal.fire({
                            title: 'Pilih Gudang',
                            html: `
                                <div class="mb-4 text-left">
                                    <p class="mb-3">Anda akan membuat permintaan barang otomatis untuk:</p>
                                    <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-3 bg-gray-50 dark:bg-gray-800">
                                        <p><strong>Sales Order:</strong> ${salesOrderNomor}</p>
                                        <p><strong>Status Pengiriman:</strong> ${statusPengiriman}</p>
                                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-2">
                                            ${statusPengiriman.includes('Sebagian') ? 
                                            'Permintaan barang akan dibuat untuk item yang belum dikirim dalam Sales Order ini.' : 
                                            'Permintaan barang akan dibuat untuk semua item dalam Sales Order ini.'}
                                        </p>
                                    </div>
                                </div>
                                <p class="mb-2 text-left">Pilih gudang sumber:</p>
                                <select id="gudangSelector" class="swal2-select w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:outline-none focus:ring-primary-500 focus:border-primary-500">
                                    <option value="">-- Pilih Gudang --</option>
                                    @foreach ($gudangs as $gudang)
                                        <option value="{{ $gudang->id }}" {{ $gudang->id == 1 ? 'selected' : '' }}>{{ $gudang->nama }}</option>
                                    @endforeach
                                </select>
                            `,
                            showCancelButton: true,
                            confirmButtonText: 'Proses Otomatis',
                            cancelButtonText: 'Batal',
                            confirmButtonColor: '#3085d6',
                            cancelButtonColor: '#d33',
                            focusConfirm: false,
                            preConfirm: () => {
                                const gudangId = document.getElementById('gudangSelector').value;
                                if (!gudangId) {
                                    Swal.showValidationMessage(
                                        'Silakan pilih gudang terlebih dahulu!');
                                    return false;
                                }
                                return gudangId;
                            }
                        }).then((result) => {
                            if (result.isConfirmed) {
                                const gudangId = result.value;
                                processAutoRequest(salesOrderId, gudangId);
                            }
                        });
                    });

                    // Function to process automatic request
                    function processAutoRequest(salesOrderId, gudangId) {
                        Swal.fire({
                            title: 'Memproses...',
                            html: 'Sedang membuat permintaan barang otomatis. Mohon tunggu...',
                            allowOutsideClick: false,
                            didOpen: () => {
                                Swal.showLoading();
                            }
                        });

                        // AJAX request to create permintaan barang
                        $.ajax({
                            url: "{{ route('inventaris.permintaan-barang.auto-proses') }}",
                            type: "POST",
                            data: {
                                sales_order_id: salesOrderId,
                                gudang_id: gudangId,
                                _token: "{{ csrf_token() }}"
                            },
                            success: function(response) {
                                if (response.status === 'success') {
                                    if (response.produk_tidak_tersedia && response.produk_tidak_tersedia
                                        .length > 0) {
                                        // Show warning about products with insufficient stock
                                        let produkList = response.produk_tidak_tersedia.map(item =>
                                            `<li class="text-left mb-1">
                                                <span class="font-semibold">${item.nama}</span> (${item.kode}): 
                                                Diminta ${item.jumlah_diminta}, Tersedia ${item.jumlah_tersedia}
                                            </li>`
                                        ).join('');

                                        Swal.fire({
                                            title: 'Permintaan Dibuat dengan Catatan',
                                            html: `
                                                <p class="mb-3 text-left">Permintaan barang berhasil dibuat, namun beberapa produk memiliki stok yang tidak mencukupi:</p>
                                                <ul class="mb-3 pl-5 list-disc">
                                                    ${produkList}
                                                </ul>
                                                <p class="text-left">Anda akan diarahkan ke halaman detail permintaan barang.</p>
                                            `,
                                            icon: 'warning',
                                            confirmButtonText: 'Lihat Detail',
                                            confirmButtonColor: '#3085d6'
                                        }).then(() => {
                                            window.location.href = response.redirect;
                                        });
                                    } else {
                                        // Show success message
                                        Swal.fire({
                                            title: 'Berhasil!',
                                            text: 'Permintaan barang berhasil dibuat dari Sales Order',
                                            icon: 'success',
                                            confirmButtonColor: '#3085d6',
                                            confirmButtonText: 'Lihat Detail'
                                        }).then(() => {
                                            window.location.href = response.redirect;
                                        });
                                    }
                                } else if (response.status === 'warning') {
                                    Swal.fire({
                                        title: 'Perhatian',
                                        text: response.message,
                                        icon: 'warning',
                                        confirmButtonColor: '#3085d6',
                                        confirmButtonText: 'Lihat Permintaan'
                                    }).then(() => {
                                        window.location.href = response.redirect;
                                    });
                                }
                            },
                            error: function(xhr, status, error) {
                                let errorMessage = "Terjadi kesalahan saat membuat permintaan barang";

                                if (xhr.responseJSON && xhr.responseJSON.message) {
                                    errorMessage = xhr.responseJSON.message;
                                }

                                Swal.fire({
                                    title: 'Error!',
                                    text: errorMessage,
                                    icon: 'error',
                                    confirmButtonColor: '#3085d6'
                                });
                            }
                        });
                    }
                }
            });
        </script>
    @endpush
</x-app-layout>
