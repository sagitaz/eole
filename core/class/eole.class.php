<?php
/* This file is part of Jeedom.
 *
 * Jeedom is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Jeedom is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
 */

require_once __DIR__ . '/../../../../core/php/core.inc.php';

/**
 * Balises de vent : réseau OpenWindMap (Windbird, Pioupiou) et réseau de la FFVL.
 *
 * OpenWindMap : API live https://api.openwindmap.org/v1/live/{id}
 *   (c) contributors of the OpenWindMap wind network <https://www.openwindmap.org>
 * FFVL : jeu de données data.gouv.fr « Réseau de balises météo de la FFVL », Licence Ouverte 2.0
 *   balises.json (liste, quotidien) et releves.json (dernier relevé de chaque balise, toutes les 5 min)
 *
 * Une balise (source + numéro) = un seul équipement (copie désactivée, doublon refusé à l'enregistrement).
 */
class eole extends eqLogic {

	const SOURCE_OPENWINDMAP = 'openwindmap';
	const SOURCE_FFVL = 'ffvl';

	const OWM_LIVE_URL = 'https://api.openwindmap.org/v1/live/';
	const OWM_ALL_URL = 'https://api.openwindmap.org/v1/live/all';
	/** L'API OpenWindMap demande au plus un appel par minute et par balise. */
	const OWM_MIN_POLL_INTERVAL = 60;
	/** Une balise OpenWindMap envoie une mesure toutes les 4 minutes environ. */
	const OWM_MEASUREMENT_INTERVAL = 240;

	/** Liens stables data.gouv.fr (redirigent vers la dernière version du fichier). */
	const FFVL_BALISES_URL = 'https://www.data.gouv.fr/api/1/datasets/r/8d795154-9145-4ab2-99de-6768a36f31ea';
	const FFVL_RELEVES_URL = 'https://www.data.gouv.fr/api/1/datasets/r/047b2ab9-627f-4e5f-9d68-5b948433c61d';
	/** releves.json est republié toutes les 5 minutes. */
	const FFVL_POLL_INTERVAL = 300;
	/** balises.json est republié une fois par jour. */
	const FFVL_BALISES_CACHE_LIFETIME = 86400;

	/** Durée de cache de la liste des balises OpenWindMap (positions). */
	const OWM_STATIONS_CACHE_LIFETIME = 3600;
	/** Nombre de balises proposées par la recherche. */
	const SEARCH_LIMIT = 10;

	/**
	 * Âge de la mesure (en secondes) à partir duquel une balise est en retard, puis muette.
	 * Le seuil FFVL est plus large : un relevé a déjà 10 à 15 minutes quand il est publié.
	 */
	const OWM_LATE_AFTER = 900;
	const FFVL_LATE_AFTER = 1800;
	const SILENT_AFTER = 3600;

	/** Secteurs de 22,5° à partir du nord, clés des directions favorables dans la configuration. */
	const HEADINGS = array('N', 'NNE', 'NE', 'ENE', 'E', 'ESE', 'SE', 'SSE', 'S', 'SSO', 'SO', 'OSO', 'O', 'ONO', 'NO', 'NNO');

	/** Valeurs de la commande « Conditions », jamais traduites pour rester utilisables en scénario. */
	const CONDITIONS_GOOD = 'favorable';
	const CONDITIONS_LIMIT = 'limite';
	const CONDITIONS_BAD = 'defavorable';
	const CONDITIONS_UNKNOWN = 'inconnu';
	/** Au-delà de cette part du maximum choisi, le vent est considéré proche de la limite. */
	const NEAR_LIMIT_RATIO = 0.8;
	/** Limites par défaut en km/h, proches de celles de la fédération américaine (USHPA) pour un parapentiste novice (P2). */
	const DEFAULT_AVG_LIMIT = 20;
	const DEFAULT_GUST_LIMIT = 25;

	/** Écart de vent moyen (km/h) à partir duquel la tendance n'est plus stable. */
	const TREND_THRESHOLD = 3;
	const SPARKLINE_HOURS = 3;
	const PANEL_MAX_HOURS = 168;

	/** Commandes visibles par défaut. */
	const VISIBLE_COMMANDS = array('wind_speed_avg', 'wind_speed_max', 'wind_heading', 'state', 'temperature', 'hydrometrie', 'pression');

	/** Mesures FFVL ajoutées sous la boussole quand elles existent et sont visibles, avec leur icône. */
	const WIDGET_EXTRAS = array(
		'temperature' => 'fas fa-thermometer-half',
		'hydrometrie' => 'fas fa-tint',
		'pression' => 'fas fa-tachometer-alt',
	);

	/*     * ***********************Définition des commandes*************************** */

	public static function sources() {
		return array(
			self::SOURCE_OPENWINDMAP => 'OpenWindMap',
			self::SOURCE_FFVL => 'FFVL',
		);
	}

	/**
	 * Commandes de vent communes aux deux sources : même logicalId quelle que soit la balise,
	 * pour que scénarios, widgets et applications les traitent de la même façon.
	 * 'historizeMode' : l'archivage de Jeedom fait une moyenne horaire par défaut, fausse pour une direction
	 * (350° et 10° donneraient 180°) et qui écrase les rafales.
	 * 'computed' : valeur calculée par le plugin, absente des réponses des réseaux.
	 */
	public static function windCommands() {
		return array(
			'wind_speed_avg' => array('name' => __('Vent moyen', __FILE__), 'subType' => 'numeric', 'unit' => 'km/h', 'historized' => 1, 'generic_type' => 'WIND_SPEED', 'minValue' => 0, 'maxValue' => 200),
			'wind_speed_max' => array('name' => __('Rafale', __FILE__), 'subType' => 'numeric', 'unit' => 'km/h', 'historized' => 1, 'historizeMode' => 'max', 'minValue' => 0, 'maxValue' => 200),
			'wind_speed_min' => array('name' => __('Vent minimum', __FILE__), 'subType' => 'numeric', 'unit' => 'km/h', 'historized' => 1, 'historizeMode' => 'min', 'minValue' => 0, 'maxValue' => 200),
			'wind_heading' => array('name' => __('Direction du vent', __FILE__), 'subType' => 'numeric', 'unit' => '°', 'historized' => 1, 'historizeMode' => 'none', 'generic_type' => 'WIND_DIRECTION', 'minValue' => 0, 'maxValue' => 360),
			'measurements_date' => array('name' => __('Date de la mesure', __FILE__), 'subType' => 'string', 'isDate' => true),
			'conditions' => array('name' => __('Conditions', __FILE__), 'subType' => 'string', 'computed' => true),
		);
	}

	/** Noms traduits des secteurs, dans l'ordre de HEADINGS. */
	public static function headingLabels() {
		return array_map('trim', explode(',', __('N,NNE,NE,ENE,E,ESE,SE,SSE,S,SSO,SO,OSO,O,ONO,NO,NNO', __FILE__)));
	}

	/**
	 * Commandes info d'une source, logicalId => définition.
	 * 'path' : chemin de la valeur dans la réponse (OpenWindMap : bloc data ; FFVL : relevé ou fiche de la balise).
	 * 'date' : la date du relevé sert de date de collecte (historique à l'heure de la mesure).
	 * 'optional' (FFVL) : commande créée seulement quand la balise envoie cette mesure.
	 */
	public static function infoCommands($_source) {
		$wind = self::windCommands();
		if ($_source == self::SOURCE_FFVL) {
			$wind['wind_speed_avg']['path'] = array('releve', 'vitesseVentMoy');
			$wind['wind_speed_max']['path'] = array('releve', 'vitesseVentMax');
			$wind['wind_speed_min']['path'] = array('releve', 'vitesseVentMin');
			$wind['wind_heading']['path'] = array('releve', 'directVentMoy');
			$wind['measurements_date']['path'] = array('releve', 'date');
			foreach (array('wind_speed_avg', 'wind_speed_max', 'wind_speed_min', 'wind_heading') as $logicalId) {
				$wind[$logicalId]['date'] = true;
			}
			return array_merge($wind, array(
				'directVentInst' => array('name' => __('Direction instantanée', __FILE__), 'subType' => 'numeric', 'unit' => '°', 'historized' => 1, 'historizeMode' => 'none', 'path' => array('releve', 'directVentInst'), 'date' => true, 'optional' => true, 'minValue' => 0, 'maxValue' => 360),
				'temperature' => array('name' => __('Température', __FILE__), 'subType' => 'numeric', 'unit' => '°C', 'historized' => 1, 'generic_type' => 'TEMPERATURE', 'path' => array('releve', 'temperature'), 'date' => true, 'optional' => true),
				'hydrometrie' => array('name' => __('Humidité', __FILE__), 'subType' => 'numeric', 'unit' => '%', 'historized' => 1, 'generic_type' => 'HUMIDITY', 'path' => array('releve', 'hydrometrie'), 'date' => true, 'optional' => true, 'minValue' => 0, 'maxValue' => 100),
				'pression' => array('name' => __('Pression', __FILE__), 'subType' => 'numeric', 'unit' => 'hPa', 'historized' => 1, 'generic_type' => 'PRESSURE', 'path' => array('releve', 'pression'), 'date' => true, 'optional' => true),
				'luminosite' => array('name' => __('Luminosité', __FILE__), 'subType' => 'numeric', 'path' => array('releve', 'luminosite'), 'date' => true, 'optional' => true),
				'LUM' => array('name' => __('Luminosité (0-100)', __FILE__), 'subType' => 'numeric', 'unit' => '%', 'path' => array('releve', 'LUM'), 'date' => true, 'optional' => true, 'minValue' => 0, 'maxValue' => 100),
				'u_sol' => array('name' => __('Tension panneau solaire', __FILE__), 'subType' => 'numeric', 'unit' => 'V', 'path' => array('releve', 'u_sol'), 'date' => true, 'optional' => true, 'volts' => true),
				'u_bat' => array('name' => __('Tension batterie', __FILE__), 'subType' => 'numeric', 'unit' => 'V', 'historized' => 1, 'path' => array('releve', 'u_bat'), 'date' => true, 'optional' => true, 'volts' => true),
				'name' => array('name' => __('Nom de la balise', __FILE__), 'subType' => 'string', 'path' => array('balise', 'nom')),
				'latitude' => array('name' => __('Latitude', __FILE__), 'subType' => 'numeric', 'unit' => '°', 'path' => array('balise', 'latitude')),
				'longitude' => array('name' => __('Longitude', __FILE__), 'subType' => 'numeric', 'unit' => '°', 'path' => array('balise', 'longitude')),
				'altitude' => array('name' => __('Altitude', __FILE__), 'subType' => 'numeric', 'unit' => 'm', 'path' => array('balise', 'altitude')),
				'departement' => array('name' => __('Département', __FILE__), 'subType' => 'string', 'path' => array('balise', 'departement')),
				'station_type' => array('name' => __('Type de station', __FILE__), 'subType' => 'string', 'path' => array('balise', 'station_type')),
				'en_maintenance' => array('name' => __('En maintenance', __FILE__), 'subType' => 'binary', 'historized' => 1, 'path' => array('balise', 'en_maintenance')),
				'json' => array('name' => __('JSON', __FILE__), 'subType' => 'string', 'raw' => true),
			));
		}

		$wind['wind_speed_avg']['path'] = array('measurements', 'wind_speed_avg');
		$wind['wind_speed_max']['path'] = array('measurements', 'wind_speed_max');
		$wind['wind_speed_min']['path'] = array('measurements', 'wind_speed_min');
		$wind['wind_heading']['path'] = array('measurements', 'wind_heading');
		$wind['measurements_date']['path'] = array('measurements', 'date');
		foreach (array('wind_speed_avg', 'wind_speed_max', 'wind_speed_min', 'wind_heading') as $logicalId) {
			$wind[$logicalId]['date'] = 'measurements';
		}
		return array_merge($wind, array(
			'state' => array('name' => __('Balise en ligne', __FILE__), 'subType' => 'binary', 'historized' => 1, 'path' => array('status', 'state'), 'date' => 'status'),
			'snr' => array('name' => __('Qualité radio', __FILE__), 'subType' => 'numeric', 'unit' => 'dB', 'path' => array('status', 'snr'), 'date' => 'status'),
			'status_date' => array('name' => __('Date du statut', __FILE__), 'subType' => 'string', 'path' => array('status', 'date'), 'isDate' => true),
			'name' => array('name' => __('Nom de la balise', __FILE__), 'subType' => 'string', 'path' => array('meta', 'name')),
			'latitude' => array('name' => __('Latitude', __FILE__), 'subType' => 'numeric', 'unit' => '°', 'path' => array('location', 'latitude')),
			'longitude' => array('name' => __('Longitude', __FILE__), 'subType' => 'numeric', 'unit' => '°', 'path' => array('location', 'longitude')),
			'location_success' => array('name' => __('Position GPS valide', __FILE__), 'subType' => 'binary', 'path' => array('location', 'success')),
			'hdop' => array('name' => __('Précision GPS (HDOP)', __FILE__), 'subType' => 'numeric', 'path' => array('location', 'hdop')),
			'location_date' => array('name' => __('Date de la position', __FILE__), 'subType' => 'string', 'path' => array('location', 'date'), 'isDate' => true),
			'json' => array('name' => __('JSON', __FILE__), 'subType' => 'string', 'raw' => true),
		));
	}

	/*     * ***********************Cron*************************** */

	/** Les conditions sont revues chaque minute : sans nouvelle mesure, elles doivent repasser à « inconnu ». */
	public static function cron() {
		self::pollStations();
		foreach (eqLogic::byType(__CLASS__, true) as $eqLogic) {
			$eqLogic->updateConditions();
		}
	}

	/**
	 * Chaque minute :
	 * - OpenWindMap : un appel par balise seulement quand une nouvelle mesure est attendue ;
	 * - FFVL : un seul téléchargement de releves.json toutes les 5 minutes pour toutes les balises.
	 */
	private static function pollStations() {
		$ffvlEqLogics = array();
		foreach (eqLogic::byType(__CLASS__, true) as $eqLogic) {
			if ($eqLogic->getSource() == self::SOURCE_FFVL) {
				if ($eqLogic->getConfiguration('station_id') !== '') {
					$ffvlEqLogics[] = $eqLogic;
				}
				continue;
			}
			if (!$eqLogic->isPollDue()) {
				continue;
			}
			try {
				$eqLogic->refreshData();
			} catch (Exception $e) {
				log::add(__CLASS__, 'warning', $eqLogic->getHumanName() . ' ' . $e->getMessage());
			}
		}
		if (count($ffvlEqLogics) == 0) {
			return;
		}
		$lastFetch = intval(cache::byKey('eole::ffvl::lastFetch')->getValue(0));
		if (time() - $lastFetch < self::FFVL_POLL_INTERVAL - 5) {
			return;
		}
		try {
			$releves = self::getFfvlReleves(true);
		} catch (Exception $e) {
			log::add(__CLASS__, 'warning', 'FFVL : ' . $e->getMessage());
			foreach ($ffvlEqLogics as $eqLogic) {
				$eqLogic->setLastError($e->getMessage());
			}
			return;
		}
		foreach ($ffvlEqLogics as $eqLogic) {
			try {
				$eqLogic->refreshData($releves);
			} catch (Exception $e) {
				log::add(__CLASS__, 'warning', $eqLogic->getHumanName() . ' ' . $e->getMessage());
			}
		}
	}

	/*     * ***********************Outils*************************** */

	public static function normalizeSource($_source) {
		return ($_source == self::SOURCE_FFVL) ? self::SOURCE_FFVL : self::SOURCE_OPENWINDMAP;
	}

	/** Valide et normalise un numéro de balise ("2057", " 2057 " => "2057"). */
	public static function normalizeStationId($_stationId) {
		$stationId = trim((string) $_stationId);
		if (!ctype_digit($stationId) || intval($stationId) <= 0) {
			return '';
		}
		return (string) intval($stationId);
	}

	/** Équipement déjà associé à cette balise (même source, même numéro), hors $_excludeId. */
	public static function byStation($_source, $_stationId, $_excludeId = null) {
		$source = self::normalizeSource($_source);
		$stationId = self::normalizeStationId($_stationId);
		if ($stationId === '') {
			return null;
		}
		foreach (eqLogic::byType(__CLASS__) as $eqLogic) {
			if ($_excludeId !== null && $eqLogic->getId() == $_excludeId) {
				continue;
			}
			if ($eqLogic->getSource() === $source && self::normalizeStationId($eqLogic->getConfiguration('station_id')) === $stationId) {
				return $eqLogic;
			}
		}
		return null;
	}

	/** Date ISO 8601 (UTC ou avec décalage) => 'Y-m-d H:i:s' dans le fuseau de Jeedom. */
	public static function isoToLocal($_iso) {
		if (!is_string($_iso) || $_iso === '') {
			return null;
		}
		try {
			$date = new DateTime($_iso);
		} catch (Exception $e) {
			return null;
		}
		$date->setTimezone(new DateTimeZone(date_default_timezone_get()));
		return $date->format('Y-m-d H:i:s');
	}

	/** Téléchargement JSON (suit les redirections des liens stables data.gouv.fr). */
	public static function fetchJson($_url, $_timeout = 20) {
		$http = new com_http($_url);
		$http->setUserAgent('Jeedom eole plugin');
		$http->setLogError(false);
		$http->setCURLOPT(array(CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5));
		$raw = $http->exec($_timeout, 1);
		$json = is_string($raw) ? json_decode($raw, true, 512, JSON_BIGINT_AS_STRING) : null;
		if (!is_array($json)) {
			throw new Exception(__('Réponse inattendue de', __FILE__) . ' ' . $_url . ' : ' . substr((string) $raw, 0, 200));
		}
		return array('raw' => $raw, 'json' => $json);
	}

	/*     * ***********************Données FFVL*************************** */

	/**
	 * Relevés FFVL indexés par idbalise. Gardés en cache 5 minutes et partagés par tous les équipements.
	 */
	public static function getFfvlReleves($_forceRefresh = false) {
		$cacheKey = 'eole::ffvl::releves';
		if (!$_forceRefresh) {
			$cached = cache::byKey($cacheKey)->getValue(null);
			if (is_array($cached) && count($cached) > 0) {
				return $cached;
			}
		}
		cache::set('eole::ffvl::lastFetch', time());
		$result = self::fetchJson(self::FFVL_RELEVES_URL, 30);
		$releves = array();
		foreach ($result['json'] as $releve) {
			if (is_array($releve) && isset($releve['idbalise'])) {
				$releves[(string) intval($releve['idbalise'])] = $releve;
			}
		}
		if (count($releves) == 0) {
			throw new Exception(__('Aucun relevé dans releves.json', __FILE__));
		}
		log::add(__CLASS__, 'debug', 'FFVL : ' . count($releves) . ' ' . __('relevés', __FILE__));
		cache::set($cacheKey, $releves, self::FFVL_POLL_INTERVAL);
		return $releves;
	}

	/**
	 * Balises FFVL indexées par idBalise, sans les coordonnées des responsables
	 * (nom, téléphone, e-mail), qui ne servent pas au plugin. Gardées en cache une journée.
	 */
	public static function getFfvlBalises($_forceRefresh = false) {
		$cacheKey = 'eole::ffvl::balises';
		if (!$_forceRefresh) {
			$cached = cache::byKey($cacheKey)->getValue(null);
			if (is_array($cached) && count($cached) > 0) {
				return $cached;
			}
		}
		$result = self::fetchJson(self::FFVL_BALISES_URL, 60);
		$keep = array('idBalise', 'external_device_id', 'nom', 'latitude', 'longitude', 'altitude', 'departement', 'station_type', 'en_maintenance');
		$balises = array();
		foreach ($result['json'] as $balise) {
			if (!is_array($balise) || !isset($balise['idBalise'])) {
				continue;
			}
			$balises[(string) intval($balise['idBalise'])] = array_intersect_key($balise, array_flip($keep));
		}
		if (count($balises) == 0) {
			throw new Exception(__('Aucune balise dans balises.json', __FILE__));
		}
		log::add(__CLASS__, 'debug', 'FFVL : ' . count($balises) . ' ' . __('balises', __FILE__));
		cache::set($cacheKey, $balises, self::FFVL_BALISES_CACHE_LIFETIME);
		return $balises;
	}

	/*     * ***********************Recherche de balises*************************** */

	/**
	 * Balises OpenWindMap, réduites à ce qu'il faut pour les proposer.
	 * Un seul appel à /v1/live/all par heure, quel que soit le nombre de recherches.
	 */
	public static function getOwmStations($_forceRefresh = false) {
		$cacheKey = 'eole::stations';
		if (!$_forceRefresh) {
			$cached = cache::byKey($cacheKey)->getValue(null);
			if (is_array($cached) && count($cached) > 0) {
				return $cached;
			}
		}
		$result = self::fetchJson(self::OWM_ALL_URL, 30);
		if (!isset($result['json']['data']) || !is_array($result['json']['data'])) {
			throw new Exception(__('Impossible de récupérer la liste des balises OpenWindMap', __FILE__));
		}
		$stations = array();
		foreach ($result['json']['data'] as $station) {
			if (!isset($station['id'], $station['location']['latitude'], $station['location']['longitude'])) {
				continue;
			}
			if (!is_numeric($station['location']['latitude']) || !is_numeric($station['location']['longitude'])) {
				continue;
			}
			$stations[] = array(
				'source' => self::SOURCE_OPENWINDMAP,
				'id' => (string) intval($station['id']),
				'name' => isset($station['meta']['name']) ? (string) $station['meta']['name'] : '#' . intval($station['id']),
				'latitude' => floatval($station['location']['latitude']),
				'longitude' => floatval($station['location']['longitude']),
				'state' => isset($station['status']['state']) ? $station['status']['state'] : null,
				'measurements_date' => isset($station['measurements']['date']) ? $station['measurements']['date'] : null,
			);
		}
		log::add(__CLASS__, 'debug', 'OpenWindMap : ' . count($stations) . ' ' . __('balises', __FILE__));
		cache::set($cacheKey, $stations, self::OWM_STATIONS_CACHE_LIFETIME);
		return $stations;
	}

	/**
	 * Balises FFVL proposées par la recherche : seulement celles dont les relevés sont publiés.
	 * Les balises de type OPENWINDMAP n'ont pas de relevé FFVL : elles sont proposées par la source OpenWindMap.
	 */
	public static function getFfvlStations() {
		$balises = self::getFfvlBalises();
		$releves = self::getFfvlReleves();
		$stations = array();
		foreach ($balises as $id => $balise) {
			if (!isset($releves[$id]) || !isset($balise['latitude'], $balise['longitude'])) {
				continue;
			}
			if (!is_numeric($balise['latitude']) || !is_numeric($balise['longitude'])) {
				continue;
			}
			$maintenance = isset($balise['en_maintenance']) && $balise['en_maintenance'] == 1;
			$stations[] = array(
				'source' => self::SOURCE_FFVL,
				'id' => (string) $id,
				'name' => isset($balise['nom']) ? (string) $balise['nom'] : '#' . $id,
				'latitude' => floatval($balise['latitude']),
				'longitude' => floatval($balise['longitude']),
				'state' => $maintenance ? 'maintenance' : 'on',
				'measurements_date' => isset($releves[$id]['date']) ? $releves[$id]['date'] : null,
			);
		}
		return $stations;
	}

	/** Position renseignée dans la configuration de Jeedom, ou null. */
	public static function getJeedomPosition() {
		$latitude = config::byKey('info::latitude');
		$longitude = config::byKey('info::longitude');
		if (!is_numeric($latitude) || !is_numeric($longitude) || (floatval($latitude) == 0 && floatval($longitude) == 0)) {
			return null;
		}
		return array('latitude' => floatval($latitude), 'longitude' => floatval($longitude));
	}

	/** Distance en km entre deux points (formule de haversine). */
	public static function distanceKm($_lat1, $_lon1, $_lat2, $_lon2) {
		$earthRadius = 6371.0;
		$dLat = deg2rad($_lat2 - $_lat1);
		$dLon = deg2rad($_lon2 - $_lon1);
		$a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($_lat1)) * cos(deg2rad($_lat2)) * sin($dLon / 2) * sin($dLon / 2);
		return $earthRadius * 2 * atan2(sqrt($a), sqrt(1 - $a));
	}

	/**
	 * Les balises les plus proches d'un point, toutes sources confondues, de la plus proche à la plus lointaine.
	 * Chaque balise indique sa source et si un équipement l'utilise déjà.
	 * Si une source ne répond pas, la recherche continue avec l'autre et le signale dans 'warnings'.
	 */
	public static function searchStations($_latitude, $_longitude, $_limit = self::SEARCH_LIMIT, $_stations = null) {
		if (!is_numeric($_latitude) || !is_numeric($_longitude)) {
			throw new Exception(__('Coordonnées invalides', __FILE__));
		}
		$latitude = floatval($_latitude);
		$longitude = floatval($_longitude);
		if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
			throw new Exception(__('Coordonnées hors limites : latitude entre -90 et 90, longitude entre -180 et 180', __FILE__));
		}
		$warnings = array();
		if (is_array($_stations)) {
			$stations = $_stations;
		} else {
			$stations = array();
			foreach (array(self::SOURCE_OPENWINDMAP => 'getOwmStations', self::SOURCE_FFVL => 'getFfvlStations') as $source => $method) {
				try {
					$stations = array_merge($stations, self::$method());
				} catch (Exception $e) {
					$warnings[] = self::sources()[$source] . ' : ' . $e->getMessage();
					log::add(__CLASS__, 'warning', self::sources()[$source] . ' : ' . $e->getMessage());
				}
			}
			if (count($stations) == 0) {
				throw new Exception(implode(' / ', $warnings));
			}
		}
		foreach ($stations as &$station) {
			$station['distance'] = round(self::distanceKm($latitude, $longitude, $station['latitude'], $station['longitude']), 1);
		}
		unset($station);
		usort($stations, function ($a, $b) {
			return $a['distance'] <=> $b['distance'];
		});
		$stations = array_slice($stations, 0, max(1, intval($_limit)));

		$usedBy = array();
		foreach (eqLogic::byType(__CLASS__) as $eqLogic) {
			$stationId = self::normalizeStationId($eqLogic->getConfiguration('station_id'));
			if ($stationId !== '') {
				$usedBy[$eqLogic->getSource() . ':' . $stationId] = array('id' => $eqLogic->getId(), 'name' => $eqLogic->getHumanName());
			}
		}
		foreach ($stations as &$station) {
			$key = $station['source'] . ':' . $station['id'];
			$station['source_name'] = self::sources()[$station['source']];
			$station['used_by'] = isset($usedBy[$key]) ? $usedBy[$key] : null;
			$station['measurements_date'] = self::isoToLocal($station['measurements_date']);
		}
		unset($station);
		return array('stations' => $stations, 'warnings' => $warnings);
	}

	/*     * ***********************Santé*************************** */

	/** État de toutes les balises pour la page santé, celles en problème d'abord. */
	public static function getHealth() {
		$health = array();
		foreach (eqLogic::byType(__CLASS__) as $eqLogic) {
			$health[] = $eqLogic->getStationHealth();
		}
		$priorities = array_flip(array('silent', 'late', 'unconfigured', 'maintenance', 'ok', 'disabled'));
		usort($health, function ($a, $b) use ($priorities) {
			return array($priorities[$a['status']], $a['name']) <=> array($priorities[$b['status']], $b['name']);
		});
		return $health;
	}

	/*     * ***********************Panel*************************** */

	/** Balises actives que l'utilisateur a le droit de voir, pour les cartes du panel. */
	public static function getPanel() {
		$stations = array();
		foreach (eqLogic::byType(__CLASS__, true) as $eqLogic) {
			if ($eqLogic->getConfiguration('station_id') !== '' && $eqLogic->hasRight('r')) {
				$stations[] = $eqLogic->getPanelStation();
			}
		}
		usort($stations, function ($a, $b) {
			return array($a['object_name'], $a['name']) <=> array($b['object_name'], $b['name']);
		});
		return $stations;
	}

	/**
	 * Tendance du vent : moyenne des 30 dernières minutes comparée à celle de l'heure précédente.
	 * $_points : liste de [horodatage en ms, vent moyen] ; $_now dans la même échelle.
	 */
	public static function windTrend($_points, $_now) {
		$recent = array();
		$previous = array();
		foreach ($_points as $point) {
			$age = ($_now - $point[0]) / 60000;
			if ($age <= 30) {
				$recent[] = $point[1];
			} elseif ($age <= 90) {
				$previous[] = $point[1];
			}
		}
		if (count($recent) == 0 || count($previous) == 0) {
			return null;
		}
		$gap = array_sum($recent) / count($recent) - array_sum($previous) / count($previous);
		if (abs($gap) < self::TREND_THRESHOLD) {
			return 'stable';
		}
		return $gap > 0 ? 'up' : 'down';
	}

	/**
	 * Date de Jeedom => millisecondes pour les graphiques.
	 * Comme le core, l'heure locale est donnée pour de l'UTC : Highcharts l'affiche alors telle quelle.
	 */
	private static function toChartTime($_datetime) {
		return strtotime($_datetime . ' UTC') * 1000;
	}

	/** Version lue dans plugin_info/info.json (clé pluginVersion). */
	public static function getPluginVersion() {
		$pluginVersion = '0.0.0';
		$file = __DIR__ . '/../../plugin_info/info.json';
		$data = file_exists($file) ? json_decode(file_get_contents($file), true) : null;
		if (is_array($data) && isset($data['pluginVersion'])) {
			$pluginVersion = $data['pluginVersion'];
		} else {
			log::add(__CLASS__, 'warning', '[Plugin-Version] ' . __('Impossible de lire la version dans info.json', __FILE__));
		}
		log::add(__CLASS__, 'info', '[Plugin-Version] PluginVersion :: ' . $pluginVersion);
		return $pluginVersion;
	}

	/*     * *********************Méthodes d'instance************************* */

	public function getSource() {
		return self::normalizeSource($this->getConfiguration('source', self::SOURCE_OPENWINDMAP));
	}

	/** Copie désactivée : une balise ne doit avoir qu'un équipement. */
	public function copy($_name) {
		throw new Exception(__('La duplication est désactivée : une balise ne peut avoir qu\'un seul équipement', __FILE__));
	}

	/**
	 * Pose les limites de vent par défaut, une seule fois : un champ vidé ensuite par l'utilisateur reste vide.
	 * Retourne true si la configuration a changé.
	 */
	public function initWindLimits() {
		if ($this->getConfiguration('wind_limits_initialized') == 1) {
			return false;
		}
		if ($this->getConfiguration('wind_avg_limit') === '' && $this->getConfiguration('wind_gust_limit') === '') {
			$this->setConfiguration('wind_avg_limit', self::DEFAULT_AVG_LIMIT);
			$this->setConfiguration('wind_gust_limit', self::DEFAULT_GUST_LIMIT);
		}
		$this->setConfiguration('wind_limits_initialized', 1);
		return true;
	}

	public function preSave() {
		$this->initWindLimits();
		foreach (array('wind_avg_limit', 'wind_gust_limit') as $key) {
			$limit = str_replace(',', '.', trim((string) $this->getConfiguration($key)));
			$this->setConfiguration($key, (is_numeric($limit) && $limit > 0) ? floatval($limit) : '');
		}
		$source = self::normalizeSource($this->getConfiguration('source', self::SOURCE_OPENWINDMAP));
		$this->setConfiguration('source', $source);
		$stationId = self::normalizeStationId($this->getConfiguration('station_id'));
		if ($stationId === '') {
			// Équipement créé depuis le bouton Ajouter : la balise sera renseignée ensuite.
			if ($this->getId() == '') {
				$this->setConfiguration('station_id', '');
				return;
			}
			throw new Exception(__('Numéro de balise invalide : un nombre est attendu (ex. 2057)', __FILE__));
		}
		$this->setConfiguration('station_id', $stationId);
		$other = self::byStation($source, $stationId, $this->getId());
		if (is_object($other)) {
			throw new Exception(__('La balise', __FILE__) . ' ' . self::sources()[$source] . ' ' . $stationId . ' ' . __('est déjà utilisée par l\'équipement', __FILE__) . ' ' . $other->getHumanName());
		}
		$stationKey = $source . ':' . $stationId;
		if ($this->getId() != '' && $this->getConfiguration('previous_station') !== $stationKey) {
			// Balise changée : on oublie la cadence de la précédente.
			$this->setCache('lastPoll', 0);
			$this->setCache('measurementTs', 0);
		}
		$this->setConfiguration('previous_station', $stationKey);
	}

	public function postSave() {
		$this->createCommands();
		if ($this->getIsEnable() == 1 && $this->getConfiguration('station_id') !== '') {
			try {
				$this->refreshData();
			} catch (Exception $e) {
				log::add(__CLASS__, 'warning', $this->getHumanName() . ' ' . $e->getMessage());
			}
			$this->updateConditions();
		}
	}

	/** Crée une commande info à partir de sa définition, si elle n'existe pas. */
	public function createInfoCommand($_logicalId, $_def, $_order) {
		$cmd = $this->getCmd('info', $_logicalId);
		if (is_object($cmd)) {
			return $cmd;
		}
		$cmd = new eoleCmd();
		$cmd->setLogicalId($_logicalId);
		$cmd->setEqLogic_id($this->getId());
		$cmd->setName($_def['name']);
		$cmd->setType('info');
		$cmd->setSubType($_def['subType']);
		$cmd->setUnite(isset($_def['unit']) ? $_def['unit'] : '');
		$cmd->setIsHistorized(isset($_def['historized']) ? $_def['historized'] : 0);
		$cmd->setIsVisible(in_array($_logicalId, self::VISIBLE_COMMANDS) ? 1 : 0);
		if (!empty($_def['generic_type'])) {
			$cmd->setGeneric_type($_def['generic_type']);
		}
		if (isset($_def['historizeMode'])) {
			$cmd->setConfiguration('historizeMode', $_def['historizeMode']);
		}
		if (isset($_def['minValue'])) {
			$cmd->setConfiguration('minValue', $_def['minValue']);
			$cmd->setConfiguration('maxValue', $_def['maxValue']);
		}
		$cmd->setOrder($_order);
		$cmd->save();
		return $cmd;
	}

	/**
	 * Crée les commandes de la source et retire celles d'une autre source
	 * (quand l'équipement change de source). Les commandes FFVL facultatives
	 * sont créées au premier relevé qui les contient.
	 * Un mode d'historisation choisi par l'utilisateur est conservé.
	 */
	public function createCommands() {
		$definitions = self::infoCommands($this->getSource());
		foreach ($this->getCmd('info') as $cmd) {
			if (!isset($definitions[$cmd->getLogicalId()])) {
				$cmd->remove();
				continue;
			}
			$def = $definitions[$cmd->getLogicalId()];
			if (isset($def['historizeMode']) && $cmd->getConfiguration('historizeMode') == '') {
				$cmd->setConfiguration('historizeMode', $def['historizeMode']);
				$cmd->save();
			}
		}
		$order = 0;
		foreach ($definitions as $logicalId => $def) {
			if (empty($def['optional'])) {
				$this->createInfoCommand($logicalId, $def, $order);
			}
			$order++;
		}

		$refresh = $this->getCmd('action', 'refresh');
		if (!is_object($refresh)) {
			$refresh = new eoleCmd();
			$refresh->setLogicalId('refresh');
			$refresh->setEqLogic_id($this->getId());
			$refresh->setName(__('Rafraîchir', __FILE__));
			$refresh->setType('action');
			$refresh->setSubType('other');
			$refresh->setOrder($order);
			$refresh->save();
		}
	}

	/**
	 * OpenWindMap : un appel est-il dû ?
	 * - jamais plus d'un par minute ;
	 * - pas avant 4 min après la dernière mesure ;
	 * - si la balise ne publie plus, on espace les appels (5 min, puis 15 min).
	 */
	public function isPollDue() {
		if ($this->getConfiguration('station_id') === '') {
			return false;
		}
		$now = time();
		$sinceLastPoll = $now - intval($this->getCache('lastPoll', 0));
		if ($sinceLastPoll < self::OWM_MIN_POLL_INTERVAL - 5) {
			return false;
		}
		$measurementTs = intval($this->getCache('measurementTs', 0));
		if ($measurementTs <= 0) {
			return true;
		}
		$age = $now - $measurementTs;
		if ($age < self::OWM_MEASUREMENT_INTERVAL) {
			return false;
		}
		if ($age > self::SILENT_AFTER) {
			return $sinceLastPoll >= 900 - 5;
		}
		if ($age > self::OWM_LATE_AFTER) {
			return $sinceLastPoll >= 300 - 5;
		}
		return true;
	}

	/**
	 * Met à jour les commandes depuis la source de l'équipement.
	 * $_ffvlReleves : relevés FFVL déjà téléchargés par le cron (un seul téléchargement pour tous).
	 */
	public function refreshData($_ffvlReleves = null) {
		$stationId = $this->getConfiguration('station_id');
		if ($stationId === '') {
			throw new Exception(__('Aucune balise configurée', __FILE__));
		}
		try {
			if ($this->getSource() == self::SOURCE_FFVL) {
				$data = $this->refreshFfvl($stationId, $_ffvlReleves);
			} else {
				$data = $this->refreshOpenWindMap($stationId);
			}
		} catch (Exception $e) {
			$this->setLastError($e->getMessage());
			throw $e;
		}
		$this->setLastError('');
		return $data;
	}

	/** Rafraîchissement demandé depuis la page santé, dans la limite d'appels fixée par OpenWindMap. */
	public function refreshFromHealth() {
		$sinceLastPoll = time() - intval($this->getCache('lastPoll', 0));
		if ($this->getSource() == self::SOURCE_OPENWINDMAP && $sinceLastPoll < self::OWM_MIN_POLL_INTERVAL) {
			throw new Exception(__('Balise déjà lue il y a moins d\'une minute, réessayez dans un instant', __FILE__));
		}
		$this->refreshData();
		$this->updateConditions();
	}

	/** Garde l'erreur de la dernière lecture pour la page santé ; vide quand la lecture a réussi. */
	public function setLastError($_message) {
		if ($_message === '' && $this->getCache('lastError', '') === '') {
			return;
		}
		$this->setCache('lastError', $_message === '' ? '' : date('d/m H:i') . ' : ' . $_message);
	}

	/** Ligne de la page santé : dernières valeurs connues, sans appel aux API. */
	public function getStationHealth() {
		$age = $this->getMeasurementAge();
		$values = array();
		foreach (array('wind_speed_avg', 'wind_speed_max', 'wind_heading', 'u_bat') as $logicalId) {
			$values[$logicalId] = $this->getInfoValue($logicalId);
		}
		return array(
			'id' => $this->getId(),
			'name' => $this->getHumanName(),
			'display_name' => $this->getHumanName(true),
			'link' => $this->getLinkToConfiguration(),
			'source' => $this->getSource(),
			'source_name' => self::sources()[$this->getSource()],
			'station_id' => $this->getConfiguration('station_id'),
			'status' => $this->getHealthStatus($age),
			'age' => $age,
			'measurements_date' => $this->getInfoValue('measurements_date'),
			'last_error' => $this->getCache('lastError', ''),
			'values' => $values,
		);
	}

	/** Âge de la dernière mesure en secondes, null si aucune mesure. */
	private function getMeasurementAge() {
		$date = $this->getInfoValue('measurements_date');
		return ($date !== null) ? max(0, time() - strtotime($date)) : null;
	}

	/** $_age : âge de la dernière mesure en secondes, null si aucune mesure. */
	private function getHealthStatus($_age) {
		if ($this->getIsEnable() != 1) {
			return 'disabled';
		}
		if ($this->getConfiguration('station_id') === '') {
			return 'unconfigured';
		}
		$isFfvl = $this->getSource() == self::SOURCE_FFVL;
		if ($isFfvl && $this->getInfoValue('en_maintenance') == 1) {
			return 'maintenance';
		}
		$state = $isFfvl ? null : $this->getInfoValue('state');
		$isOffline = $state !== null && $state == 0;
		if ($isOffline || $_age === null || $_age > self::SILENT_AFTER) {
			return 'silent';
		}
		return ($_age > ($isFfvl ? self::FFVL_LATE_AFTER : self::OWM_LATE_AFTER)) ? 'late' : 'ok';
	}

	/** Dernière valeur d'une commande info, ou null si elle n'existe pas ou n'a jamais été renseignée. */
	private function getInfoValue($_logicalId) {
		$cmd = $this->getCmd('info', $_logicalId);
		$value = is_object($cmd) ? $cmd->execCmd() : null;
		return ($value === '') ? null : $value;
	}

	/** Critères de vent choisis dans l'onglet Critères ; vides ou null quand ils ne sont pas renseignés. */
	public function getWindCriteria() {
		$selection = $this->getConfiguration('favorable_headings', array());
		$headings = array();
		foreach (self::HEADINGS as $index => $heading) {
			if (is_array($selection) && !empty($selection[$heading])) {
				$headings[] = $index;
			}
		}
		$avgLimit = $this->getConfiguration('wind_avg_limit');
		$gustLimit = $this->getConfiguration('wind_gust_limit');
		return array(
			'headings' => $headings,
			'avg_limit' => is_numeric($avgLimit) ? floatval($avgLimit) : null,
			'gust_limit' => is_numeric($gustLimit) ? floatval($gustLimit) : null,
		);
	}

	/**
	 * Vent comparé aux critères : le moins bon des critères renseignés l'emporte.
	 * « inconnu » sans critère, ou si la mesure est trop ancienne pour être fiable.
	 */
	public function getConditions() {
		$criteria = $this->getWindCriteria();
		$ratings = array();
		if (count($criteria['headings']) > 0) {
			$ratings[] = self::rateHeading($this->getInfoValue('wind_heading'), $criteria['headings']);
		}
		if ($criteria['avg_limit'] !== null) {
			$ratings[] = self::rateSpeed($this->getInfoValue('wind_speed_avg'), $criteria['avg_limit']);
		}
		if ($criteria['gust_limit'] !== null) {
			$ratings[] = self::rateSpeed($this->getInfoValue('wind_speed_max'), $criteria['gust_limit']);
		}
		if (count($ratings) == 0 || $this->getHealthStatus($this->getMeasurementAge()) != 'ok') {
			return self::CONDITIONS_UNKNOWN;
		}
		foreach (array(self::CONDITIONS_BAD, self::CONDITIONS_UNKNOWN, self::CONDITIONS_LIMIT) as $rating) {
			if (in_array($rating, $ratings)) {
				return $rating;
			}
		}
		return self::CONDITIONS_GOOD;
	}

	public function updateConditions() {
		// false : ne pas toucher à la date de dernière communication, qui doit rester celle de la balise.
		$this->checkAndUpdateCmd('conditions', $this->getConditions(), false);
	}

	/** Favorable dans un secteur choisi, limite dans un secteur voisin. */
	private static function rateHeading($_heading, $_favorableSectors) {
		if (!is_numeric($_heading)) {
			return self::CONDITIONS_UNKNOWN;
		}
		$sector = intval(round($_heading / 22.5)) % 16;
		$gap = 16;
		foreach ($_favorableSectors as $favorable) {
			$distance = abs($sector - $favorable);
			$gap = min($gap, $distance, 16 - $distance);
		}
		if ($gap == 0) {
			return self::CONDITIONS_GOOD;
		}
		return $gap == 1 ? self::CONDITIONS_LIMIT : self::CONDITIONS_BAD;
	}

	private static function rateSpeed($_speed, $_limit) {
		if (!is_numeric($_speed)) {
			return self::CONDITIONS_UNKNOWN;
		}
		if ($_speed > $_limit) {
			return self::CONDITIONS_BAD;
		}
		return $_speed > $_limit * self::NEAR_LIMIT_RATIO ? self::CONDITIONS_LIMIT : self::CONDITIONS_GOOD;
	}

	/** Carte du panel : dernières valeurs, conditions, tendance et vent moyen des dernières heures. */
	private function getPanelStation() {
		$age = $this->getMeasurementAge();
		$sparkline = $this->getHistoryPoints('wind_speed_avg', self::SPARKLINE_HOURS);
		$values = array();
		foreach (array('wind_speed_avg', 'wind_speed_max', 'wind_speed_min', 'wind_heading') as $logicalId) {
			$values[$logicalId] = $this->getInfoValue($logicalId);
		}
		$dateCmd = $this->getCmd('info', 'measurements_date');
		$object = $this->getObject();
		return array(
			'id' => $this->getId(),
			'name' => $this->getName(),
			'object_name' => is_object($object) ? $object->getName() : '',
			'source_name' => self::sources()[$this->getSource()],
			'criteria_link' => isConnect('admin') ? $this->getLinkToConfiguration() . '#criteriatab' : null,
			'status' => $this->getHealthStatus($age),
			'age' => $age,
			'measurements_date' => $this->getInfoValue('measurements_date'),
			'measurements_date_cmd_id' => is_object($dateCmd) ? $dateCmd->getId() : '',
			'conditions' => $this->getConditions(),
			'criteria' => $this->getWindCriteria(),
			'values' => $values,
			'trend' => self::windTrend($sparkline, self::toChartTime(date('Y-m-d H:i:s'))),
			'sparkline' => $sparkline,
		);
	}

	/** Historique du vent pour le détail du panel. */
	public function getPanelHistory($_hours) {
		$hours = min(self::PANEL_MAX_HOURS, max(1, intval($_hours)));
		$history = array();
		foreach (array('wind_speed_avg', 'wind_speed_max', 'wind_speed_min', 'wind_heading') as $logicalId) {
			$history[$logicalId] = $this->getHistoryPoints($logicalId, $hours);
		}
		return $history;
	}

	/** Historique d'une commande : liste de [horodatage en ms, valeur]. */
	private function getHistoryPoints($_logicalId, $_hours) {
		$cmd = $this->getCmd('info', $_logicalId);
		if (!is_object($cmd) || $cmd->getIsHistorized() != 1) {
			return array();
		}
		$points = array();
		foreach ($cmd->getHistory(date('Y-m-d H:i:s', time() - $_hours * 3600)) as $history) {
			$points[] = array(self::toChartTime($history->getDatetime()), floatval($history->getValue()));
		}
		return $points;
	}

	private function refreshOpenWindMap($_stationId) {
		$this->setCache('lastPoll', time());
		$result = self::fetchJson(self::OWM_LIVE_URL . $_stationId, 10);
		if (!isset($result['json']['data']) || !is_array($result['json']['data']) || empty($result['json']['data'])) {
			throw new Exception(__('Réponse inattendue de l\'API pour la balise', __FILE__) . ' ' . $_stationId . ' : ' . substr($result['raw'], 0, 200));
		}
		$data = $result['json']['data'];
		log::add(__CLASS__, 'debug', $this->getHumanName() . ' ' . json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

		$blockDates = array();
		foreach (array('measurements', 'status', 'location') as $block) {
			$blockDates[$block] = isset($data[$block]['date']) ? self::isoToLocal($data[$block]['date']) : null;
		}
		foreach (self::infoCommands(self::SOURCE_OPENWINDMAP) as $logicalId => $def) {
			if (!empty($def['computed'])) {
				continue;
			}
			if (!empty($def['raw'])) {
				$this->checkAndUpdateCmd($logicalId, $result['raw']);
				continue;
			}
			$value = self::valueAt($data, $def['path']);
			if ($value === null) {
				continue; // ex. status.state null : on garde la dernière valeur connue
			}
			if ($logicalId === 'state') {
				$value = ($value === 'on') ? 1 : 0;
			}
			$value = self::formatValue($value, $def);
			if ($value === null) {
				continue;
			}
			$collectDate = (isset($def['date']) && $blockDates[$def['date']] !== null) ? $blockDates[$def['date']] : null;
			$this->checkAndUpdateCmd($logicalId, $value, $collectDate);
		}
		if ($blockDates['measurements'] !== null) {
			$this->setCache('measurementTs', strtotime($blockDates['measurements']));
		}
		return $data;
	}

	private function refreshFfvl($_stationId, $_releves = null) {
		$releves = is_array($_releves) ? $_releves : self::getFfvlReleves();
		if (!isset($releves[$_stationId])) {
			throw new Exception(__('Aucun relevé FFVL publié pour la balise', __FILE__) . ' ' . $_stationId);
		}
		$releve = $releves[$_stationId];
		$balise = array();
		try {
			$balises = self::getFfvlBalises();
			if (isset($balises[$_stationId])) {
				$balise = $balises[$_stationId];
			}
		} catch (Exception $e) {
			// Sans la fiche de la balise, les relevés restent utiles.
			log::add(__CLASS__, 'warning', $this->getHumanName() . ' ' . $e->getMessage());
		}
		$data = array('releve' => $releve, 'balise' => $balise);
		log::add(__CLASS__, 'debug', $this->getHumanName() . ' ' . json_encode($releve, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

		$collectDate = isset($releve['date']) ? self::isoToLocal($releve['date']) : null;
		$order = 0;
		foreach (self::infoCommands(self::SOURCE_FFVL) as $logicalId => $def) {
			$order++;
			if (!empty($def['computed'])) {
				continue;
			}
			if (!empty($def['raw'])) {
				$this->checkAndUpdateCmd($logicalId, json_encode($releve, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
				continue;
			}
			$value = self::formatValue(self::valueAt($data, $def['path']), $def);
			if ($value === null) {
				continue;
			}
			if (!empty($def['optional'])) {
				$this->createInfoCommand($logicalId, $def, $order - 1);
			}
			$this->checkAndUpdateCmd($logicalId, $value, !empty($def['date']) ? $collectDate : null);
		}
		return $data;
	}

	/**
	 * Widget boussole : direction, vent moyen, rafale, minimum, état et date de la mesure,
	 * plus température, humidité et pression pour les balises FFVL qui les mesurent.
	 * Décocher « Template de widget » dans la configuration avancée rend l'affichage standard.
	 */
	public function toHtml($_version = 'dashboard') {
		if ($this->getDisplay('widgetTmpl', 1) == 0) {
			return parent::toHtml($_version);
		}
		$replace = $this->preToHtml($_version);
		if (!is_array($replace)) {
			return $replace;
		}
		$version = jeedom::versionAlias($_version);

		foreach (array('wind_speed_avg', 'wind_speed_max', 'wind_speed_min', 'wind_heading', 'measurements_date') as $logicalId) {
			$this->addWidgetValue($replace, $logicalId, $logicalId);
		}
		$isFfvl = $this->getSource() == self::SOURCE_FFVL;
		$this->addWidgetValue($replace, 'status', $isFfvl ? 'en_maintenance' : 'state');
		$replace['#status_kind#'] = $isFfvl ? 'maintenance' : 'online';

		$extras = '';
		foreach (self::WIDGET_EXTRAS as $logicalId => $icon) {
			$cmd = $this->getCmd('info', $logicalId);
			if (!is_object($cmd) || $cmd->getIsVisible() != 1) {
				continue;
			}
			$extras .= '<span class="eole-extra" title="' . htmlspecialchars($cmd->getName()) . '"><i class="' . $icon . '"></i> '
				. '<span data-eole="text" data-cmd_id="' . $cmd->getId() . '" data-value="' . htmlspecialchars((string) $cmd->execCmd()) . '"></span> '
				. htmlspecialchars($cmd->getUnite()) . '</span>';
		}
		$replace['#extras#'] = $extras;

		$templateDir = __DIR__ . '/../template/';
		$content = translate::exec(file_get_contents($templateDir . 'eole.content.html'), 'plugins/eole/core/template/eole.content.html');
		$frame = translate::exec(getTemplate('core', $version, 'eole', __CLASS__), 'plugins/eole/core/template/' . $version . '/eole.html');
		return $this->postToHtml($_version, template_replace($replace, str_replace('#eole_content#', $content, $frame)));
	}

	/** Renseigne #<clé>_id# et #<clé># (valeur échappée) pour une commande info du widget. */
	private function addWidgetValue(array &$_replace, $_key, $_logicalId) {
		$cmd = $this->getCmd('info', $_logicalId);
		$_replace['#' . $_key . '_id#'] = is_object($cmd) ? $cmd->getId() : '';
		$_replace['#' . $_key . '#'] = is_object($cmd) ? htmlspecialchars((string) $cmd->execCmd()) : '';
	}

	/** Valeur au bout d'un chemin de clés, ou null. */
	public static function valueAt($_data, $_path) {
		$value = $_data;
		foreach ($_path as $key) {
			$value = (is_array($value) && array_key_exists($key, $value)) ? $value[$key] : null;
		}
		return $value;
	}

	/** Mise en forme d'une valeur selon sa définition (dates, booléens, tensions). */
	public static function formatValue($_value, $_def) {
		if ($_value === null || $_value === '') {
			return null;
		}
		if (!empty($_def['isDate'])) {
			return self::isoToLocal($_value);
		}
		if (is_bool($_value)) {
			return $_value ? 1 : 0;
		}
		if (!empty($_def['volts']) && is_numeric($_value) && $_value > 100) {
			// Les balises FFVL envoient les tensions en millivolts (ex. 12800 pour 12,8 V).
			return round($_value / 1000, 2);
		}
		return $_value;
	}
}

class eoleCmd extends cmd {

	public function dontRemoveCmd() {
		return true;
	}

	public function execute($_options = array()) {
		if ($this->getLogicalId() === 'refresh') {
			$this->getEqLogic()->refreshData();
		}
	}
}
