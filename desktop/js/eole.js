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

/* Commandes créées par le plugin : pas d'ajout manuel, pas de suppression */
function addCmdToTable(_cmd) {
  if (!isset(_cmd)) {
    var _cmd = { configuration: {} }
  }
  if (!isset(_cmd.configuration)) {
    _cmd.configuration = {}
  }
  let tr = '<td class="hidden-xs">'
  tr += '<span class="cmdAttr" data-l1key="id"></span>'
  tr += '</td>'
  tr += '<td>'
  tr += '<input class="cmdAttr form-control input-sm" data-l1key="name" placeholder="{{Nom de la commande}}">'
  tr += '<span class="cmdAttr" data-l1key="logicalId" style="display:none;"></span>'
  tr += '</td>'
  tr += '<td>'
  tr += '<span class="type" type="' + init(_cmd.type) + '">' + jeedom.cmd.availableType() + '</span>'
  tr += '<span class="subType" subType="' + init(_cmd.subType) + '"></span>'
  tr += '</td>'
  tr += '<td>'
  tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isVisible" checked/>{{Afficher}}</label> '
  if (init(_cmd.type) == 'info' && init(_cmd.subType) != 'string') {
    tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="isHistorized" checked/>{{Historiser}}</label> '
  }
  if (init(_cmd.subType) == 'binary') {
    tr += '<label class="checkbox-inline"><input type="checkbox" class="cmdAttr" data-l1key="display" data-l2key="invertBinary"/>{{Inverser}}</label> '
  }
  if (init(_cmd.subType) == 'numeric') {
    tr += '<div style="margin-top:7px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="minValue" placeholder="{{Min}}" title="{{Min}}" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="configuration" data-l2key="maxValue" placeholder="{{Max}}" title="{{Max}}" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '<input class="tooltips cmdAttr form-control input-sm" data-l1key="unite" placeholder="{{Unité}}" title="{{Unité}}" style="width:30%;max-width:80px;display:inline-block;margin-right:2px;">'
    tr += '</div>'
  }
  tr += '</td>'
  tr += '<td>'
  tr += '<span class="cmdAttr" data-l1key="htmlstate"></span>'
  tr += '</td>'
  tr += '<td>'
  if (is_numeric(_cmd.id)) {
    tr += '<a class="btn btn-default btn-xs cmdAction" data-action="configure"><i class="fas fa-cogs"></i></a> '
    tr += '<a class="btn btn-default btn-xs cmdAction" data-action="test"><i class="fas fa-rss"></i> {{Tester}}</a>'
  }
  tr += '</td>'

  let newRow = document.createElement('tr')
  newRow.innerHTML = tr
  newRow.addClass('cmd')
  newRow.setAttribute('data-cmd_id', init(_cmd.id))
  document.getElementById('table_cmd').querySelector('tbody').appendChild(newRow)

  newRow.setJeeValues(_cmd, '.cmdAttr')
  jeedom.cmd.changeType(newRow, init(_cmd.subType))
}

/* ---------- Recherche des balises proches ---------- */

var eoleSearch = {
  ajaxUrl: 'plugins/eole/core/ajax/eole.ajax.php',

  escape: function(_text) {
    let div = document.createElement('div')
    div.textContent = (_text === null || _text === undefined) ? '' : String(_text)
    return div.innerHTML
  },

  mode: function() {
    let checked = document.querySelector('input[name="eole_searchFrom"]:checked')
    return checked ? checked.value : 'jeedom'
  },

  message: function(_text, _level) {
    let div = document.getElementById('eole_searchMessage')
    if (!div) return
    div.innerHTML = _text ? '<div class="alert alert-' + (_level || 'info') + '">' + _text + '</div>' : ''
  },

  reset: function() {
    let table = document.getElementById('table_eoleStations')
    if (!table) return
    table.querySelector('tbody').innerHTML = ''
    table.style.display = 'none'
    eoleSearch.message('')
  },

  call: function(_data, _success) {
    domUtils.ajax({
      type: 'POST',
      url: eoleSearch.ajaxUrl,
      data: _data,
      dataType: 'json',
      global: true,
      error: function(request, status, error) {
        eoleSearch.message('{{Erreur de communication avec Jeedom}}', 'danger')
      },
      success: function(data) {
        if (data.state != 'ok') {
          eoleSearch.message(data.result, 'danger')
          return
        }
        _success(data.result)
      }
    })
  },

  /* Remplit les champs avec la position de Jeedom (mode Jeedom) et les verrouille */
  applyMode: function(_thenSearch) {
    let manual = eoleSearch.mode() == 'manual'
    let lat = document.getElementById('eole_searchLatitude')
    let lon = document.getElementById('eole_searchLongitude')
    lat.disabled = !manual
    lon.disabled = !manual
    if (manual) {
      if (_thenSearch) eoleSearch.search()
      return
    }
    eoleSearch.call({ action: 'getJeedomPosition' }, function(position) {
      if (!position) {
        lat.value = ''
        lon.value = ''
        eoleSearch.message('{{La position de Jeedom n\'est pas renseignée (Réglages > Système > Configuration > Informations). Utilisez des coordonnées manuelles.}}', 'warning')
        return
      }
      lat.value = position.latitude
      lon.value = position.longitude
      if (_thenSearch) eoleSearch.search()
    })
  },

  search: function() {
    let lat = document.getElementById('eole_searchLatitude').value
    let lon = document.getElementById('eole_searchLongitude').value
    if (lat === '' || lon === '') {
      eoleSearch.message('{{Renseignez une latitude et une longitude}}', 'warning')
      return
    }
    eoleSearch.message('{{Recherche en cours...}}', 'info')
    eoleSearch.call({ action: 'searchStations', latitude: lat, longitude: lon }, function(result) {
      eoleSearch.render(result.stations, result.warnings)
    })
  },

  render: function(_stations, _warnings) {
    let table = document.getElementById('table_eoleStations')
    let tbody = table.querySelector('tbody')
    tbody.innerHTML = ''
    if (!_stations || _stations.length == 0) {
      table.style.display = 'none'
      eoleSearch.message('{{Aucune balise trouvée}}', 'warning')
      return
    }
    if (_warnings && _warnings.length > 0) {
      eoleSearch.message('{{Une source n\'a pas répondu, résultats partiels :}} ' + eoleSearch.escape(_warnings.join(' / ')), 'warning')
    } else {
      eoleSearch.message('')
    }
    let currentEqId = document.querySelector('.eqLogicAttr[data-l1key="id"]').jeeValue()
    let currentStation = document.querySelector('.eqLogicAttr[data-l2key="station_id"]').jeeValue()
    let currentSource = document.querySelector('.eqLogicAttr[data-l2key="source"]').jeeValue() || 'openwindmap'
    _stations.forEach(function(station) {
      let state = '<span class="label label-default">{{Inconnu}}</span>'
      if (station.state == 'on') state = '<span class="label label-success">{{En ligne}}</span>'
      if (station.state == 'off') state = '<span class="label label-danger">{{Hors ligne}}</span>'
      if (station.state == 'maintenance') state = '<span class="label label-warning">{{En maintenance}}</span>'
      let action = ''
      if (station.id == currentStation && station.source == currentSource) {
        action = '<span class="label label-info">{{Sélectionnée}}</span>'
      } else if (station.used_by && station.used_by.id != currentEqId) {
        action = '<span class="label label-warning" title="' + eoleSearch.escape(station.used_by.name) + '">{{Déjà utilisée}}</span>'
      } else {
        action = '<a class="btn btn-xs btn-success bt_eoleChoose" data-station_id="' + eoleSearch.escape(station.id) + '" data-source="' + eoleSearch.escape(station.source) + '"><i class="fas fa-check"></i> {{Choisir}}</a>'
      }
      let tr = document.createElement('tr')
      tr.innerHTML = '<td>' + eoleSearch.escape(station.name) + ' <small class="text-muted">(' + eoleSearch.escape(station.id) + ')</small></td>'
        + '<td><span class="label ' + (station.source == 'ffvl' ? 'label-primary' : 'label-info') + '">' + eoleSearch.escape(station.source_name) + '</span></td>'
        + '<td class="text-right">' + eoleSearch.escape(station.distance) + ' km</td>'
        + '<td>' + state + '</td>'
        + '<td>' + eoleSearch.escape(station.measurements_date) + '</td>'
        + '<td class="text-center">' + action + '</td>'
      tbody.appendChild(tr)
    })
    table.style.display = ''
  },

  choose: function(_source, _stationId) {
    document.querySelector('.eqLogicAttr[data-l2key="source"]').jeeValue(_source)
    document.querySelector('.eqLogicAttr[data-l2key="station_id"]').jeeValue(_stationId)
    eoleSearch.message('{{Balise}} ' + _stationId + ' {{choisie : sauvegardez l\'équipement pour la valider.}}', 'success')
    document.querySelectorAll('#table_eoleStations .bt_eoleChoose').forEach(function(bt) {
      let same = bt.getAttribute('data-station_id') == _stationId && bt.getAttribute('data-source') == _source
      bt.closest('tr').style.opacity = same ? '1' : '0.5'
    })
  }
}

/* Les écouteurs sont posés sur les éléments de la page, recréés à chaque chargement */
document.querySelectorAll('input[name="eole_searchFrom"]').forEach(function(radio) {
  radio.addEventListener('change', function() {
    eoleSearch.reset()
    eoleSearch.applyMode(false)
  })
})
document.getElementById('bt_eoleSearch')?.addEventListener('click', function() {
  if (eoleSearch.mode() == 'jeedom') {
    eoleSearch.applyMode(true)
  } else {
    eoleSearch.search()
  }
})
document.getElementById('table_eoleStations')?.addEventListener('click', function(event) {
  let bt = event.target.closest('.bt_eoleChoose')
  if (bt) eoleSearch.choose(bt.getAttribute('data-source'), bt.getAttribute('data-station_id'))
})

document.getElementById('bt_eoleHealth')?.addEventListener('click', function() {
  jeeDialog.dialog({
    id: 'jee_modal',
    title: '{{Santé des balises}}',
    contentUrl: 'index.php?v=d&plugin=eole&modal=health'
  })
})

document.getElementById('bt_eolePanel')?.addEventListener('click', function() {
  jeedomUtils.loadPage('index.php?v=d&m=eole&p=panel')
})

/* Appelé par le core à l'affichage d'un équipement */
function printEqLogic(_eqLogic) {
  eoleSearch.reset()
  eoleSearch.applyMode(false)
}
