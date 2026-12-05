<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping\Drivers;

use Digitalku\Modules\Shipping\Contracts\CreatesShipments;
use Digitalku\Modules\Shipping\Contracts\ShippingDriver;
use Digitalku\Modules\Shipping\Contracts\TracksShipments;
use Digitalku\Modules\Shipping\Data\Address;
use Digitalku\Modules\Shipping\Data\Parcel;
use Digitalku\Modules\Shipping\Data\Rate;
use Digitalku\Modules\Shipping\Data\Shipment;
use Digitalku\Modules\Shipping\Data\Tracking;
use Digitalku\Modules\Shipping\ShippingException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Biteship aggregator (JNE, J&T, SiCepat, AnterAja, Ninja, Pos, …): rates by
 * postal code, booking with waybill, tracking. The API key comes from
 * Settings → Shipping (stored encrypted), is only sent to Biteship as the
 * Authorization header, and is never logged.
 */
class BiteshipDriver implements CreatesShipments, ShippingDriver, TracksShipments
{
    public function key(): string
    {
        return 'biteship';
    }

    public function label(): string
    {
        return 'Biteship';
    }

    public function enabled(): bool
    {
        return (bool) setting('shipping.biteship.enabled', false) && $this->apiKey() !== '';
    }

    public function rates(Address $origin, Address $destination, Parcel $parcel): array
    {
        if ($origin->kodePos === null || $destination->kodePos === null) {
            return []; // Biteship works with postal codes
        }
        $res = $this->send(fn (PendingRequest $h) => $h->post($this->url('/v1/rates/couriers'), [
            'origin_postal_code' => (int) $origin->kodePos,
            'destination_postal_code' => (int) $destination->kodePos,
            'couriers' => $this->couriers(),
            'items' => $this->items($parcel),
        ]));
        $pricing = $res->json('pricing');
        if (! is_array($pricing)) {
            $this->fail($res);
        }

        return collect($pricing)->filter(fn ($p) => is_array($p) && isset($p['courier_code'], $p['courier_service_code'], $p['price']))
            ->map(fn (array $p) => new Rate(
                'biteship',
                (string) $p['courier_code'],
                (string) ($p['courier_name'] ?? strtoupper((string) $p['courier_code'])),
                (string) $p['courier_service_code'],
                (string) ($p['courier_service_name'] ?? $p['courier_service_code']),
                (int) $p['price'],
                isset($p['shipment_duration_range']) ? $p['shipment_duration_range'].' '.__('shipping::shipping.hari') : (isset($p['duration']) ? (string) $p['duration'] : null),
            ))->values()->all();
    }

    public function createShipment(Rate $rate, Address $origin, Address $destination, Parcel $parcel, string $reference): Shipment
    {
        $res = $this->send(fn (PendingRequest $h) => $h->post($this->url('/v1/orders'), [
            'reference_id' => $reference,
            'shipper_contact_name' => $origin->nama,
            'shipper_contact_phone' => $origin->telepon,
            'origin_contact_name' => $origin->nama,
            'origin_contact_phone' => $origin->telepon,
            'origin_address' => $origin->alamat,
            'origin_postal_code' => (int) $origin->kodePos,
            'destination_contact_name' => $destination->nama,
            'destination_contact_phone' => $destination->telepon,
            'destination_address' => trim(implode(', ', array_filter([$destination->alamat, $destination->kecamatan, $destination->kota, $destination->provinsi]))),
            'destination_postal_code' => (int) $destination->kodePos,
            'courier_company' => $rate->kurir,
            'courier_type' => $rate->layanan,
            'delivery_type' => 'now',
            'items' => $this->items($parcel),
        ]));
        $waybill = $res->json('courier.waybill_id');
        if (! $res->successful() || ! is_string($waybill) || $waybill === '') {
            $this->fail($res);
        }

        return new Shipment($waybill, is_string($res->json('id')) ? $res->json('id') : null, is_numeric($res->json('price')) ? (int) $res->json('price') : null);
    }

    public function track(string $kurir, string $resi): Tracking
    {
        $res = $this->send(fn (PendingRequest $h) => $h->get($this->url('/v1/trackings/'.rawurlencode($resi).'/couriers/'.rawurlencode($kurir))));
        if (! $res->successful() || ! is_string($res->json('status'))) {
            $this->fail($res);
        }
        $history = collect((array) $res->json('history'))->filter(fn ($h) => is_array($h))
            ->map(fn (array $h) => ['waktu' => (string) ($h['updated_at'] ?? ''), 'keterangan' => (string) ($h['note'] ?? $h['status'] ?? '')])
            ->reverse()->values()->all();
        $status = (string) $res->json('status');

        return new Tracking($status, $history, $status === 'delivered');
    }

    private function apiKey(): string
    {
        return trim((string) setting('shipping.biteship.api_key', ''));
    }

    private function couriers(): string
    {
        $c = (string) preg_replace('/[^a-z0-9_,]/', '', strtolower((string) setting('shipping.biteship.couriers', 'jne,jnt,sicepat,anteraja,pos')));

        return $c !== '' ? $c : 'jne,jnt,sicepat';
    }

    /** @return list<array{name: string, value: int, weight: int, quantity: int}> */
    private function items(Parcel $parcel): array
    {
        $items = array_map(fn (array $i) => ['name' => mb_substr($i['nama'], 0, 100), 'value' => $i['nilai'], 'weight' => max(1, $i['berat']), 'quantity' => max(1, $i['qty'])], $parcel->items);

        return $items !== [] ? $items : [['name' => 'Paket', 'value' => $parcel->nilai, 'weight' => max(1, $parcel->berat), 'quantity' => 1]];
    }

    private function url(string $path): string
    {
        return rtrim((string) config('dk-shipping.biteship.url', 'https://api.biteship.com'), '/').$path;
    }

    /** @param  callable(PendingRequest): Response  $call */
    private function send(callable $call): Response
    {
        if ($this->apiKey() === '') {
            throw new ShippingException(__('shipping::shipping.errors.no_key'));
        }
        try {
            return $call(Http::withHeaders(['Authorization' => $this->apiKey()])->acceptJson()->asJson()
                ->timeout((int) config('dk-shipping.biteship.timeout', 15)));
        } catch (ConnectionException) {
            throw new ShippingException(__('shipping::shipping.errors.connection'));
        }
    }

    private function fail(Response $res): never
    {
        $msg = $res->json('error');
        throw new ShippingException(__('shipping::shipping.errors.api', ['code' => $res->status(), 'message' => is_string($msg) ? mb_substr($msg, 0, 200) : '-']));
    }
}
