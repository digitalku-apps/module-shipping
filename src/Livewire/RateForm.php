<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Livewire;

use Digitalku\Core\UI\Form\DrawerForm;
use Digitalku\Core\UI\Form\Field;
use Digitalku\Modules\Shipping\Models\ShippingRate;
use Digitalku\Modules\Shipping\Regions;

class RateForm extends DrawerForm
{
    protected function drawerName(): string
    {
        return 'dk-shipping-rate-form';
    }

    protected function title(): ?string
    {
        return __($this->isCreating() ? 'shipping::shipping.rates.create' : 'shipping::shipping.rates.edit');
    }

    protected function schema(): array
    {
        $t = fn (string $k) => __('shipping::shipping.rates.'.$k);
        $regions = app(Regions::class);

        return [
            Field::text('nama')->label($t('nama'))->required()->rules(['max:100']),
            Field::text('kode')->label($t('kode'))->help($t('kode_help'))->required()->rules(['max:50', 'regex:/^[a-z0-9-]+$/']),
            Field::select('provinsi')->label($t('provinsi'))->help($t('provinsi_help'))->searchable()
                ->options(fn () => $regions->children(null))->rules(['nullable', 'exists:dk_shipping_regions,kode']),
            Field::select('kota')->label($t('kota'))->help($t('kota_help'))->searchable()
                ->options(fn () => ($p = $this->data['provinsi'] ?? null) ? $regions->children((string) $p) : [])->rules(['nullable', 'exists:dk_shipping_regions,kode']),
            Field::number('biaya_tetap')->label($t('biaya_tetap'))->default(0)->required()->rules(['integer', 'min:0', 'max:100000000']),
            Field::number('biaya_per_kg')->label($t('biaya_per_kg'))->help($t('biaya_per_kg_help'))->default(0)->required()->rules(['integer', 'min:0', 'max:100000000']),
            Field::number('gratis_di_atas')->label($t('gratis_di_atas'))->help($t('gratis_di_atas_help'))->rules(['nullable', 'integer', 'min:0']),
            Field::text('estimasi')->label($t('estimasi'))->placeholder('2-3 hari')->rules(['nullable', 'max:50']),
            Field::number('urutan')->label($t('urutan'))->default(0)->rules(['nullable', 'integer', 'min:0']),
            Field::toggle('aktif')->label($t('aktif'))->default(true),
        ];
    }

    protected function load(string|int $id): array
    {
        abort_unless(auth()->user()?->can('shipping.rates.update') ?? false, 403);

        return ShippingRate::query()->findOrFail($id)->attributesToArray();
    }

    protected function save(array $data): mixed
    {
        abort_unless(auth()->user()?->can('shipping.rates.update') ?? false, 403);
        $kota = $data['kota'] ?? null;
        // A city must belong to the chosen province.
        if ($kota !== null && $kota !== '' && ! str_starts_with((string) $kota, ((string) ($data['provinsi'] ?? '')).'.')) {
            $data['kota'] = null;
        }
        $data['provinsi'] = ($data['provinsi'] ?? '') !== '' ? $data['provinsi'] : null;
        $data['kota'] = ($data['kota'] ?? '') !== '' ? $data['kota'] : null;
        $data['urutan'] = (int) ($data['urutan'] ?? 0);
        $data['gratis_di_atas'] = is_numeric($data['gratis_di_atas'] ?? null) ? (int) $data['gratis_di_atas'] : null;

        $rate = $this->isCreating() ? new ShippingRate : ShippingRate::query()->findOrFail($this->recordId ?? 0);
        $rate->fill($data)->save();

        return $rate;
    }
}
