<x-app-layout :breadcrumbs="[
    ['label' => 'Penjualan'],
    ['label' => 'Delivery Order', 'url' => route('penjualan.delivery-order.index')],
    ['label' => 'Edit (Tanpa SO)'],
]" :currentPage="'Edit Delivery Order'">
    @include('penjualan.delivery-order._form_tanpa_so')
</x-app-layout>
