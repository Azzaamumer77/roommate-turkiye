# Maps

MapLibre GL JS draws the maps; the map data is OpenStreetMap-based and comes from a provider chosen by configuration. Google Maps is not required. The plain "Directions" and "nearby" links on a listing still open Google Maps in a new tab; they use no API or key.

## Where maps appear
| Screen | Behaviour |
|---|---|
| Property form | **Set location on the map**, tap or drag the pin, **Confirm**, then save. Starts at the chosen district. Coordinates can also be typed. |
| Listing page | **Show map**: a circle for the approximate area. Without a pin, the district only. |
| Search, map view | Markers for every match (up to 500), following the filters. A marker opens previews; a preview opens the listing. Nearby markers are grouped by screen distance. |

MapLibre (about 310 KB compressed, plus its worker) and map tiles are downloaded only when a map is opened.

## Location privacy
- The pin and street address are private: owner and authorised staff only. They are hidden from model serialisation and never read by the public presenter.
- On every save a **public point** is stored: the centre of a fixed grid square of 0.01° by 0.012° (about 1.1 by 1 km). Listing pages, cards, search markers, the cards endpoint and distances all use it.
- Snapping, not random offsets, means repeated visits and moves within a square reveal nothing more.
- The circle (800 m) always contains the home. Public maps stop at zoom 14.
- **Do not change the cell size once homes are public** (`PublicLocation`): two grids could be overlaid to narrow a position.

Limits: in sparsely built areas a square may hold very few homes. The neighbourhood name, the publisher's own text and photos can reveal more than the map does. Uploaded photos have their GPS data removed.

## Providers
Set in the environment (`config/maps.php`). With neither address set, the site works and says the map is unavailable.

| Variable | Meaning |
|---|---|
| `MAP_STYLE_URL` | MapLibre style document (vector). Used first. |
| `MAP_TILE_URL` | Raster tiles, `.../{z}/{x}/{y}.png`. |
| `MAP_ATTRIBUTION` | Extra credit the provider requires. |

"© OpenStreetMap contributors" is always shown under each map, and the style's own credits appear on it.

### Tiles
Development uses OpenFreeMap (`https://tiles.openfreemap.org/styles/liberty`): no key or account. It is offered as is, with no service guarantee, so do not rely on it in production without reading its current terms and accepting that. The public `tile.openstreetmap.org` servers are not meant for production traffic.

For production choose a provider that states: permitted commercial use and volume, uptime, price, required attribution, and where visitor requests are processed (visitors' IP addresses and viewed areas reach that provider: cover this in the privacy notice). Self-hosting tiles is the alternative. No paid service or key has been added.

### Geocoding
**None is used.** There is no address search or autocomplete; publishers pick province, district and neighbourhood from reference data and place a pin. The public Nominatim service must not be used for autocomplete. If address search is wanted later, it needs a provider whose terms allow autocomplete and storing results, called from the server with a key kept there.

## University distances
Straight line from the public point to the university's point, rounded to half a kilometre: the three nearest within 15 km, plus those the publisher marked. Never presented as walking, driving or transit distance. Without a pin, or without a university position, no figure is given. See [UNIVERSITY_COORDINATES.md](UNIVERSITY_COORDINATES.md).

## Not built
- Neighbourhoods have no coordinates, so the picker starts at district level.
- Right-to-left shaping of Arabic or Urdu labels *inside* the map needs an extra MapLibre plugin; labels in Türkiye are mainly Latin script.
- No drawing of search areas or distance sorting.
