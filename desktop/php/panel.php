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

if (!isConnect()) {
	throw new Exception('{{401 - Accès non autorisé}}');
}
?>

<div id="div_eolePanel">
	<div class="eole-cards"></div>
	<div class="eole-detail" style="display:none;">
		<div class="eole-detail-header">
			<div>
				<strong class="eole-detail-name"></strong>
				<span class="eole-detail-criteria"></span>
				<a class="btn btn-default btn-xs eole-detail-edit"><i class="fas fa-sliders-h"></i> {{Modifier les critères}}</a>
			</div>
			<div class="btn-group eole-periods">
				<a class="btn btn-default btn-sm" data-hours="3">{{3 h}}</a>
				<a class="btn btn-default btn-sm" data-hours="12">{{12 h}}</a>
				<a class="btn btn-default btn-sm" data-hours="24">{{24 h}}</a>
				<a class="btn btn-default btn-sm" data-hours="168">{{7 j}}</a>
			</div>
		</div>
		<div class="eole-charts">
			<div class="eole-chart-wind"></div>
			<div class="eole-chart-rose"></div>
		</div>
	</div>
	<div class="eole-panel-footer">
		{{Les couleurs suivent vos critères : elles ne remplacent pas votre jugement sur place.}}
		<br/>Wind data (c) contributors of the OpenWindMap wind network
		<a href="https://www.openwindmap.org" target="_blank" rel="noopener">https://www.openwindmap.org</a>
		- {{Données FFVL : Fédération Française de Vol Libre, Licence Ouverte 2.0}}
	</div>
</div>

<style>
	#div_eolePanel { padding: 10px; }
	#div_eolePanel .eole-cards { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 10px; }
	#div_eolePanel .eole-card, #div_eolePanel .eole-detail { background: rgba(128, 128, 128, 0.1); border-radius: 6px; padding: 10px; }
	#div_eolePanel .eole-card { --eole-color: rgba(128, 128, 128, 0.6); border-left: 6px solid var(--eole-color); cursor: pointer; }
	#div_eolePanel .eole-card.eole-favorable { --eole-color: var(--al-success-color, #5cb85c); }
	#div_eolePanel .eole-card.eole-limite { --eole-color: var(--al-warning-color, #f0ad4e); }
	#div_eolePanel .eole-card.eole-defavorable { --eole-color: var(--al-danger-color, #d9534f); }
	#div_eolePanel .eole-card.eole-selected { outline: 2px solid var(--link-color, #94ca02); }
	#div_eolePanel .eole-card-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 8px; }
	#div_eolePanel .eole-card-wind { display: flex; align-items: center; gap: 12px; margin: 8px 0; }
	#div_eolePanel .eole-card-wind > i { font-size: 2.4em; color: var(--eole-color); }
	#div_eolePanel .eole-card-avg { font-size: 1.7em; font-weight: bold; line-height: 1.1; }
	#div_eolePanel .eole-card-avg i { font-size: 0.6em; margin-left: 4px; }
	#div_eolePanel .eole-card-old .eole-card-wind { opacity: 0.45; }
	#div_eolePanel .eole-card svg { display: block; width: 100%; height: 32px; }
	#div_eolePanel .eole-card polyline { fill: none; stroke: var(--eole-color); stroke-width: 2; vector-effect: non-scaling-stroke; }
	#div_eolePanel .eole-card-footer { display: flex; justify-content: space-between; margin-top: 4px; font-size: 0.85em; opacity: 0.8; }
	#div_eolePanel .eole-detail { margin-top: 10px; }
	#div_eolePanel .eole-detail-header { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 8px; }
	#div_eolePanel .eole-detail-name { font-size: 1.2em; margin-right: 8px; }
	#div_eolePanel .eole-charts { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 10px; }
	#div_eolePanel .eole-chart-wind { flex: 3 1 480px; min-width: 0; height: 360px; }
	#div_eolePanel .eole-chart-rose { flex: 1 1 280px; min-width: 0; height: 360px; }
	#div_eolePanel .eole-panel-footer { margin-top: 10px; font-size: 0.85em; opacity: 0.7; text-align: center; }
</style>

<?php
include_file('3rdparty', 'highstock/modules/vector', 'js');
include_file('desktop', 'common', 'js', 'eole');
include_file('desktop', 'panel', 'js', 'eole');
?>
