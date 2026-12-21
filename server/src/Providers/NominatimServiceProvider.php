<?php

namespace Fleetbase\Nominatim\Providers;

use Fleetbase\FleetOps\Support\Geocoding\GeocoderProviderDescriptor;
use Fleetbase\FleetOps\Support\Geocoding\GeocoderProviderRegistry;
use Fleetbase\Nominatim\Support\NominatimGeocoder;
use Illuminate\Support\ServiceProvider;

/**
 * Adds Nominatim to the geocoders a system administrator can choose under
 * Admin -> Platform -> Maps and routing.
 */
class NominatimServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // A Fleet-Ops from before the geocoder provider registry has nothing
        // to register with; the extension then does nothing.
        if (!class_exists(GeocoderProviderRegistry::class) || !class_exists(GeocoderProviderDescriptor::class)) {
            return;
        }

        $this->callAfterResolving(GeocoderProviderRegistry::class, function (GeocoderProviderRegistry $registry) {
            $registry->register(new GeocoderProviderDescriptor(NominatimGeocoder::descriptor()));
        });
    }
}
