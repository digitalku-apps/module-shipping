<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Drivers;

use Digitalku\Modules\Shipping\Contracts\ShippingDriver;
use Digitalku\Modules\Shipping\Data\Address;
use Digitalku\Modules\Shipping\Data\Parcel;
use Digitalku\Modules\Shipping\Data\Rate;
use Digitalku\Modules\Shipping\Models\ShippingRate;
use Digitalku\Modules\Shipping\Regions;

/**
 * Rates kept by the store (Shipping → Rates): per zone — everywhere, a
 * province or a city — and per kilogram, optionally free above an amount;
 * plus store pickup. For each service code the most specific zone wins.
 */
class ManualDriver implements ShippingDriver
{
    public function __construct(private readonly Regions $regions) {}

    public function key(): string
    {
        return 'manual';
    }

    public function label(): string
    {
        return __('shipping::shipping.drivers.manual');
    }

    public function enabled(): bool
    {
        return true;
    }

    public function rates(Address $origin, Address $destination, Parcel $parcel): array
    {
        $rates = [];
        if ($destination->filled()) {
            $zone = $this->regions->match($destination);
            $rates = ShippingRate::query()->where('aktif', true)->orderBy('urutan')->orderBy('id')->get()
                ->filter(fn (ShippingRate $r) => ($r->provinsi === null || $r->provinsi === $zone['provinsi']) && ($r->kota === null || $r->kota === $zone['kota']))
                ->groupBy('kode')
                ->map(fn ($group) => $group->sortByDesc(fn (ShippingRate $r) => $r->specificity())->first())
                ->filter()
                ->map(fn (ShippingRate $r) => new Rate('manual', 'toko', '', $r->kode, $r->nama, $r->biayaUntuk($parcel->kg(), $parcel->nilai), $r->estimasi))
                ->values()->all();
        }

        if ((bool) setting('shipping.manual.pickup', false)) {
            $label = trim((string) setting('shipping.manual.pickup_label', '')) ?: __('shipping::shipping.pickup');
            $rates[] = new Rate('manual', 'toko', '', 'ambil', $label, 0, null, false);
        }

        return $rates;
    }
}
