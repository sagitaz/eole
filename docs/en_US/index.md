# Eole Plugin

Retrieves the wind data measured by a sensor from one of these two networks:

- [OpenWindMap](https://www.openwindmap.org), a cooperative network of Windbird and Pioupiou weather stations;
- the [FFVL beacon network](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre)
(French Free Flight Federation), more than 600 beacons at or near free flight and kite sites.

Built-in compass widget—no daemons, no dependencies.

## Prerequisites

- Jeedom 4.5 or later.
- Debian 12 or later.

## Setup

1. Add a device.
2. Select tag:
   - or with **search**, which combines both networks: based on Jeedom's location (Settings > System > Configuration >
(Information) or manually entered contact details, the plugin suggests the **10 most
contacts**, from closest to farthest, along with their distance, status, and last
measurement. Clicking **Select** fills in the network and number. A tag already used by another device is
is flagged and cannot be selected;
   - either by selecting the **network** and entering the **number**: for OpenWindMap, it's the number
in the tag's address, for example `2057` for `openwindmap.org/windbird-2057`; for the FFVL,
This is the `idBalise` identifier.
3. Save: The commands are created and an initial scan is performed.

A tag (network and number) can be associated with only **one device**: the save is rejected if the number is
already in use, and equipment duplication is disabled.

## Commands

### Common to both networks

Wind readings have the same logicalId regardless of the network, so that scenarios and applications
treat them the same way.

| Name | logicalId | OpenWindMap | FFVL | Type | Unit |
|---|---|---|---|---|---|
| Average wind speed | `wind_speed_avg` | `measurements.wind_speed_avg` | `vitesseVentMoy` | numeric, historical, `WIND_SPEED` | km/h |
| Rafale | `wind_speed_max` | `measurements.wind_speed_max` | `vitesseVentMax` | numeric, historical | km/h |
| Minimum wind speed | `wind_speed_min` | `measurements.wind_speed_min` | `minWindSpeed` | numeric, historical | km/h |
| Wind direction | `wind_heading` | `measurements.wind_heading` | `directVentMoy` | numeric, historical, `WIND_DIRECTION` | ° |
| Measurement date | `measurements_date` | `measurements.date` | `date` | text | |
| Tag name | `name` | `meta.name` | `name` | text | |
| Latitude / Longitude | `latitude` / `longitude` | `location.latitude` / `.longitude` | `latitude` / `longitude` | numeric | ° |
| JSON | `json` | raw API response | raw tag data | text | |
| Refresh | `refresh` | | | action | |

### OpenWindMap only

| Name | logicalId | JSON Key | type | Unit |
|---|---|---|---|---|
| Online tag | `state` | `status.state` (`on` = 1) | binary, logged | |
| Radio quality | `snr` | `status.snr` | digital | dB |
| Status Date | `status_date` | `status.date` | text | |
| Valid GPS location | `location_success` | `location.success` | binary | |
| GPS accuracy (HDOP) | `hdop` | `location.hdop` | digital | |
| Date of the post | `location_date` | `location.date` | text | |

Average wind speed, minimum wind speed, and wind gusts are calculated by the sensor based on the 4 minutes preceding the measurement.
`measurements.pressure` is not included: the API always returns it as empty.

### FFVL only

The logicalIDs correspond to the keys in the FFVL files. Measurements marked “if measured” are not created
only in the first data set that contains them, since not all tags send them.

| Name | logicalId | Type | Unit |
|---|---|---|---|
| Instantaneous direction | `directVentInst` | digital, logged, if measured | ° |
| Temperature | `temperature` | numeric, logged, `TEMPERATURE`, if measured | °C |
| Humidity | `hydrometry` | digital, historical, `HUMIDITY`, if measured | % |
| Pressure | `pressure` | digital, logged, `PRESSURE`, if measured | hPa |
| Brightness | `brightness` | digital, if measured | unknown |
| Brightness (0–100) | `LUM` | digital, if measured | % |
| Solar panel voltage | `u_sol` | digital, if measured | V |
| Battery voltage | `u_bat` | digital, logged, if measured | V |
| Altitude | `altitude` | numeric | m |
| Department | `departement` | text | |
| Station type | `station_type` | text (ADISON, HOLFUY…) | |
| Under maintenance | `en_maintenance` | binary, archived | |

- Voltages are displayed in millivolts (e.g., `12800`); the plugin converts them to volts (12.8 V).
- The contact information for the tag managers listed in `balises.json` (name, phone number, email) does not
are neither stored nor displayed by the plugin.
- OPENWINDMAP-type FFVL beacons do not have FFVL readings: the search displays them in the network
OpenWindMap.

In both networks, the direction indicates **where** the wind is coming from (0° = north). The dates are converted
in the Jeedom time zone, and measurements are logged at the time they were taken, not at the time they were read.

## Widget

The plugin has its own widget, both on the dashboard and in the mobile version:

- a **compass** whose needle indicates the direction of the wind: a north wind (0°) gives a
an arrow pointing from north to south;
- the **average wind speed** (roughly), the wind direction stated clearly and in degrees (e.g., `NNE 22°`), the **gust**, and the
**minimum wind**;
- for FFVL transmitters: **temperature**, **humidity**, and **pressure**, if the transmitter measures them
and if the command is visible;
- the **status** of the beacon (online/offline for OpenWindMap, in service/under maintenance for the
FFVL) and the **measurement time**. The display turns orange, and the arrow fades, when the last
The measurement was taken more than 30 minutes ago.

Values are updated in real time, without reloading the page. To return to the standard view of
Jeedom (one tile per command), uncheck **Widget Template** in the advanced settings of
equipment.

## Refresh

- **OpenWindMap**: The plugin's cron job runs every minute but only calls the API when a new
A reading is expected (4 minutes after the previous one). All readings are retrieved, with a delay of one
no more than one minute, and the limit of one call per minute per beacon required by OpenWindMap is observed.
If the beacon stops broadcasting, the calls become less frequent (every 5 minutes after 15 minutes of silence,
every 15 minutes after one hour).
- **FFVL**: `releves.json`, republished every 5 minutes, is downloaded only once every
5 minutes for all FFVL beacons. `balises.json` (names, locations) is cached for one day.
- The list of OpenWindMap tags used by the search is cached for one hour.

## Acknowledgments and the PiouPiou plugin

Thanks to **theju**, who created the **PiouPiou** plugin, the first to provide wind tags for this
network in Jeedom.

This plugin has not been maintained since 2021 and can no longer be installed. Since the manufacturer went bankrupt, the
The Pioupiou network has been taken over by the OpenWindMap cooperative, which also launched the Windbird sensors. Eole
takes over: it uses the current OpenWindMap API and supports both the old and new tags
Pioupiou, just like the Windbirds.

## Data License

- Wind data (c) contributors to the OpenWindMap wind network <https://www.openwindmap.org>, under
[Community License](https://api.openwindmap.org/data-licensing).
  
- FFVL Data: French Free Flight Federation, dataset
[FFVL Weather Beacon Network](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre),
under the [Open License 2.0](https://www.etalab.gouv.fr/licence-ouverte-open-licence/).
