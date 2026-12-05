<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Livewire;

use Digitalku\Core\UI\Table\Action;
use Digitalku\Core\UI\Table\Column;
use Digitalku\Core\UI\Table\DataTable;
use Digitalku\Modules\Shipping\Models\ShippingRate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class RatesTable extends DataTable
{
    public function mount(): void
    {
        abort_unless(auth()->user()?->can('shipping.rates.view') ?? false, 403);
        parent::mount();
    }

    protected function query(): Builder
    {
        return ShippingRate::query()->with(['provinsiRegion', 'kotaRegion']);
    }

    protected function defaultOrder(Builder $query): void
    {
        $query->orderBy('kode')->orderBy('urutan')->orderBy('id');
    }

    protected function columns(): array
    {
        $t = fn (string $k) => __('shipping::shipping.rates.'.$k);
        $rp = fn ($v) => $v === null ? '—' : 'Rp '.number_format((int) $v, 0, ',', '.');

        return [
            Column::make('nama')->label($t('nama'))->searchable()->sortable(),
            Column::make('kode')->label($t('kode'))->searchable()->priority(3),
            Column::make('provinsi')->label($t('zona'))->format(fn ($v, Model $r) => $r instanceof ShippingRate ? $r->zonaLabel() : ''),
            Column::make('biaya_tetap')->label($t('biaya_tetap'))->alignEnd()->format($rp)->priority(2),
            Column::make('biaya_per_kg')->label($t('biaya_per_kg'))->alignEnd()->format($rp),
            Column::make('gratis_di_atas')->label($t('gratis_di_atas'))->alignEnd()->format($rp)->priority(4),
            Column::make('estimasi')->label($t('estimasi'))->priority(4),
            Column::make('aktif')->label($t('aktif'))->boolean(),
        ];
    }

    protected function actions(): array
    {
        return [
            Action::drawer('edit', 'dk-shipping-rate-form')->label(__('dk::ui.form.edit'))->icon('pencil')->can('shipping.rates.update'),
            Action::make('delete')->label(__('shipping::shipping.rates.hapus'))->icon('trash-2')->danger()->confirm(__('shipping::shipping.rates.hapus_confirm'))
                ->can('shipping.rates.update')->handle(function (Model $r) {
                    $r->delete();
                    $this->dispatch('dk-toast', message: __('shipping::shipping.rates.terhapus'), type: 'success');
                }),
        ];
    }
}
