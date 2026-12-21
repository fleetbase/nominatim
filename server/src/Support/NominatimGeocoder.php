<?php

namespace Fleetbase\Nominatim\Support;

use Fleetbase\Nominatim\Http\ApiKeyClient;
use Geocoder\Provider\Nominatim\Nominatim;
use Geocoder\Provider\Provider;
use Psr\Http\Client\ClientInterface;

/**
 * Nominatim as a Fleet-Ops geocoding provider: what the system administrator
 * sees and fills in, and how a geocoder is built from those settings.
 */
class NominatimGeocoder
{
    public const KEY = 'nominatim';

    /**
     * The OpenStreetMap Foundation's public server. Its usage policy allows
     * one request a second and asks for an identifying user agent.
     */
    public const PUBLIC_SERVER = 'https://nominatim.openstreetmap.org';

    public const DEFAULT_API_KEY_PARAMETER = 'key';

    /**
     * The configuration for a Fleet-Ops GeocoderProviderDescriptor.
     *
     * @return array<string, mixed>
     */
    public static function descriptor(): array
    {
        return [
            'key'            => static::KEY,
            'name'           => 'Nominatim',
            'description'    => 'OpenStreetMap search. The public server allows one request a second; use your own or a hosted one for more.',
            'package'        => 'fleetbase/nominatim-api',
            'provider_class' => Nominatim::class,
            'docs_url'       => 'https://nominatim.org/release-docs/latest/api/Overview/',
            'capabilities'   => ['forward' => true, 'reverse' => true, 'nearby' => false],
            'schema'         => [
                [
                    'key'      => 'url',
                    'label'    => 'Server URL',
                    'type'     => 'url',
                    'required' => true,
                    'default'  => static::PUBLIC_SERVER,
                    'help'     => 'The address of the Nominatim API, without /search.',
                ],
                [
                    'key'      => 'user_agent',
                    'label'    => 'User agent',
                    'type'     => 'text',
                    'required' => true,
                    'help'     => 'Identifies this installation to the server, for example "Acme Logistics (ops@acme.example)". The public server refuses requests without one.',
                ],
                [
                    'key'   => 'api_key',
                    'label' => 'API key',
                    'type'  => 'secret',
                    'help'  => 'Only for a hosted server that asks for one. Sent with every request as the query parameter below.',
                ],
                [
                    'key'     => 'api_key_parameter',
                    'label'   => 'API key parameter',
                    'type'    => 'text',
                    'default' => static::DEFAULT_API_KEY_PARAMETER,
                    'help'    => 'The query parameter the server expects the API key in.',
                ],
            ],
            'factory' => [static::class, 'make'],
        ];
    }

    /**
     * The geocoder-php provider for the saved settings.
     *
     * @param array<string, mixed> $settings
     */
    public static function make(array $settings, ClientInterface $http): Provider
    {
        $url       = rtrim(trim((string) ($settings['url'] ?? '')), '/');
        $userAgent = trim((string) ($settings['user_agent'] ?? ''));

        if ($url === '') {
            throw new \InvalidArgumentException('Nominatim needs a server URL.');
        }

        if ($userAgent === '') {
            throw new \InvalidArgumentException('Nominatim needs a user agent that identifies this installation.');
        }

        return new Nominatim(static::withApiKey($http, $settings), $url, $userAgent);
    }

    /**
     * The HTTP client, sending the API key with every request when one is set.
     *
     * @param array<string, mixed> $settings
     */
    public static function withApiKey(ClientInterface $http, array $settings): ClientInterface
    {
        $apiKey    = trim((string) ($settings['api_key'] ?? ''));
        $parameter = trim((string) ($settings['api_key_parameter'] ?? '')) ?: static::DEFAULT_API_KEY_PARAMETER;

        return $apiKey !== '' ? new ApiKeyClient($http, $parameter, $apiKey) : $http;
    }
}
