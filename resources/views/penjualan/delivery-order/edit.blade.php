<x-app-layout :breadcrumbs="[
    ['label' => 'Penjualan'],
    ['label' => 'Delivery Order', 'url' => route('penjualan.delivery-order.index')],
    ['label' => 'Edit'],
]" :currentPage="'Edit Delivery Order'">
    @include('penjualan.delivery-order._form_so')
</x-app-layout>
