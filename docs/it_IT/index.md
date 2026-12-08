# Plugin Eole

Recupera i dati relativi al vento misurati da un sensore di una delle seguenti due reti:

- [OpenWindMap](https://www.openwindmap.org), rete cooperativa dei sensori Windbird e Pioupiou;
- la [rete di radiofari della FFVL](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre)
(Federazione Francese di Volo Libero), oltre 600 localizzatori situati nei pressi dei siti dedicati al volo libero e al kite.

Widget bussola integrato, nessun demone, nessuna dipendenza.

## Requisiti

- Jeedom 4.5 o versioni successive.
- Debian 12 o versione più recente.

## Configurazione

1. Aggiungi un dispositivo.
2. Scegli il tag:
   - oppure tramite la **ricerca**, che combina le due reti: in base alla posizione di Jeedom (Impostazioni > Sistema > Configurazione >
Informazioni) o dati inseriti manualmente, il plugin propone i **10 tag più
persone care**, dalla più vicina alla più lontana, con la loro distanza, il loro stato e il loro ultimo
misura. Cliccando su **Scegli** si compilano i campi relativi alla rete e al numero. Un tag già utilizzato da un altro dispositivo è
segnalata e non può essere selezionata;
   - oppure selezionando la **rete** e inserendo il **numero**: per OpenWindMap, si tratta del numero
nell'indirizzo del tag, ad esempio `2057` per `openwindmap.org/windbird-2057`; per la FFVL,
è l'identificatore `idBalise`.
3. Salva: i comandi vengono creati e viene eseguita una prima lettura.

Un tag (rete e numero) può essere associato solo a **un unico dispositivo**: il salvataggio viene rifiutato se il numero è
già in uso, e la duplicazione delle apparecchiature è disattivata.

## Comandi

### Comuni presenti in entrambe le reti

Le misurazioni del vento hanno lo stesso logicalId indipendentemente dalla rete, in modo che gli scenari e le applicazioni
li trattano allo stesso modo.

| Nome | logicalId | OpenWindMap | FFVL | Tipo | Unità |
|---|---|---|---|---|---|
| Vento medio | `wind_speed_avg` | `measurements.wind_speed_avg` | `vitesseVentMoy` | numerico, storico, `WIND_SPEED` | km/h |
| Raffica | `wind_speed_max` | `measurements.wind_speed_max` | `vitesseVentMax` | numerico, storico | km/h |
| Velocità minima del vento | `wind_speed_min` | `measurements.wind_speed_min` | `vitesseVentMin` | numerico, storico | km/h |
| Direzione del vento | `wind_heading` | `measurements.wind_heading` | `directVentMoy` | numerico, storico, `WIND_DIRECTION` | ° |
| Data della misurazione | `measurements_date` | `measurements.date` | `date` | testo | |
| Nome del tag | `name` | `meta.name` | `nome` | testo | |
| Latitudine / Longitudine | `latitude` / `longitude` | `location.latitude` / `.longitude` | `latitude` / `longitude` | numerico | ° |
| JSON | `json` | risposta grezza dell'API | lettura grezza del tag | testo | |
| Aggiorna | `refresh` | | | azione | |

### Solo OpenWindMap

| Nome | logicalId | Chiave JSON | Tipo | Unità |
|---|---|---|---|---|
| Tag online | `state` | `status.state` (`on` = 1) | binario, con cronologia | |
| Qualità del segnale radio | `snr` | `status.snr` | digitale | dB |
| Data dello stato | `status_date` | `status.date` | testo | |
| Posizione GPS valida | `location_success` | `location.success` | binario | |
| Precisione GPS (HDOP) | `hdop` | `location.hdop` | digitale | |
| Data della posizione | `location_date` | `location.date` | testo | |

La velocità media del vento, il valore minimo e le raffiche vengono calcolati dal sensore sui 4 minuti precedenti la misurazione.
`measurements.pressure` non viene riportato: l'API lo restituisce sempre vuoto.

### Solo FFVL

I logicalId riprendono le chiavi dei file FFVL. Le misurazioni contrassegnate come «se misurate» non vengono create
solo nella prima lettura che li contiene, poiché non tutti i tag li inviano.

| Nome | logicalId | Tipo | Unità |
|---|---|---|---|
| Direzione istantanea | `directVentInst` | digitale, con cronologia, se misurata | ° |
| Temperatura | `temperature` | numerico, con cronologia, `TEMPERATURE`, se misurata | °C |
| Umidità | `idrometria` | digitale, con cronologia, `HUMIDITY`, se misurata | % |
| Pressione | `pressione` | digitale, con cronologia, `PRESSURE`, se misurata | hPa |
| Luminosità | `luminosite` | digitale, se misurata | sconosciuta |
| Luminosità (0-100) | `LUM` | digitale, se misurata | % |
| Tensione del pannello solare | `u_sol` | numerica, se misurata | V |
| Tensione della batteria | `u_bat` | digitale, con cronologia, se misurata | V |
| Altitudine | `altitudine` | numerica | m |
| Dipartimento | `departement` | testo | |
| Tipo di stazione | `station_type` | testo (ADISON, HOLFUY…) | |
| In manutenzione | `en_maintenance` | binario, con cronologia | |

- Le tensioni sono espresse in millivolt (ad es. `12800`); il plugin le converte in volt (12,8 V).
- I dati di contatto dei responsabili dei tag presenti nel file `balises.json` (nome, numero di telefono, e-mail) non
non vengono né salvate né visualizzate dal plugin.
- I beacon FFVL di tipo OPENWINDMAP non dispongono di rilevamenti FFVL: la ricerca li propone nella rete
OpenWindMap.

In entrambe le reti, la direzione indica **da dove proviene** il vento (0° = nord). Le date vengono convertite
nell'ambiente Jeedom, e i valori vengono registrati all'ora della misurazione, non all'ora della lettura.

## Widget

Il plugin dispone di un proprio widget, sia sulla dashboard che nella versione mobile:

- una **bussola** la cui freccia indica da quale direzione soffia il vento: un vento da nord (0°) indica una
freccia che parte da nord e punta verso sud;
- il **vento medio** in generale, la direzione in termini chiari e in gradi (ad es. `NNE 22°`), la **raffica** e il
**velocità minima del vento**;
- per i trasmettitori FFVL, la **temperatura**, l'**umidità** e la **pressione**, se il trasmettitore le rileva
e se il comando è visibile;
- lo **stato** del tag (online/offline per OpenWindMap, in servizio/in manutenzione per il
FFVL) e l'**ora della misurazione**. Questa diventa arancione e la freccia si attenua quando l'ultima
La misurazione risale a più di 30 minuti fa.

I valori vengono aggiornati in tempo reale, senza ricaricare la pagina. Per tornare alla visualizzazione standard di
Jeedom (una tessera per comando), deselezionare **Modello widget** nelle impostazioni avanzate di
le apparecchiature.

## Rinnovamento

- **OpenWindMap**: il cron del plugin viene eseguito ogni minuto, ma chiama l'API solo quando c'è una nuova
si attende la misurazione (4 minuti dopo la precedente). Tutte le misurazioni vengono lette, con un ritardo di un
al massimo un minuto, e viene rispettato il limite di una richiesta al minuto per ogni baliza richiesto da OpenWindMap.
Se il beacon smette di trasmettere, gli inviti si diradano (ogni 5 minuti dopo 15 minuti di silenzio,
ogni 15 minuti dopo un'ora).
- **FFVL**: il file `releves.json`, aggiornato ogni 5 minuti, viene scaricato una sola volta ogni
5 minuti per tutti i radiofari FFVL. Il file `balises.json` (nomi, posizioni) viene conservato nella cache per un giorno.
- L'elenco dei tag OpenWindMap, utilizzato dalla funzione di ricerca, viene memorizzato nella cache per un'ora.

## Ringraziamenti e plugin PiouPiou

Grazie a **theju**, che ha creato il plugin **PiouPiou**, il primo a integrare i tag relativi al vento di questo
rete in Jeedom.

Questo plugin non viene più aggiornato dal 2021 e non è più possibile installarlo. Da quando il suo produttore è fallito, il
La rete Pioupiou è stata rilevata dalla cooperativa OpenWindMap, che ha anche lanciato i sensori Windbird. Eole
prende il posto: utilizza l'attuale API di OpenWindMap e gestisce sia i vecchi tag
Pioupiou, che Windbird!

## Licenza dei dati

- Dati sul vento (c) forniti dai collaboratori della rete eolica OpenWindMap <https://www.openwindmap.org>, sotto
[Licenza Community](https://api.openwindmap.org/data-licensing).
  
- Dati FFVL: Federazione Francese di Volo Libero, set di dati
[Rete di sensori meteorologici della FFVL](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre),
sotto [Licenza Aperta 2.0](https://www.etalab.gouv.fr/licence-ouverte-open-licence/).
