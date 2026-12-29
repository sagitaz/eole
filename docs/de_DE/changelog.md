# Änderungsprotokoll Eole

## 0.4.1 (Beta)

- Kriterien: Standardmäßig maximale Durchschnittswindgeschwindigkeit von 20 km/h und maximale Windböen von 25 km/h; diese Werte können geändert oder gelöscht werden.
Die bereits eingegebenen Grenzwerte bleiben erhalten.
- Panel: Vermerk „Richtung nicht bewertet“ auf den Karten der Markierungen, bei denen keine bevorzugte Richtung ausgewählt wurde.
- Jeedom 4.6 oder höher

## 0.4.0 (Beta)

- Neues **Panel**: eine Karte pro Messpunkt (Richtung, Durchschnittswindgeschwindigkeit, Windböen, Tendenz, Kurve der letzten 3
Stunden), gefolgt von den Details mit dem Windverlauf und der Windrose.
- Neuer Reiter **Kriterien** unter „Ausstattung“: günstige Windrichtungen, durchschnittliche Windgeschwindigkeit und maximale Windböen. Sie
geben die Farbe der Karten und den Wert des neuen Befehls **Bedingungen** an, der in Szenarien verwendet werden kann.
- Historie: Die Protokollierung von Jeedom berechnet nicht mehr den Mittelwert der Richtungen (350° und 10° ergaben 180°) und
speichert die maximale Windböe und die minimale Windgeschwindigkeit jeder Stunde. Bereits archivierte Daten werden nicht korrigiert.

## 0.3.2 (Beta)

- Neue Seite **Gesundheit**: Alle Sensoren in einer Tabelle, mit ihrem Status, dem Zeitpunkt der letzten Messung,
Wind und Spannung der Batterie. Die betroffenen Sensoren befinden sich oben.
- OpenWindMap-Debug-Protokolle mit jeweils einer Zeile pro Messwert.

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
