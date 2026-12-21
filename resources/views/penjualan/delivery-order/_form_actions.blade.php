{{-- Tombol di bawah form Delivery Order --}}
<div class="flex justify-end gap-3">
    <a href="{{ $deliveryOrder ? route('penjualan.delivery-order.show', $deliveryOrder->id) : route('penjualan.delivery-order.index') }}"
        class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
        Batal
    </a>
    <button type="submit" id="submitBtn"
        class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium bg-primary-600 hover:bg-primary-700 text-white shadow-sm disabled:opacity-60 disabled:cursor-not-allowed transition-colors">
        {{ $deliveryOrder ? 'Simpan perubahan' : 'Simpan Delivery Order' }}
    </button>
</div>

<script>
    // Fungsi bersama untuk form Delivery Order
    window.DOForm = {
        esc(value) {
            const div = document.createElement('div');
            div.textContent = value ?? '';
            return div.innerHTML.replace(/"/g, '&quot;');
        },

        num(value) {
            return parseFloat(value) || 0;
        },

        fmt(value) {
            return this.num(value).toLocaleString('id-ID', {
                maximumFractionDigits: 2
            });
        },

        // Nilai untuk input angka: 10.00 menjadi 10
        plain(value) {
            return String(Math.round(this.num(value) * 100) / 100);
        },

        lowerFirst(text) {
            return text.charAt(0).toLowerCase() + text.slice(1);
        },

        // Sebagian nama paket sudah diawali kata "Paket"
        paket(name) {
            return /^paket\b/i.test(name || '') ? name : `Paket ${name || ''}`;
        },

        initSelects() {
            $('.do-select').each(function() {
                $(this).select2({
                    width: '100%',
                    placeholder: $(this).data('placeholder')
                });
            });
        },

        // stock: undefined = belum ada gudang, 'loading', 'error', atau angka
        stockHtml(stock, needed) {
            if (stock === 'loading') {
                return '<span class="inline-block h-4 w-10 rounded bg-gray-200 dark:bg-gray-600 animate-pulse align-middle"></span>';
            }
            if (stock === 'error') {
                return '<button type="button" data-retry-stock class="text-xs text-red-600 dark:text-red-400 underline">Muat ulang</button>';
            }
            if (stock === undefined) {
                return '<span class="text-gray-400">-</span>';
            }
            if (stock <= 0) {
                return '<span class="text-red-600 dark:text-red-400">Kosong</span>';
            }
            const color = stock < needed ? 'text-amber-600 dark:text-amber-400' : 'text-gray-700 dark:text-gray-200';
            return `<span class="${color}">${this.fmt(stock)}</span>`;
        },

        fetchStock(gudangId, productIds) {
            return $.ajax({
                url: @json(route('penjualan.delivery-order.get-stock-info')),
                data: {
                    gudang_id: gudangId,
                    product_ids: [...new Set(productIds.map(String))]
                }
            });
        },

        // level: 'error' | 'warning' | null
        setQtyMessage($row, message, level) {
            $row.find('.qty-input')
                .toggleClass('!border-red-500', level === 'error')
                .toggleClass('!border-amber-500', level === 'warning');
            $row.find('[data-qty-message]')
                .text(message || '')
                .toggleClass('hidden', !message)
                .toggleClass('text-red-600 dark:text-red-400', level === 'error')
                .toggleClass('text-amber-600 dark:text-amber-400', level === 'warning');
        },

        // Mengembalikan daftar kesalahan pada kolom wajib dan menandai kolomnya
        validateFields(fields) {
            const errors = [];
            Object.entries(fields).forEach(([name, label]) => {
                const empty = !String($(`#${name}`).val() || '').trim();
                this.setFieldError(name, empty ? `${label} wajib diisi` : '');
                if (empty) errors.push(`${label} wajib diisi`);
            });
            return errors;
        },

        setFieldError(name, message) {
            const $field = $(`[data-field="${name}"]`);
            $field.toggleClass('has-error', !!message);
            $field.find('[data-error]').text(message);
        },

        showErrors(errors) {
            const $box = $('#formErrors');
            $box.toggleClass('hidden', errors.length === 0)
                .find('ul').html(errors.map(e => `<li>${this.esc(e)}</li>`).join(''));
            if (errors.length) {
                $box[0].scrollIntoView({
                    behavior: 'smooth',
                    block: 'center'
                });
            }
        },

        lockSubmit() {
            $('#submitBtn').prop('disabled', true).text('Menyimpan...');
        }
    };

    // Tombol kembali di browser memulihkan halaman lama: aktifkan lagi tombol simpan
    window.addEventListener('pageshow', function(event) {
        if (event.persisted) window.location.reload();
    });
</script>
