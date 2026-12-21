<?php

use Fleetbase\FleetOps\Support\Geocoding\GeocoderProviderRegistry;
use Fleetbase\Nominatim\Providers\NominatimServiceProvider;
use Geocoder\Provider\Nominatim\Nominatim;
use Illuminate\Container\Container;

function nominatimApp(): Container
{
    $app = new Container();
    $app->singleton(GeocoderProviderRegistry::class, fn () => new GeocoderProviderRegistry());

    return $app;
}

test('Nominatim is registered when the geocoder registry is resolved', function () {
    $app = nominatimApp();
    (new NominatimServiceProvider($app))->register();

    $descriptor = $app->make(GeocoderProviderRegistry::class)->findByKey('nominatim');

    expect($descriptor)->not->toBeNull()
        ->and($descriptor->key)->toBe('nominatim');
});

test('Nominatim is registered when the registry was resolved first', function () {
    $app      = nominatimApp();
    $registry = $app->make(GeocoderProviderRegistry::class);

    (new NominatimServiceProvider($app))->register();

    expect($registry->findByKey('nominatim'))->not->toBeNull();
});

test('the registered provider builds a Nominatim geocoder from saved settings', function () {
    $app = nominatimApp();
    (new NominatimServiceProvider($app))->register();

    $provider = $app->make(GeocoderProviderRegistry::class)->findByKey('nominatim')->make(
        ['url' => 'https://nominatim.example.test', 'user_agent' => 'Acme Logistics'],
        fakeClient()
    );

    expect($provider)->toBeInstanceOf(Nominatim::class);
});
