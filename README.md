# Module Shipping

Shipping rates and delivery for Digitalku store apps (spec 30 §9). One driver contract; built in:

- **Store rates (manual)** — the *Shipping rates* menu (`shipping.rates.*`): per zone (all areas / province /
  regency-city), a fixed fee + a fee per kg (rounded up, min. 1 kg), free from a spending amount, an estimate.
  For one **service code**, the most specific zone is used. A **store pickup** option (no shipping cost & no address).
  When installed, one initial "Regular" rate (Rp 15,000/kg, all areas) is available and can be changed.
- **Biteship** (optional) — rates from many couriers (JNE, J&T, SiCepat, AnterAja, Pos, …) by postal code, waybill
  booking, and tracking. The API key is stored encrypted, only sent to Biteship (the `Authorization` header), and never
  to logs. A `biteship_test…` key = sandbox. If Biteship fails, the other rates still appear (the error is `report()`ed).
- **Indonesian area data** down to sub-district (38 provinces, 514 regencies/cities, 7,285 sub-districts; Kepmendagri 2025, an
  MIT dataset by cahyadsn — see `database/data/LICENSE-wilayah`). Public JSON: `GET /wilayah`, `GET /wilayah?induk=32`.

**Settings → Shipping**: the origin address (the postal code is required for Biteship), store pickup, Biteship (enabled, API key,
couriers), a courier surcharge (a markup, not applied to store rates).

## Contract for applications

```php
use Digitalku\Modules\Shipping\Shipping;
use Digitalku\Modules\Shipping\Data\{Address, Parcel};

$shipping = app(Shipping::class);
$rates = $shipping->rates(Address::fromArray($alamat), new Parcel($gram, $nilaiBarang, $items)); // list<Rate>, cheapest first
$rate  = $shipping->find($kode, $tujuan, $parcel);   // recalculate when the order is created (null = no longer offered)
$shipping->createShipment($kode, $tujuan, $parcel, $nomorPesanan); // → Shipment{resi} if the driver supports it
$shipping->track($kode, $resi);                       // → Tracking{status, riwayat} (cached for 30 minutes) or null
```

`Rate::code()` = `driver:kurir:layanan` (mis. `biteship:jne:reg`, `manual:toko:reguler`) — store it on the order.

### Other drivers (e.g. direct JNE / J&T / SiCepat APIs)

Implement `Contracts\ShippingDriver` (optionally `CreatesShipments`, `TracksShipments`) then register it:

```php
app(Shipping::class)->extend('jne', fn () => new JneDriver);
```

## License

AGPL-3.0-only. See `LICENSE`. Area data: MIT (see `database/data/LICENSE-wilayah`).
