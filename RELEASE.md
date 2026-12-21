> v0.0.1 ~ "Nominatim as a geocoder for Fleet-Ops"

---
## Highlights

- **Nominatim is a geocoding provider.** Choose it under System admin → Platform → Maps & routing → Geocoder.
- **Any Nominatim server.** The public OpenStreetMap server is the default. Set a Server URL for your own server or a hosted service.
- **User agent is required**, as the public server's usage policy asks.
- **Optional API key** for hosted services, sent as a query parameter you can name (`key` by default). It is stored encrypted and never sent back to the console.

## Requirements

- Fleetbase v0.10.0 or later with Fleet-Ops. On earlier versions the extension installs but does nothing.
- PHP 8.2 or later.
