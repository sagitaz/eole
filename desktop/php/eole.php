<?php
if (!isConnect('admin')) {
	throw new Exception('{{401 - Accès non autorisé}}');
}
$plugin = plugin::byId('eole');
sendVarToJS('eqType', $plugin->getId());
$eqLogics = eqLogic::byType($plugin->getId());
?>

<div class="row row-overflow">
	<!-- Page d'accueil du plugin -->
	<div class="col-xs-12 eqLogicThumbnailDisplay">
		<legend><i class="fas fa-cog"></i> {{Gestion}}</legend>
		<div class="eqLogicThumbnailContainer">
			<div class="cursor eqLogicAction logoPrimary" data-action="add">
				<i class="fas fa-plus-circle"></i>
				<br>
				<span>{{Ajouter}}</span>
			</div>
			<div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
				<i class="fas fa-wrench"></i>
				<br>
				<span>{{Configuration}}</span>
			</div>
			<div class="cursor logoSecondary" id="bt_eoleHealth">
				<i class="fas fa-medkit"></i>
				<br>
				<span>{{Santé}}</span>
			</div>
			<div class="cursor logoSecondary" id="bt_eolePanel">
				<i class="fas fa-compass"></i>
				<br>
				<span>{{Panel}}</span>
			</div>
		</div>
		<legend><i class="fas fa-wind"></i> {{Mes balises}}</legend>
		<?php
		if (count($eqLogics) == 0) {
			echo '<br><div class="text-center" style="font-size:1.2em;font-weight:bold;">{{Aucune balise, cliquez sur "Ajouter" pour commencer}}</div>';
		} else {
			echo '<div class="input-group" style="margin:5px;">';
			echo '<input class="form-control roundedLeft" placeholder="{{Rechercher}}" id="in_searchEqlogic">';
			echo '<div class="input-group-btn">';
			echo '<a id="bt_resetSearch" class="btn" style="width:30px"><i class="fas fa-times"></i></a>';
			echo '<a class="btn roundedRight hidden" id="bt_pluginDisplayAsTable" data-coreSupport="1" data-state="0"><i class="fas fa-grip-lines"></i></a>';
			echo '</div>';
			echo '</div>';
			echo '<div class="eqLogicThumbnailContainer">';
			foreach ($eqLogics as $eqLogic) {
				$opacity = ($eqLogic->getIsEnable()) ? '' : 'disableCard';
				echo '<div class="eqLogicDisplayCard cursor ' . $opacity . '" data-eqLogic_id="' . $eqLogic->getId() . '">';
				echo '<img src="' . $eqLogic->getImage() . '"/>';
				echo '<br>';
				echo '<span class="name">' . $eqLogic->getHumanName(true, true) . '</span>';
				echo '<span class="hiddenAsCard displayTableRight hidden">';
				echo '<span class="label label-info">' . $eqLogic->getConfiguration('station_id') . '</span>';
				echo ($eqLogic->getIsVisible() == 1) ? '<i class="fas fa-eye" title="{{Equipement visible}}"></i>' : '<i class="fas fa-eye-slash" title="{{Equipement non visible}}"></i>';
				echo '</span>';
				echo '</div>';
			}
			echo '</div>';
		}
		?>
	</div>

	<!-- Page de présentation de l'équipement -->
	<div class="col-xs-12 eqLogic" style="display: none;">
		<!-- Barre de commandes : pas de bouton Dupliquer, une balise = un seul équipement -->
		<div class="input-group pull-right" style="display:inline-flex;">
			<span class="input-group-btn">
				<a class="btn btn-sm btn-default eqLogicAction roundedLeft" data-action="configure"><i class="fas fa-cogs"></i><span class="hidden-xs"> {{Configuration avancée}}</span></a>
				<a class="btn btn-sm btn-success eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> {{Sauvegarder}}</a>
				<a class="btn btn-sm btn-danger eqLogicAction roundedRight" data-action="remove"><i class="fas fa-minus-circle"></i> {{Supprimer}}</a>
			</span>
		</div>
		<!-- Onglets -->
		<ul class="nav nav-tabs" role="tablist">
			<li role="presentation"><a href="#" class="eqLogicAction" aria-controls="home" role="tab" data-toggle="tab" data-action="returnToThumbnailDisplay"><i class="fas fa-arrow-circle-left"></i></a></li>
			<li role="presentation" class="active"><a href="#eqlogictab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-tachometer-alt"></i> {{Équipement}}</a></li>
			<li role="presentation"><a href="#criteriatab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-sliders-h"></i> {{Critères}}</a></li>
			<li role="presentation"><a href="#commandtab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-list"></i> {{Commandes}}</a></li>
		</ul>
		<div class="tab-content">
			<!-- Onglet de configuration de l'équipement -->
			<div role="tabpanel" class="tab-pane active" id="eqlogictab">
				<form class="form-horizontal">
					<fieldset>
						<div class="col-lg-8">
							<legend><i class="fas fa-wrench"></i> {{Paramètres généraux}}</legend>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Nom de l'équipement}}</label>
								<div class="col-sm-6">
									<input type="text" class="eqLogicAttr form-control" data-l1key="id" style="display:none;">
									<input type="text" class="eqLogicAttr form-control" data-l1key="name" placeholder="{{Nom de l'équipement}}">
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Objet parent}}</label>
								<div class="col-sm-6">
									<select id="sel_object" class="eqLogicAttr form-control" data-l1key="object_id">
										<option value="">{{Aucun}}</option>
										<?php
										$options = '';
										foreach ((jeeObject::buildTree(null, false)) as $object) {
											$options .= '<option value="' . $object->getId() . '">' . str_repeat('&nbsp;&nbsp;', $object->getConfiguration('parentNumber')) . $object->getName() . '</option>';
										}
										echo $options;
										?>
									</select>
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Catégorie}}</label>
								<div class="col-sm-6">
									<?php
									foreach (jeedom::getConfiguration('eqLogic:category') as $key => $value) {
										echo '<label class="checkbox-inline">';
										echo '<input type="checkbox" class="eqLogicAttr" data-l1key="category" data-l2key="' . $key . '" >' . $value['name'];
										echo '</label>';
									}
									?>
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Options}}</label>
								<div class="col-sm-6">
									<label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked>{{Activer}}</label>
									<label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked>{{Visible}}</label>
								</div>
							</div>

							<legend><i class="fas fa-wind"></i> {{Balise}}</legend>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Réseau}}
									<sup><i class="fas fa-question-circle tooltips" title="{{OpenWindMap : balises Windbird et Pioupiou. FFVL : réseau de balises de la Fédération Française de Vol Libre. La recherche ci-dessous remplit ce champ.}}"></i></sup>
								</label>
								<div class="col-sm-6">
									<select class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="source">
										<option value="openwindmap">OpenWindMap (Windbird, Pioupiou)</option>
										<option value="ffvl">FFVL</option>
									</select>
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Numéro de la balise}}
									<sup><i class="fas fa-question-circle tooltips" title="{{OpenWindMap : numéro visible dans l'adresse de la balise, par exemple 2057 pour openwindmap.org/windbird-2057. FFVL : identifiant de la balise (idBalise). Une balise ne peut être utilisée que par un seul équipement.}}"></i></sup>
								</label>
								<div class="col-sm-6">
									<input type="number" min="1" step="1" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="station_id" placeholder="2057">
								</div>
							</div>

							<!-- Recherche des balises proches : rien n'est enregistré, seul le numéro choisi l'est -->
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Rechercher autour de}}
									<sup><i class="fas fa-question-circle tooltips" title="{{Propose les 10 balises les plus proches, OpenWindMap et FFVL confondues, de la plus proche à la plus lointaine. La position de Jeedom se règle dans Réglages > Système > Configuration > Informations.}}"></i></sup>
								</label>
								<div class="col-sm-6">
									<label class="radio-inline"><input type="radio" name="eole_searchFrom" value="jeedom" checked> {{Position de Jeedom}}</label>
									<label class="radio-inline"><input type="radio" name="eole_searchFrom" value="manual"> {{Coordonnées manuelles}}</label>
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Latitude, longitude}}</label>
								<div class="col-sm-6">
									<div class="input-group">
										<input type="number" step="any" min="-90" max="90" class="form-control roundedLeft" id="eole_searchLatitude" placeholder="{{Latitude, ex. 42.97}}" disabled>
										<span class="input-group-addon" style="width:0;padding:0;border:0;"></span>
										<input type="number" step="any" min="-180" max="180" class="form-control" id="eole_searchLongitude" placeholder="{{Longitude, ex. 0.41}}" disabled>
										<span class="input-group-btn">
											<a class="btn btn-primary roundedRight" id="bt_eoleSearch"><i class="fas fa-search-location"></i> {{Rechercher}}</a>
										</span>
									</div>
								</div>
							</div>
							<div class="form-group">
								<div class="col-sm-offset-1 col-sm-10">
									<div id="eole_searchMessage"></div>
									<table class="table table-condensed table-bordered" id="table_eoleStations" style="display:none;">
										<thead>
											<tr>
												<th>{{Balise}}</th>
												<th>{{Réseau}}</th>
												<th class="text-right">{{Distance}}</th>
												<th>{{État}}</th>
												<th>{{Dernière mesure}}</th>
												<th></th>
											</tr>
										</thead>
										<tbody></tbody>
									</table>
								</div>
							</div>
						</div>

						<div class="col-lg-4">
							<legend><i class="fas fa-info"></i> {{Informations}}</legend>
							<div class="form-group">
								<div class="col-sm-12">
									<div class="alert alert-info">
										{{Le plugin lit une nouvelle mesure dès qu'elle est publiée, sans démon : toutes les 4 minutes environ pour OpenWindMap, toutes les 5 minutes pour la FFVL.}}
										<br/>{{La direction indique d'où vient le vent (0° = nord). Avec la FFVL, température, humidité, pression et tensions apparaissent si la balise les mesure.}}
									</div>
									<div class="alert alert-success">
										Wind data (c) contributors of the OpenWindMap wind network
										<a href="https://www.openwindmap.org" target="_blank" rel="noopener">https://www.openwindmap.org</a>
										<br/>{{Données FFVL : Fédération Française de Vol Libre, Licence Ouverte 2.0}}
										<a href="https://www.data.gouv.fr/datasets/reseau-de-balises-meteo-de-la-ffvl-federation-francaise-de-vol-libre" target="_blank" rel="noopener">data.gouv.fr</a>
									</div>
								</div>
							</div>
						</div>
					</fieldset>
				</form>
			</div>

			<!-- Onglet des critères de vent, utilisés par le panel et la commande Conditions -->
			<div role="tabpanel" class="tab-pane" id="criteriatab">
				<br>
				<form class="form-horizontal">
					<fieldset>
						<div class="alert alert-info">
							{{Ces critères donnent la couleur de la balise dans le panel et la valeur de la commande Conditions : favorable, limite, defavorable ou inconnu. Un critère laissé vide est ignoré.}}
							<br/>{{C'est une aide à la lecture : elle ne remplace pas votre jugement sur place.}}
						</div>
						<div class="form-group">
							<label class="col-sm-3 control-label">{{Directions favorables}}
								<sup><i class="fas fa-question-circle tooltips" title="{{D'où doit venir le vent. Un vent venant d'un secteur voisin est signalé comme limite.}}"></i></sup>
							</label>
							<div class="col-sm-7" style="display:grid;grid-template-columns:repeat(auto-fill,minmax(70px,1fr));">
								<?php
								foreach (array_combine(eole::HEADINGS, eole::headingLabels()) as $heading => $label) {
									echo '<label class="checkbox-inline" style="margin-left:0;"><input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="favorable_headings" data-l3key="' . $heading . '">' . $label . '</label>';
								}
								?>
							</div>
						</div>
						<div class="form-group">
							<label class="col-sm-3 control-label">{{Vent moyen maximum}}
								<sup><i class="fas fa-question-circle tooltips" title="{{Signalé comme limite à partir de 80 % de cette valeur.}}"></i></sup>
							</label>
							<div class="col-sm-3">
								<div class="input-group">
									<input type="number" min="0" step="any" class="eqLogicAttr form-control roundedLeft" data-l1key="configuration" data-l2key="wind_avg_limit">
									<span class="input-group-addon roundedRight">km/h</span>
								</div>
							</div>
						</div>
						<div class="form-group">
							<label class="col-sm-3 control-label">{{Rafale maximum}}
								<sup><i class="fas fa-question-circle tooltips" title="{{Signalée comme limite à partir de 80 % de cette valeur.}}"></i></sup>
							</label>
							<div class="col-sm-3">
								<div class="input-group">
									<input type="number" min="0" step="any" class="eqLogicAttr form-control roundedLeft" data-l1key="configuration" data-l2key="wind_gust_limit">
									<span class="input-group-addon roundedRight">km/h</span>
								</div>
							</div>
						</div>
					</fieldset>
				</form>
			</div>

			<!-- Onglet des commandes de l'équipement -->
			<div role="tabpanel" class="tab-pane" id="commandtab">
				<br>
				<div class="table-responsive">
					<table id="table_cmd" class="table table-bordered table-condensed">
						<thead>
							<tr>
								<th class="hidden-xs" style="min-width:50px;width:70px;">ID</th>
								<th style="min-width:200px;width:350px;">{{Nom}}</th>
								<th>{{Type}}</th>
								<th style="min-width:260px;">{{Options}}</th>
								<th>{{Etat}}</th>
								<th style="min-width:80px;width:200px;">{{Actions}}</th>
							</tr>
						</thead>
						<tbody>
						</tbody>
					</table>
				</div>
			</div>
		</div>
	</div>
</div>

<?php include_file('desktop', 'eole', 'js', 'eole'); ?>
<?php include_file('core', 'plugin.template', 'js'); ?>
