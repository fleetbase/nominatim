<p align="center">
    <a href="https://nominatim.org"><img src="https://raw.githubusercontent.com/osm-search/nominatim-ui/master/public/theme/logo.png" alt="Nominatim" height="100" /></a>
</p>
<p align="center">
    <strong>Nominatim for Fleetbase</strong>
</p>
<p align="center">
    Geocode with <a href="https://nominatim.org">Nominatim</a> and OpenStreetMap data, with no Google account.
</p>

---

## Overview

This extension adds [Nominatim](https://nominatim.org), the OpenStreetMap search engine, as a geocoding provider for [Fleetbase](https://github.com/fleetbase/fleetbase) Fleet-Ops. Use the public server, your own, or a hosted Nominatim service.

Once installed, Nominatim appears as a choice under **System admin → Platform → Maps & routing → Geocoder**. Every address search, address-to-coordinates lookup and coordinates-to-address lookup in Fleet-Ops then goes through it.

Free and open source, under the AGPL-3.0 license.

## Requirements

* Fleetbase v0.10.0 or later, with Fleet-Ops installed. Earlier versions have no geocoder registry; on those the extension installs but does nothing.
* PHP 8.2 or later

## Installation

**From the console.** Open **Extensions**, find **Nominatim** and choose **Install**.

**With Composer.** In the `api/extensions` directory of a source install, where Fleetbase's registry is already set up:

```bash
composer require fleetbase/nominatim-api
```

There is nothing to build for the console.

## Setup

1. Sign in as a system administrator and open **System admin → Platform → Maps & routing**.
2. Under **Geocoder**, choose **Nominatim**.
3. Fill in the settings below.
4. Use **Test lookup** to try an address before saving.
5. Save.

| Setting | Required | Default | What it is |
| --- | --- | --- | --- |
| Server URL | Yes | `https://nominatim.openstreetmap.org` | The address of the Nominatim API, without `/search`. |
| User agent | Yes | | Identifies your installation to the server, for example `Acme Logistics (ops@acme.example)`. The public server refuses requests without one. |
| API key | No | | Only for a hosted server that asks for one. Stored encrypted and never sent back to the console. |
| API key parameter | No | `key` | The query parameter the server expects the API key in. |

### Choosing a server

**The public server** (`nominatim.openstreetmap.org`) is run by the OpenStreetMap Foundation on donated hardware. Its [usage policy](https://operations.osmfoundation.org/policies/nominatim/) allows at most one request a second, asks for a user agent that identifies you, and does not allow heavy use. It suits a trial or a small operation. It does not suit a busy dispatch desk or bulk imports.

**Your own server** has no such limits. See the [Nominatim installation guide](https://nominatim.org/release-docs/latest/admin/Installation/). Enter its address as the Server URL.

**A hosted service** that speaks the Nominatim API also works. Enter its base address as the Server URL, including any version prefix the service uses, then its API key and the name of the query parameter it expects the key in.

### What to expect

* **Addresses and coordinates both work.** Creating a place from an address, importing orders with addresses, and dropping a pin on the map all use Nominatim.
* **Keyword search around a point is not available.** A search for a keyword near a location (a business name near a driver, for example) is answered as a plain address search, without the nearby results Google gives. Saved places are searched as always.
* **Results come back in the language set for Fleetbase** when OpenStreetMap has the name in that language.
* **Attribution.** OpenStreetMap data is © OpenStreetMap contributors under the [ODbL](https://www.openstreetmap.org/copyright).

## Development

This is a server-only extension: there is no Ember engine, because Fleet-Ops draws the settings form from the fields the provider declares.

```bash
composer install
```

```bash
composer test
```

`composer test` runs the code style check (`composer test:lint`), static analysis (`composer test:types`) and the unit tests (`composer test:unit`). `composer lint` fixes code style.

The tests need neither Fleet-Ops nor a geocoding server. They use recorded responses, and stand-ins for the two Fleet-Ops registry classes in `server/stubs/fleetops.php` when Fleet-Ops is not installed.

```
├── server
│   ├── src
│   │   ├── Http/ApiKeyClient.php            adds the API key to each request
│   │   ├── Providers/NominatimServiceProvider.php registers the provider with Fleet-Ops
│   │   └── Support/NominatimGeocoder.php          the settings fields and the geocoder factory
│   ├── stubs                                Fleet-Ops stand-ins for tests and static analysis
│   └── tests
├── docs/listing.md                          the text of the registry listing
├── composer.json
└── extension.json
```

## How it works

Fleet-Ops keeps a registry of geocoding providers. This extension's service provider adds one entry to it:

```php
$this->callAfterResolving(GeocoderProviderRegistry::class, function (GeocoderProviderRegistry $registry) {
    $registry->register(new GeocoderProviderDescriptor(NominatimGeocoder::descriptor()));
});
```

The descriptor names the provider, lists its settings fields, and gives a factory that builds a [geocoder-php](https://github.com/geocoder-php/nominatim-provider) provider from the saved settings. Fleet-Ops does the rest: it renders the form, stores the settings (secrets encrypted), applies the request timeout, and sends every address and coordinate lookup through the chosen provider.

The same pattern works for any geocoder. To add another, copy this repository and change the descriptor.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Bug reports and pull requests are welcome.

## License

[AGPL-3.0-or-later](LICENSE.md). Free to use, change and share under its terms.

The Nominatim name and logo belong to the Nominatim project and are shown here only to identify it. This extension is made by Fleetbase and is not affiliated with or endorsed by the Nominatim project.
