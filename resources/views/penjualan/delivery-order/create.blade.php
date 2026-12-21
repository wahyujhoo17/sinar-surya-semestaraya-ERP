<x-app-layout :breadcrumbs="[
    ['label' => 'Penjualan'],
    ['label' => 'Delivery Order', 'url' => route('penjualan.delivery-order.index')],
    ['label' => 'Tambah'],
]" :currentPage="'Tambah Delivery Order'">
    @include('penjualan.delivery-order._form_so', ['deliveryOrder' => null])
</x-app-layout>
