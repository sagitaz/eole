# Plugin Eole

Récupère le vent mesuré par une balise de l'un de ces deux réseaux :

- [OpenWindMap](https://www.openwindmap.org), réseau coopératif des balises Windbird et Pioupiou ;
- le [réseau de balises de la FFVL](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre)
  (Fédération Française de Vol Libre), plus de 600 balises sur ou près des sites de vol libre et de kite.

Widget boussole intégré, pas de démon, pas de dépendance.

## Prérequis

- Jeedom 4.5 ou plus récent.
- Debian 12 ou plus récent.

## Configuration

1. Ajouter un équipement.
2. Choisir la balise :
   - soit avec la **recherche**, qui mélange les deux réseaux : autour de la position de Jeedom (Réglages > Système > Configuration >
     Informations) ou de coordonnées saisies à la main, le plugin propose les **10 balises les plus
     proches**, de la plus proche à la plus lointaine, avec leur distance, leur état et leur dernière
     mesure. Cliquer sur **Choisir** remplit le réseau et le numéro. Une balise déjà utilisée par un autre équipement est
     signalée et ne peut pas être choisie ;
   - soit en choisissant le **réseau** et en saisissant le **numéro** : pour OpenWindMap, c'est le nombre
     dans l'adresse de la balise, par exemple `2057` pour `openwindmap.org/windbird-2057` ; pour la FFVL,
     c'est l'identifiant `idBalise`.
3. Sauvegarder : les commandes sont créées et une première lecture est faite.

Une balise (réseau et numéro) ne peut être associée qu'à **un seul équipement** : la sauvegarde est refusée si le numéro est
déjà utilisé, et la duplication d'équipement est désactivée.

## Commandes

### Communes aux deux réseaux

Les mesures de vent ont le même logicalId quel que soit le réseau, pour que scénarios et applications
les traitent de la même façon.

| Nom | logicalId | OpenWindMap | FFVL | Type | Unité |
|---|---|---|---|---|---|
| Vent moyen | `wind_speed_avg` | `measurements.wind_speed_avg` | `vitesseVentMoy` | numérique, historisé, `WIND_SPEED` | km/h |
| Rafale | `wind_speed_max` | `measurements.wind_speed_max` | `vitesseVentMax` | numérique, historisé | km/h |
| Vent minimum | `wind_speed_min` | `measurements.wind_speed_min` | `vitesseVentMin` | numérique, historisé | km/h |
| Direction du vent | `wind_heading` | `measurements.wind_heading` | `directVentMoy` | numérique, historisé, `WIND_DIRECTION` | ° |
| Date de la mesure | `measurements_date` | `measurements.date` | `date` | texte | |
| Conditions | `conditions` | calculée | calculée | texte : `favorable`, `limite`, `defavorable` ou `inconnu` | |
| Nom de la balise | `name` | `meta.name` | `nom` | texte | |
| Latitude / Longitude | `latitude` / `longitude` | `location.latitude` / `.longitude` | `latitude` / `longitude` | numérique | ° |
| JSON | `json` | réponse brute de l'API | relevé brut de la balise | texte | |
| Rafraîchir | `refresh` | | | action | |

### OpenWindMap seulement

| Nom | logicalId | Clé JSON | Type | Unité |
|---|---|---|---|---|
| Balise en ligne | `state` | `status.state` (`on` = 1) | binaire, historisé | |
| Qualité radio | `snr` | `status.snr` | numérique | dB |
| Date du statut | `status_date` | `status.date` | texte | |
| Position GPS valide | `location_success` | `location.success` | binaire | |
| Précision GPS (HDOP) | `hdop` | `location.hdop` | numérique | |
| Date de la position | `location_date` | `location.date` | texte | |

Vent moyen, minimum et rafale sont calculés par la balise sur les 4 minutes précédant la mesure.
`measurements.pressure` n'est pas repris : l'API le renvoie toujours vide.

### FFVL seulement

Les logicalId reprennent les clés des fichiers FFVL. Les mesures marquées « si mesurée » ne sont créées
qu'au premier relevé qui les contient, car toutes les balises ne les envoient pas.

| Nom | logicalId | Type | Unité |
|---|---|---|---|
| Direction instantanée | `directVentInst` | numérique, historisé, si mesurée | ° |
| Température | `temperature` | numérique, historisé, `TEMPERATURE`, si mesurée | °C |
| Humidité | `hydrometrie` | numérique, historisé, `HUMIDITY`, si mesurée | % |
| Pression | `pression` | numérique, historisé, `PRESSURE`, si mesurée | hPa |
| Luminosité | `luminosite` | numérique, si mesurée | inconnue |
| Luminosité (0-100) | `LUM` | numérique, si mesurée | % |
| Tension panneau solaire | `u_sol` | numérique, si mesurée | V |
| Tension batterie | `u_bat` | numérique, historisé, si mesurée | V |
| Altitude | `altitude` | numérique | m |
| Département | `departement` | texte | |
| Type de station | `station_type` | texte (ADISON, HOLFUY…) | |
| En maintenance | `en_maintenance` | binaire, historisé | |

- Les tensions sont publiées en millivolts (ex. `12800`) ; le plugin les convertit en volts (12,8 V).
- Les coordonnées des responsables de balise présentes dans `balises.json` (nom, téléphone, e-mail) ne
  sont ni gardées ni affichées par le plugin.
- Les balises FFVL de type OPENWINDMAP n'ont pas de relevé FFVL : la recherche les propose dans le réseau
  OpenWindMap.

Dans les deux réseaux, la direction indique **d'où vient** le vent (0° = nord). Les dates sont converties
dans le fuseau de Jeedom, et les mesures sont historisées à l'heure de la mesure, pas à l'heure de lecture.

## Widget

Le plugin a son propre widget, sur le dashboard comme sur la version mobile :

- une **boussole** dont la flèche indique dans quel sens souffle le vent : un vent de nord (0°) donne une
  flèche qui part du nord et pointe vers le sud ;
- le **vent moyen** en gros, la direction en clair et en degrés (ex. `NNE 22°`), la **rafale** et le
  **vent minimum** ;
- pour les balises FFVL, la **température**, l'**humidité** et la **pression**, si la balise les mesure
  et si la commande est visible ;
- l'**état** de la balise (en ligne / hors ligne pour OpenWindMap, en service / en maintenance pour la
  FFVL) et l'**heure de la mesure**. Celle-ci passe en orange, et la flèche s'estompe, quand la dernière
  mesure date de plus de 30 minutes.

Les valeurs se mettent à jour en direct, sans recharger la page. Pour revenir à l'affichage standard de
Jeedom (une tuile par commande), décocher **Template de widget** dans la configuration avancée de
l'équipement.

## Critères de vent

L'onglet **Critères** de l'équipement indique le vent qui vous convient pour cette balise :

- les **directions favorables**, d'où doit venir le vent ;
- le **vent moyen maximum**, 20 km/h par défaut ;
- la **rafale maximum**, 25 km/h par défaut.

Les valeurs par défaut sont un point de départ prudent pour le parapente, à adapter à votre niveau, à votre
pratique (le kite demande souvent plus de vent) et au site. Les directions dépendent
de chaque site : tant qu'aucune n'est choisie, seule la force du vent est évaluée et le panel l'indique.

Un critère laissé vide est ignoré. Le moins bon des critères donne la valeur de la commande **Conditions** :

| Valeur | Couleur | Signification |
|---|---|---|
| `favorable` | vert | Tous les critères sont respectés |
| `limite` | orange | Direction dans un secteur voisin, ou vent à plus de 80 % d'un maximum |
| `defavorable` | rouge | Au moins un critère n'est pas respecté |
| `inconnu` | gris | Aucun critère, ou mesure trop ancienne (voir la page Santé) |

Ces valeurs ne sont jamais traduites : un scénario peut par exemple se déclencher quand la commande passe à
`favorable`. C'est une aide à la lecture, qui ne remplace pas votre jugement sur place.

## Panel

Le panel montre le vent de toutes les balises actives. Il s'ouvre avec le bouton **Panel** de la page du
plugin. Pour l'ajouter au menu Accueil, cocher l'affichage du panneau desktop dans la configuration du
plugin. Il est accessible à tous les utilisateurs, selon leurs droits sur chaque équipement.

- **Une carte par balise** : direction, vent moyen, rafale, courbe des 3 dernières heures et couleur selon
  les critères. La tendance compare les 30 dernières minutes à l'heure précédente ; elle est stable en dessous
  de 3 km/h d'écart.
- **Le détail**, en cliquant sur une carte, sur 3 h, 12 h, 24 h ou 7 jours : vent moyen, plage entre minimum et
  rafale, direction, et rose des vents (en vert, les directions favorables).

Le panel utilise l'historique de Jeedom : les commandes de vent doivent rester historisées. Au-delà de
quelques heures, Jeedom ne garde qu'une valeur par heure pour les vitesses.

## Page Santé

Le bouton **Santé** de la page du plugin affiche toutes les balises dans un tableau, celles en problème en
haut : réseau, numéro, état, âge de la dernière mesure, vent moyen, rafale, direction et, pour les balises
FFVL qui la mesurent, tension de la batterie.

| État | Signification |
|---|---|
| OK | La dernière mesure est récente |
| En retard | Dernière mesure de plus de 15 minutes (OpenWindMap) ou 30 minutes (FFVL) |
| Muette | Dernière mesure de plus d'une heure, aucune mesure reçue, ou balise déclarée hors ligne par OpenWindMap |
| En maintenance | Maintenance signalée par la FFVL |
| Non configurée | Aucun numéro de balise dans l'équipement |
| Désactivée | Équipement désactivé dans Jeedom |

Le seuil est plus large pour la FFVL, car ses relevés ont déjà 10 à 15 minutes quand ils sont publiés.

- Si la dernière lecture a échoué, un triangle apparaît à côté de l'état : le survoler affiche l'erreur.
- Un clic sur le nom ouvre l'équipement.
- Le bouton en bout de ligne relit la balise, au plus une fois par minute pour OpenWindMap.

Ouvrir la page n'appelle pas les API : elle affiche les dernières valeurs connues de Jeedom.

## Rafraîchissement

- **OpenWindMap** : le cron du plugin tourne chaque minute mais n'appelle l'API que lorsqu'une nouvelle
  mesure est attendue (4 minutes après la précédente). Toutes les mesures sont lues, avec un retard d'une
  minute au plus, et la limite d'un appel par minute et par balise demandée par OpenWindMap est respectée.
  Si la balise ne publie plus, les appels s'espacent (toutes les 5 minutes après 15 minutes de silence,
  toutes les 15 minutes après une heure).
- **FFVL** : `releves.json`, republié toutes les 5 minutes, est téléchargé une seule fois toutes les
  5 minutes pour toutes les balises FFVL. `balises.json` (noms, positions) est gardé en cache une journée.
- La liste des balises OpenWindMap, utilisée par la recherche, est gardée en cache une heure.

## Remerciements et plugin PiouPiou

Merci à **theju**, qui a créé le plugin **PiouPiou**, le premier à apporter les balises de vent de ce
réseau dans Jeedom.

Ce plugin n'est plus maintenu depuis 2021 et ne s'installe plus. Depuis la faillite de son fabricant, le
réseau Pioupiou est repris par la coopérative OpenWindMap, qui a aussi lancé les balises Windbird. Eole
prend la suite : il utilise l'API actuelle d'OpenWindMap et gère aussi bien les anciennes balises
Pioupiou que les Windbird.

## Licence des données

- Wind data (c) contributors of the OpenWindMap wind network <https://www.openwindmap.org>, sous
  [Community License](https://api.openwindmap.org/data-licensing).
  
- Données FFVL : Fédération Française de Vol Libre, jeu de données
  [Réseau de balises météo de la FFVL](https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre),
  sous [Licence Ouverte 2.0](https://www.etalab.gouv.fr/licence-ouverte-open-licence/).
