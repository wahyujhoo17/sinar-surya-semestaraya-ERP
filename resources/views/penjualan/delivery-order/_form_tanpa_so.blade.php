{{-- Form Delivery Order tanpa Sales Order. $deliveryOrder null saat membuat baru. --}}
@php
    $salesOrder = null;
    $permintaanBarang = null;

    if (old('produk_id')) {
        // Kembali dari gagal validasi: tampilkan lagi isian terakhir
        $initialItems = collect(old('produk_id'))->map(
            fn($produkId, $i) => [
                'delivery_order_detail_id' => old("delivery_order_detail_id.$i"),
                'produk_id' => $produkId,
                'produk_nama' => $produks->firstWhere('id', (int) $produkId)?->nama ?? '',
                'quantity' => old("quantity.$i"),
                'satuan_id' => old("satuan_id.$i"),
                'keterangan' => old("keterangan.$i"),
                'is_bundle_item' => (bool) old("is_bundle_item.$i"),
                'bundle_name' => old("bundle_name.$i"),
            ],
        )->values();
    } elseif ($deliveryOrder) {
        $initialItems = $deliveryOrder->details->map(
            fn($detail) => [
                'delivery_order_detail_id' => $detail->id,
                'produk_id' => $detail->produk_id,
                'produk_nama' => $detail->produk->nama ?? '',
                'quantity' => (float) $detail->quantity,
                'satuan_id' => $detail->satuan_id,
                'keterangan' => $detail->keterangan,
                'is_bundle_item' => (bool) $detail->is_bundle_item,
                'bundle_name' => $detail->bundle_name,
            ],
        )->values();
    } else {
        $initialItems = collect();
    }
@endphp

<div class="do-form max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <form id="formDeliveryOrder" method="POST" novalidate
        action="{{ $deliveryOrder ? route('penjualan.delivery-order.update', $deliveryOrder->id) : route('penjualan.delivery-order.store') }}">
        @csrf
        @if ($deliveryOrder)
            @method('PUT')
        @endif

        @include('penjualan.delivery-order._form_header', ['withSo' => false])

        <section
            class="mb-6 rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
            <div
                class="px-5 py-3 flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Barang dikirim</h2>
                <div class="flex gap-2">
                    <button type="button" id="btnOpenBundleModal"
                        class="px-3 py-1.5 rounded-lg text-sm font-medium border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tambah paket
                    </button>
                    <button type="button" id="btnAddItem"
                        class="px-3 py-1.5 rounded-lg text-sm font-medium border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                        Tambah produk
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] table-fixed text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/40">
                        <tr
                            class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            <th scope="col" class="px-5 py-3 text-left">Produk</th>
                            <th scope="col" class="px-3 py-3 text-right w-24">Stok</th>
                            <th scope="col" class="px-3 py-3 text-left w-36">Dikirim</th>
                            <th scope="col" class="px-3 py-3 text-left w-32">Satuan</th>
                            <th scope="col" class="px-3 py-3 text-left w-60">Keterangan</th>
                            <th scope="col" class="px-3 py-3 w-14"><span class="sr-only">Hapus</span></th>
                        </tr>
                    </thead>
                    <tbody id="productTableBody" class="divide-y divide-gray-100 dark:divide-gray-700"></tbody>
                </table>
            </div>
        </section>

        @include('penjualan.delivery-order._form_actions')
    </form>

    {{-- Pilih paket --}}
    <div id="bundleModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog"
        aria-modal="true" aria-labelledby="bundleModalTitle">
        <div class="absolute inset-0 bg-gray-900/50" data-close-bundle></div>
        <div class="relative w-full max-w-md rounded-xl bg-white dark:bg-gray-800 shadow-xl">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
                <h2 id="bundleModalTitle" class="text-base font-semibold text-gray-900 dark:text-white">Tambah paket</h2>
            </div>
            <div class="p-5 space-y-4">
                <div>
                    <label for="bundle_select"
                        class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1.5">Paket</label>
                    <select id="bundle_select" class="w-full">
                        <option value=""></option>
                        @foreach ($bundles as $bundle)
                            <option value="{{ $bundle->id }}">{{ $bundle->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="bundle_quantity"
                        class="block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1.5">Jumlah paket</label>
                    <input type="number" id="bundle_quantity" min="1" value="1"
                        class="block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm focus:border-primary-500 focus:ring-primary-500">
                </div>
            </div>
            <div class="px-5 py-4 flex justify-end gap-3 border-t border-gray-100 dark:border-gray-700">
                <button type="button" data-close-bundle
                    class="px-4 py-2 rounded-lg text-sm font-medium border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
                    Batal
                </button>
                <button type="button" id="btnConfirmBundle"
                    class="px-4 py-2 rounded-lg text-sm font-medium bg-primary-600 hover:bg-primary-700 text-white shadow-sm disabled:opacity-60 transition-colors">
                    Tambahkan
                </button>
            </div>
        </div>
    </div>

    {{-- Pilihan yang disalin ke setiap baris barang --}}
    <template id="produkOptions">
        <option value=""></option>
        @foreach ($produks as $produk)
            <option value="{{ $produk->id }}" data-satuan="{{ $produk->satuan_id }}">{{ $produk->kode }} - {{ $produk->nama }}</option>
        @endforeach
    </template>
    <template id="satuanOptions">
        @foreach ($satuans as $satuan)
            <option value="{{ $satuan->id }}">{{ $satuan->nama }}</option>
        @endforeach
    </template>
</div>

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(function() {
            const F = window.DOForm;
            const initialItems = @json($initialItems);
            const $body = $('#productTableBody');
            const inputClass =
                'block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm py-1.5 focus:border-primary-500 focus:ring-primary-500';

            let stocks = {}; // produk_id => 'loading' | 'error' | angka
            let stockRequest = null;

            F.initSelects();
            $('#bundle_select').select2({
                width: '100%',
                placeholder: 'Pilih paket',
                dropdownParent: $('#bundleModal')
            });

            /* ---------- Baris barang ---------- */

            const rows = () => $body.children('tr[data-row]');
            const productOf = row => $(row).find('[name="produk_id[]"]').val();

            function toggleEmptyState() {
                $body.children('[data-empty]').remove();
                if (rows().length) return;
                $body.html(`
                    <tr data-empty>
                        <td colspan="6" class="px-5 py-12 text-center">
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-200">Belum ada barang</p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Tambahkan produk satuan atau paket.</p>
                        </td>
                    </tr>`);
            }

            function addRow(item = {}) {
                const isBundle = !!item.is_bundle_item;
                const $row = $(`
                    <tr data-row class="align-top">
                        <td class="px-5 py-2">
                            <input type="hidden" name="delivery_order_detail_id[]" value="${F.esc(item.delivery_order_detail_id)}">
                            <input type="hidden" name="is_bundle_item[]" value="${isBundle ? 1 : 0}">
                            <input type="hidden" name="bundle_name[]" value="${F.esc(item.bundle_name)}">
                            ${isBundle ? `
                                <input type="hidden" name="produk_id[]" value="${F.esc(item.produk_id)}">
                                <p data-nama class="pt-1 font-medium text-gray-900 dark:text-white">${F.esc(item.produk_nama)}</p>
                                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">${F.esc(F.paket(item.bundle_name))}</p>` : `
                                <select name="produk_id[]" class="w-full" aria-label="Produk"></select>`}
                        </td>
                        <td class="px-3 py-3.5 text-right tabular-nums" data-stock></td>
                        <td class="px-3 py-2">
                            <input type="number" name="quantity[]" value="${F.plain(item.quantity)}" min="0" step="any"
                                aria-label="Jumlah dikirim" class="qty-input text-right tabular-nums ${inputClass}">
                            <p data-qty-message class="mt-1 text-xs hidden"></p>
                        </td>
                        <td class="px-3 py-2">
                            <select name="satuan_id[]" aria-label="Satuan" class="${inputClass}"></select>
                        </td>
                        <td class="px-3 py-2">
                            <input type="text" name="keterangan[]" value="${F.esc(item.keterangan)}" placeholder="Opsional"
                                aria-label="Keterangan" class="${inputClass}">
                        </td>
                        <td class="px-3 py-2 text-center">
                            <button type="button" data-remove title="Hapus barang" aria-label="Hapus barang"
                                class="p-1.5 rounded-lg text-gray-400 hover:text-red-600 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </td>
                    </tr>`);

                const $satuan = $row.find('[name="satuan_id[]"]').html($('#satuanOptions').html());
                $body.children('[data-empty]').remove();
                $body.append($row);

                if (!isBundle) {
                    const $produk = $row.find('select[name="produk_id[]"]').html($('#produkOptions').html());
                    $produk.val(item.produk_id || '').select2({
                        width: '100%',
                        placeholder: 'Pilih produk'
                    }).on('change', function() {
                        const satuanId = $(this).find(':selected').data('satuan');
                        if (satuanId) $satuan.val(satuanId);
                        loadStock();
                    });
                }
                if (item.satuan_id) $satuan.val(item.satuan_id);
                refreshRows();
                return $row;
            }

            // Mengembalikan pesan kesalahan jumlah untuk satu baris, atau string kosong
            function qtyError(row) {
                const qty = F.num($(row).find('.qty-input').val());
                const stock = stocks[productOf(row)];
                if (qty < 0) return 'Tidak boleh kurang dari 0';
                if (qty > 0 && typeof stock === 'number' && qty > stock) {
                    return stock <= 0 ? 'Stok kosong' : `Melebihi stok (${F.fmt(stock)})`;
                }
                return '';
            }

            function refreshRows() {
                rows().each(function() {
                    const message = qtyError(this);
                    $(this).find('[data-stock]').html(F.stockHtml(stocks[productOf(this)], F.num($(this).find(
                        '.qty-input').val())));
                    F.setQtyMessage($(this), message, message ? 'error' : null);
                });
            }

            function removeRows($rows) {
                $rows.find('select.select2-hidden-accessible').select2('destroy');
                $rows.remove();
                toggleEmptyState();
            }

            $body.on('input', '.qty-input', refreshRows);

            $body.on('click', '[data-remove]', function() {
                const $row = $(this).closest('tr');
                if ($row.find('[name="is_bundle_item[]"]').val() !== '1') return removeRows($row);

                const bundleName = $row.find('[name="bundle_name[]"]').val();
                if (confirm(`Barang ini bagian dari ${F.paket(bundleName)}. Hapus seluruh isi paket?`)) {
                    removeRows(rows().filter((_, row) => $(row).find('[name="bundle_name[]"]').val() ===
                        bundleName));
                }
            });

            /* ---------- Stok gudang ---------- */

            function loadStock() {
                if (stockRequest) stockRequest.abort();
                const gudangId = $('#gudang_id').val();
                const productIds = rows().get().map(productOf).filter(Boolean);
                stocks = {};
                if (!gudangId || !productIds.length) return refreshRows();

                productIds.forEach(id => stocks[id] = 'loading');
                refreshRows();

                stockRequest = F.fetchStock(gudangId, productIds).done(function(response) {
                    productIds.forEach(id => stocks[id] = F.num(response.stocks[id]));
                    refreshRows();
                }).fail(function(xhr, status) {
                    if (status === 'abort') return;
                    productIds.forEach(id => stocks[id] = 'error');
                    refreshRows();
                    notify('Stok gudang gagal dimuat. Klik "Muat ulang" pada kolom stok.', 'error', 'Stok');
                });
            }

            $('#gudang_id').on('change', loadStock);
            $body.on('click', '[data-retry-stock]', loadStock);

            $('#customer_id').on('change', function() {
                if (!this.value) return $('#alamat_pengiriman').val('');
                $.getJSON(`/api/customers/${this.value}`).done(data => $('#alamat_pengiriman').val(data
                    .alamat_pengiriman || data.alamat || ''));
            });

            $('#btnAddItem').on('click', () => addRow());

            /* ---------- Paket ---------- */

            const toggleBundleModal = open => $('#bundleModal').toggleClass('hidden', !open).toggleClass('flex', open);

            $('#btnOpenBundleModal').on('click', function() {
                $('#bundle_select').val('').trigger('change');
                $('#bundle_quantity').val(1);
                toggleBundleModal(true);
            });
            $('[data-close-bundle]').on('click', () => toggleBundleModal(false));

            $('#btnConfirmBundle').on('click', function() {
                const bundleId = $('#bundle_select').val();
                const jumlah = Math.max(1, parseInt($('#bundle_quantity').val()) || 1);
                if (!bundleId) return notify('Pilih paket terlebih dahulu.', 'warning', 'Paket');

                const $button = $(this).prop('disabled', true).text('Memuat...');
                $.getJSON(`/penjualan/sales-order/get-bundle-data/${bundleId}`).done(function(data) {
                    // Baris kosong bawaan tidak diperlukan lagi
                    removeRows(rows().filter((_, row) => !productOf(row)));
                    data.items.forEach(item => addRow({
                        produk_id: item.produk_id,
                        produk_nama: item.produk_nama,
                        quantity: item.quantity * jumlah,
                        satuan_id: item.satuan_id,
                        keterangan: `Bagian dari ${F.paket(data.bundle.nama)}`,
                        is_bundle_item: true,
                        bundle_name: data.bundle.nama
                    }));
                    toggleEmptyState();
                    loadStock();
                    toggleBundleModal(false);
                }).fail(function(xhr) {
                    notify(xhr.responseJSON?.message || 'Isi paket gagal dimuat.', 'error', 'Paket');
                }).always(() => $button.prop('disabled', false).text('Tambahkan'));
            });

            /* ---------- Simpan ---------- */

            $('#formDeliveryOrder').on('submit', function(event) {
                const errors = F.validateFields({
                    nomor: 'Nomor DO',
                    tanggal: 'Tanggal',
                    gudang_id: 'Gudang asal',
                    customer_id: 'Customer',
                    alamat_pengiriman: 'Alamat pengiriman'
                });

                let total = 0;
                rows().each(function(index) {
                    const label = $(this).find('[data-nama]').text() || $(this).find(
                        'select[name="produk_id[]"] :selected').text().trim() || `Baris ${index + 1}`;
                    if (!productOf(this)) errors.push(`${label}: produk belum dipilih`);
                    const message = qtyError(this);
                    if (message) errors.push(`${label}: ${F.lowerFirst(message)}`);
                    total += Math.max(0, F.num($(this).find('.qty-input').val()));
                });

                if (!rows().length) {
                    errors.push('Belum ada barang yang dikirim');
                } else if (total <= 0) {
                    errors.push('Minimal satu barang harus memiliki jumlah dikirim lebih dari 0');
                }

                F.showErrors(errors);
                if (errors.length) {
                    event.preventDefault();
                    return;
                }
                F.lockSubmit();
            });

            /* ---------- Isi awal ---------- */

            if (initialItems.length) {
                initialItems.forEach(item => addRow(item));
                loadStock();
            } else {
                addRow();
            }
        });
    </script>
@endpush
