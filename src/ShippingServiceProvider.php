<?php

declare(strict_types=1);

namespace Digitalku\Modules\Shipping;

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Core\Menu\MenuRegistry;
use Digitalku\Core\Modules\ModuleServiceProvider;
use Digitalku\Core\Settings\Card;
use Digitalku\Core\Settings\SettingsRegistry;
use Digitalku\Modules\Shipping\Livewire\RateForm;
use Digitalku\Modules\Shipping\Livewire\RatesTable;
use Livewire\Livewire;

/**
 * Shipping for store apps (spec 30 §9): drivers behind one contract — manual
 * zone rates and store pickup built in, Biteship optional (API key stored
 * encrypted) — plus the Indonesian region list. Apps call Shipping.
 */
class ShippingServiceProvider extends ModuleServiceProvider
{
    public function name(): string
    {
        return 'shipping';
    }

    public function register(): void
    {
        parent::register();
        $this->app->singleton(Shipping::class);
        $this->app->singleton(Regions::class);
    }

    public function boot(): void
    {
        parent::boot();
        Livewire::component('dk-shipping-rates-table', RatesTable::class);
        Livewire::component('dk-shipping-rate-form', RateForm::class);
    }

    public function permissions(PermissionRegistry $permissions): void
    {
        $permissions->group('shipping', 'shipping::shipping.permissions.group')
            ->resource('rates', ['view', 'update'], 'shipping::shipping.permissions.rates')
            ->resource('settings', ['update'], 'shipping::shipping.permissions.settings');
        $permissions->grant(PermissionRegistry::ADMIN, 'shipping.*');
    }

    public function menus(MenuRegistry $menu): void
    {
        $menu->item('shipping-rates')->label('shipping::shipping.menu')->route('dk.shipping.admin.rates')
            ->icon('truck')->can('shipping.rates.view')->group('main')->order(62);
    }

    public function settings(SettingsRegistry $settings): void
    {
        $l = fn (string $k) => "shipping::shipping.settings.{$k}";

        $settings->category('shipping', $l('label'))->icon('truck')->order(56)->permission('shipping.settings.update')
            ->card('origin', $l('origin.label'), function (Card $c) use ($l) {
                $c->description($l('origin.description'));
                $c->text('nama')->label($l('origin.nama'))->rules('nullable|string|max:150');
                $c->text('telepon')->label($l('origin.telepon'))->rules(['nullable', 'string', 'max:30', 'regex:/^\+?[0-9 ()-]{6,30}$/']);
                $c->textarea('alamat')->label($l('origin.alamat'))->rules('nullable|string|max:500');
                $c->text('provinsi')->label($l('origin.provinsi'))->rules('nullable|string|max:100');
                $c->text('kota')->label($l('origin.kota'))->rules('nullable|string|max:100');
                $c->text('kecamatan')->label($l('origin.kecamatan'))->rules('nullable|string|max:100');
                $c->text('kode_pos')->label($l('origin.kode_pos'))->help($l('origin.kode_pos_help'))->rules(['nullable', 'regex:/^\d{5}$/']);
                $c->keywords(['alamat asal', 'origin', 'gudang', 'warehouse', 'kode pos']);
            })
            ->card('manual', $l('manual.label'), function (Card $c) use ($l) {
                $c->description($l('manual.description'));
                $c->toggle('pickup')->label($l('manual.pickup'))->help($l('manual.pickup_help'))->default(false);
                $c->text('pickup_label')->label($l('manual.pickup_label'))->rules('nullable|string|max:100');
                $c->keywords(['tarif manual', 'ambil di toko', 'pickup', 'ongkir']);
            })
            ->card('biteship', 'Biteship', function (Card $c) use ($l) {
                $c->description($l('biteship.description'));
                $c->toggle('enabled')->label($l('biteship.enabled'))->default(false);
                $c->secret('api_key')->label($l('biteship.api_key'))->help($l('biteship.api_key_help'))->rules('nullable|string|max:300');
                $c->text('couriers')->label($l('biteship.couriers'))->help($l('biteship.couriers_help'))->default('jne,jnt,sicepat,anteraja,pos')
                    ->rules(['nullable', 'string', 'max:200', 'regex:/^[a-z0-9_,\s]*$/']);
                $c->keywords(['biteship', 'kurir', 'courier', 'jne', 'jnt', 'j&t', 'sicepat', 'anteraja', 'resi', 'api key']);
            })
            ->card('general', $l('general.label'), function (Card $c) use ($l) {
                $c->number('markup')->label($l('general.markup'))->help($l('general.markup_help'))->default(0)->rules('required|integer|min:0|max:1000000');
                $c->keywords(['markup', 'biaya tambahan', 'ongkir']);
            });
    }
}
