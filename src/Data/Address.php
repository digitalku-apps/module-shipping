<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Data;

/** Origin or destination. Region names as typed by people; region code when known (see Regions). */
final class Address
{
    public function __construct(
        public readonly ?string $provinsi = null,
        public readonly ?string $kota = null,
        public readonly ?string $kecamatan = null,
        public readonly ?string $kodePos = null,
        public readonly ?string $kodeWilayah = null,
        public readonly ?string $nama = null,
        public readonly ?string $telepon = null,
        public readonly ?string $alamat = null,
    ) {}

    /** @param  array<string, mixed>  $a  keys as stored by apps: penerima, telepon, alamat, provinsi, kota, kecamatan, kode_pos, kode_wilayah */
    public static function fromArray(array $a): self
    {
        $s = fn (string $k) => isset($a[$k]) && trim((string) $a[$k]) !== '' ? trim((string) $a[$k]) : null;

        return new self($s('provinsi'), $s('kota'), $s('kecamatan'), $s('kode_pos'), $s('kode_wilayah'), $s('penerima') ?? $s('nama'), $s('telepon'), $s('alamat'));
    }

    public function filled(): bool
    {
        return $this->provinsi !== null || $this->kodePos !== null || $this->kodeWilayah !== null;
    }
}
