# Registro delle modifiche Eole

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
