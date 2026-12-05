<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Contracts;

use Digitalku\Modules\Shipping\Data\Address;
use Digitalku\Modules\Shipping\Data\Parcel;
use Digitalku\Modules\Shipping\Data\Rate;
use Digitalku\Modules\Shipping\Data\Shipment;
use Digitalku\Modules\Shipping\ShippingException;

/** Drivers that can book a pickup/shipment and return the waybill. */
interface CreatesShipments
{
    /** @throws ShippingException */
    public function createShipment(Rate $rate, Address $origin, Address $destination, Parcel $parcel, string $reference): Shipment;
}
