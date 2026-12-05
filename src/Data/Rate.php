<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Data;

/** One shipping offer. code() identifies it again at order time ("driver:kurir:layanan"). */
final class Rate
{
    public function __construct(
        public readonly string $driver,
        public readonly string $kurir,
        public readonly string $kurirNama,
        public readonly string $layanan,
        public readonly string $layananNama,
        public readonly int $biaya,
        public readonly ?string $estimasi = null,
        public readonly bool $perluAlamat = true,
    ) {}

    public function code(): string
    {
        return $this->driver.':'.$this->kurir.':'.$this->layanan;
    }

    public function label(): string
    {
        $name = trim($this->kurirNama.' '.$this->layananNama);

        return $this->estimasi !== null && $this->estimasi !== '' ? $name.' ('.$this->estimasi.')' : $name;
    }

    public function withBiaya(int $biaya): self
    {
        return new self($this->driver, $this->kurir, $this->kurirNama, $this->layanan, $this->layananNama, $biaya, $this->estimasi, $this->perluAlamat);
    }
}
