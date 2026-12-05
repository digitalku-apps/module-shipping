<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping;

use Closure;
use Digitalku\Modules\Shipping\Contracts\CreatesShipments;
use Digitalku\Modules\Shipping\Contracts\ShippingDriver;
use Digitalku\Modules\Shipping\Contracts\TracksShipments;
use Digitalku\Modules\Shipping\Data\Address;
use Digitalku\Modules\Shipping\Data\Parcel;
use Digitalku\Modules\Shipping\Data\Rate;
use Digitalku\Modules\Shipping\Data\Shipment;
use Digitalku\Modules\Shipping\Data\Tracking;
use Digitalku\Modules\Shipping\Drivers\BiteshipDriver;
use Digitalku\Modules\Shipping\Drivers\ManualDriver;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Entry point for apps: rates from every enabled driver, finding a chosen
 * rate again at order time, booking and tracking shipments.
 *
 *   app(Shipping::class)->rates(Address::fromArray($alamat), new Parcel($gram, $nilai));
 *   app(Shipping::class)->extend('jne', fn () => new JneDriver);  // a courier's own API
 */
class Shipping
{
    /** @var array<string, Closure(): ShippingDriver> */
    private array $factories = [];

    /** @var array<string, ShippingDriver> */
    private array $drivers = [];

    public function __construct()
    {
        $this->extend('manual', fn () => app(ManualDriver::class));
        $this->extend('biteship', fn () => app(BiteshipDriver::class));
    }

    /** @param  Closure(): ShippingDriver  $factory */
    public function extend(string $key, Closure $factory): static
    {
        $this->factories[$key] = $factory;
        unset($this->drivers[$key]);

        return $this;
    }

    public function driver(string $key): ?ShippingDriver
    {
        if (! isset($this->factories[$key])) {
            return null;
        }

        return $this->drivers[$key] ??= ($this->factories[$key])();
    }

    /** @return list<string> */
    public function driverKeys(): array
    {
        return array_keys($this->factories);
    }

    /** Store address from Settings → Shipping → Origin. */
    public function origin(): Address
    {
        $s = fn (string $k) => ($v = trim((string) setting('shipping.origin.'.$k, ''))) !== '' ? $v : null;

        return new Address($s('provinsi'), $s('kota'), $s('kecamatan'), $s('kode_pos'), null,
            $s('nama') ?? (string) setting('general.identity.name', config('app.name')), $s('telepon'), $s('alamat'));
    }

    /**
     * Offers from all enabled drivers, cheapest first. A failing driver is
     * reported and skipped so the others still show.
     *
     * @return list<Rate>
     */
    public function rates(Address $destination, Parcel $parcel): array
    {
        $origin = $this->origin();
        $markup = max(0, (int) setting('shipping.general.markup', 0));
        $rates = [];
        foreach ($this->driverKeys() as $key) {
            $driver = $this->driver($key);
            if ($driver === null || ! $driver->enabled()) {
                continue;
            }
            try {
                foreach ($driver->rates($origin, $destination, $parcel) as $rate) {
                    // Markup applies to courier prices, never to the store's own rates.
                    $rates[] = $key !== 'manual' && $markup > 0 ? $rate->withBiaya($rate->biaya + $markup) : $rate;
                }
            } catch (Throwable $e) {
                report($e);
            }
        }
        usort($rates, fn (Rate $a, Rate $b) => [$a->perluAlamat ? 0 : 1, $a->biaya] <=> [$b->perluAlamat ? 0 : 1, $b->biaya]);

        return $rates;
    }

    /** The rate with this code, priced again now (null when no longer offered). */
    public function find(string $code, Address $destination, Parcel $parcel): ?Rate
    {
        foreach ($this->rates($destination, $parcel) as $rate) {
            if ($rate->code() === $code) {
                return $rate;
            }
        }

        return null;
    }

    public function canCreateShipment(string $code): bool
    {
        return $this->driverFor($code) instanceof CreatesShipments;
    }

    public function canTrack(string $code): bool
    {
        return $this->driverFor($code) instanceof TracksShipments;
    }

    /** @throws ShippingException */
    public function createShipment(string $code, Address $destination, Parcel $parcel, string $reference): Shipment
    {
        $driver = $this->driverFor($code);
        if (! $driver instanceof CreatesShipments) {
            throw new ShippingException(__('shipping::shipping.errors.no_booking'));
        }
        [, $kurir, $layanan] = array_pad(explode(':', $code, 3), 3, '');
        $rate = new Rate($driver->key(), $kurir, $kurir, $layanan, $layanan, 0);

        return $driver->createShipment($rate, $this->origin(), $destination, $parcel, $reference);
    }

    /** Cached for a while; null when the driver cannot track or the courier did not answer. */
    public function track(string $code, string $resi): ?Tracking
    {
        $driver = $this->driverFor($code);
        if (! $driver instanceof TracksShipments || trim($resi) === '') {
            return null;
        }
        [, $kurir] = array_pad(explode(':', $code, 3), 3, '');

        return Cache::remember('dk-shipping:track:'.sha1($code.'|'.$resi), (int) config('dk-shipping.tracking_cache', 1800), function () use ($driver, $kurir, $resi) {
            try {
                return $driver->track($kurir, $resi);
            } catch (ShippingException $e) {
                report($e);

                return null;
            }
        });
    }

    private function driverFor(string $code): ?ShippingDriver
    {
        $driver = $this->driver(explode(':', $code, 2)[0]);

        return $driver !== null && $driver->enabled() ? $driver : null;
    }
}
