<?php

use Digitalku\Core\Access\PermissionRegistry;
use Digitalku\Modules\Shipping\Tests\Fixtures\User;
use Digitalku\Modules\Shipping\Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class)->in('Feature');

const BITESHIP_KEY = 'biteship_test.Rahasia123';

/** @param  list<string>  $roles */
function shippingUser(array $roles = [PermissionRegistry::ADMIN]): User
{
    static $n = 0;
    $n++;
    app(PermissionRegistry::class)->sync();
    $user = User::create(['name' => 'User '.$n, 'username' => 'user'.$n, 'email' => "user{$n}@x.test", 'password' => 'Secret123']);
    $user->assignRole($roles);
    $user->enableTwoFactor('totp', ['aaaaa-bbbbb'], 'JBSWY3DPEHPK3PXP');

    return $user;
}

function biteshipOn(): void
{
    settings()->set('shipping.biteship.enabled', true);
    settings()->set('shipping.biteship.api_key', BITESHIP_KEY);
    settings()->set('shipping.biteship.couriers', 'jne,sicepat');
    settings()->set('shipping.origin.kode_pos', '40111');
    settings()->set('shipping.origin.nama', 'Toko Uji');
    settings()->set('shipping.origin.telepon', '0811111111');
    settings()->set('shipping.origin.alamat', 'Jl. Asal 1');
}
