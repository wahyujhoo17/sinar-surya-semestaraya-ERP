{{--
    Bagian atas form Delivery Order: judul, pesan kesalahan, dan data pengiriman.
    Dipakai oleh _form_so dan _form_tanpa_so.

    $deliveryOrder : null saat membuat baru
    $withSo        : true untuk DO dari Sales Order
--}}
@php
    $isEdit = (bool) $deliveryOrder;
    $labelClass = 'block text-xs font-medium text-gray-600 dark:text-gray-300 mb-1.5';
    $inputClass =
        'block w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm placeholder-gray-400 focus:border-primary-500 focus:ring-primary-500';
    $errorClass = 'mt-1 text-xs text-red-600 dark:text-red-400';

    $defaultAlamat = $isEdit
        ? $deliveryOrder->alamat_pengiriman
        : ($salesOrder?->alamat_pengiriman ?:
        ($salesOrder?->customer?->alamat_pengiriman ?:
        $salesOrder?->customer?->alamat));

    // Kesalahan pada baris produk tidak punya tempat sendiri, jadi dirangkum di atas form
    $itemErrors = collect($errors->getMessages())
        ->reject(
            fn($messages, $field) => in_array($field, [
                'nomor',
                'tanggal',
                'sales_order_id',
                'gudang_id',
                'customer_id',
                'alamat_pengiriman',
                'catatan',
            ]),
        )
        ->flatten()
        ->unique();
@endphp

@once
    @push('styles')
        <style>
            .do-form .select2-container {
                width: 100% !important;
            }

            .do-form .select2-container--default .select2-selection--single {
                height: 38px;
                padding: 0 0.75rem;
                display: flex;
                align-items: center;
                border-radius: 0.5rem;
                font-size: 0.875rem;
            }

            .do-form .select2-container--default .select2-selection--single .select2-selection__rendered {
                flex: 1;
                min-width: 0;
                padding: 0 1.25rem 0 0;
            }

            .do-form .select2-container--default .select2-selection--single .select2-selection__arrow {
                height: 36px;
                right: 0.5rem;
            }

            .do-form .select2-container--default.select2-container--focus .select2-selection--single,
            .do-form .select2-container--default.select2-container--open .select2-selection--single {
                border-color: #0ea5e9;
                box-shadow: 0 0 0 1px #0ea5e9;
            }

            .do-form .has-error .select2-container--default .select2-selection--single,
            .do-form .has-error input,
            .do-form .has-error textarea {
                border-color: #ef4444;
            }

            .select2-dropdown {
                font-size: 0.875rem;
            }

            .do-form input[type=number]::-webkit-inner-spin-button,
            .do-form input[type=number]::-webkit-outer-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }

            .do-form input[type=number] {
                -moz-appearance: textfield;
            }
        </style>
    @endpush
@endonce

<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div>
        <h1 class="text-xl md:text-2xl font-semibold text-gray-900 dark:text-white">
            {{ $isEdit ? 'Edit Delivery Order' : 'Tambah Delivery Order' }}
        </h1>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
            @if ($isEdit)
                {{ $deliveryOrder->nomor }}@if (!$withSo), tanpa Sales Order @endif
            @elseif ($withSo)
                Kirim barang berdasarkan Sales Order
                @if ($permintaanBarang)
                    , dari permintaan barang {{ $permintaanBarang->nomor }}
                @endif
            @else
                Kirim barang tanpa Sales Order
            @endif
        </p>
    </div>
    <a href="{{ $isEdit ? route('penjualan.delivery-order.show', $deliveryOrder->id) : route('penjualan.delivery-order.index') }}"
        class="inline-flex items-center px-4 py-2 rounded-lg text-sm font-medium border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors">
        Kembali
    </a>
</div>

{{-- Rangkuman kesalahan, diisi server maupun JavaScript --}}
<div id="formErrors"
    class="mb-6 rounded-xl border border-red-200 dark:border-red-800 bg-red-50/80 dark:bg-red-900/20 px-5 py-4 {{ $itemErrors->isEmpty() ? 'hidden' : '' }}">
    <p class="text-sm font-medium text-red-800 dark:text-red-300">Periksa kembali isian berikut:</p>
    <ul class="mt-1.5 list-disc pl-5 space-y-0.5 text-sm text-red-700 dark:text-red-300">
        @foreach ($itemErrors as $message)
            <li>{{ $message }}</li>
        @endforeach
    </ul>
</div>

<section
    class="mb-6 rounded-xl border border-gray-200/80 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm">
    <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-700">
        <h2 class="text-base font-semibold text-gray-900 dark:text-white">Data pengiriman</h2>
    </div>

    <div class="p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-x-5 gap-y-4">
        <div data-field="nomor" class="@error('nomor') has-error @enderror">
            <label for="nomor" class="{{ $labelClass }}">Nomor DO <span class="text-red-500">*</span></label>
            <input type="text" id="nomor" name="nomor" value="{{ old('nomor', $isEdit ? $deliveryOrder->nomor : $nomor) }}"
                @readonly(!$withSo) class="{{ $inputClass }} {{ $withSo ? '' : 'bg-gray-50 text-gray-500' }}">
            <p data-error class="{{ $errorClass }}">@error('nomor'){{ $message }}@enderror</p>
        </div>

        <div data-field="tanggal" class="@error('tanggal') has-error @enderror">
            <label for="tanggal" class="{{ $labelClass }}">Tanggal <span class="text-red-500">*</span></label>
            <input type="date" id="tanggal" name="tanggal"
                value="{{ old('tanggal', $isEdit ? \Carbon\Carbon::parse($deliveryOrder->tanggal)->format('Y-m-d') : date('Y-m-d')) }}"
                class="{{ $inputClass }}">
            <p data-error class="{{ $errorClass }}">@error('tanggal'){{ $message }}@enderror</p>
        </div>

        <div data-field="gudang_id" class="sm:col-span-2 @error('gudang_id') has-error @enderror">
            <label for="gudang_id" class="{{ $labelClass }}">Gudang asal <span class="text-red-500">*</span></label>
            <select id="gudang_id" name="gudang_id" data-placeholder="Pilih gudang" class="do-select w-full">
                <option value=""></option>
                @foreach ($gudangs as $gudang)
                    <option value="{{ $gudang->id }}" @selected(old('gudang_id', $isEdit ? $deliveryOrder->gudang_id : $permintaanBarang?->gudang_id) == $gudang->id)>
                        {{ $gudang->nama }}
                    </option>
                @endforeach
            </select>
            <p data-error class="{{ $errorClass }}">@error('gudang_id'){{ $message }}@enderror</p>
        </div>

        @if ($withSo)
            <div data-field="sales_order_id" class="sm:col-span-2 @error('sales_order_id') has-error @enderror">
                @if ($isEdit)
                    {{-- Barang terikat ke SO asal, jadi SO tidak bisa diganti di sini --}}
                    <span class="{{ $labelClass }}">Sales Order</span>
                    <input type="hidden" id="sales_order_id" name="sales_order_id"
                        value="{{ $deliveryOrder->sales_order_id }}">
                    <div
                        class="flex h-[38px] items-center rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/40 px-3 text-sm text-gray-700 dark:text-gray-200">
                        {{ $deliveryOrder->salesOrder->nomor ?? '-' }}
                    </div>
                @else
                    <label for="sales_order_id" class="{{ $labelClass }}">Sales Order <span
                            class="text-red-500">*</span></label>
                    <select id="sales_order_id" name="sales_order_id" data-placeholder="Pilih Sales Order"
                        class="do-select w-full">
                        <option value=""></option>
                        @foreach ($salesOrders as $so)
                            <option value="{{ $so->id }}" @selected(old('sales_order_id', $salesOrder?->id) == $so->id)>
                                {{ $so->nomor }} - {{ $so->customer?->company ?: $so->customer?->nama ?? 'Customer tidak ditemukan' }}
                            </option>
                        @endforeach
                    </select>
                @endif
                <p data-error class="{{ $errorClass }}">@error('sales_order_id'){{ $message }}@enderror</p>
            </div>
        @endif

        <div data-field="customer_id"
            class="sm:col-span-2 {{ $withSo ? '' : 'lg:col-span-4' }} @error('customer_id') has-error @enderror">
            <label for="customer_id" class="{{ $labelClass }}">Customer <span class="text-red-500">*</span></label>
            <select id="customer_id" name="customer_id" data-placeholder="Pilih customer" class="do-select w-full">
                <option value=""></option>
                @foreach ($customers as $customer)
                    <option value="{{ $customer->id }}" @selected(old('customer_id', $isEdit ? $deliveryOrder->customer_id : $salesOrder?->customer_id) == $customer->id)>
                        {{ implode(' - ', array_filter([$customer->nama, $customer->company])) }}
                    </option>
                @endforeach
            </select>
            <p data-error class="{{ $errorClass }}">@error('customer_id'){{ $message }}@enderror</p>
        </div>

        <div data-field="alamat_pengiriman" class="sm:col-span-2 @error('alamat_pengiriman') has-error @enderror">
            <label for="alamat_pengiriman" class="{{ $labelClass }}">Alamat pengiriman <span
                    class="text-red-500">*</span></label>
            <textarea id="alamat_pengiriman" name="alamat_pengiriman" rows="3" class="{{ $inputClass }}">{{ old('alamat_pengiriman', $defaultAlamat) }}</textarea>
            <p data-error class="{{ $errorClass }}">@error('alamat_pengiriman'){{ $message }}@enderror</p>
        </div>

        <div data-field="catatan" class="sm:col-span-2 @error('catatan') has-error @enderror">
            <label for="catatan" class="{{ $labelClass }}">Catatan internal</label>
            <textarea id="catatan" name="catatan" rows="3" class="{{ $inputClass }}"
                placeholder="Hanya tampil di halaman detail, tidak dicetak di surat jalan">{{ old('catatan', $deliveryOrder?->catatan) }}</textarea>
            <p data-error class="{{ $errorClass }}">@error('catatan'){{ $message }}@enderror</p>
        </div>
    </div>
</section>
