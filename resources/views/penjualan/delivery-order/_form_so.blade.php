{{-- Form Delivery Order dari Sales Order. $deliveryOrder null saat membuat baru. --}}
@php
    $salesOrder = $salesOrder ?? null;
    $permintaanBarang = $permintaanBarang ?? null;

    // Isian barang yang dikirim ulang setelah gagal validasi, dikunci dengan id detail SO
    $oldItems = [];
    if ($deliveryOrder) {
        foreach (old('items', []) as $item) {
            $oldItems[$item['sales_order_detail_id'] ?? ''] = $item;
        }
    } else {
        foreach (old('sales_order_detail_id', []) as $i => $detailId) {
            $oldItems[$detailId] = [
                'quantity' => old("quantity.$i"),
                'keterangan' => old("keterangan.$i"),
            ];
        }
    }

    $editItems = $deliveryOrder
        ? $deliveryOrder->details->map(
            fn($detail) => [
                'id' => $detail->sales_order_detail_id,
                'delivery_order_detail_id' => $detail->id,
                'produk_id' => $detail->produk_id,
                'produk_kode' => $detail->produk->kode ?? '-',
                'produk_nama' => $detail->produk->nama ?? '-',
                'satuan_id' => $detail->satuan_id,
                'satuan_nama' => $detail->satuan->nama ?? '',
                'quantity' => $detail->salesOrderDetail?->quantity ?? 0,
                'quantity_terkirim' => $detail->salesOrderDetail?->quantity_terkirim ?? 0,
                'quantity_sisa' =>
                    ($detail->salesOrderDetail?->quantity ?? 0) - ($detail->salesOrderDetail?->quantity_terkirim ?? 0),
                'is_bundle_item' => $detail->is_bundle_item,
                'bundle_name' => $detail->bundle_name,
                'dikirim' => $detail->quantity,
                'keterangan' => $detail->keterangan,
            ],
        )->values()
        : [];
@endphp

<div class="do-form max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">
    <form id="formDeliveryOrder" method="POST" novalidate
        action="{{ $deliveryOrder ? route('penjualan.delivery-order.update', $deliveryOrder->id) : route('penjualan.delivery-order.store') }}">
        @csrf
        @if ($deliveryOrder)
            @method('PUT')
        @endif
        @if ($permintaanBarang)
            <input type="hidden" name="permintaan_barang_id" value="{{ $permintaanBarang->id }}">
        @endif

        @include('penjualan.delivery-order._form_header', ['withSo' => true])

        <section
            class="mb-6 rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm overflow-hidden">
            <div
                class="px-5 py-4 flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 dark:border-gray-700">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Barang dikirim</h2>
                <p id="itemSummary" class="text-sm text-gray-500 dark:text-gray-400"></p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-700/40">
                        <tr
                            class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400 whitespace-nowrap">
                            <th scope="col" class="px-5 py-3 text-left">Produk</th>
                            <th scope="col" class="px-3 py-3 text-right w-20">Qty SO</th>
                            <th scope="col" class="px-3 py-3 text-right w-20">Terkirim</th>
                            <th scope="col" class="px-3 py-3 text-right w-20">Sisa</th>
                            <th scope="col" class="px-3 py-3 text-right w-20">Stok</th>
                            <th scope="col" class="px-3 py-3 text-left w-40">Dikirim</th>
                            <th scope="col" class="px-5 py-3 text-left w-52">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody id="productTableBody" class="divide-y divide-gray-100 dark:divide-gray-700"></tbody>
                </table>
            </div>
        </section>

        @include('penjualan.delivery-order._form_actions')
    </form>
</div>

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script>
        $(function() {
            const isEdit = @json((bool) $deliveryOrder);
            const oldItems = @json((object) $oldItems);
            const soDataUrl = @json(url('penjualan/delivery-order/get-sales-order-data'));
            const F = window.DOForm;

            let items = @json($editItems);
            let stocks = {}; // produk_id => 'loading' | 'error' | angka
            let soRequest = null;
            let stockRequest = null;

            const $body = $('#productTableBody');
            const inputClass =
                'block rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm py-1.5 focus:border-primary-500 focus:ring-primary-500';

            F.initSelects();

            /* ---------- Tabel barang ---------- */

            function showMessageRow(title, text = '') {
                $('#itemSummary').text('');
                $body.html(`
                    <tr>
                        <td colspan="7" class="px-5 py-12 text-center">
                            <p class="text-sm font-medium text-gray-700 dark:text-gray-200">${F.esc(title)}</p>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">${F.esc(text)}</p>
                        </td>
                    </tr>`);
            }

            // Nama input mengikuti format yang dibaca controller: store() per kolom, update() per baris
            function fieldName(field, index) {
                return isEdit ? `items[${index}][${field}]` : `${field}[${index}]`;
            }

            function rowHtml(item, index) {
                const sisa = F.num(item.quantity_sisa);
                const lunas = !isEdit && sisa <= 0;
                const hidden = (field, value) =>
                    `<input type="hidden" name="${fieldName(field, index)}" value="${F.esc(value)}">`;

                return `
                    <tr data-index="${index}" class="align-top ${lunas ? 'opacity-60' : ''}">
                        <td class="px-5 py-3">
                            <p class="font-medium text-gray-900 dark:text-white">${F.esc(item.produk_nama)}</p>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">${F.esc(item.produk_kode)}${item.is_bundle_item && item.bundle_name ? ` &middot; ${F.esc(F.paket(item.bundle_name))}` : ''}</p>
                            ${hidden('sales_order_detail_id', item.id)}
                            ${hidden('produk_id', item.produk_id)}
                            ${hidden('satuan_id', item.satuan_id)}
                            ${isEdit ? hidden('delivery_order_detail_id', item.delivery_order_detail_id) : ''}
                        </td>
                        <td class="px-3 py-3 text-right tabular-nums text-gray-700 dark:text-gray-200">${F.fmt(item.quantity)}</td>
                        <td class="px-3 py-3 text-right tabular-nums text-gray-500 dark:text-gray-400">${F.fmt(item.quantity_terkirim)}</td>
                        <td class="px-3 py-3 text-right tabular-nums font-medium text-gray-900 dark:text-white">${F.fmt(sisa)}</td>
                        <td class="px-3 py-3 text-right tabular-nums" data-stock></td>
                        <td class="px-3 py-2">
                            <div class="flex items-center gap-2">
                                <input type="number" name="${fieldName('quantity', index)}" value="${F.plain(item.dikirim)}"
                                    min="0" step="any" ${lunas ? 'readonly tabindex="-1"' : ''} aria-label="Jumlah dikirim ${F.esc(item.produk_nama)}"
                                    class="qty-input w-24 text-right tabular-nums ${inputClass}">
                                <span class="text-xs text-gray-500 dark:text-gray-400">${F.esc(item.satuan_nama)}</span>
                            </div>
                            <p data-qty-message class="mt-1 text-xs hidden"></p>
                        </td>
                        <td class="px-5 py-2">
                            <input type="text" name="${fieldName('keterangan', index)}" value="${F.esc(item.keterangan)}"
                                placeholder="Opsional" aria-label="Keterangan ${F.esc(item.produk_nama)}" class="w-full ${inputClass}">
                        </td>
                    </tr>`;
            }

            function renderItems() {
                if (!items.length) {
                    return showMessageRow('Tidak ada barang', isEdit ? 'Delivery Order ini belum memiliki barang.' :
                        'Sales Order ini tidak memiliki barang.');
                }
                $body.html(items.map(rowHtml).join(''));
                refreshRows();
            }

            // Mengembalikan { message, level } untuk satu barang
            function checkQty(item) {
                const qty = F.num(item.dikirim);
                const sisa = F.num(item.quantity_sisa);
                const stock = stocks[item.produk_id];

                if (qty < 0) return {
                    message: 'Tidak boleh kurang dari 0',
                    level: 'error'
                };
                if (qty > 0 && typeof stock === 'number' && qty > stock && (isEdit || stock < sisa)) return {
                    message: stock <= 0 ? 'Stok kosong' : `Melebihi stok (${F.fmt(stock)})`,
                    level: 'error'
                };
                if (qty > sisa) return {
                    message: `Melebihi sisa SO (${F.fmt(sisa)})`,
                    level: isEdit ? 'warning' : 'error'
                };
                if (!isEdit && sisa <= 0) return {
                    message: 'Sudah terkirim semua',
                    level: null
                };
                return {
                    message: '',
                    level: null
                };
            }

            function refreshRows() {
                let shipped = 0;
                $body.children('tr[data-index]').each(function() {
                    const item = items[this.dataset.index];
                    const check = checkQty(item);
                    if (F.num(item.dikirim) > 0) shipped++;
                    $(this).find('[data-stock]').html(F.stockHtml(stocks[item.produk_id], isEdit ? F.num(item
                        .dikirim) : F.num(item.quantity_sisa)));
                    F.setQtyMessage($(this), check.message, check.level);
                });
                $('#itemSummary').text(items.length ? `${shipped} dari ${items.length} barang akan dikirim` : '');
            }

            $body.on('input', '.qty-input', function() {
                const item = items[$(this).closest('tr').data('index')];
                item.dikirim = this.value;
                item.diubah = true;
                refreshRows();
            });

            /* ---------- Stok gudang ---------- */

            function loadStock() {
                if (stockRequest) stockRequest.abort();
                const gudangId = $('#gudang_id').val();
                stocks = {};
                if (!gudangId || !items.length) return refreshRows();

                items.forEach(item => stocks[item.produk_id] = 'loading');
                refreshRows();

                const request = stockRequest = F.fetchStock(gudangId, items.map(item => item.produk_id));
                request.done(function(response) {
                    items.forEach(item => stocks[item.produk_id] = F.num(response.stocks[item.produk_id]));
                    // Saat membuat baru, jumlah yang belum disentuh mengikuti stok yang tersedia
                    if (!isEdit) items.forEach(function(item, index) {
                        if (item.diubah) return;
                        item.dikirim = Math.max(0, Math.min(F.num(item.quantity_sisa), stocks[item
                            .produk_id]));
                        $body.find(`tr[data-index="${index}"] .qty-input`).val(F.plain(item.dikirim));
                    });
                    refreshRows();
                }).fail(function(xhr, status) {
                    if (status === 'abort') return;
                    items.forEach(item => stocks[item.produk_id] = 'error');
                    refreshRows();
                    notify('Stok gudang gagal dimuat. Klik "Muat ulang" pada kolom stok.', 'error', 'Stok');
                });
            }

            $('#gudang_id').on('change', loadStock);
            $body.on('click', '[data-retry-stock]', loadStock);

            /* ---------- Sales Order (hanya saat membuat baru) ---------- */

            function loadSalesOrder(fillHeader) {
                if (soRequest) soRequest.abort();
                const salesOrderId = $('#sales_order_id').val();
                items = [];

                if (!salesOrderId) {
                    return showMessageRow('Belum ada barang', 'Pilih Sales Order dan gudang asal untuk menampilkan barang.');
                }

                showMessageRow('Memuat barang...');
                soRequest = $.getJSON(`${soDataUrl}/${salesOrderId}`).done(function(response) {
                    const customer = response.customer || {};
                    if (fillHeader) {
                        $('#customer_id').val(customer.id).trigger('change');
                        $('#alamat_pengiriman').val(response.salesOrder.alamat_pengiriman || customer
                            .alamat_pengiriman || customer.alamat || '');
                        F.setFieldError('customer_id', '');
                        F.setFieldError('alamat_pengiriman', '');
                    }

                    items = (response.details || []).map(function(detail) {
                        const sisa = Math.max(0, F.num(detail.quantity_sisa));
                        const old = fillHeader ? null : oldItems[detail.id];
                        return {
                            ...detail,
                            quantity_sisa: sisa,
                            dikirim: old ? F.num(old.quantity) : sisa,
                            keterangan: old ? old.keterangan : '',
                            diubah: !!old || sisa <= 0
                        };
                    });
                    renderItems();
                    if (items.length) loadStock();
                }).fail(function(xhr, status) {
                    if (status === 'abort') return;
                    showMessageRow('Barang gagal dimuat', 'Pilih ulang Sales Order untuk mencoba lagi.');
                });
            }

            if (isEdit) {
                items.forEach(function(item) {
                    const old = oldItems[item.id];
                    if (!old) return;
                    item.dikirim = old.quantity;
                    item.keterangan = old.keterangan;
                });
                renderItems();
                loadStock();
            } else {
                $('#sales_order_id').on('change', () => loadSalesOrder(true));

                // Tanpa SO terpilih, alamat mengikuti customer
                $('#customer_id').on('change', function() {
                    if (!this.value || $('#sales_order_id').val()) return;
                    $.getJSON(`/api/customers/${this.value}`).done(data => $('#alamat_pengiriman').val(data
                        .alamat_pengiriman || data.alamat || ''));
                });

                // Alamat dan customer sudah diisi server, jangan ditimpa saat halaman dibuka
                loadSalesOrder(false);
            }

            /* ---------- Simpan ---------- */

            $('#formDeliveryOrder').on('submit', function(event) {
                const errors = F.validateFields({
                    nomor: 'Nomor DO',
                    tanggal: 'Tanggal',
                    gudang_id: 'Gudang asal',
                    sales_order_id: 'Sales Order',
                    customer_id: 'Customer',
                    alamat_pengiriman: 'Alamat pengiriman'
                });

                items.forEach(function(item) {
                    const check = checkQty(item);
                    if (check.level === 'error') {
                        errors.push(`${item.produk_nama}: ${F.lowerFirst(check.message)}`);
                    } else if (isEdit && F.num(item.dikirim) <= 0) {
                        errors.push(`${item.produk_nama}: jumlah dikirim harus lebih dari 0`);
                    }
                });

                if (!items.length) {
                    errors.push('Belum ada barang yang dikirim');
                } else if (!isEdit && !items.some(item => F.num(item.dikirim) > 0)) {
                    errors.push('Minimal satu barang harus memiliki jumlah dikirim lebih dari 0');
                }

                F.showErrors(errors);
                if (errors.length) {
                    event.preventDefault();
                    return;
                }
                F.lockSubmit();
            });
        });
    </script>
@endpush
