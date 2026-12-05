# Module Shipping

Ongkir dan pengiriman untuk aplikasi toko Digitalku (spec 30 §9). Satu kontrak driver; bawaan:

- **Tarif toko (manual)** — menu *Tarif pengiriman* (`shipping.rates.*`): per zona (semua wilayah / provinsi /
  kabupaten-kota), biaya tetap + biaya per kg (dibulatkan ke atas, min. 1 kg), gratis mulai nominal belanja, estimasi.
  Untuk satu **kode layanan**, zona paling spesifik yang dipakai. Opsi **ambil di toko** (tanpa ongkir & alamat).
  Saat dipasang tersedia satu tarif awal "Reguler" (Rp 15.000/kg, semua wilayah) yang bisa diubah.
- **Biteship** (opsional) — ongkir banyak kurir (JNE, J&T, SiCepat, AnterAja, Pos, …) berdasarkan kode pos, pemesanan
  resi, dan pelacakan. API key disimpan terenkripsi, hanya dikirim ke Biteship (header `Authorization`), tidak pernah
  ke log. Kunci `biteship_test…` = sandbox. Bila Biteship gagal, tarif lain tetap tampil (galat di-`report()`).
- **Data wilayah Indonesia** sampai kecamatan (38 provinsi, 514 kab/kota, 7.285 kecamatan; Kepmendagri 2025, dataset
  MIT oleh cahyadsn — lihat `database/data/LICENSE-wilayah`). JSON publik: `GET /wilayah`, `GET /wilayah?induk=32`.

**Pengaturan → Pengiriman**: alamat asal (kode pos wajib untuk Biteship), ambil di toko, Biteship (aktif, API key,
kurir), tambahan ongkir kurir (markup, tidak berlaku untuk tarif toko).

## Kontrak untuk aplikasi

```php
use Digitalku\Modules\Shipping\Shipping;
use Digitalku\Modules\Shipping\Data\{Address, Parcel};

$shipping = app(Shipping::class);
$rates = $shipping->rates(Address::fromArray($alamat), new Parcel($gram, $nilaiBarang, $items)); // list<Rate>, termurah dulu
$rate  = $shipping->find($kode, $tujuan, $parcel);   // hitung ulang saat pesanan dibuat (null = tidak ditawarkan lagi)
$shipping->createShipment($kode, $tujuan, $parcel, $nomorPesanan); // → Shipment{resi} bila driver mendukung
$shipping->track($kode, $resi);                       // → Tracking{status, riwayat} (di-cache 30 menit) atau null
```

`Rate::code()` = `driver:kurir:layanan` (mis. `biteship:jne:reg`, `manual:toko:reguler`) — simpan di pesanan.

### Driver lain (mis. API langsung JNE / J&T / SiCepat)

Implementasikan `Contracts\ShippingDriver` (opsional `CreatesShipments`, `TracksShipments`) lalu daftarkan:

```php
app(Shipping::class)->extend('jne', fn () => new JneDriver);
```

## Lisensi

AGPL-3.0-only. Lihat `LICENSE`. Data wilayah: MIT (lihat `database/data/LICENSE-wilayah`).
