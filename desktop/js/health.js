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

/* Le script est rejoué à chaque ouverture de la fenêtre : rien ne doit être déclaré en global */
(function() {
  const container = document.getElementById('div_eoleHealth')
  if (!container) {
    return
  }
  const summary = container.querySelector('.eole-health-summary')
  const tbody = container.querySelector('tbody')
  const statuses = {
    ok: { label: '{{OK}}', level: 'success' },
    late: { label: '{{En retard}}', level: 'warning' },
    silent: { label: '{{Muette}}', level: 'danger' },
    maintenance: { label: '{{En maintenance}}', level: 'info' },
    unconfigured: { label: '{{Non configurée}}', level: 'default' },
    disabled: { label: '{{Désactivée}}', level: 'default' }
  }

  function addCell(_tr, _content) {
    const td = document.createElement('td')
    td.append(_content)
    _tr.appendChild(td)
    return td
  }

  function addHeadingCell(_tr, _value) {
    const heading = parseFloat(_value)
    if (isNaN(heading)) {
      return addCell(_tr, '-')
    }
    const td = addCell(_tr, eoleUtils.createArrow(heading))
    td.append(' ' + eoleUtils.formatHeading(heading))
    return td
  }

  function createRow(_station) {
    const tr = document.createElement('tr')
    const status = statuses[_station.status]

    const link = document.createElement('a')
    link.href = _station.link
    link.innerHTML = _station.display_name
    addCell(tr, link)

    addCell(tr, eoleUtils.createLabel(_station.source_name, _station.source == 'ffvl' ? 'primary' : 'info'))
    addCell(tr, _station.station_id || '-')

    const statusCell = addCell(tr, eoleUtils.createLabel(status.label, status.level))
    if (_station.last_error) {
      const warning = document.createElement('i')
      warning.className = 'fas fa-exclamation-triangle icon_orange'
      warning.title = _station.last_error
      statusCell.append(' ', warning)
    }

    addCell(tr, eoleUtils.formatAge(_station.age)).title = _station.measurements_date || ''

    const measures = [
      addCell(tr, eoleUtils.formatNumber(_station.values.wind_speed_avg, 'km/h')),
      addCell(tr, eoleUtils.formatNumber(_station.values.wind_speed_max, 'km/h')),
      addHeadingCell(tr, _station.values.wind_heading),
      addCell(tr, eoleUtils.formatNumber(_station.values.u_bat, 'V'))
    ]
    if (_station.status != 'ok') {
      measures.forEach(function(td) { td.classList.add('eole-health-old') })
    }

    const actionCell = addCell(tr, '')
    if (_station.status != 'disabled' && _station.status != 'unconfigured') {
      const button = document.createElement('a')
      button.className = 'btn btn-default btn-xs bt_eoleHealthRefresh'
      button.title = '{{Rafraîchir}}'
      button.dataset.id = _station.id
      button.innerHTML = '<i class="fas fa-sync"></i>'
      actionCell.append(button)
    }
    return tr
  }

  function render(_stations) {
    tbody.replaceChildren(..._stations.map(createRow))
    if (_stations.length == 0) {
      summary.textContent = '{{Aucune balise, cliquez sur "Ajouter" pour commencer}}'
      return
    }
    summary.textContent = '{{Balises}} : ' + _stations.length
    Object.keys(statuses).forEach(function(key) {
      const count = _stations.filter(function(station) { return station.status == key }).length
      if (count > 0) {
        summary.append(eoleUtils.createLabel(count + ' ' + statuses[key].label, statuses[key].level))
      }
    })
  }

  function load() {
    eoleUtils.call({ action: 'getHealth' }, render)
  }

  tbody.addEventListener('click', function(event) {
    const button = event.target.closest('.bt_eoleHealthRefresh')
    if (button) {
      eoleUtils.call({ action: 'refreshStation', id: button.dataset.id }, load, load)
    }
  })

  load()
})()
