<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Data;

/** Where a shipment is: current status and its history (newest first). */
final class Tracking
{
    /** @param  list<array{waktu: string, keterangan: string}>  $riwayat */
    public function __construct(
        public readonly string $status,
        public readonly array $riwayat = [],
        public readonly bool $terkirim = false,
    ) {}
}
