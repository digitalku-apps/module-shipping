<?php

use Digitalku\Modules\Shipping\Data\Address;
use Digitalku\Modules\Shipping\Data\Parcel;
use Digitalku\Modules\Shipping\Data\Rate;
use Digitalku\Modules\Shipping\Livewire\RateForm;
use Digitalku\Modules\Shipping\Models\Region;
use Digitalku\Modules\Shipping\Models\ShippingRate;
use Digitalku\Modules\Shipping\Regions;
use Digitalku\Modules\Shipping\Shipping;
use Digitalku\Modules\Shipping\ShippingException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

function tujuan(array $a = []): Address
{
    return Address::fromArray($a + ['penerima' => 'Budi', 'telepon' => '0812', 'alamat' => 'Jl. Tujuan 2', 'provinsi' => 'Jawa Barat', 'kota' => 'Kota Bandung', 'kode_pos' => '40115']);
}

it('bundles Indonesian regions down to districts and matches typed names to codes', function () {
    expect(Region::query()->where('tingkat', 1)->count())->toBe(38)
        ->and(Region::query()->where('tingkat', 2)->count())->toBe(514)
        ->and(Region::query()->where('tingkat', 3)->count())->toBeGreaterThan(7000);

    $r = app(Regions::class);
    expect($r->match(tujuan()))->toMatchArray(['provinsi' => '32', 'kota' => '32.73'])
        ->and($r->match(tujuan(['kota' => 'kab. bandung']))['kota'])->toBe('32.04')
        ->and($r->match(tujuan(['kota' => 'Bandung']))['kota'])->toBeNull() // ambiguous: Kota or Kabupaten
        ->and($r->match(tujuan(['provinsi' => 'DKI Jakarta', 'kota' => 'Jakarta Selatan']))['kota'])->toBe('31.74')
        ->and($r->match(tujuan(['kode_wilayah' => '32.73.01']))['kecamatan'])->toBe('32.73.01');

    $this->getJson('/wilayah')->assertOk()->assertJsonCount(38, 'data');
    $this->getJson('/wilayah?induk=32')->assertOk()->assertJsonFragment(['kode' => '32.73', 'nama' => 'Kota Bandung']);
    $this->getJson('/wilayah?induk=../etc')->assertOk()->assertJsonCount(38, 'data'); // invalid parent ignored
});

it('picks the most specific manual rate per service, by weight, with free shipping and pickup', function () {
    ShippingRate::query()->delete();
    ShippingRate::query()->create(['nama' => 'Reguler', 'kode' => 'reguler', 'biaya_per_kg' => 20000]);
    ShippingRate::query()->create(['nama' => 'Reguler', 'kode' => 'reguler', 'provinsi' => '32', 'biaya_per_kg' => 10000]);
    ShippingRate::query()->create(['nama' => 'Reguler', 'kode' => 'reguler', 'provinsi' => '32', 'kota' => '32.73', 'biaya_tetap' => 5000, 'biaya_per_kg' => 0, 'gratis_di_atas' => 200000]);
    ShippingRate::query()->create(['nama' => 'Kilat', 'kode' => 'kilat', 'provinsi' => '31', 'biaya_tetap' => 30000]);
    ShippingRate::query()->create(['nama' => 'Mati', 'kode' => 'mati', 'biaya_tetap' => 1, 'aktif' => false]);
    $s = app(Shipping::class);
    $codes = fn (array $rates) => collect($rates)->mapWithKeys(fn (Rate $r) => [$r->code() => $r->biaya])->all();

    expect($codes($s->rates(tujuan(), new Parcel(1500, 100000))))->toBe(['manual:toko:reguler' => 5000])
        ->and($codes($s->rates(tujuan(), new Parcel(1500, 250000))))->toBe(['manual:toko:reguler' => 0])
        ->and($codes($s->rates(tujuan(['kota' => 'Kabupaten Garut']), new Parcel(2100, 1))))->toBe(['manual:toko:reguler' => 30000]) // 3 kg × 10.000
        ->and($codes($s->rates(tujuan(['provinsi' => 'Bali', 'kota' => 'Kota Denpasar']), new Parcel(500, 1))))->toBe(['manual:toko:reguler' => 20000])
        ->and($s->rates(new Address, new Parcel(500, 1)))->toBe([]);

    settings()->set('shipping.manual.pickup', true);
    $pickup = collect($s->rates(new Address, new Parcel(500, 1)))->sole();
    expect($pickup->code())->toBe('manual:toko:ambil')->and($pickup->perluAlamat)->toBeFalse()->and($pickup->biaya)->toBe(0);
    expect($s->find('manual:toko:reguler', tujuan(), new Parcel(1000, 1))?->biaya)->toBe(5000)
        ->and($s->find('manual:toko:kilat', tujuan(), new Parcel(1000, 1)))->toBeNull();
});

it('gets courier rates from Biteship with the key in the header only, adding the markup', function () {
    biteshipOn();
    settings()->set('shipping.general.markup', 1000);
    Http::fake(['api.biteship.com/v1/rates/couriers' => Http::response(['success' => true, 'pricing' => [
        ['courier_code' => 'jne', 'courier_name' => 'JNE', 'courier_service_code' => 'reg', 'courier_service_name' => 'Reguler', 'price' => 18000, 'shipment_duration_range' => '2 - 3'],
        ['courier_code' => 'sicepat', 'courier_name' => 'SiCepat', 'courier_service_code' => 'best', 'courier_service_name' => 'BEST', 'price' => 25000, 'duration' => '1 days'],
    ]])]);

    $rates = collect(app(Shipping::class)->rates(tujuan(), new Parcel(1200, 150000, [['nama' => 'Kaos', 'qty' => 2, 'berat' => 600, 'nilai' => 75000]])));

    expect($rates->mapWithKeys(fn (Rate $r) => [$r->code() => $r->biaya])->all())
        ->toMatchArray(['biteship:jne:reg' => 19000, 'biteship:sicepat:best' => 26000, 'manual:toko:reguler' => 30000])
        ->and($rates->first()->label())->toBe('JNE Reguler (2 - 3 '.__('shipping::shipping.hari').')');
    Http::assertSent(fn (Request $r) => $r->header('Authorization')[0] === BITESHIP_KEY
        && $r['origin_postal_code'] === 40111 && $r['destination_postal_code'] === 40115 && $r['couriers'] === 'jne,sicepat'
        && $r['items'][0] === ['name' => 'Kaos', 'value' => 75000, 'weight' => 600, 'quantity' => 2]);
});

it('keeps showing store rates when Biteship fails, and skips it without postal codes', function () {
    biteshipOn();
    Http::fake(['api.biteship.com/*' => Http::response(['success' => false, 'error' => 'Invalid key'], 401)]);
    $codes = collect(app(Shipping::class)->rates(tujuan(), new Parcel(1000, 1)))->map->code()->all();
    expect($codes)->toBe(['manual:toko:reguler']);

    Http::fake();
    app(Shipping::class)->rates(tujuan(['kode_pos' => null]), new Parcel(1000, 1));
    Http::assertNothingSent();
});

it('books a Biteship shipment and tracks it', function () {
    biteshipOn();
    Http::fake([
        'api.biteship.com/v1/orders' => Http::response(['success' => true, 'id' => 'bs-1', 'price' => 18000, 'courier' => ['waybill_id' => 'JNE0001']]),
        'api.biteship.com/v1/trackings/JNE0001/couriers/jne' => Http::response(['success' => true, 'status' => 'delivered', 'history' => [
            ['note' => 'Diterima kurir', 'updated_at' => '2026-12-05T10:00:00+07:00'], ['note' => 'Terkirim', 'updated_at' => '2026-12-06T10:00:00+07:00'],
        ]]),
    ]);
    $s = app(Shipping::class);

    expect($s->canCreateShipment('biteship:jne:reg'))->toBeTrue()->and($s->canCreateShipment('manual:toko:reguler'))->toBeFalse();
    $shipment = $s->createShipment('biteship:jne:reg', tujuan(), new Parcel(1000, 50000), 'INV/1');
    expect($shipment->resi)->toBe('JNE0001')->and($shipment->referensi)->toBe('bs-1');
    Http::assertSent(fn (Request $r) => str_ends_with($r->url(), '/v1/orders') && $r['courier_company'] === 'jne' && $r['courier_type'] === 'reg'
        && $r['reference_id'] === 'INV/1' && $r['destination_postal_code'] === 40115);

    $tracking = $s->track('biteship:jne:reg', 'JNE0001');
    expect($tracking->terkirim)->toBeTrue()->and($tracking->riwayat[0]['keterangan'])->toBe('Terkirim');
    expect(fn () => $s->createShipment('manual:toko:reguler', tujuan(), new Parcel(1, 1), 'x'))->toThrow(ShippingException::class);
});

it('lets admins manage manual rates', function () {
    $this->actingAs(shippingUser())->get(route('dk.shipping.admin.rates'))->assertOk()->assertSee(__('shipping::shipping.rates.title'));
    $this->actingAs(shippingUser([]))->get(route('dk.shipping.admin.rates'))->assertForbidden();

    $this->actingAs(shippingUser());
    Livewire::test(RateForm::class)->call('open')
        ->set('data.nama', 'Jabodetabek')->set('data.kode', 'reguler')->set('data.provinsi', '31')->set('data.kota', '32.73')
        ->set('data.biaya_tetap', 9000)->set('data.biaya_per_kg', 0)->call('submit')->assertHasNoErrors();
    $rate = ShippingRate::query()->where('nama', 'Jabodetabek')->sole();
    expect($rate->provinsi)->toBe('31')->and($rate->kota)->toBeNull(); // city outside the province is dropped
});
