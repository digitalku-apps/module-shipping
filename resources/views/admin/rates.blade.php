@php($t = fn (string $k) => __("shipping::shipping.rates.{$k}"))
<x-dk::layouts.admin :title="$t('title')" :description="$t('description')" :breadcrumbs="[$t('title') => null]">
    @can('shipping.rates.update')
        <x-slot:actions>
            <x-dk::button icon="plus" @click="dk.drawer.open('dk-shipping-rate-form')" data-help="{{ $t('help.create') }}" data-shipping-create>{{ $t('create') }}</x-dk::button>
        </x-slot:actions>
    @endcan

    <div data-help="{{ $t('help.table') }}">
        @livewire('dk-shipping-rates-table')
    </div>

    <x-slot:drawers>
        @can('shipping.rates.update')
            @livewire('dk-shipping-rate-form')
        @endcan
    </x-slot:drawers>
</x-dk::layouts.admin>
