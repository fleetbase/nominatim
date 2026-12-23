Nominatim is the OpenStreetMap search engine. With this extension Fleet-Ops uses it for every address search, address-to-coordinates lookup and coordinates-to-address lookup, instead of Google.

## What it does

- **Any Nominatim server.** The public OpenStreetMap server is filled in for you. Enter another address for your own server or a hosted service.
- **Languages.** Results come back in the language Fleetbase is set to, where OpenStreetMap has the name in that language.
- **Test lookup.** Try an address with the settings before you save them.
- **API key.** For hosted services that ask for one. It is stored encrypted and never sent back to the console.

## What you need

- Fleetbase 0.10.0 or later, with Fleet-Ops.
- A user agent that identifies your installation, for example your company and an email address. The public server refuses requests without one.
- For more than light use, your own Nominatim server or a hosted one. The public server allows at most one request a second and does not allow heavy use.

## What is not supported

- Keyword search near a point, such as a business name close to a driver. It is answered as a plain address search. Saved places are searched as always.
- Maps and routing. This extension only looks up addresses and coordinates; the map and the routing engine have their own settings.

OpenStreetMap data is © OpenStreetMap contributors under the ODbL.

The Nominatim name belongs to the Nominatim project and is used here only to identify it. This extension is made by Fleetbase and is not affiliated with or endorsed by the Nominatim project.
