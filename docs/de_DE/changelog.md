# Änderungsprotokoll Eole

## 0.3.0 (Beta)

- Neues Netzwerk: Wegmarken der FFVL (offene Dateien von data.gouv.fr, Open License 2.0).
- Auswahl des Netzes im Gerät; dieselbe Nummer kann in beiden Netzen vorkommen.
- Suche nach den 10 nächstgelegenen Beacons in beiden Netzwerken gleichzeitig.
- FFVL: Temperatur, Luftfeuchtigkeit, Luftdruck, Helligkeit und Spannungen werden nur erfasst, wenn der Sensor diese Werte misst.

## 0.2.0 (Beta)

- Suche nach den 10 nächstgelegenen Beacons rund um den Standort von Jeedom oder die eingegebenen Koordinaten.

## 0.1.0 (Beta)

- Ausstattung mit OpenWindMap-Beacons, Befehle unter Verwendung der Live-API-Schlüssel, rohe JSON-Befehle.
- Ein Tag pro Gerät: Duplizierung deaktiviert, Duplikate werden abgelehnt.
- Auslesen der Messwerte im Echtzeit-Modus (Cron-Minute mit Sprung), ohne Daemon.
- Auf der Konfigurationsseite angezeigte Plugin-Version.
- Voraussetzungen: Mindestens Jeedom 4.5, mindestens Debian 12.
