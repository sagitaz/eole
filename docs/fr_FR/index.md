# Plugin Eole

Récupère le vent mesuré par une balise du réseau coopératif [OpenWindMap](https://www.openwindmap.org)
(Windbird, Pioupiou). Pas de widget dédié, pas de démon, pas de dépendance.

## Prérequis

- Jeedom 4.5 ou plus récent.
- Debian 12 ou plus récent.

## Configuration

1. Ajouter un équipement.
2. Choisir la balise :
   - soit avec la **recherche** : autour de la position de Jeedom (Réglages > Système > Configuration >
     Informations) ou de coordonnées saisies à la main, le plugin propose les **10 balises les plus
     proches**, de la plus proche à la plus lointaine, avec leur distance, leur état et leur dernière
     mesure. Cliquer sur **Choisir** remplit le numéro. Une balise déjà utilisée par un autre équipement est
     signalée et ne peut pas être choisie ;
   - soit en saisissant directement son **numéro** : c'est le nombre dans son adresse, par exemple `2057`
     pour `openwindmap.org/windbird-2057`.
3. Sauvegarder : les commandes sont créées et une première lecture est faite.

Une balise ne peut être associée qu'à **un seul équipement** : la sauvegarde est refusée si le numéro est
déjà utilisé, et la duplication d'équipement est désactivée.

## Commandes

| Nom | logicalId | Clé JSON | Type | Unité |
|---|---|---|---|---|
| Vent moyen | `wind_speed_avg` | `measurements.wind_speed_avg` | numérique, historisé, `WIND_SPEED` | km/h |
| Rafale | `wind_speed_max` | `measurements.wind_speed_max` | numérique, historisé | km/h |
| Vent minimum | `wind_speed_min` | `measurements.wind_speed_min` | numérique, historisé | km/h |
| Direction du vent | `wind_heading` | `measurements.wind_heading` | numérique, historisé, `WIND_DIRECTION` | ° |
| Date de la mesure | `measurements_date` | `measurements.date` | texte | |
| Balise en ligne | `state` | `status.state` (`on` = 1) | binaire, historisé | |
| Qualité radio | `snr` | `status.snr` | numérique | dB |
| Date du statut | `status_date` | `status.date` | texte | |
| Nom de la balise | `name` | `meta.name` | texte | |
| Latitude / Longitude | `latitude` / `longitude` | `location.latitude` / `location.longitude` | numérique | ° |
| Position GPS valide | `location_success` | `location.success` | binaire | |
| Précision GPS (HDOP) | `hdop` | `location.hdop` | numérique | |
| Date de la position | `location_date` | `location.date` | texte | |
| JSON | `json` | réponse brute de l'API | texte | |
| Rafraîchir | `refresh` | | action | |

- Vent moyen, minimum et rafale sont calculés par la balise sur les **4 minutes** précédant la mesure.
- La direction indique **d'où vient** le vent (0° = nord), par pas de 22,5°.
- Les dates sont converties dans le fuseau de Jeedom. Les valeurs de mesure sont historisées à l'heure de
  la mesure, pas à l'heure de lecture.
- `measurements.pressure` n'est pas repris : l'API le renvoie toujours vide.

## Rafraîchissement

La liste de toutes les balises, utilisée par la recherche, est gardée en cache une heure.


Le cron du plugin tourne chaque minute mais n'appelle l'API que lorsqu'une nouvelle mesure est attendue
(4 minutes après la précédente). Toutes les mesures sont lues, avec un retard d'une minute au plus, et la
limite d'un appel par minute et par balise demandée par OpenWindMap est respectée. Si la balise ne publie
plus, les appels s'espacent (toutes les 5 minutes après 15 minutes de silence, toutes les 15 minutes
après une heure).

## Remerciements et plugin PiouPiou

Merci à **theju**, qui a créé le plugin **PiouPiou**, le premier à apporter les balises de vent de ce
réseau dans Jeedom.

Ce plugin n'est plus maintenu depuis 2021 et ne s'installe plus. Depuis la faillite de son fabricant, le
réseau Pioupiou est repris par la coopérative OpenWindMap, qui a aussi lancé les balises Windbird. Eole
prend la suite : il utilise l'API actuelle d'OpenWindMap et gère aussi bien les anciennes balises
Pioupiou que les Windbird.

## Licence des données

Wind data (c) contributors of the OpenWindMap wind network <https://www.openwindmap.org>, sous
[Community License](https://api.openwindmap.org/data-licensing).
