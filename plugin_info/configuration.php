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
include_file('core', 'authentification', 'php');
if (!isConnect('admin')) {
	include_file('desktop', '404', 'php');
	die();
}
?>
<form class="form-horizontal">
	<fieldset>
		<div class="form-group">
			<label class="col-md-4 control-label">{{Version Plugin}}
				<sup><i class="fas fa-question-circle tooltips" title="{{Version du Plugin (A indiquer sur Community)}}"></i></sup>
			</label>
			<div class="col-lg-2">
				<input class="configKey form-control" data-l1key="pluginVersion" readonly />
			</div>
		</div>
		<div class="alert alert-info">
			{{Les données de vent proviennent de deux réseaux :}}
			<br/>- Wind data (c) contributors of the OpenWindMap wind network
			<a href="https://www.openwindmap.org" target="_blank" rel="noopener">https://www.openwindmap.org</a> (Community License)
			<br/>- {{Données FFVL : Fédération Française de Vol Libre, Licence Ouverte 2.0}}
			<a href="https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre" target="_blank" rel="noopener">data.gouv.fr</a>
			<br/>{{Le plugin lit les mesures au fil de l'eau, sans démon : toutes les 4 minutes environ pour OpenWindMap (au plus un appel par minute et par balise), toutes les 5 minutes pour la FFVL (un seul téléchargement pour toutes les balises).}}
		</div>
	</fieldset>
</form>
