# Eole Change Log

## 0.3.1 (beta)

- New compass widget (dashboard and mobile): direction, average wind speed, gusts, minimum wind speed, beacon status
and time of measurement, plus temperature, humidity, and pressure for FFVL beacons that measure these parameters.
The standard display remains available (“Widget Template” in the advanced settings).
- FFVL humidity and pressure are displayed by default when they are available.
- Tag search: collapsed "Information" column, buttons and labels on a single line.

## 0.3.0 (beta)

- New network: FFVL waypoints (open files from data.gouv.fr, Open License 2.0).
- Selecting the network in the device; the same number may exist in both networks.
- Searches for the 10 closest beacons in both networks simultaneously.
- FFVL: temperature, humidity, pressure, light levels, and voltage—data is generated only if the sensor measures them.

## 0.2.0 (beta)

- Searches for the 10 closest beacons around the Jeedom location or the entered coordinates.

## 0.1.0 (beta)

- OpenWindMap tag-based setup, commands using live API keys, raw JSON commands.
- One tag per device: duplication disabled, duplicates not allowed.
- Reading based on measurement intervals (minute-based cron job with skipping), without a daemon.
- Plugin version displayed on the configuration page.
- Prerequisites: Jeedom 4.5 or later, Debian 12 or later.
