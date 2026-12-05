<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Data;

/** What is shipped: total weight (grams), goods value (rupiah) and the lines (for couriers that want them). */
final class Parcel
{
    /** @param  list<array{nama: string, qty: int, berat: int, nilai: int}>  $items  berat per unit (grams), nilai per unit */
    public function __construct(
        public readonly int $berat,
        public readonly int $nilai,
        public readonly array $items = [],
    ) {}

    /** Weight rounded up to whole kilograms (at least 1). */
    public function kg(): int
    {
        return max(1, (int) ceil($this->berat / 1000));
    }
}
