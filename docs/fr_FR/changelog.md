# Changelog Eole

## 0.4.1 (beta)

- Critères : vent moyen maximum à 20 km/h et rafale maximum à 25 km/h par défaut, modifiables ou effaçables.
  Les limites déjà renseignées sont conservées.
- Panel : mention « direction non évaluée » sur les cartes des balises sans direction favorable choisie.
- Jeedom 4.6 minimum

## 0.4.0 (beta)

- Nouveau **panel** : une carte par balise (direction, vent moyen, rafale, tendance, courbe des 3 dernières
  heures), puis le détail avec l'historique du vent et la rose des vents.
- Nouvel onglet **Critères** dans l'équipement : directions favorables, vent moyen et rafale maximum. Ils
  donnent la couleur des cartes et la valeur de la nouvelle commande **Conditions**, utilisable en scénario.
- Historique : l'archivage de Jeedom ne fait plus la moyenne des directions (350° et 10° donnaient 180°) et
  garde la rafale maximum et le vent minimum de chaque heure. L'historique déjà archivé n'est pas corrigé.

## 0.3.2 (beta)

- Nouvelle page **Santé** : toutes les balises dans un tableau, avec leur état, l'âge de la dernière mesure,
  le vent et la tension de la batterie. Les balises en problème sont en haut.
- Logs debug OpenWindMap sur une seule ligne par relevé.

## 0.3.1 (beta)

- Nouveau widget boussole (dashboard et mobile) : direction, vent moyen, rafale, minimum, état de la balise
  et heure de la mesure, plus température, humidité et pression pour les balises FFVL qui les mesurent.
  L'affichage standard reste disponible (« Template de widget » dans la configuration avancée).
- Humidité et pression FFVL visibles par défaut quand elles apparaissent.
- Recherche des balises : colonne Informations réduite, boutons et étiquettes sur une seule ligne.

## 0.3.0 (beta)

- Nouveau réseau : balises de la FFVL (fichiers ouverts de data.gouv.fr, Licence Ouverte 2.0).
- Choix du réseau dans l'équipement ; un même numéro peut exister dans les deux réseaux.
- Recherche des 10 balises les plus proches dans les deux réseaux à la fois.
- FFVL : température, humidité, pression, luminosité et tensions créées seulement si la balise les mesure.

## 0.2.0 (beta)

- Recherche des 10 balises les plus proches, autour de la position de Jeedom ou de coordonnées saisies.

## 0.1.0 (beta)

- Équipement par balise OpenWindMap, commandes reprenant les clés de l'API live, commande JSON brute.
- Une balise par équipement : duplication désactivée, doublon refusé.
- Lecture au fil des mesures (cron minute avec saut), sans démon.
- Version du plugin affichée dans la page de configuration.
- Prérequis : Jeedom 4.5 minimum, Debian 12 minimum.
