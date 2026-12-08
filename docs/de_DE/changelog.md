# Änderungsprotokoll Eole

## 0.3.1 (Beta)

- Neues Kompass-Widget (Dashboard und Mobilgeräte): Windrichtung, Durchschnittswindgeschwindigkeit, Windböen, Mindestwindgeschwindigkeit, Status der Funkbake
sowie Messzeit, Temperatur, Luftfeuchtigkeit und Luftdruck für die FFVL-Sender, die diese Werte messen.
Die Standardanzeige bleibt weiterhin verfügbar („Widget-Vorlage“ in den erweiterten Einstellungen).
- Luftfeuchtigkeit und FFVL-Druck werden standardmäßig angezeigt, sobald sie vorliegen.
- Suche nach Tags: reduzierte Informationsspalte, Schaltflächen und Beschriftungen in einer Zeile.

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
