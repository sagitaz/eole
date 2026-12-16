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

require_once __DIR__ . '/../../../core/php/core.inc.php';

function eole_install() {
	config::save('pluginVersion', eole::getPluginVersion(), 'eole');
}

/** Ajoute les commandes et les réglages par défaut apparus dans une nouvelle version. */
function eole_update() {
	config::save('pluginVersion', eole::getPluginVersion(), 'eole');
	foreach (eqLogic::byType('eole') as $eqLogic) {
		if ($eqLogic->initWindLimits()) {
			$eqLogic->save(true);
		}
		$eqLogic->createCommands();
	}
}

function eole_remove() {
}
