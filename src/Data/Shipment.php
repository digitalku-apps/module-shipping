<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Data;

/** A booked shipment: the courier's tracking number (waybill) and the provider's own reference. */
final class Shipment
{
    public function __construct(
        public readonly string $resi,
        public readonly ?string $referensi = null,
        public readonly ?int $biaya = null,
    ) {}
}
