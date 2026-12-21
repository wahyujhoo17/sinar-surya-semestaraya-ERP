<x-app-layout :breadcrumbs="[
    ['label' => 'Penjualan'],
    ['label' => 'Delivery Order', 'url' => route('penjualan.delivery-order.index')],
    ['label' => 'Tambah (Tanpa SO)'],
]" :currentPage="'Tambah Delivery Order'">
    @include('penjualan.delivery-order._form_tanpa_so', ['deliveryOrder' => null])
</x-app-layout>
