# Eole-Plugin

Ruft die von einer Messstation eines der beiden folgenden Netzwerke gemessenen Winddaten ab:

- [OpenWindMap](https://www.openwindmap.org), ein kooperatives Netzwerk aus Windbird- und Pioupiou-Sendeanlagen;
- das [Beacon-Netzwerk der FFVL](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre)
(Französischer Verband für Freiflug), mehr als 600 Sender an oder in der Nähe von Freiflug- und Kite-Standorten.

Integriertes Kompass-Widget, keine Daemons, keine Abhängigkeiten.

## Voraussetzungen

- Jeedom 4.5 oder neuer.
- Debian 12 oder neuer.

## Konfiguration

1. Gerät hinzufügen.
2. Tag auswählen:
   - entweder über die **Suche**, die beide Netzwerke miteinander verknüpft: rund um den Standort von Jeedom (Einstellungen > System > Konfiguration >
(Informationen) oder manuell eingegebene Kontaktdaten schlägt das Plugin die **10 relevantesten Tags** vor
Angehörige**, vom nächsten bis zum entferntesten, mit ihrer Entfernung, ihrem Zustand und ihrem letzten
Maßnahme. Durch Klicken auf **Auswählen** werden das Netzwerk und die Nummer automatisch ausgefüllt. Ein Tag, der bereits von einem anderen Gerät verwendet wird, ist
ist markiert und kann nicht ausgewählt werden;
   - entweder durch Auswahl des **Netzwerks** und Eingabe der **Nummer**: Bei OpenWindMap ist dies die Zahl
in der Tag-Adresse, zum Beispiel `2057` für `openwindmap.org/windbird-2057`; für die FFVL,
Das ist die Kennung `idBalise`.
3. Speichern: Die Befehle werden erstellt und ein erster Durchlauf erfolgt.

Ein Tag (Netzwerk und Nummer) kann nur **einem einzigen Gerät** zugeordnet werden: Die Speicherung wird abgelehnt, wenn die Nummer
bereits verwendet, und die Duplizierung von Geräten ist deaktiviert.

## Steuerungen

### Gemeinsam für beide Netzwerke

Die Windmesswerte haben unabhängig vom Netzwerk dieselbe „logicalId“, damit Szenarien und Anwendungen
behandeln sie auf die gleiche Weise.

| Name | logicalId | OpenWindMap | FFVL | Typ | Einheit |
|---|---|---|---|---|---|
| Durchschnittswindgeschwindigkeit | `wind_speed_avg` | `measurements.wind_speed_avg` | `vitesseVentMoy` | numerisch, historisiert, `WIND_SPEED` | km/h |
| Windböe | `wind_speed_max` | `measurements.wind_speed_max` | `vitesseVentMax` | numerisch, historisiert | km/h |
| Mindestwindgeschwindigkeit | `wind_speed_min` | `measurements.wind_speed_min` | `vitesseVentMin` | numerisch, historisiert | km/h |
| Windrichtung | `wind_heading` | `measurements.wind_heading` | `directVentMoy` | numerisch, historisiert, `WIND_DIRECTION` | ° |
| Messdatum | `measurements_date` | `measurements.date` | `date` | Text | |
| Bedingungen | `Bedingungen` | berechnet | berechnet | Text: `günstig`, `grenzwertig`, `ungünstig` oder `unbekannt` | |
| Name des Tags | `name` | `meta.name` | `Name` | Text | |
| Breitengrad / Längengrad | `latitude` / `longitude` | `location.latitude` / `.longitude` | `latitude` / `longitude` | numerisch | ° |
| JSON | `json` | Rohdaten der API | Rohdaten des Tags | Text | |
| Aktualisieren | `refresh` | | | Aktion | |

### Nur OpenWindMap

| Name | logicalId | JSON-Schlüssel | Typ | Einheit |
|---|---|---|---|---|
| Online-Tag | `state` | `status.state` (`on` = 1) | binär, protokolliert | |
| Funkqualität | `snr` | `status.snr` | digital | dB |
| Statusdatum | `status_date` | `status.date` | Text | |
| Gültige GPS-Position | `location_success` | `location.success` | binär | |
| GPS-Genauigkeit (HDOP) | `hdop` | `location.hdop` | numerisch | |
| Datum der Position | `location_date` | `location.date` | Text | |

Der Durchschnittswind, der Mindestwind und die Windböen werden von der Messstation anhand der Daten der letzten 4 Minuten vor der Messung berechnet.
`measurements.pressure` wird nicht übernommen: Die API gibt diesen Wert immer als leer zurück.

### Nur FFVL

Die logicalId-Werte entsprechen den Schlüsseln der FFVL-Dateien. Die mit „falls gemessen“ gekennzeichneten Messwerte werden nicht erstellt
nur beim ersten Datensatz, der sie enthält, da nicht alle Tags diese Daten senden.

| Name | logicalId | Typ | Einheit |
|---|---|---|---|
| Aktuelle Richtung | `directVentInst` | digital, mit Verlauf, sofern gemessen | ° |
| Temperatur | `temperature` | numerisch, mit Zeitreihe, `TEMPERATURE`, falls gemessen | °C |
| Luftfeuchtigkeit | `Hydrometrie` | digital, mit Verlaufsdaten, `HUMIDITY`, sofern gemessen | % |
| Druck | `Druck` | digital, historisiert, `PRESSURE`, falls gemessen | hPa |
| Helligkeit | `luminosite` | digital, falls gemessen | unbekannt |
| Helligkeit (0–100) | `LUM` | digital, falls gemessen | % |
| Spannung des Solarmoduls | `u_sol` | digital, falls gemessen | V |
| Batteriespannung | `u_bat` | digital, mit Verlaufsdaten, sofern gemessen | V |
| Höhe | `altitude` | numerisch | m |
| Abteilung | `departement` | Text | |
| Stationstyp | `station_type` | Text (ADISON, HOLFUY…) | |
| In Wartung | `en_maintenance` | Binär, protokolliert | |

- Die Spannungen werden in Millivolt angegeben (z. B. `12800`); das Plugin rechnet sie in Volt um (12,8 V).
- Die Kontaktdaten der für die Markierungen zuständigen Personen in `balises.json` (Name, Telefonnummer, E-Mail-Adresse) werden nicht
werden vom Plugin weder gespeichert noch angezeigt.
- FFVL-Beacons vom Typ OPENWINDMAP haben keine FFVL-Messwerte: Die Suche zeigt sie im Netzwerk an
OpenWindMap.

In beiden Netzwerken gibt die Richtung an, **woher** der Wind kommt (0° = Norden). Die Daten werden umgerechnet
in der Jeedom-Zeitzone, und die Messwerte werden zum Zeitpunkt der Messung protokolliert, nicht zum Zeitpunkt des Abrufs.

## Widget

Das Plugin verfügt über ein eigenes Widget, sowohl im Dashboard als auch in der mobilen Version:

- ein **Kompass**, dessen Pfeil anzeigt, aus welcher Richtung der Wind weht: Ein Nordwind (0°) ergibt einen
Pfeil, der vom Norden ausgeht und nach Süden zeigt;
- die **durchschnittliche Windgeschwindigkeit** in Grobangaben, die Windrichtung in Klartext und in Grad (z. B. `NNE 22°`), die **Windböen** und die
**Mindestwindstärke**;
- für FFVL-Sender: **Temperatur**, **Luftfeuchtigkeit** und **Luftdruck**, sofern der Sender diese Werte misst
und wenn der Befehl sichtbar ist;
- der **Status** des Senders (online/offline bei OpenWindMap, in Betrieb/in Wartung bei der
FFVL) und die **Messzeit**. Diese wird orange angezeigt, und der Pfeil wird ausgeblendet, wenn die letzte
Die Messung dauert mehr als 30 Minuten.

Die Werte werden in Echtzeit aktualisiert, ohne dass die Seite neu geladen wird. Um zur Standardansicht von
Jeedom (eine Kachel pro Befehl): Deaktivieren Sie **Widget-Vorlage** in den erweiterten Einstellungen von
die Ausrüstung.

## Windkriterien

Auf der Registerkarte **Kriterien** des Geräts wird der für diese Markierung geeignete Wind angegeben:

- die **günstigen Windrichtungen**, aus welchen Richtungen der Wind kommen muss;
- die **maximale Durchschnittswindgeschwindigkeit**, standardmäßig 20 km/h;
- die **maximale Windböe**, standardmäßig 25 km/h.

Die Standardwerte sind ein vorsichtiger Ausgangspunkt für das Gleitschirmfliegen und sollten an Ihr Niveau und Ihre
praktisch (Kitesurfen erfordert oft mehr Wind) und vom Standort. Die Windrichtungen hängen ab von
jedes Standorts: Solange keine ausgewählt ist, wird nur die Windstärke gemessen und auf dem Display angezeigt.

Ein leer gelassenes Kriterium wird ignoriert. Das schlechteste der Kriterien bestimmt den Wert des Befehls **Bedingungen**:

| Wert | Farbe | Bedeutung |
|---|---|---|
| `günstig` | grün | Alle Kriterien sind erfüllt |
| `Grenzwert` | orange | Windrichtung in einem benachbarten Sektor oder Windstärke von mehr als 80 % eines Maximalwerts |
| `ungünstig` | rot | Mindestens ein Kriterium wird nicht erfüllt |
| `unbekannt` | grau | Keine Kriterien oder zu alte Messung (siehe Seite „Gesundheit“) |

Diese Werte werden niemals übersetzt: Ein Szenario kann beispielsweise ausgelöst werden, wenn der Befehl auf
`günstig`. Dies ist eine Orientierungshilfe, die Ihr eigenes Urteilsvermögen vor Ort nicht ersetzt.

## Panel

Das Panel zeigt die Winddaten aller aktiven Sendeanlagen an. Es lässt sich über die Schaltfläche **Panel** auf der Seite
Plugin. Um es zum Startmenü hinzuzufügen, aktivieren Sie in den Einstellungen die Anzeige des Desktop-Panels.
Plugin. Es ist für alle Benutzer zugänglich, je nach ihren Berechtigungen für die einzelnen Geräte.

- **Eine Karte pro Sender**: Richtung, Durchschnittswindgeschwindigkeit, Windböen, Kurve der letzten 3 Stunden und Farbdarstellung je nach
Die Kriterien. Der Trend vergleicht die letzten 30 Minuten mit der vorherigen Stunde; er ist darunter stabil
mit einer Abweichung von 3 km/h.
- **Details**: Durch Anklicken einer Karte für 3 Stunden, 12 Stunden, 24 Stunden oder 7 Tage: Durchschnittswind, Bereich zwischen Minimum und
Windböen, Windrichtung und Windrose (in Grün: günstige Windrichtungen).

Das Panel nutzt den Verlauf von Jeedom: Die Windbefehle müssen weiterhin protokolliert werden. Über
Nach einigen Stunden speichert Jeedom nur noch einen Wert pro Stunde für die Geschwindigkeiten.

## Seite „Gesundheit“

Die Schaltfläche **„Gesundheit“** auf der Plugin-Seite zeigt alle Tags in einer Tabelle an, wobei die problematischen Tags in
oben: Netzwerk, Nummer, Status, Zeitpunkt der letzten Messung, Durchschnittswindgeschwindigkeit, Windböen, Windrichtung und, bei den Messstationen
FFVL, die diese messen, Spannung der Batterie.

| Status | Bedeutung |
|---|---|
| OK | Die letzte Messung liegt noch nicht lange zurück |
| Verspätet | Letzte Messung liegt mehr als 15 Minuten (OpenWindMap) bzw. 30 Minuten (FFVL) zurück |
| Keine Daten | Letzte Messung liegt mehr als eine Stunde zurück, keine Messdaten empfangen oder der Sender wurde von OpenWindMap als offline gemeldet |
| In Wartung | Von der FFVL gemeldete Wartungsarbeiten |
| Nicht konfiguriert | Keine Tag-Nummer im Gerät |
| Deaktiviert | Gerät in Jeedom deaktiviert |

Bei der FFVL ist die Zeitspanne größer, da ihre Messwerte bei der Veröffentlichung bereits 10 bis 15 Minuten alt sind.

- Wenn der letzte Lesevorgang fehlgeschlagen ist, erscheint neben dem Status ein Dreieck: Wenn Sie mit der Maus darüberfahren, wird der Fehler angezeigt.
- Ein Klick auf den Namen öffnet das Gerät.
- Die Schaltfläche am Ende der Zeile liest das Tag erneut ein, bei OpenWindMap höchstens einmal pro Minute.

Das Öffnen der Seite ruft keine APIs auf: Es werden die letzten bekannten Werte von Jeedom angezeigt.

## Aktualisierung

- **OpenWindMap**: Der Cron-Job des Plugins läuft jede Minute, ruft die API jedoch nur auf, wenn eine neue
Die nächste Messung wird erwartet (4 Minuten nach der vorherigen). Alle Messwerte werden mit einer Verzögerung von einer
höchstens eine Minute, und die von OpenWindMap geforderte Begrenzung auf einen Aufruf pro Minute und pro Beacon wird eingehalten.
Wenn der Sender keine Daten mehr überträgt, werden die Abfragen in größeren Abständen durchgeführt (alle 5 Minuten nach 15 Minuten Stille,
alle 15 Minuten nach einer vollen Stunde).
- **FFVL**: `releves.json`, das alle 5 Minuten neu veröffentlicht wird, wird nur einmal alle
5 Minuten für alle FFVL-Baken. Die Datei `balises.json` (Namen, Positionen) wird einen Tag lang im Cache gespeichert.
- Die Liste der OpenWindMap-Tags, die für die Suche verwendet wird, wird eine Stunde lang im Cache gespeichert.

## Danksagung und PiouPiou-Plugin

Vielen Dank an **theju**, der das Plugin **PiouPiou** entwickelt hat – das erste, das die Wind-Tags dieses
Netzwerk in Jeedom.

Dieses Plugin wird seit 2021 nicht mehr weiterentwickelt und lässt sich nicht mehr installieren. Seit der Insolvenz seines Herstellers ist das
Das Pioupiou-Netzwerk wird von der Genossenschaft OpenWindMap übernommen, die auch die Windbird-Messstationen ins Leben gerufen hat. Eole
übernimmt die Aufgabe: Es nutzt die aktuelle API von OpenWindMap und verarbeitet sowohl die alten Tags
Pioupiou, die Windbirds.

## Datenlizenz

- Winddaten (c) Mitwirkende des OpenWindMap-Windnetzwerks <https://www.openwindmap.org>, unter
[Community-Lizenz](https://api.openwindmap.org/data-licensing).
  
- Daten der FFVL: Französischer Verband für Freiflug, Datensatz
[Wetterstationsnetzwerk der FFVL](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre),
unter der [Open License 2.0](https://www.etalab.gouv.fr/licence-ouverte-open-licence/).
