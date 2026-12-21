<?php

use Fleetbase\Nominatim\Http\ApiKeyClient;
use Fleetbase\Nominatim\Support\NominatimGeocoder;
use Geocoder\Provider\Nominatim\Nominatim;
use Geocoder\Query\GeocodeQuery;
use Geocoder\Query\ReverseQuery;

$settings = fn (array $overrides = []) => array_merge([
    'url'        => 'https://nominatim.example.test',
    'user_agent' => 'Acme Logistics (ops@acme.example)',
], $overrides);

test('the descriptor describes Nominatim to Fleet-Ops', function () {
    $descriptor = NominatimGeocoder::descriptor();

    expect($descriptor['key'])->toBe('nominatim')
        ->and($descriptor['name'])->toBe('Nominatim')
        ->and($descriptor['package'])->toBe('fleetbase/nominatim-api')
        ->and($descriptor['provider_class'])->toBe(Nominatim::class)
        ->and($descriptor['capabilities'])->toBe(['forward' => true, 'reverse' => true, 'nearby' => false])
        ->and(is_callable($descriptor['factory']))->toBeTrue();
});

test('the settings form asks for a server, a user agent and an optional API key', function () {
    $schema = collect(NominatimGeocoder::descriptor()['schema'])->keyBy('key');

    expect($schema->keys()->all())->toBe(['url', 'user_agent', 'api_key', 'api_key_parameter'])
        ->and($schema['url']['type'])->toBe('url')
        ->and($schema['url']['required'])->toBeTrue()
        ->and($schema['url']['default'])->toBe('https://nominatim.openstreetmap.org')
        ->and($schema['user_agent']['required'])->toBeTrue()
        ->and($schema['api_key']['type'])->toBe('secret')
        ->and($schema['api_key']['required'] ?? false)->toBeFalse()
        ->and($schema['api_key_parameter']['default'])->toBe('key');
});

test('an address is looked up on the configured server', function () use ($settings) {
    $http     = fakeClient(fixture('search.json'));
    $provider = NominatimGeocoder::make($settings(['url' => 'https://nominatim.example.test/']), $http);

    $address = $provider->geocodeQuery(GeocodeQuery::create('Pariser Platz 1, Berlin')->withLocale('de'))->first();
    $request = $http->lastRequest();

    expect($provider)->toBeInstanceOf(Nominatim::class)
        ->and($request->getUri()->getHost())->toBe('nominatim.example.test')
        ->and($request->getUri()->getPath())->toBe('/search')
        ->and($http->lastQuery()['q'])->toBe('Pariser Platz 1, Berlin')
        ->and($request->getHeaderLine('User-Agent'))->toBe('Acme Logistics (ops@acme.example)')
        ->and($address->getStreetName())->toBe('Pariser Platz')
        ->and($address->getStreetNumber())->toBe('1')
        ->and($address->getLocality())->toBe('Berlin')
        ->and($address->getPostalCode())->toBe('10117')
        ->and($address->getCountry()->getCode())->toBe('DE')
        ->and($address->getCoordinates()->getLatitude())->toBe(52.5166047)
        ->and($address->getCoordinates()->getLongitude())->toBe(13.3809897);
});

test('coordinates are looked up on the configured server', function () use ($settings) {
    $http     = fakeClient(fixture('reverse.json'));
    $provider = NominatimGeocoder::make($settings(), $http);

    $address = $provider->reverseQuery(ReverseQuery::fromCoordinates(48.8588897, 2.320041))->first();

    expect($http->lastRequest()->getUri()->getPath())->toBe('/reverse')
        ->and($http->lastQuery()['lat'])->toBe('48.8588897')
        ->and($http->lastQuery()['lon'])->toBe('2.320041')
        ->and($address->getStreetName())->toBe('Rue de Bourgogne')
        ->and($address->getLocality())->toBe('Paris')
        ->and($address->getCountry()->getCode())->toBe('FR');
});

test('no API key is sent when none is set', function () use ($settings) {
    $http = fakeClient(fixture('search.json'));

    NominatimGeocoder::make($settings(['api_key' => '  ']), $http)->geocodeQuery(GeocodeQuery::create('Berlin'));

    expect(NominatimGeocoder::withApiKey($http, $settings()))->toBe($http)
        ->and($http->lastQuery())->not->toHaveKey('key');
});

test('the API key is sent as the default query parameter', function () use ($settings) {
    $http = fakeClient(fixture('search.json'));

    NominatimGeocoder::make($settings(['api_key' => 'secret-key', 'api_key_parameter' => '']), $http)->geocodeQuery(GeocodeQuery::create('Berlin'));

    expect(NominatimGeocoder::withApiKey($http, $settings(['api_key' => 'secret-key'])))->toBeInstanceOf(ApiKeyClient::class)
        ->and($http->lastQuery()['key'])->toBe('secret-key')
        ->and($http->lastQuery()['q'])->toBe('Berlin');
});

test('the API key is sent as the configured query parameter', function () use ($settings) {
    $http = fakeClient(fixture('search.json'));

    NominatimGeocoder::make($settings(['api_key' => 'secret-key', 'api_key_parameter' => 'api_key']), $http)->geocodeQuery(GeocodeQuery::create('Berlin'));

    expect($http->lastQuery()['api_key'])->toBe('secret-key')
        ->and($http->lastQuery())->not->toHaveKey('key');
});

test('a server URL is required', function () use ($settings) {
    NominatimGeocoder::make($settings(['url' => ' ']), fakeClient());
})->throws(InvalidArgumentException::class, 'Nominatim needs a server URL.');

test('a user agent is required', function () use ($settings) {
    NominatimGeocoder::make($settings(['user_agent' => '']), fakeClient());
})->throws(InvalidArgumentException::class, 'Nominatim needs a user agent');

test('an address the server does not know resolves to no results', function () use ($settings) {
    $results = NominatimGeocoder::make($settings(), fakeClient('[]'))->geocodeQuery(GeocodeQuery::create('nowhere at all'));

    expect($results->isEmpty())->toBeTrue();
});
