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

try {
	require_once __DIR__ . '/../../../../core/php/core.inc.php';
	require_once __DIR__ . '/../class/eole.class.php';
	include_file('core', 'authentification', 'php');

	if (!isConnect()) {
		throw new Exception(__('401 - Accès non autorisé', __FILE__));
	}

	ajax::init();

	// Le panel est ouvert à tous les utilisateurs, selon leurs droits sur chaque équipement.
	if (init('action') == 'getPanel') {
		ajax::success(eole::getPanel());
	}

	if (init('action') == 'getPanelHistory') {
		$eqLogic = eqLogic::byId(init('id'));
		if (!($eqLogic instanceof eole) || !$eqLogic->hasRight('r')) {
			throw new Exception(__('Équipement introuvable', __FILE__) . ' : ' . init('id'));
		}
		ajax::success($eqLogic->getPanelHistory(init('hours')));
	}

	if (!isConnect('admin')) {
		throw new Exception(__('401 - Accès non autorisé', __FILE__));
	}

	if (init('action') == 'getJeedomPosition') {
		ajax::success(eole::getJeedomPosition());
	}

	if (init('action') == 'searchStations') {
		ajax::success(eole::searchStations(init('latitude'), init('longitude')));
	}

	if (init('action') == 'getHealth') {
		ajax::success(eole::getHealth());
	}

	if (init('action') == 'refreshStation') {
		$eqLogic = eqLogic::byId(init('id'));
		if (!($eqLogic instanceof eole)) {
			throw new Exception(__('Équipement introuvable', __FILE__) . ' : ' . init('id'));
		}
		$eqLogic->refreshFromHealth();
		ajax::success();
	}

	throw new Exception(__('Aucune méthode correspondante à', __FILE__) . ' : ' . init('action'));
} catch (Exception $e) {
	ajax::error(displayException($e), $e->getCode());
}
