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

if (!isConnect('admin')) {
	throw new Exception('{{401 - Accès non autorisé}}');
}
?>

<div id="div_eoleHealth">
	<div class="eole-health-summary"></div>
	<div class="table-responsive">
		<table class="table table-condensed table-bordered">
			<thead>
				<tr>
					<th>{{Équipement}}</th>
					<th>{{Réseau}}</th>
					<th>{{N°}}</th>
					<th>{{État}}</th>
					<th>{{Dernière mesure}}</th>
					<th>{{Vent moyen}}</th>
					<th>{{Rafale}}</th>
					<th>{{Direction}}</th>
					<th>{{Batterie}}</th>
					<th></th>
				</tr>
			</thead>
			<tbody></tbody>
		</table>
	</div>
</div>

<style>
	#div_eoleHealth .eole-health-summary { margin: 5px 0 10px; }
	#div_eoleHealth .eole-health-summary .label { margin-left: 5px; }
	#div_eoleHealth td { vertical-align: middle; white-space: nowrap; }
	#div_eoleHealth .eole-health-old { opacity: 0.45; }
	#div_eoleHealth .eole-health-arrow { display: inline-block; margin-right: 5px; }
</style>

<?php include_file('desktop', 'health', 'js', 'eole'); ?>
