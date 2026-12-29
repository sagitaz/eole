# Registro delle modifiche Eole

## 0.4.1 (beta)

- Criteri: velocità media del vento massima di 20 km/h e raffiche massime di 25 km/h per impostazione predefinita, modificabili o cancellabili.
I limiti già inseriti vengono mantenuti.
- Pannello: indicazione «direzione non valutata» sulle schede dei waypoint senza una direzione preferita selezionata.
- Jeedom 4.6 o versione successiva

## 0.4.0 (beta)

- Nuovo **pannello**: una mappa per ogni baliza (direzione, vento medio, raffiche, tendenza, andamento degli ultimi 3
(ore), seguito dai dettagli con la cronologia del vento e la rosa dei venti.
- Nuova scheda **Criteri** nella sezione "Attrezzatura": orientamenti favorevoli, vento medio e raffica massima. Essi
forniscono il colore delle schede e il valore del nuovo comando **Condizioni**, utilizzabile negli scenari.
- Cronologia: l'archiviazione di Jeedom non calcola più la media delle direzioni (350° e 10° davano 180°) e
registra la raffica massima e il vento minimo di ogni ora. I dati storici già archiviati non vengono modificati.

## 0.3.2 (beta)

- Nuova pagina **Salute**: tutti i sensori in una tabella, con il loro stato, la data dell'ultima misurazione,
il vento e la tensione della batteria. I sensori che presentano problemi sono quelli in alto.
- Log di debug di OpenWindMap su una sola riga per ogni rilevamento.

## 0.3.1 (beta)

- Nuovo widget bussola (dashboard e dispositivo mobile): direzione, vento medio, raffiche, valore minimo, stato del radiofaro
e ora della misurazione, oltre a temperatura, umidità e pressione per i sensori FFVL che li rilevano.
La visualizzazione standard rimane disponibile ("Modello widget" nelle impostazioni avanzate).
- Umidità e pressione FFVL visibili per impostazione predefinita quando compaiono.
- Ricerca dei tag: colonna "Informazioni" ridotta, pulsanti ed etichette su un'unica riga.

## 0.3.0 (beta)

- Nuova rete: beacon della FFVL (file aperti su data.gouv.fr, Licenza Aperta 2.0).
- Scelta della rete nel dispositivo; lo stesso numero può esistere in entrambe le reti.
- Ricerca dei 10 tag più vicini in entrambe le reti contemporaneamente.
- FFVL: temperatura, umidità, pressione, luminosità e tensioni vengono rilevate solo se il sensore le misura.

## 0.2.0 (beta)

- Ricerca dei 10 tag più vicini, intorno alla posizione di Jeedom o alle coordinate inserite.

## 0.1.0 (beta)

- Configurazione tramite tag OpenWindMap, comandi che utilizzano le chiavi dell'API live, comando JSON grezzo.
- Un tag per ogni dispositivo: duplicazione disattivata, duplicati non ammessi.
- Lettura in base alle misurazioni (cron al minuto con salto), senza daemon.
- Versione del plugin visualizzata nella pagina di configurazione.
- Requisiti: Jeedom 4.5 o versione successiva, Debian 12 o versione successiva.
