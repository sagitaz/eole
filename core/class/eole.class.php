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
 * Balises de vent du réseau OpenWindMap (Windbird, Pioupiou).
 *
 * Données : API live https://api.openwindmap.org/v1/live/{id}
 * Licence : (c) contributors of the OpenWindMap wind network <https://www.openwindmap.org>
 *
 * Une balise = un seul équipement (copie désactivée, doublon refusé à l'enregistrement).
 */
class eole extends eqLogic {

	const API_LIVE_URL = 'https://api.openwindmap.org/v1/live/';
	const STATION_URL = 'https://www.openwindmap.org/';

	/** L'API demande au plus un appel par minute et par balise. */
	const MIN_POLL_INTERVAL = 60;
	/** Une balise envoie une mesure toutes les 4 minutes environ. */
	const MEASUREMENT_INTERVAL = 240;

	/**
	 * Commandes info, logicalId => définition.
	 * Les logicalId reprennent les clés du JSON (préfixées par leur bloc quand la clé seule est ambiguë).
	 * 'path' : chemin dans data, 'date' : bloc dont la date sert de date de collecte.
	 */
	public static function infoCommands() {
		return array(
			// measurements
			'wind_speed_avg' => array('name' => __('Vent moyen', __FILE__), 'subType' => 'numeric', 'unit' => 'km/h', 'historized' => 1, 'generic_type' => 'WIND_SPEED', 'path' => array('measurements', 'wind_speed_avg'), 'date' => 'measurements', 'minValue' => 0, 'maxValue' => 200),
			'wind_speed_max' => array('name' => __('Rafale', __FILE__), 'subType' => 'numeric', 'unit' => 'km/h', 'historized' => 1, 'generic_type' => '', 'path' => array('measurements', 'wind_speed_max'), 'date' => 'measurements', 'minValue' => 0, 'maxValue' => 200),
			'wind_speed_min' => array('name' => __('Vent minimum', __FILE__), 'subType' => 'numeric', 'unit' => 'km/h', 'historized' => 1, 'generic_type' => '', 'path' => array('measurements', 'wind_speed_min'), 'date' => 'measurements', 'minValue' => 0, 'maxValue' => 200),
			'wind_heading' => array('name' => __('Direction du vent', __FILE__), 'subType' => 'numeric', 'unit' => '°', 'historized' => 1, 'generic_type' => 'WIND_DIRECTION', 'path' => array('measurements', 'wind_heading'), 'date' => 'measurements', 'minValue' => 0, 'maxValue' => 360),
			'measurements_date' => array('name' => __('Date de la mesure', __FILE__), 'subType' => 'string', 'path' => array('measurements', 'date'), 'isDate' => true),
			// status
			'state' => array('name' => __('Balise en ligne', __FILE__), 'subType' => 'binary', 'historized' => 1, 'path' => array('status', 'state'), 'date' => 'status'),
			'snr' => array('name' => __('Qualité radio', __FILE__), 'subType' => 'numeric', 'unit' => 'dB', 'path' => array('status', 'snr'), 'date' => 'status'),
			'status_date' => array('name' => __('Date du statut', __FILE__), 'subType' => 'string', 'path' => array('status', 'date'), 'isDate' => true),
			// meta
			'name' => array('name' => __('Nom de la balise', __FILE__), 'subType' => 'string', 'path' => array('meta', 'name')),
			// location
			'latitude' => array('name' => __('Latitude', __FILE__), 'subType' => 'numeric', 'unit' => '°', 'path' => array('location', 'latitude')),
			'longitude' => array('name' => __('Longitude', __FILE__), 'subType' => 'numeric', 'unit' => '°', 'path' => array('location', 'longitude')),
			'location_success' => array('name' => __('Position GPS valide', __FILE__), 'subType' => 'binary', 'path' => array('location', 'success')),
			'hdop' => array('name' => __('Précision GPS (HDOP)', __FILE__), 'subType' => 'numeric', 'path' => array('location', 'hdop')),
			'location_date' => array('name' => __('Date de la position', __FILE__), 'subType' => 'string', 'path' => array('location', 'date'), 'isDate' => true),
			// réponse brute
			'json' => array('name' => __('JSON', __FILE__), 'subType' => 'string', 'raw' => true),
		);
	}

	/*     * ***********************Méthodes statiques*************************** */

	/**
	 * Chaque minute : n'appelle l'API que si une nouvelle mesure est attendue.
	 * Ainsi toutes les mesures sont lues (une toutes les 4 min) sans dépasser un appel par minute.
	 */
	public static function cron() {
		foreach (eqLogic::byType(__CLASS__, true) as $eqLogic) {
			if (!$eqLogic->isPollDue()) {
				continue;
			}
			try {
				$eqLogic->refreshData();
			} catch (Exception $e) {
				log::add(__CLASS__, 'warning', $eqLogic->getHumanName() . ' ' . $e->getMessage());
			}
		}
	}

	/** Valide et normalise un identifiant de balise ("2057", " 2057 " => "2057"). */
	public static function normalizeStationId($_stationId) {
		$stationId = trim((string) $_stationId);
		if (!ctype_digit($stationId) || intval($stationId) <= 0) {
			return '';
		}
		return (string) intval($stationId);
	}

	/** Équipement déjà associé à cette balise, hors $_excludeId. */
	public static function byStationId($_stationId, $_excludeId = null) {
		$stationId = self::normalizeStationId($_stationId);
		if ($stationId === '') {
			return null;
		}
		foreach (eqLogic::byType(__CLASS__) as $eqLogic) {
			if ($_excludeId !== null && $eqLogic->getId() == $_excludeId) {
				continue;
			}
			if (self::normalizeStationId($eqLogic->getConfiguration('station_id')) === $stationId) {
				return $eqLogic;
			}
		}
		return null;
	}

	/** Date ISO 8601 UTC de l'API => 'Y-m-d H:i:s' dans le fuseau de Jeedom. */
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

	/** Copie désactivée : une balise ne doit avoir qu'un équipement. */
	public function copy($_name) {
		throw new Exception(__('La duplication est désactivée : une balise ne peut avoir qu\'un seul équipement', __FILE__));
	}

	public function preSave() {
		$stationId = self::normalizeStationId($this->getConfiguration('station_id'));
		if ($stationId === '') {
			// Équipement créé depuis le bouton Ajouter : la balise sera renseignée ensuite.
			if ($this->getId() == '') {
				$this->setConfiguration('station_id', '');
				return;
			}
			throw new Exception(__('Identifiant de balise invalide : un nombre est attendu (ex. 2057)', __FILE__));
		}
		$this->setConfiguration('station_id', $stationId);
		$other = self::byStationId($stationId, $this->getId());
		if (is_object($other)) {
			throw new Exception(__('La balise', __FILE__) . ' ' . $stationId . ' ' . __('est déjà utilisée par l\'équipement', __FILE__) . ' ' . $other->getHumanName());
		}
		if ($this->getId() != '' && $this->getConfiguration('previous_station_id') !== $stationId) {
			// Balise changée : on oublie la cadence de la précédente.
			$this->setCache('lastPoll', 0);
			$this->setCache('measurementTs', 0);
		}
		$this->setConfiguration('previous_station_id', $stationId);
	}

	public function postSave() {
		$this->createCommands();
		if ($this->getIsEnable() == 1 && $this->getConfiguration('station_id') !== '') {
			try {
				$this->refreshData();
			} catch (Exception $e) {
				log::add(__CLASS__, 'warning', $this->getHumanName() . ' ' . $e->getMessage());
			}
		}
	}

	public function createCommands() {
		$order = 0;
		foreach (self::infoCommands() as $logicalId => $def) {
			$cmd = $this->getCmd('info', $logicalId);
			if (!is_object($cmd)) {
				$cmd = new eoleCmd();
				$cmd->setLogicalId($logicalId);
				$cmd->setEqLogic_id($this->getId());
				$cmd->setName($def['name']);
				$cmd->setType('info');
				$cmd->setSubType($def['subType']);
				$cmd->setUnite(isset($def['unit']) ? $def['unit'] : '');
				$cmd->setIsHistorized(isset($def['historized']) ? $def['historized'] : 0);
				$cmd->setIsVisible(in_array($logicalId, array('wind_speed_avg', 'wind_speed_max', 'wind_heading', 'state')) ? 1 : 0);
				if (!empty($def['generic_type'])) {
					$cmd->setGeneric_type($def['generic_type']);
				}
				if (isset($def['minValue'])) {
					$cmd->setConfiguration('minValue', $def['minValue']);
					$cmd->setConfiguration('maxValue', $def['maxValue']);
				}
				$cmd->setOrder($order);
				$cmd->save();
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
	 * Un appel est-il dû ?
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
		if ($sinceLastPoll < self::MIN_POLL_INTERVAL - 5) {
			return false;
		}
		$measurementTs = intval($this->getCache('measurementTs', 0));
		if ($measurementTs <= 0) {
			return true;
		}
		$age = $now - $measurementTs;
		if ($age < self::MEASUREMENT_INTERVAL) {
			return false;
		}
		if ($age > 3600) {
			return $sinceLastPoll >= 900 - 5;
		}
		if ($age > 900) {
			return $sinceLastPoll >= 300 - 5;
		}
		return true;
	}

	/** Appelle l'API live et met à jour les commandes. */
	public function refreshData() {
		$stationId = $this->getConfiguration('station_id');
		if ($stationId === '') {
			throw new Exception(__('Aucune balise configurée', __FILE__));
		}
		$this->setCache('lastPoll', time());

		$http = new com_http(self::API_LIVE_URL . $stationId);
		$http->setUserAgent('Jeedom eole plugin');
		$http->setLogError(false);
		$raw = $http->exec(10, 1);

		$response = is_json($raw, array());
		if (!isset($response['data']) || !is_array($response['data']) || empty($response['data'])) {
			throw new Exception(__('Réponse inattendue de l\'API pour la balise', __FILE__) . ' ' . $stationId . ' : ' . substr((string) $raw, 0, 200));
		}
		$data = $response['data'];
		log::add(__CLASS__, 'debug', $this->getHumanName() . ' ' . $raw);

		$blockDates = array();
		foreach (array('measurements', 'status', 'location') as $block) {
			$blockDates[$block] = isset($data[$block]['date']) ? self::isoToLocal($data[$block]['date']) : null;
		}

		foreach (self::infoCommands() as $logicalId => $def) {
			if (!empty($def['raw'])) {
				$this->checkAndUpdateCmd($logicalId, $raw);
				continue;
			}
			$value = $data;
			foreach ($def['path'] as $key) {
				$value = (is_array($value) && array_key_exists($key, $value)) ? $value[$key] : null;
			}
			if ($value === null) {
				continue; // ex. status.state null : on garde la dernière valeur connue
			}
			if (!empty($def['isDate'])) {
				$value = self::isoToLocal($value);
				if ($value === null) {
					continue;
				}
			} elseif ($logicalId === 'state') {
				$value = ($value === 'on') ? 1 : 0;
			} elseif (is_bool($value)) {
				$value = $value ? 1 : 0;
			}
			$collectDate = (isset($def['date']) && $blockDates[$def['date']] !== null) ? $blockDates[$def['date']] : null;
			$this->checkAndUpdateCmd($logicalId, $value, $collectDate);
		}

		if ($blockDates['measurements'] !== null) {
			$this->setCache('measurementTs', strtotime($blockDates['measurements']));
		}
		return $data;
	}

	/** Lien vers la page publique de la balise. */
	public function getStationUrl() {
		$stationId = $this->getConfiguration('station_id');
		if ($stationId === '') {
			return self::STATION_URL;
		}
		$cmd = $this->getCmd('info', 'name');
		if (is_object($cmd) && stripos($cmd->execCmd(), 'pioupiou') === 0) {
			return self::STATION_URL . 'pioupiou-' . $stationId;
		}
		return self::STATION_URL . 'windbird-' . $stationId;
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
