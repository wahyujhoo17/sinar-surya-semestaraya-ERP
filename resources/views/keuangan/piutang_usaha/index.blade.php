<x-app-layout>
    @push('styles')
        <!-- Select2 CSS -->
        <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
        <style>
            /* Select2 Dark Mode & Tailwind Integration */
            .select2-container--default .select2-selection--single,
            .select2-container--default .select2-results__option {
                font-size: 0.95rem !important;
            }

            .select2-container--default .select2-selection--single {
                height: 42px !important;
                border: 1px solid #d1d5db !important;
                border-radius: 0.5rem !important;
                background-color: white !important;
                padding: 0 12px !important;
                display: flex !important;
                align-items: center !important;
            }

            .dark .select2-container--default .select2-selection--single {
                background-color: rgb(55 65 81) !important;
                border-color: rgb(75 85 99) !important;
                color: white !important;
            }

            .select2-container--default .select2-selection--single .select2-selection__rendered {
                line-height: 42px !important;
                padding-left: 0 !important;
                color: rgb(17 24 39) !important;
            }

            .dark .select2-container--default .select2-selection--single .select2-selection__rendered {
                color: white !important;
            }

            .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 40px !important;
                right: 12px !important;
            }

            .select2-dropdown {
                border: 1px solid #d1d5db !important;
                border-radius: 0.5rem !important;
                background-color: white !important;
            }

            .dark .select2-dropdown {
                background-color: rgb(55 65 81) !important;
                border-color: rgb(75 85 99) !important;
            }

            .select2-container--default .select2-results__option {
                color: rgb(17 24 39) !important;
                padding: 8px 12px !important;
            }

            .dark .select2-container--default .select2-results__option {
                color: white !important;
            }

            .select2-container--default .select2-results__option--highlighted[aria-selected] {
                background-color: rgb(59 130 246) !important;
                color: white !important;
            }

            .select2-container--default .select2-search--dropdown .select2-search__field {
                border: 1px solid #d1d5db !important;
                border-radius: 0.375rem !important;
                padding: 8px 12px !important;
                background-color: white !important;
                color: rgb(17 24 39) !important;
            }

            .dark .select2-container--default .select2-search--dropdown .select2-search__field {
                background-color: rgb(75 85 99) !important;
                border-color: rgb(107 114 128) !important;
                color: white !important;
            }

            .select2-container--default .select2-selection--single:focus {
                border-color: rgb(59 130 246) !important;
                box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
            }
        </style>
    @endpush
    <div class="max-w-full mx-auto py-6 sm:px-6 lg:px-8">
        {{-- Modern Header with Stats --}}
        <div class="mb-8">
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                <div>
                    <div class="flex items-center">
                        <div
                            class="flex-shrink-0 bg-gradient-to-br from-primary-500 to-primary-600 h-10 w-1 rounded-full mr-3">
                        </div>
                        <div>
                            <h1 class="text-2xl md:text-3xl font-bold text-gray-900 dark:text-white">Piutang Usaha</h1>
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                                Kelola piutang usaha berdasarkan invoice dan riwayat pembayaran dari customer.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('keuangan.pembayaran-piutang.index') }}"
                        class="inline-flex items-center px-4 py-2 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm text-sm font-medium text-gray-700 bg-white hover:bg-gray-50 dark:bg-gray-700 dark:text-white dark:hover:bg-gray-600 transition-colors">
                        <svg class="w-4 h-4 mr-2 text-gray-500 dark:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
                        </svg>
                        Riwayat Pembayaran
                    </a>
                    <a href="{{ route('keuangan.pembayaran-piutang.create') }}"
                        class="inline-flex items-center px-4 py-2 border border-transparent rounded-lg shadow-sm text-sm font-medium text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-colors">
                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Buat Pembayaran
                    </a>
                </div>
            </div>

            {{-- Dashboard Summary Cards --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                {{-- Total Piutang Card --}}
                <div
                    class="bg-white dark:bg-gray-800 overflow-hidden shadow-lg hover:shadow-xl rounded-xl border border-gray-200/50 dark:border-gray-700/50 transition-all duration-300 hover:-translate-y-1">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 p-3.5">
                                <svg class="h-7 w-7 text-indigo-500 dark:text-indigo-400"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z">
                                    </path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p
                                    class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Total Piutang Usaha (Belum Lunas)</p>
                                <div class="mt-1 flex items-baseline">
                                    <p class="text-2xl font-semibold text-gray-900 dark:text-white">Rp
                                        {{ number_format($totalPiutang ?? 0, 0, ',', '.') }}</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Jumlah Invoice Belum Lunas Card --}}
                <div
                    class="bg-white dark:bg-gray-800 overflow-hidden shadow-lg hover:shadow-xl rounded-xl border border-gray-200/50 dark:border-gray-700/50 transition-all duration-300 hover:-translate-y-1">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 rounded-lg bg-yellow-100 dark:bg-yellow-900/30 p-3.5">
                                <svg class="h-7 w-7 text-yellow-500 dark:text-yellow-400"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z">
                                    </path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p
                                    class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Jumlah Invoice Belum Lunas</p>
                                <div class="mt-1 flex items-baseline">
                                    <p class="text-2xl font-semibold text-gray-900 dark:text-white">
                                        {{ $jumlahInvoiceBelumLunas ?? 0 }}</p>
                                    <p class="ml-1.5 text-sm font-medium text-gray-500 dark:text-gray-400">Invoice</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Jatuh Tempo 7 Hari Card --}}
                <div
                    class="bg-white dark:bg-gray-800 overflow-hidden shadow-lg hover:shadow-xl rounded-xl border border-gray-200/50 dark:border-gray-700/50 transition-all duration-300 hover:-translate-y-1">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0 rounded-lg bg-emerald-100 dark:bg-emerald-900/30 p-3.5">
                                <svg class="h-7 w-7 text-emerald-500 dark:text-emerald-400"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4">
                                    </path>
                                </svg>
                            </div>
                            <div class="ml-4">
                                <p
                                    class="text-sm font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                    Invoice Jatuh Tempo (7 Hari)</p>
                                <div class="mt-1 flex items-baseline">
                                    <p class="text-2xl font-semibold text-gray-900 dark:text-white">
                                        {{ $jatuhTempoMingguIni ?? 0 }}
                                    </p>
                                    <p class="ml-1.5 text-sm font-medium text-gray-500 dark:text-gray-400">Invoice</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Main Content --}}
        <div x-data="{
            selectedInvoices: {},

            toggleInvoice(id, customerId, customerName, sisaPiutang) {
                if (this.selectedInvoices[id]) {
                    delete this.selectedInvoices[id];
                } else {
                    this.selectedInvoices[id] = {
                        id: id,
                        customerId: customerId,
                        customerName: customerName,
                        sisa: parseFloat(sisaPiutang)
                    };
                }
            },

            toggleSelectAll(event) {
                const checkboxes = document.querySelectorAll('.invoice-checkbox:not(:disabled)');
                checkboxes.forEach(cb => {
                    const id = cb.value;
                    const custId = cb.dataset.customerId;
                    const custName = cb.dataset.customerName;
                    const sisa = cb.dataset.sisa;
                    if (event.target.checked) {
                        this.selectedInvoices[id] = {
                            id: id,
                            customerId: custId,
                            customerName: custName,
                            sisa: parseFloat(sisa)
                        };
                    } else {
                        delete this.selectedInvoices[id];
                    }
                });
            },

            getSelectedCount() {
                return Object.keys(this.selectedInvoices).length;
            },

            getSelectedTotal() {
                let sum = 0;
                for (let k in this.selectedInvoices) {
                    sum += this.selectedInvoices[k].sisa || 0;
                }
                return sum;
            },

            getUniqueCustomers() {
                const map = {};
                for (let k in this.selectedInvoices) {
                    const item = this.selectedInvoices[k];
                    map[item.customerId] = item.customerName;
                }
                return Object.entries(map).map(([id, name]) => ({ id, name }));
            },

            isSingleCustomer() {
                return this.getUniqueCustomers().length === 1;
            },

            goToBatchPayment() {
                const customers = this.getUniqueCustomers();
                if (customers.length !== 1) return;
                const custId = customers[0].id;
                const invIds = Object.keys(this.selectedInvoices).join(',');
                window.location.href = `{{ route('keuangan.pembayaran-piutang.create') }}?customer_id=${custId}&invoice_ids=${invIds}`;
            },

            formatRupiah(val) {
                return new Intl.NumberFormat('id-ID').format(val || 0);
            },

            init() {
                // Initialize table functionality if needed
            }
        }"
            class="bg-white dark:bg-gray-800 shadow-lg rounded-xl overflow-hidden border border-gray-100 dark:border-gray-700">
            {{-- Enhanced Filter Section --}}
            <div class="px-6 py-4 bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-700">
                <form id="piutangFilterForm" action="{{ route('keuangan.piutang-usaha.index') }}" method="GET">
                    <input type="hidden" name="search" id="hiddenSearchInput" value="{{ request('search') }}">
                    <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-4">
                        <div class="flex items-center mb-2 sm:mb-0">
                            <div class="bg-primary-100 dark:bg-primary-900/30 p-2 rounded-lg mr-3">
                                <svg class="w-5 h-5 text-primary-600 dark:text-primary-400" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z">
                                    </path>
                                </svg>
                            </div>
                            <h3 class="text-lg font-medium text-gray-800 dark:text-gray-200">
                                {{ __('Filter Piutang Usaha') }}</h3>
                        </div>
                        <div class="text-sm text-gray-500 dark:text-gray-400 flex items-center">
                            <svg class="w-4 h-4 mr-1 text-blue-500" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Gunakan filter untuk mempermudah pencarian data piutang</span>
                        </div>
                        <button type="button" id="toggleFilters"
                            class="inline-flex items-center px-3 py-1.5 border border-gray-300 dark:border-gray-600 rounded-md text-sm font-medium text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-700 hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary-500 transition-all duration-200">
                            <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M19 9l-7 7-7-7"></path>
                            </svg>
                            <span id="toggleText">Sembunyikan Filter</span>
                        </button>
                    </div>

                    <div id="filterContainer" class="space-y-4">
                        {{-- Row 1: Customer & Tanggal Mulai --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div
                                class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm">
                                <label for="customer_id"
                                    class="flex items-center text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <svg class="w-4 h-4 mr-2 text-primary-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">
                                        </path>
                                    </svg>
                                    Customer
                                </label>
                                <select name="customer_id" id="customer_id"
                                    class="w-full pl-3 pr-8 py-2 border border-gray-200 dark:border-gray-700 rounded-lg text-sm bg-white dark:bg-gray-800 text-gray-800 dark:text-white focus:ring-primary-500 focus:border-primary-500 transition-colors select2-basic">
                                    <option value="">-- Semua Customer --</option>
                                    @foreach ($customers as $customer)
                                        <option value="{{ $customer->id }}"
                                            data-name="{{ $customer->company ?? $customer->nama }}"
                                            data-kode="{{ $customer->kode_customer }}"
                                            {{ request('customer_id') == $customer->id ? 'selected' : '' }}>
                                            {{ $customer->kode_customer }} -
                                            {{ $customer->company ?? $customer->nama }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Filter berdasarkan customer
                                    tertentu</p>
                            </div>

                            <div
                                class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm">
                                <label for="start_date"
                                    class="flex items-center text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <svg class="w-4 h-4 mr-2 text-primary-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                        </path>
                                    </svg>
                                    Tanggal Invoice Mulai
                                </label>
                                <input id="start_date" type="date"
                                    class="w-full pl-3 pr-3 py-2 border border-gray-200 dark:border-gray-700 rounded-lg text-sm bg-white dark:bg-gray-800 text-gray-800 dark:text-white focus:ring-primary-500 focus:border-primary-500 transition-colors"
                                    name="start_date" value="{{ request('start_date') }}">
                                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Tanggal awal periode invoice
                                </p>
                            </div>
                        </div>

                        {{-- Row 2: Tanggal Akhir & Status Pembayaran --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div
                                class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm">
                                <label for="end_date"
                                    class="flex items-center text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <svg class="w-4 h-4 mr-2 text-primary-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                        </path>
                                    </svg>
                                    Tanggal Invoice Akhir
                                </label>
                                <input id="end_date" type="date"
                                    class="w-full pl-3 pr-3 py-2 border border-gray-200 dark:border-gray-700 rounded-lg text-sm bg-white dark:bg-gray-800 text-gray-800 dark:text-white focus:ring-primary-500 focus:border-primary-500 transition-colors"
                                    name="end_date" value="{{ request('end_date') }}">
                                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Tanggal akhir periode invoice
                                </p>
                            </div>

                            <div
                                class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm">
                                <label for="status_pembayaran_filter"
                                    class="flex items-center text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <svg class="w-4 h-4 mr-2 text-primary-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                    </svg>
                                    Status Pembayaran Invoice
                                </label>
                                <select name="status_pembayaran_filter" id="status_pembayaran_filter"
                                    class="w-full pl-3 pr-8 py-2 border border-gray-200 dark:border-gray-700 rounded-lg text-sm bg-white dark:bg-gray-800 text-gray-800 dark:text-white focus:ring-primary-500 focus:border-primary-500 transition-colors select2-basic">
                                    <option value="all"
                                        {{ request('status_pembayaran_filter') == 'all' ? 'selected' : '' }}>-- Semua
                                        Status --</option>
                                    <option value="belum_bayar"
                                        {{ request('status_pembayaran_filter') == 'belum_bayar' ? 'selected' : '' }}>
                                        Belum Bayar</option>
                                    <option value="sebagian"
                                        {{ request('status_pembayaran_filter') == 'sebagian' ? 'selected' : '' }}>Lunas
                                        Sebagian</option>
                                    <option value="lunas"
                                        {{ request('status_pembayaran_filter') == 'lunas' ? 'selected' : '' }}>Lunas
                                    </option>
                                    <option value="jatuh_tempo"
                                        {{ request('status_pembayaran_filter') == 'jatuh_tempo' ? 'selected' : '' }}>
                                        Jatuh Tempo</option>
                                </select>
                                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Filter berdasarkan status
                                    pembayaran invoice</p>
                            </div>
                        </div>

                        {{-- Row 3: Sales & Group Customer --}}
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div
                                class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm">
                                <label for="sales_id"
                                    class="flex items-center text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <svg class="w-4 h-4 mr-2 text-primary-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">
                                        </path>
                                    </svg>
                                    Sales
                                </label>
                                </label>
                                <select name="sales_id" id="sales_id"
                                    class="w-full pl-3 pr-8 py-2 border border-gray-200 dark:border-gray-700 rounded-lg text-sm bg-white dark:bg-gray-800 text-gray-800 dark:text-white focus:ring-primary-500 focus:border-primary-500 transition-colors select2-basic">
                                    <option value="">-- Semua Sales --</option>
                                    @foreach ($salesUsers as $salesUser)
                                        <option value="{{ $salesUser['id'] }}" data-name="{{ $salesUser['name'] }}"
                                            {{ request('sales_id') == $salesUser['id'] ? 'selected' : '' }}>
                                            {{ $salesUser['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Filter berdasarkan sales yang
                                    ditugaskan ke customer</p>
                            </div>

                            <div
                                class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm">
                                <label for="customer_group"
                                    class="flex items-center text-sm font-medium text-gray-700 dark:text-gray-300 mb-2">
                                    <svg class="w-4 h-4 mr-2 text-primary-500" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
                                        </path>
                                    </svg>
                                    Group Customer
                                </label>
                                </label>
                                <select name="customer_group" id="customer_group"
                                    class="w-full pl-3 pr-8 py-2 border border-gray-200 dark:border-gray-700 rounded-lg text-sm bg-white dark:bg-gray-800 text-gray-800 dark:text-white focus:ring-primary-500 focus:border-primary-500 transition-colors select2-basic">
                                    <option value="">-- Semua Group --</option>
                                    @foreach ($customerGroups as $group)
                                        <option value="{{ $group }}"
                                            {{ request('customer_group') == $group ? 'selected' : '' }}>
                                            {{ $group }}
                                        </option>
                                    @endforeach
                                </select>
                                <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">Filter berdasarkan group
                                    customer</p>
                            </div>
                        </div>
                    </div>

                    <div
                        class="flex flex-wrap items-center justify-end space-x-0 space-y-2 sm:space-x-2 sm:space-y-0 mt-6">
                        @if (request()->has('customer_id') ||
                                request()->has('start_date') ||
                                request()->has('end_date') ||
                                (request()->has('status_pembayaran_filter') && request('status_pembayaran_filter') != 'all') ||
                                request()->has('sales_id') ||
                                request()->has('customer_group'))
                            <a href="{{ route('keuangan.piutang-usaha.index') }}"
                                class="px-3 py-1.5 bg-white dark:bg-gray-700 border border-gray-300 dark:border-gray-600 text-gray-700 dark:text-gray-200 text-xs font-medium rounded-md hover:bg-gray-50 dark:hover:bg-gray-600 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-gray-500 transition-all duration-200 shadow-sm w-full sm:w-auto justify-center flex items-center group">
                                <span class="flex items-center gap-1">
                                    <svg xmlns="http://www.w3.org/2000/svg"
                                        class="h-3.5 w-3.5 text-gray-500 group-hover:text-red-500 transition-colors"
                                        fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                    <span>Reset Filter</span>
                                </span>
                            </a>
                        @endif
                        <button type="submit"
                            class="px-4 py-2 bg-primary-600 border border-transparent rounded-lg text-sm font-medium text-white shadow-sm hover:bg-primary-700 focus:ring-2 focus:ring-primary-500 focus:ring-offset-1 transition-colors duration-200 dark:bg-primary-700 dark:hover:bg-primary-600 w-full sm:w-auto justify-center flex items-center">
                            <span class="flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none"
                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                </svg>
                                <span>Terapkan Filter</span>
                            </span>
                        </button>
                    </div>
                </form>
            </div>

            {{-- Table Container --}}
            <div class="relative px-1 sm:px-3 pb-6">
                {{-- Active Filters Summary --}}
                @if (request('customer_id') ||
                        request('start_date') ||
                        request('end_date') ||
                        (request('status_pembayaran_filter') && request('status_pembayaran_filter') != 'all') ||
                        request('sales_id') ||
                        request('customer_group'))
                    <div
                        class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-3 mb-4 mt-4 mx-2">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between">
                            <div class="flex flex-col sm:flex-row items-start sm:items-center">
                                <div class="flex items-center mb-2 sm:mb-0">
                                    <svg class="w-5 h-5 text-blue-500 dark:text-blue-400 mr-2 flex-shrink-0"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z">
                                        </path>
                                    </svg>
                                    <span class="text-sm font-medium text-blue-700 dark:text-blue-300">Filter
                                        Aktif:</span>
                                </div>
                                <div class="flex flex-wrap gap-2 sm:ml-3 max-w-2xl">
                                    @if (request('customer_id'))
                                        @php
                                            $selectedCustomer = $customers->firstWhere('id', request('customer_id'));
                                            $customerName = $selectedCustomer
                                                ? $selectedCustomer->kode_customer . ' - ' . $selectedCustomer->nama
                                                : 'Customer';
                                        @endphp
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-blue-100 dark:bg-blue-800 text-blue-800 dark:text-blue-200">
                                            <svg class="w-3.5 h-3.5 mr-1 text-blue-600 dark:text-blue-300"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">
                                                </path>
                                            </svg>
                                            <span class="font-semibold mr-1">Customer:</span> {{ $customerName }}
                                        </span>
                                    @endif

                                    @if (request('start_date') || request('end_date'))
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-blue-100 dark:bg-blue-800 text-blue-800 dark:text-blue-200">
                                            <svg class="w-3.5 h-3.5 mr-1 text-blue-600 dark:text-blue-300"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z">
                                                </path>
                                            </svg>
                                            <span class="font-semibold mr-1">Periode:</span>
                                            {{ request('start_date') ? \Carbon\Carbon::parse(request('start_date'))->format('d/m/Y') : 'Awal' }}
                                            -
                                            {{ request('end_date') ? \Carbon\Carbon::parse(request('end_date'))->format('d/m/Y') : 'Akhir' }}
                                        </span>
                                    @endif

                                    @if (request('status_pembayaran_filter') && request('status_pembayaran_filter') != 'all')
                                        @php
                                            $statusMap = [
                                                'belum_bayar' => [
                                                    'text' => 'Belum Bayar',
                                                    'icon' =>
                                                        '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>',
                                                ],
                                                'sebagian' => [
                                                    'text' => 'Lunas Sebagian',
                                                    'icon' =>
                                                        '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 8h6m-5 0a3 3 0 110 6H9l3 3m-3-6h6m6 1a9 9 0 11-18 0 9 9 0 0118 0z"></path>',
                                                ],
                                                'lunas' => [
                                                    'text' => 'Lunas',
                                                    'icon' =>
                                                        '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>',
                                                ],
                                                'jatuh_tempo' => [
                                                    'text' => 'Jatuh Tempo',
                                                    'icon' =>
                                                        '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>',
                                                ],
                                            ];
                                            $status = $statusMap[request('status_pembayaran_filter')] ?? [
                                                'text' => 'Status',
                                                'icon' =>
                                                    '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>',
                                            ];
                                        @endphp
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-blue-100 dark:bg-blue-800 text-blue-800 dark:text-blue-200">
                                            <svg class="w-3.5 h-3.5 mr-1 text-blue-600 dark:text-blue-300"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                xmlns="http://www.w3.org/2000/svg">
                                                {!! $status['icon'] !!}
                                            </svg>
                                            <span class="font-semibold mr-1">Status:</span> {{ $status['text'] }}
                                        </span>
                                    @endif

                                    @if (request('sales_id'))
                                        @php
                                            $selectedSales = collect($salesUsers)->firstWhere(
                                                'id',
                                                request('sales_id'),
                                            );
                                            $salesName = $selectedSales ? $selectedSales['name'] : 'Sales';
                                        @endphp
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-blue-100 dark:bg-blue-800 text-blue-800 dark:text-blue-200">
                                            <svg class="w-3.5 h-3.5 mr-1 text-blue-600 dark:text-blue-300"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z">
                                                </path>
                                            </svg>
                                            <span class="font-semibold mr-1">Sales:</span> {{ $salesName }}
                                        </span>
                                    @endif

                                    @if (request('customer_group'))
                                        <span
                                            class="inline-flex items-center px-2.5 py-1 text-xs font-medium rounded-full bg-blue-100 dark:bg-blue-800 text-blue-800 dark:text-blue-200">
                                            <svg class="w-3.5 h-3.5 mr-1 text-blue-600 dark:text-blue-300"
                                                fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                                xmlns="http://www.w3.org/2000/svg">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                    d="M17 20h5v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2h5M9 12a4 4 0 100-8 4 4 0 000 8z">
                                                </path>
                                            </svg>
                                            <span class="font-semibold mr-1">Group:</span>
                                            {{ request('customer_group') }}
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <a href="{{ route('keuangan.piutang-usaha.index') }}"
                                class="mt-2 sm:mt-0 text-xs text-blue-600 dark:text-blue-400 hover:text-blue-800 dark:hover:text-blue-300 flex items-center group transition-colors">
                                <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"></path>
                                </svg>
                                <span class="group-hover:underline">Hapus Semua Filter</span>
                            </a>
                        </div>
                    </div>
                @endif

                {{-- Table Header with Search and Actions --}}
                <div class="py-4 px-5 border-b border-gray-200 dark:border-gray-700">
                    <div class="flex flex-col sm:flex-row justify-between items-center">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-3 sm:mb-0 flex items-center">
                            <div class="bg-blue-100 dark:bg-blue-900/30 p-2 rounded-lg mr-3">
                                <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none"
                                    stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2z">
                                    </path>
                                </svg>
                            </div>
                            {{ __('Daftar Piutang Usaha (Invoice)') }}
                            <span
                                class="ml-2 text-sm font-normal text-gray-500 dark:text-gray-400">({{ $invoices->total() }}
                                data)</span>
                        </h3>
                        <div
                            class="flex flex-col sm:flex-row items-center space-y-2 sm:space-y-0 sm:space-x-2 w-full sm:w-auto">
                            <div class="relative w-full sm:w-auto">
                                <div class="absolute inset-y-0 left-0 flex items-center pl-3 pointer-events-none">
                                    <svg class="w-5 h-5 text-gray-400 dark:text-gray-500" fill="none"
                                        stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                                <input type="text" id="tableSearch"
                                    placeholder="Cari nomor invoice, BPP, customer, sales..."
                                    class="pl-10 pr-10 py-2.5 border border-gray-300 dark:border-gray-600 rounded-lg shadow-sm text-sm bg-white dark:bg-gray-700 text-gray-900 dark:text-white focus:ring-primary-500 focus:border-primary-500 block w-full sm:w-72 transition-all duration-200"
                                    aria-label="Pencarian invoice">
                                <div id="clearSearchBtn"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center cursor-pointer hidden"
                                    title="Hapus pencarian" aria-label="Hapus pencarian" role="button"
                                    tabindex="0">
                                    <svg class="w-4 h-4 text-gray-400 hover:text-gray-600 dark:text-gray-500 dark:hover:text-gray-300"
                                        fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M6 18L18 6M6 6l12 12"></path>
                                    </svg>
                                </div>
                            </div>
                        </div>
                        <div class="flex space-x-2">
                            <a href="{{ route(
                                'keuangan.piutang-usaha.export',
                                array_merge(request()->all(), [
                                    'sort' => $sortColumn,
                                    'direction' => $sortDirection,
                                ]),
                            ) }}"
                                class="inline-flex items-center px-3 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 w-full sm:w-auto justify-center transition-all duration-200">
                                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z">
                                    </path>
                                </svg>
                                {{ __('Export Excel') }}
                            </a>
                            <a href="{{ route(
                                'keuangan.piutang-usaha.pdf',
                                array_merge(request()->all(), [
                                    'sort' => $sortColumn,
                                    'direction' => $sortDirection,
                                ]),
                            ) }}"
                                class="inline-flex items-center px-3 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 w-full sm:w-auto justify-center transition-all duration-200"
                                target="_blank">
                                <svg class="w-4 h-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"
                                    xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z">
                                    </path>
                                </svg>
                                {{ __('Export PDF') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Table Content --}}
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700" id="piutangTable">
                    <thead class="bg-gray-50 dark:bg-gray-700/50">
                        <tr>
                            <th scope="col" class="px-3 py-3 text-center w-10">
                                <input type="checkbox" @change="toggleSelectAll($event)" title="Pilih Semua Tagihan Belum Lunas di Halaman Ini"
                                    class="rounded border-gray-300 dark:border-gray-600 text-primary-600 focus:ring-primary-500 h-4 w-4 cursor-pointer">
                            </th>
                            <th scope="col"
                                class="px-4 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                {{ __('No') }}
                            </th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-600/50">
                                <a href="{{ route(
                                    'keuangan.piutang-usaha.index',
                                    array_merge(request()->except(['sort', 'direction']), [
                                        'sort' => 'nomor',
                                        'direction' => $sortColumn === 'nomor' && $sortDirection === 'asc' ? 'desc' : 'asc',
                                    ]),
                                ) }}"
                                    class="flex items-center group">
                                    {{ __('Nomor Invoice') }}
                                    <span class="ml-1">
                                        @if ($sortColumn === 'nomor')
                                            @if ($sortDirection === 'asc')
                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                    class="h-4 w-4 text-primary-500" viewBox="0 0 20 20"
                                                    fill="currentColor">
                                                    <path fill-rule="evenodd"
                                                        d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z"
                                                        clip-rule="evenodd" />
                                                @else
                                                    <svg xmlns="http://www.w3.org/2000/svg"
                                                        class="h-4 w-4 text-primary-500" viewBox="0 0 20 20"
                                                        fill="currentColor">
                                                        <path fill-rule="evenodd"
                                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                            clip-rule="evenodd" />
                                            @endif
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                class="h-4 w-4 text-gray-400 group-hover:text-primary-400"
                                                viewBox="0 0 20 20" fill="currentColor">
                                                <path
                                                    d="M5 12a1 1 0 102 0V6.414l1.293 1.293a1 1 0 001.414-1.414l-3-3a1 1 0 00-1.414 0l-3 3a1 1 0 001.414 1.414L5 6.414V12zM15 8a1 1 0 10-2 0v5.586l-1.293-1.293a1 1 0 00-1.414 1.414l3 3a1 1 0 001.414 0l3-3a1 1 0 00-1.414-1.414L15 13.586V8z" />
                                            </svg>
                                        @endif
                                    </span>
                                </a>
                            </th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-600/50">
                                <a href="{{ route(
                                    'keuangan.piutang-usaha.index',
                                    array_merge(request()->except(['sort', 'direction']), [
                                        'sort' => 'tanggal',
                                        'direction' => $sortColumn === 'tanggal' && $sortDirection === 'asc' ? 'desc' : 'asc',
                                    ]),
                                ) }}"
                                    class="flex items-center group">
                                    {{ __('Tgl Invoice') }}
                                    <span class="ml-1">
                                        @if ($sortColumn === 'tanggal')
                                            @if ($sortDirection === 'asc')
                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                    class="h-4 w-4 text-primary-500" viewBox="0 0 20 20"
                                                    fill="currentColor">
                                                    <path fill-rule="evenodd"
                                                        d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z"
                                                        clip-rule="evenodd" />
                                                @else
                                                    <svg xmlns="http://www.w3.org/2000/svg"
                                                        class="h-4 w-4 text-primary-500" viewBox="0 0 20 20"
                                                        fill="currentColor">
                                                        <path fill-rule="evenodd"
                                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                            clip-rule="evenodd" />
                                            @endif
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                class="h-4 w-4 text-gray-400 group-hover:text-primary-400"
                                                viewBox="0 0 20 20" fill="currentColor">
                                                <path
                                                    d="M5 12a1 1 0 102 0V6.414l1.293 1.293a1 1 0 001.414-1.414l-3-3a1 1 0 00-1.414 0l-3 3a1 1 0 001.414 1.414L5 6.414V12zM15 8a1 1 0 10-2 0v5.586l-1.293-1.293a1 1 0 00-1.414 1.414l3 3a1 1 0 001.414 0l3-3a1 1 0 00-1.414-1.414L15 13.586V8z" />
                                            </svg>
                                        @endif
                                    </span>
                                </a>
                            </th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                {{ __('Customer') }}
                            </th>
                            <th scope="col"
                                class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                {{ __('Nomor SO') }} <span class="text-gray-400">(Ref)</span>
                            </th>
                            <th scope="col"
                                class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-600/50">
                                <a href="{{ route(
                                    'keuangan.piutang-usaha.index',
                                    array_merge(request()->except(['sort', 'direction']), [
                                        'sort' => 'total',
                                        'direction' => $sortColumn === 'total' && $sortDirection === 'asc' ? 'desc' : 'asc',
                                    ]),
                                ) }}"
                                    class="flex items-center justify-end group">
                                    {{ __('Total Invoice') }}
                                    <span class="ml-1">
                                        @if ($sortColumn === 'total')
                                            @if ($sortDirection === 'asc')
                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                    class="h-4 w-4 text-primary-500" viewBox="0 0 20 20"
                                                    fill="currentColor">
                                                    <path fill-rule="evenodd"
                                                        d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z"
                                                        clip-rule="evenodd" />
                                                @else
                                                    <svg xmlns="http://www.w3.org/2000/svg"
                                                        class="h-4 w-4 text-primary-500" viewBox="0 0 20 20"
                                                        fill="currentColor">
                                                        <path fill-rule="evenodd"
                                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                            clip-rule="evenodd" />
                                            @endif
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                class="h-4 w-4 text-gray-400 group-hover:text-primary-400"
                                                viewBox="0 0 20 20" fill="currentColor">
                                                <path
                                                    d="M5 12a1 1 0 102 0V6.414l1.293 1.293a1 1 0 001.414-1.414l-3-3a1 1 0 00-1.414 0l-3 3a1 1 0 001.414 1.414L5 6.414V12zM15 8a1 1 0 10-2 0v5.586l-1.293-1.293a1 1 0 00-1.414 1.414l3 3a1 1 0 001.414 0l3-3a1 1 0 00-1.414-1.414L15 13.586V8z" />
                                            </svg>
                                        @endif
                                    </span>
                                </a>
                            </th>
                            <th scope="col"
                                class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider"
                                title="Total pembayaran piutang + uang muka diterapkan">
                                {{ __('Total Pembayaran') }}
                            </th>
                            <th scope="col"
                                class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                {{ __('Sisa Piutang') }}
                            </th>
                            <th scope="col"
                                class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-600/50">
                                <a href="{{ route(
                                    'keuangan.piutang-usaha.index',
                                    array_merge(request()->except(['sort', 'direction']), [
                                        'sort' => 'jatuh_tempo',
                                        'direction' => $sortColumn === 'jatuh_tempo' && $sortDirection === 'asc' ? 'desc' : 'asc',
                                    ]),
                                ) }}"
                                    class="flex items-center justify-center group">
                                    {{ __('Jatuh Tempo') }}
                                    <span class="ml-1">
                                        @if ($sortColumn === 'jatuh_tempo')
                                            @if ($sortDirection === 'asc')
                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                    class="h-4 w-4 text-primary-500" viewBox="0 0 20 20"
                                                    fill="currentColor">
                                                    <path fill-rule="evenodd"
                                                        d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z"
                                                        clip-rule="evenodd" />
                                                @else
                                                    <svg xmlns="http://www.w3.org/2000/svg"
                                                        class="h-4 w-4 text-primary-500" viewBox="0 0 20 20"
                                                        fill="currentColor">
                                                        <path fill-rule="evenodd"
                                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                            clip-rule="evenodd" />
                                            @endif
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                class="h-4 w-4 text-gray-400 group-hover:text-primary-400"
                                                viewBox="0 0 20 20" fill="currentColor">
                                                <path
                                                    d="M5 12a1 1 0 102 0V6.414l1.293 1.293a1 1 0 001.414-1.414l-3-3a1 1 0 00-1.414 0l-3 3a1 1 0 001.414 1.414L5 6.414V12zM15 8a1 1 0 10-2 0v5.586l-1.293-1.293a1 1 0 00-1.414 1.414l3 3a1 1 0 001.414 0l3-3a1 1 0 00-1.414-1.414L15 13.586V8z" />
                                            </svg>
                                        @endif
                                    </span>
                                </a>
                            </th>
                            <th scope="col"
                                class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider cursor-pointer hover:bg-gray-100 dark:hover:bg-gray-600/50">
                                <a href="{{ route(
                                    'keuangan.piutang-usaha.index',
                                    array_merge(request()->except(['sort', 'direction']), [
                                        'sort' => 'status_pembayaran',
                                        'direction' => $sortColumn === 'status_pembayaran' && $sortDirection === 'asc' ? 'desc' : 'asc',
                                    ]),
                                ) }}"
                                    class="flex items-center justify-center group">
                                    {{ __('Status') }}
                                    <span class="ml-1">
                                        @if ($sortColumn === 'status_pembayaran')
                                            @if ($sortDirection === 'asc')
                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                    class="h-4 w-4 text-primary-500" viewBox="0 0 20 20"
                                                    fill="currentColor">
                                                    <path fill-rule="evenodd"
                                                        d="M14.707 12.707a1 1 0 01-1.414 0L10 9.414l-3.293 3.293a1 1 0 01-1.414-1.414l4-4a1 1 0 011.414 0l4 4a1 1 0 010 1.414z"
                                                        clip-rule="evenodd" />
                                                @else
                                                    <svg xmlns="http://www.w3.org/2000/svg"
                                                        class="h-4 w-4 text-primary-500" viewBox="0 0 20 20"
                                                        fill="currentColor">
                                                        <path fill-rule="evenodd"
                                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                            clip-rule="evenodd" />
                                            @endif
                                        @else
                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                class="h-4 w-4 text-gray-400 group-hover:text-primary-400"
                                                viewBox="0 0 20 20" fill="currentColor">
                                                <path
                                                    d="M5 12a1 1 0 102 0V6.414l1.293 1.293a1 1 0 001.414-1.414l-3-3a1 1 0 00-1.414 0l-3 3a1 1 0 001.414 1.414L5 6.414V12zM15 8a1 1 0 10-2 0v5.586l-1.293-1.293a1 1 0 00-1.414 1.414l3 3a1 1 0 001.414 0l3-3a1 1 0 00-1.414-1.414L15 13.586V8z" />
                                            </svg>
                                        @endif
                                    </span>
                                </a>
                            </th>
                            <th scope="col"
                                class="px-6 py-3 text-center text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                {{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($invoices as $index => $invoice)
                            @php
                                // Use accessor to ensure nota kredit is included in calculation
                                $daftarPembayaran = $invoice->daftarPembayaran();
                                $totalPayments = $daftarPembayaran->sum('jumlah');

                                // Add uang muka diterapkan to total payments
                                $totalUangMukaDiterapkan = $invoice->uangMukaAplikasi->sum('jumlah_aplikasi');
                                $totalPaymentsIncludingUangMuka = $totalPayments + $totalUangMukaDiterapkan;

                                $sisaPiutang = $invoice->sisa_piutang; // This accessor includes nota kredit

                                // Status display logic
                                $isOverdue =
                                    $invoice->jatuh_tempo &&
                                    \Carbon\Carbon::parse($invoice->jatuh_tempo)
                                        ->startOfDay()
                                        ->lt(\Carbon\Carbon::today()->startOfDay());

                                if ($sisaPiutang <= 0 && $invoice->status === 'lunas') {
                                    $statusText = 'Lunas';
                                    $statusClass =
                                        'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300';
                                } elseif ($isOverdue && $invoice->status !== 'lunas') {
                                    $statusText = 'Jatuh Tempo';
                                    $statusClass = 'bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300';
                                } elseif ($invoice->status === 'sebagian') {
                                    $statusText = 'Lunas Sebagian';
                                    $statusClass =
                                        'bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300';
                                } elseif ($invoice->status === 'belum_bayar') {
                                    $statusText = 'Belum Bayar';
                                    $statusClass =
                                        'bg-orange-100 dark:bg-orange-900/30 text-orange-800 dark:text-orange-300';
                                } elseif ($sisaPiutang <= 0) {
                                    $statusText = 'Lunas';
                                    $statusClass =
                                        'bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300';
                                } else {
                                    $statusText = ucfirst(str_replace('_', ' ', $invoice->status ?? 'Tidak Diketahui'));
                                    $statusClass = 'bg-gray-100 dark:bg-gray-700/50 text-gray-800 dark:text-gray-300';
                                }
                            @endphp
                            <tr
                                class="{{ $index % 2 == 0 ? '' : 'bg-gray-50 dark:bg-gray-800/50' }} hover:bg-gray-100 dark:hover:bg-gray-700/50 transition-colors duration-200">
                                <td class="px-3 py-4 whitespace-nowrap text-center">
                                    @if ($sisaPiutang > 0)
                                        <input type="checkbox"
                                            :checked="!!selectedInvoices[{{ $invoice->id }}]"
                                            @change="toggleInvoice('{{ $invoice->id }}', '{{ $invoice->customer_id }}', '{{ addslashes($invoice->customer->company ?? ($invoice->customer->nama ?? '-')) }}', '{{ $sisaPiutang }}')"
                                            class="invoice-checkbox rounded border-gray-300 dark:border-gray-600 text-primary-600 focus:ring-primary-500 h-4 w-4 cursor-pointer"
                                            value="{{ $invoice->id }}"
                                            data-customer-id="{{ $invoice->customer_id }}"
                                            data-customer-name="{{ $invoice->customer->company ?? ($invoice->customer->nama ?? '-') }}"
                                            data-sisa="{{ $sisaPiutang }}">
                                    @else
                                        <span class="text-gray-300 dark:text-gray-600 text-xs">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white">
                                    {{ $index + 1 }}</td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-sm font-medium text-primary-600 dark:text-primary-400 hover:text-primary-800 dark:hover:text-primary-300">
                                    <a href="{{ route('keuangan.pembayaran-piutang.create', ['invoice_id' => $invoice->id]) }}"
                                        target="_blank" class="hover:underline">{{ $invoice->nomor }}</a>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                    {{ \Carbon\Carbon::parse($invoice->tanggal)->format('d/m/Y') }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200">
                                    {{ $invoice->customer->company ?? $invoice->customer->nama }}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                    @if ($invoice->salesOrder)
                                        <a href="{{ route('penjualan.sales-order.show', $invoice->salesOrder->id) }}"
                                            target="_blank"
                                            class="hover:underline">{{ $invoice->salesOrder->nomor }}</a>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200 text-right">
                                    Rp {{ number_format($invoice->total ?? 0, 0, ',', '.') }}</td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-200 text-right">
                                    <div>Rp {{ number_format($totalPaymentsIncludingUangMuka, 0, ',', '.') }}</div>
                                    @if ($daftarPembayaran->isNotEmpty())
                                        <div class="text-[11px] text-gray-500 dark:text-gray-400 font-mono mt-0.5">
                                            {{ $daftarPembayaran->pluck('nomor')->filter()->implode(', ') }}
                                        </div>
                                    @endif
                                </td>
                                <td
                                    class="px-6 py-4 whitespace-nowrap text-sm font-medium text-right {{ $sisaPiutang > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-600 dark:text-green-400' }}">
                                    Rp {{ number_format($sisaPiutang, 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                    @if ($invoice->jatuh_tempo)
                                        @php
                                            $jatuhtempo = \Carbon\Carbon::parse($invoice->jatuh_tempo);
                                            $today = \Carbon\Carbon::now();
                                            $isOverdue = $jatuhtempo->isPast() && $statusText !== 'Lunas';
                                            $almostDue =
                                                !$isOverdue &&
                                                $jatuhtempo->isFuture() &&
                                                $jatuhtempo->diffInDays($today) <= 7 &&
                                                $statusText !== 'Lunas';

                                            // Calculate days and ensure it's an integer
                                            $daysLate = $isOverdue ? intval($jatuhtempo->diffInDays($today)) : 0;
                                            $daysRemaining = $almostDue ? intval($jatuhtempo->diffInDays($today)) : 0;
                                        @endphp
                                        <span
                                            class="{{ $isOverdue ? 'text-red-600 dark:text-red-400 font-bold' : ($almostDue ? 'text-yellow-600 dark:text-yellow-400 font-semibold' : 'text-gray-600 dark:text-gray-400') }}">
                                            {{ $jatuhtempo->format('d/m/Y') }}
                                            @if ($isOverdue)
                                                <span class="block text-xs text-red-600 dark:text-red-400">(Telat
                                                    {{ $daysLate }} hari)</span>
                                            @elseif($almostDue)
                                                <span
                                                    class="block text-xs text-yellow-600 dark:text-yellow-400">({{ $daysRemaining }}
                                                    hari lagi)</span>
                                            @endif
                                        </span>
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-center">
                                    @if ($statusText == 'Lunas')
                                        <span
                                            class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 dark:bg-green-900/30 text-green-800 dark:text-green-300">
                                            {{ __('Lunas') }}
                                        </span>
                                    @elseif($statusText == 'Lunas Sebagian')
                                        <span
                                            class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-yellow-100 dark:bg-yellow-900/30 text-yellow-800 dark:text-yellow-300">
                                            {{ __('Lunas Sebagian') }}
                                        </span>
                                    @elseif($statusText == 'Jatuh Tempo')
                                        <span
                                            class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 dark:bg-red-900/30 text-red-800 dark:text-red-300">
                                            {{ __('Jatuh Tempo') }}
                                        </span>
                                    @else
                                        {{-- Belum Bayar or other statuses --}}
                                        <span
                                            class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full bg-orange-100 dark:bg-orange-900/30 text-orange-800 dark:text-orange-300">
                                            {{ __($statusText) }} {{-- Display the actual status --}}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-center action-cell">
                                    <div class="flex justify-center space-x-1">
                                        <a href="{{ route('keuangan.piutang-usaha.show', $invoice->id) }}"
                                            class="inline-flex items-center justify-center h-8 w-8 rounded-lg hover:bg-blue-100 text-primary-600 dark:text-primary-400 dark:bg-primary-900/20 dark:hover:bg-primary-900/30 transition-colors border border-dashed border-primary-300"
                                            title="Lihat Detail Piutang Invoice">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                                fill="currentColor" class="w-4 h-4">
                                                <path d="M10 12.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z" />
                                                <path fill-rule="evenodd"
                                                    d="M.664 10.59a1.651 1.651 0 010-1.186A10.004 10.004 0 0110 3c4.257 0 7.893 2.66 9.336 6.41.147.381.146.804 0 1.186A10.004 10.004 0 0110 17c-4.257 0-7.893-2.66-9.336-6.41zM14 10a4 4 0 11-8 0 4 4 0 018 0z"
                                                    clip-rule="evenodd" />
                                            </svg>
                                        </a>

                                        <a href="{{ route('keuangan.pembayaran-piutang.create', ['invoice_id' => $invoice->id]) }}"
                                            class="inline-flex items-center justify-center h-8 w-8 rounded-lg hover:bg-gray-200 text-gray-600 dark:text-gray-400 dark:bg-gray-700/50 dark:hover:bg-gray-600/50 transition-colors border border-dashed border-gray-300 dark:border-gray-600"
                                            title="Bayar Piutang Invoice Ini">
                                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"
                                                fill="currentColor" class="w-4 h-4">
                                                <path fill-rule="evenodd"
                                                    d="M1 4a1 1 0 011-1h16a1 1 0 011 1v8a1 1 0 01-1 1H2a1 1 0 01-1-1V4zm12 4a3 3 0 11-6 0 3 3 0 016 0zM4 9a1 1 0 100-2 1 1 0 000 2zm13-1a1 1 0 11-2 0 1 1 0 012 0zM1.75 14.5a.75.75 0 000 1.5c4.417 0 8.693.603 12.749 1.73 1.111.309 2.251-.512 2.251-1.696v-.784a.75.75 0 00-1.5 0v.784a.272.272 0 01-.35.25A49.043 49.043 0 001.75 14.5z"
                                                    clip-rule="evenodd" />
                                            </svg>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" {{-- Adjusted colspan for checkbox --}}
                                    class="px-6 py-10 whitespace-nowrap text-center text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="h-10 w-10 text-gray-400 dark:text-gray-500 mb-2" fill="none"
                                            stroke="currentColor" viewBox="0 0 24 24"
                                            xmlns="http://www.w3.org/2000/svg">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                                d="M9.75 9.75l4.5 4.5m0-4.5l-4.5 4.5M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <p>{{ __('Tidak ada data piutang invoice') }}</p>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Gunakan filter di
                                            atas untuk mencari data</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-50 dark:bg-gray-700/50">
                        <tr>
                            <th colspan="8" {{-- Adjusted colspan for checkbox --}}
                                class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                                {{ __('Total Sisa Piutang (dari Invoice ditampilkan):') }}</th>
                            <th
                                class="px-6 py-3 text-right text-sm font-bold text-gray-800 dark:text-white uppercase tracking-wider">
                                Rp {{ number_format($totalSisaPiutangCurrent, 0, ',', '.') }}
                            </th>
                            <th colspan="3"></th> {{-- Adjusted colspan --}}
                        </tr>
                    </tfoot>
                </table>
            </div>

            <!-- Pagination -->
            <div
                class="px-6 py-3 bg-gray-50 dark:bg-gray-700/50 border-t border-gray-200 dark:border-gray-700 pagination-container">
                {{ $invoices->appends(request()->except('page'))->links() }}
            </div>

            <!-- Keterangan Footer -->
            <div class="px-6 py-2 bg-gray-50 dark:bg-gray-700/50 border-t border-gray-200 dark:border-gray-700">
                <p class="text-xs text-gray-500 dark:text-gray-400">
                    <span class="font-medium">*</span> Total Pembayaran = Pembayaran Piutang + Uang Muka Diterapkan
                </p>
            </div>
        </div>

        {{-- Floating Bulk Action Bar --}}
        <div x-show="getSelectedCount() > 0" x-cloak
            class="fixed bottom-6 left-1/2 transform -translate-x-1/2 z-50 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 shadow-2xl rounded-2xl p-4 flex flex-col sm:flex-row items-center gap-4 transition-all">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center justify-center bg-primary-100 dark:bg-primary-900/40 text-primary-700 dark:text-primary-300 font-bold px-3 py-1 rounded-full text-xs">
                    <span x-text="getSelectedCount()"></span>&nbsp;Invoice Dipilih
                </span>
                <div class="text-sm font-semibold text-gray-800 dark:text-gray-200">
                    Total Piutang: <span class="text-red-600 dark:text-red-400 font-mono font-bold" x-text="'Rp ' + formatRupiah(getSelectedTotal())"></span>
                </div>
            </div>

            <template x-if="!isSingleCustomer()">
                <div class="text-xs text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/30 px-3 py-1.5 rounded-lg border border-amber-200 dark:border-amber-800">
                    Invoice berasal dari <strong x-text="getUniqueCustomers().length"></strong> customer berbeda. Pilih invoice dari 1 customer yang sama untuk pembayaran sekaligus.
                </div>
            </template>

            <div class="flex items-center gap-2">
                <button type="button" @click="selectedInvoices = {}"
                    class="px-3 py-1.5 text-xs text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
                    Batal
                </button>
                <button type="button" @click="goToBatchPayment()"
                    :disabled="!isSingleCustomer()"
                    class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded-xl text-sm font-semibold shadow transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-1.5">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    Bayar Invoice Terpilih
                </button>
            </div>
        </div>
    </div>
    </div>

    @push('scripts')
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                // Initialize Select2
                $('.select2-basic').select2({
                    placeholder: "-- Pilih --",
                    allowClear: true,
                    width: '100%'
                });

                const searchInput = document.getElementById('tableSearch');
                // const table = document.getElementById('piutangTable'); // table variable is not directly used by top-level logic after this
                const clearSearchBtn = document.getElementById('clearSearchBtn');
                const filterForm = document.getElementById('piutangFilterForm');

                // These are the main containers in index.blade.php whose content will be updated
                const tableContainer = document.getElementById('piutangTable')?.closest('.overflow-x-auto');
                const paginationContainer = document.querySelector('.pagination-container');

                function handleAjaxLinkClick(event, linkUrl) {
                    event.preventDefault();
                    const url = `${linkUrl}${linkUrl.includes('?') ? '&' : '?'}ajax=1`;

                    if (!tableContainer) {
                        console.error("Main table container not found for AJAX update.");
                        return;
                    }

                    tableContainer.style.opacity = '0.5';
                    if (paginationContainer) paginationContainer.style.opacity = '0.5';

                    fetch(url, {
                            method: 'GET',
                            headers: {
                                'X-Requested-With': 'XMLHttpRequest'
                            }
                        })
                        .then(response => response.text())
                        .then(html => {
                            const parser = new DOMParser();
                            const doc = parser.parseFromString(html, 'text/html');

                            // Update table content from the partial
                            const newTableContentWrapper = doc.querySelector('.overflow-x-auto');
                            if (newTableContentWrapper && tableContainer) {
                                tableContainer.innerHTML = newTableContentWrapper.innerHTML;
                            }

                            // Update pagination content from the partial
                            const newPaginationContentWrapper = doc.querySelector('.pagination-container');
                            if (newPaginationContentWrapper && paginationContainer) {
                                paginationContainer.innerHTML = newPaginationContentWrapper.innerHTML;
                            } else if (paginationContainer) {
                                paginationContainer.innerHTML = '';
                            }

                            history.pushState({}, '', linkUrl); // Use the original link URL for history

                            // Re-initialize functionalities for the new content
                            initializeTableSearch();
                            initializePaginationLinks();
                            initializeSortableHeaderLinks();
                        })
                        .catch(error => console.error('Error fetching AJAX data:', error))
                        .finally(() => {
                            if (tableContainer) tableContainer.style.opacity = '1';
                            if (paginationContainer) paginationContainer.style.opacity = '1';
                        });
                }

                if (filterForm && tableContainer) {
                    filterForm.addEventListener('submit', function(event) {
                        event.preventDefault();
                        const formData = new FormData(filterForm);
                        const params = new URLSearchParams(formData);
                        params.append('ajax', '1'); // Ensure backend knows it's AJAX
                        const url = `${filterForm.action}?${params.toString()}`;

                        tableContainer.style.opacity = '0.5';
                        if (paginationContainer) paginationContainer.style.opacity = '0.5';

                        fetch(url, {
                                method: 'GET',
                                headers: {
                                    'X-Requested-With': 'XMLHttpRequest'
                                }
                            })
                            .then(response => response.text())
                            .then(html => {
                                const parser = new DOMParser();
                                const doc = parser.parseFromString(html, 'text/html');

                                const newTableContentWrapper = doc.querySelector('.overflow-x-auto');
                                if (newTableContentWrapper && tableContainer) {
                                    tableContainer.innerHTML = newTableContentWrapper.innerHTML;
                                }

                                const newPaginationContentWrapper = doc.querySelector('.pagination-container');
                                if (newPaginationContentWrapper && paginationContainer) {
                                    paginationContainer.innerHTML = newPaginationContentWrapper.innerHTML;
                                } else if (paginationContainer) {
                                    paginationContainer.innerHTML = '';
                                }

                                // Clean URL for browser history (remove ajax=1)
                                const displayUrl =
                                    `${filterForm.action}?${params.toString().replace(/&?ajax=1&?/, '').replace(/ajax=1$/, '')}`;
                                history.pushState({}, '', displayUrl);

                                initializeTableSearch();
                                initializePaginationLinks();
                                initializeSortableHeaderLinks(); // Add this call
                            })
                            .catch(error => {
                                console.error('Error fetching filtered data:', error);
                            })
                            .finally(() => {
                                if (tableContainer) tableContainer.style.opacity = '1';
                                if (paginationContainer) paginationContainer.style.opacity = '1';
                            });
                    });
                }

                let searchTimeout = null;

                function initializeTableSearch() {
                    const currentSearchInput = document.getElementById('tableSearch');
                    const currentClearSearchBtn = document.getElementById('clearSearchBtn');

                    if (!currentSearchInput || !currentClearSearchBtn) return;

                    function toggleClearButton() {
                        if (currentSearchInput.value.trim().length > 0) {
                            currentClearSearchBtn.classList.remove('hidden');
                        } else {
                            currentClearSearchBtn.classList.add('hidden');
                        }
                    }

                    function performServerSearch(immediate = false) {
                        const searchTerm = currentSearchInput.value.trim();

                        if (searchTimeout) clearTimeout(searchTimeout);

                        const executeSearch = () => {
                            const hiddenSearch = document.getElementById('hiddenSearchInput');
                            if (hiddenSearch) hiddenSearch.value = searchTerm;

                            const filterForm = document.getElementById('piutangFilterForm');
                            if (!filterForm) return;

                            const formData = new FormData(filterForm);
                            if (searchTerm) {
                                formData.set('search', searchTerm);
                            } else {
                                formData.delete('search');
                            }

                            const params = new URLSearchParams(formData);
                            params.append('ajax', '1');

                            const url = `${filterForm.action}?${params.toString()}`;

                            const tableContainer = document.getElementById('piutangTable')?.closest('.overflow-x-auto');
                            const paginationContainer = document.querySelector('.pagination-container');

                            if (tableContainer) tableContainer.style.opacity = '0.5';
                            if (paginationContainer) paginationContainer.style.opacity = '0.5';

                            fetch(url, {
                                    method: 'GET',
                                    headers: {
                                        'X-Requested-With': 'XMLHttpRequest'
                                    }
                                })
                                .then(response => response.text())
                                .then(html => {
                                    const parser = new DOMParser();
                                    const doc = parser.parseFromString(html, 'text/html');

                                    const newTableWrapper = doc.querySelector('.overflow-x-auto');
                                    if (newTableWrapper && tableContainer) {
                                        tableContainer.innerHTML = newTableWrapper.innerHTML;
                                    }

                                    const newPaginationWrapper = doc.querySelector('.pagination-container');
                                    if (newPaginationWrapper && paginationContainer) {
                                        paginationContainer.innerHTML = newPaginationWrapper.innerHTML;
                                    } else if (paginationContainer) {
                                        paginationContainer.innerHTML = '';
                                    }

                                    const displayUrl =
                                        `${filterForm.action}?${params.toString().replace(/&?ajax=1&?/, '').replace(/ajax=1$/, '')}`;
                                    history.pushState({}, '', displayUrl);

                                    initializeTableSearch();
                                    initializePaginationLinks();
                                    initializeSortableHeaderLinks();
                                })
                                .catch(error => console.error('Error performing search:', error))
                                .finally(() => {
                                    if (tableContainer) tableContainer.style.opacity = '1';
                                    if (paginationContainer) paginationContainer.style.opacity = '1';
                                });
                        };

                        if (immediate) {
                            executeSearch();
                        } else {
                            searchTimeout = setTimeout(executeSearch, 400);
                        }
                    }

                    function clearSearch() {
                        const input = document.getElementById('tableSearch');
                        if (input) input.value = '';
                        toggleClearButton();
                        performServerSearch(true);
                    }

                    if (currentSearchInput.dataset.searchInitialized) {
                        toggleClearButton();
                        return;
                    }
                    currentSearchInput.dataset.searchInitialized = 'true';

                    currentSearchInput.addEventListener('input', function() {
                        toggleClearButton();
                        performServerSearch(false);
                    });

                    currentSearchInput.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter') {
                            e.preventDefault();
                            performServerSearch(true);
                        } else if (e.key === 'Escape') {
                            clearSearch();
                        }
                    });

                    currentClearSearchBtn.addEventListener('click', clearSearch);
                    currentClearSearchBtn.addEventListener('keydown', function(e) {
                        if (e.key === 'Enter' || e.key === ' ') {
                            e.preventDefault();
                            clearSearch();
                        }
                    });

                    toggleClearButton();
                }

                function initializePaginationLinks() {
                    if (!paginationContainer) return;
                    // Corrected selector for pagination links based on partial's structure
                    const paginationLinks = paginationContainer.querySelectorAll('a.pagination-link');
                    paginationLinks.forEach(link => {
                        link.addEventListener('click', function(event) {
                            handleAjaxLinkClick(event, this.href);
                        });
                    });
                }

                function initializeSortableHeaderLinks() {
                    if (!tableContainer) return;
                    const currentTable = tableContainer.querySelector('#piutangTable');
                    if (!currentTable) return;

                    const headerLinks = currentTable.querySelectorAll('thead th a');
                    headerLinks.forEach(link => {
                        link.addEventListener('click', function(event) {
                            handleAjaxLinkClick(event, this.href);
                        });
                    });
                }

                // Initial calls
                initializeTableSearch();
                initializePaginationLinks();
                initializeSortableHeaderLinks(); // Add this initial call
            });
        </script>
        <!-- Select2 JS -->
        <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
        <script>
            $(document).ready(function() {
                function formatCustomerOption(customer) {
                    if (!customer.id) {
                        return customer.text;
                    }
                    var $customer = $(customer.element);
                    var kode = $customer.data('kode') || '';
                    var name = $customer.data('name') || '';
                    return $(
                        '<div class="flex flex-col py-1">' +
                        '<div class="font-normal text-gray-900 dark:text-white text-sm">' + kode + ' - ' + name +
                        '</div>' +
                        '</div>'
                    );
                }

                function formatCustomerSelection(customer) {
                    if (!customer.id) {
                        return '-- Semua Customer --';
                    }
                    var $customer = $(customer.element);
                    var kode = $customer.data('kode') || '';
                    var name = $customer.data('name') || '';
                    return kode + ' - ' + name;
                }

                // Format function for Sales dropdown
                function formatSalesOption(sales) {
                    if (!sales.id) {
                        return sales.text;
                    }
                    var $sales = $(sales.element);
                    var name = $sales.data('name') || '';
                    return $(
                        '<div class="py-1">' +
                        '<div class="font-normal text-gray-900 dark:text-white text-sm">' + name + '</div>' +
                        '</div>'
                    );
                }

                function formatSalesSelection(sales) {
                    if (!sales.id) {
                        return '-- Semua Sales --';
                    }
                    var $sales = $(sales.element);
                    var name = $sales.data('name') || '';
                    return name;
                }

                // Initialize Select2 for customer filter
                $('#customer_id').select2({
                    placeholder: '-- Semua Customer --',
                    allowClear: true,
                    width: '100%',
                    templateResult: formatCustomerOption,
                    templateSelection: formatCustomerSelection,
                    escapeMarkup: function(markup) {
                        return markup;
                    }
                });

                // Initialize Select2 for sales filter
                $('#sales_id').select2({
                    placeholder: '-- Semua Sales --',
                    allowClear: true,
                    width: '100%',
                    templateResult: formatSalesOption,
                    templateSelection: formatSalesSelection,
                    escapeMarkup: function(markup) {
                        return markup;
                    }
                });

                // Initialize Select2 for status pembayaran filter
                $('#status_pembayaran_filter').select2({
                    placeholder: '-- Semua Status --',
                    allowClear: true,
                    width: '100%',
                    minimumResultsForSearch: Infinity // Hide search box for simple dropdown
                });

                // Initialize Select2 for customer group filter
                $('#customer_group').select2({
                    placeholder: '-- Semua Group --',
                    allowClear: true,
                    width: '100%',
                    minimumResultsForSearch: Infinity // Hide search box for simple dropdown
                });

                // Toggle filter functionality
                let filtersVisible = true;
                $('#toggleFilters').on('click', function() {
                    filtersVisible = !filtersVisible;
                    const $filterContainer = $('#filterContainer');
                    const $toggleText = $('#toggleText');
                    const $icon = $(this).find('svg');

                    if (filtersVisible) {
                        $filterContainer.slideDown(300);
                        $toggleText.text('Sembunyikan Filter');
                        $icon.css('transform', 'rotate(0deg)');
                    } else {
                        $filterContainer.slideUp(300);
                        $toggleText.text('Tampilkan Filter');
                        $icon.css('transform', 'rotate(180deg)');
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
