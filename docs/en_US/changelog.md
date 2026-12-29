# Eole Change Log

## 0.4.1 (beta)

- Criteria: default maximum average wind speed of 20 km/h and maximum gust speed of 25 km/h; these values can be modified or cleared.
Any limits that have already been entered are retained.
- Panel: The notation “direction not evaluated” appears on the waypoint charts when no preferred direction has been selected.
- Jeedom 4.6 or later

## 0.4.0 (beta)

- New **panel**: one map per sensor (direction, average wind speed, gusts, trend, graph of the last 3
hours), followed by details including wind history and a wind rose.
- New **Criteria** tab in the equipment section: favorable directions, average wind speed, and maximum wind gust. They
provide the card colors and the value of the new **Conditions** command, which can be used in scenarios.
- Background: Jeedom's logging no longer calculates the average of the directions (350° and 10° used to equal 180°) and
records the maximum gust and minimum wind speed for each hour. Data already archived is not corrected.

## 0.3.2 (beta)

- New **Health** page: all sensors listed in a table, along with their status and the time of the last reading,
wind and battery voltage. The problematic beacons are at the top.
- OpenWindMap debug logs, one line per reading.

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
