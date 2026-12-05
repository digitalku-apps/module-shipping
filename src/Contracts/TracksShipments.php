<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Contracts;

use Digitalku\Modules\Shipping\Data\Tracking;
use Digitalku\Modules\Shipping\ShippingException;

/** Drivers that can follow a waybill. */
interface TracksShipments
{
    /** @throws ShippingException */
    public function track(string $kurir, string $resi): Tracking;
}
