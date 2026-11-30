# Changelog Eole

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
