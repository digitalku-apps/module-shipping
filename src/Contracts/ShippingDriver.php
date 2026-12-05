<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Contracts;

use Digitalku\Modules\Shipping\Data\Address;
use Digitalku\Modules\Shipping\Data\Parcel;
use Digitalku\Modules\Shipping\Data\Rate;

/**
 * A source of shipping rates: the built-in manual rates, an aggregator
 * (Biteship) or a courier's own API (e.g. a future JNE/J&T/SiCepat driver).
 * Register more with Shipping::extend().
 */
interface ShippingDriver
{
    public function key(): string;

    public function label(): string;

    /** Configured and switched on in settings. */
    public function enabled(): bool;

    /**
     * Offers for this parcel. Throwing is allowed (network, credentials); the
     * manager reports it and shows the other drivers' rates.
     *
     * @return list<Rate>
     */
    public function rates(Address $origin, Address $destination, Parcel $parcel): array;
}
