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

/* Le script est rejoué à chaque affichage de la page : rien ne doit être déclaré en global */
(function() {
  const container = document.getElementById('div_eolePanel')
  if (!container) {
    return
  }
  const cards = container.querySelector('.eole-cards')
  const detail = container.querySelector('.eole-detail')
  const maxArrows = 24
  const gridColor = 'rgba(128, 128, 128, 0.3)'
  const conditions = {
    favorable: { label: '{{Favorable}}', level: 'success' },
    limite: { label: '{{Limite}}', level: 'warning' },
    defavorable: { label: '{{Défavorable}}', level: 'danger' }
  }
  const unreliable = {
    late: '{{Mesure ancienne}}',
    silent: '{{Muette}}',
    maintenance: '{{En maintenance}}'
  }
  const trends = {
    up: { icon: 'fa-arrow-up', title: '{{Le vent se renforce}}' },
    down: { icon: 'fa-arrow-down', title: '{{Le vent faiblit}}' },
    stable: { icon: 'fa-equals', title: '{{Vent stable}}' }
  }
  let stations = []
  let selectedId = null
  let hours = 12
  let windChart = null
  let roseChart = null
  let reloadTimer = null

  function createElement(_tag, _className, _content) {
    const element = document.createElement(_tag)
    element.className = _className
    if (_content !== undefined) element.append(_content)
    return element
  }

  function hasCriteria(_criteria) {
    return _criteria.headings.length > 0 || _criteria.avg_limit !== null || _criteria.gust_limit !== null
  }

  /* ---------- Cartes ---------- */

  function createConditionLabel(_station) {
    if (unreliable[_station.status]) {
      return eoleUtils.createLabel(unreliable[_station.status], 'default')
    }
    if (!hasCriteria(_station.criteria)) {
      return eoleUtils.createLabel('{{Sans critère}}', 'default')
    }
    const condition = conditions[_station.conditions]
    return condition ? eoleUtils.createLabel(condition.label, condition.level) : eoleUtils.createLabel('{{Inconnu}}', 'default')
  }

  function createSparkline(_points) {
    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg')
    if (_points.length < 2) {
      return svg
    }
    const start = _points[0][0]
    const duration = _points[_points.length - 1][0] - start || 1
    // Échelle d'au moins 10 km/h : une brise régulière ne doit pas ressembler à une tempête.
    const top = Math.max(10, ..._points.map(function(point) { return point[1] }))
    const line = document.createElementNS('http://www.w3.org/2000/svg', 'polyline')
    line.setAttribute('points', _points.map(function(point) {
      return ((point[0] - start) / duration * 100).toFixed(1) + ',' + (30 - point[1] / top * 28).toFixed(1)
    }).join(' '))
    svg.setAttribute('viewBox', '0 0 100 32')
    svg.setAttribute('preserveAspectRatio', 'none')
    svg.append(line)
    return svg
  }

  function createCard(_station) {
    const card = createElement('div', 'eole-card eole-' + _station.conditions)
    card.dataset.id = _station.id
    card.classList.toggle('eole-card-old', _station.status != 'ok')
    card.classList.toggle('eole-selected', _station.id == selectedId)

    const header = createElement('div', 'eole-card-header', createElement('strong', '', _station.name))
    header.append(createConditionLabel(_station))

    const wind = createElement('div', 'eole-card-wind')
    const heading = parseFloat(_station.values.wind_heading)
    if (!isNaN(heading)) wind.append(eoleUtils.createArrow(heading))
    const average = createElement('div', 'eole-card-avg', eoleUtils.formatNumber(_station.values.wind_speed_avg, 'km/h'))
    const trend = trends[_station.trend]
    if (trend && _station.status == 'ok') {
      const icon = createElement('i', 'fas ' + trend.icon)
      icon.title = trend.title
      average.append(icon)
    }
    const texts = createElement('div', '', average)
    texts.append(createElement('div', '', '{{Rafale}} ' + eoleUtils.formatNumber(_station.values.wind_speed_max, 'km/h')))
    const headingText = createElement('div', '', isNaN(heading) ? '-' : eoleUtils.formatHeading(heading))
    // Sans direction favorable choisie, une carte verte ne dit rien de l'orientation : il faut le signaler.
    if (hasCriteria(_station.criteria) && _station.criteria.headings.length == 0) {
      headingText.append(createElement('small', '', ' ({{direction non évaluée}})'))
    }
    texts.append(headingText)
    wind.append(texts)

    const footer = createElement('div', 'eole-card-footer', createElement('span', '', _station.source_name))
    const age = createElement('span', '', eoleUtils.formatAge(_station.age))
    age.title = _station.measurements_date || ''
    footer.append(age)

    card.append(header, wind, createSparkline(_station.sparkline), footer)
    return card
  }

  function renderCards() {
    if (stations.length == 0) {
      cards.textContent = '{{Aucune balise active}}'
      detail.style.display = 'none'
      return
    }
    cards.replaceChildren(...stations.map(createCard))
  }

  /* ---------- Détail ---------- */

  function selectedStation() {
    return stations.find(function(station) { return station.id == selectedId })
  }

  function describeCriteria(_criteria) {
    if (!hasCriteria(_criteria)) {
      return '{{Aucun critère renseigné}}'
    }
    const parts = []
    if (_criteria.headings.length > 0) {
      parts.push(_criteria.headings.map(function(sector) { return eoleUtils.cardinals[sector] }).join(', '))
    }
    if (_criteria.avg_limit !== null) parts.push('{{vent moyen}} ≤ ' + eoleUtils.formatNumber(_criteria.avg_limit, 'km/h'))
    if (_criteria.gust_limit !== null) parts.push('{{rafale}} ≤ ' + eoleUtils.formatNumber(_criteria.gust_limit, 'km/h'))
    return parts.join(' · ')
  }

  function renderDetailHeader(_station) {
    detail.style.display = ''
    detail.querySelector('.eole-detail-name').textContent = _station.name
    detail.querySelector('.eole-detail-criteria').textContent = describeCriteria(_station.criteria)
    const edit = detail.querySelector('.eole-detail-edit')
    edit.style.display = _station.criteria_link ? '' : 'none'
    edit.href = _station.criteria_link || '#'
    detail.querySelectorAll('.eole-periods a').forEach(function(button) {
      const active = button.dataset.hours == hours
      button.classList.toggle('btn-primary', active)
      button.classList.toggle('btn-default', !active)
    })
  }

  function themeColor(_name, _fallback) {
    return getComputedStyle(document.documentElement).getPropertyValue(_name).trim() || _fallback
  }

  /* Moyenne des directions par tranche de temps, en vecteurs : 350° et 10° donnent 0° */
  function averageHeadings(_points) {
    if (_points.length == 0) {
      return []
    }
    const start = _points[0][0]
    const slot = (_points[_points.length - 1][0] - start) / maxArrows || 1
    const slots = {}
    _points.forEach(function(point) {
      const index = Math.min(maxArrows - 1, Math.floor((point[0] - start) / slot))
      const sum = slots[index] = slots[index] || { x: 0, y: 0 }
      sum.x += Math.sin(point[1] * Math.PI / 180)
      sum.y += Math.cos(point[1] * Math.PI / 180)
    })
    return Object.keys(slots).map(Number).sort(function(a, b) { return a - b }).map(function(index) {
      const heading = (Math.atan2(slots[index].x, slots[index].y) * 180 / Math.PI + 360) % 360
      return [start + (index + 0.5) * slot, 0, 1, heading]
    })
  }

  function limitLine(_value, _text, _color) {
    return {
      value: _value,
      color: _color,
      dashStyle: 'Dash',
      width: 1,
      zIndex: 3,
      label: { text: _text, y: 14, style: { color: _color } }
    }
  }

  function baseOptions(_chart) {
    return {
      chart: Object.assign({ backgroundColor: 'transparent', animation: false }, _chart),
      title: { text: '' },
      credits: { enabled: false },
      exporting: { enabled: false },
      accessibility: { enabled: false },
      plotOptions: { series: { animation: false } }
    }
  }

  function renderWindChart(_history, _criteria) {
    const textColor = getComputedStyle(container).color
    const averageColor = themeColor('--al-info-color', '#5bc0de')
    const gustColor = themeColor('--al-warning-color', '#f0ad4e')
    const minimums = new Map(_history.wind_speed_min)
    const limits = []
    if (_criteria.avg_limit !== null) limits.push(limitLine(_criteria.avg_limit, '{{Vent moyen maximum}}', averageColor))
    if (_criteria.gust_limit !== null) limits.push(limitLine(_criteria.gust_limit, '{{Rafale maximum}}', gustColor))

    windChart?.destroy()
    windChart = Highcharts.chart(container.querySelector('.eole-chart-wind'), Object.assign(baseOptions({ zooming: { type: 'x' } }), {
      legend: { itemStyle: { color: textColor } },
      xAxis: { type: 'datetime', lineColor: gridColor, tickColor: gridColor, labels: { style: { color: textColor } } },
      yAxis: [
        {
          title: { text: 'km/h', style: { color: textColor } },
          labels: { style: { color: textColor } },
          gridLineColor: gridColor,
          height: '86%',
          min: 0,
          // Les limites restent visibles même quand le vent est loin en dessous.
          softMax: Math.max(_criteria.avg_limit || 0, _criteria.gust_limit || 0) || undefined,
          plotLines: limits
        },
        { title: { text: '' }, labels: { enabled: false }, gridLineWidth: 0, top: '88%', height: '12%', offset: 0, min: -1, max: 1 }
      ],
      tooltip: { shared: true, valueSuffix: ' km/h', xDateFormat: '%d/%m %H:%M' },
      series: [
        {
          type: 'arearange',
          name: '{{Minimum - rafale}}',
          data: _history.wind_speed_max
            .filter(function(point) { return minimums.has(point[0]) })
            .map(function(point) { return [point[0], minimums.get(point[0]), point[1]] }),
          color: gustColor,
          fillOpacity: 0.2,
          lineWidth: 1,
          marker: { enabled: false }
        },
        { type: 'line', name: '{{Vent moyen}}', data: _history.wind_speed_avg, color: averageColor, lineWidth: 2, marker: { enabled: false } },
        {
          type: 'vector',
          name: '{{Direction}}',
          data: averageHeadings(_history.wind_heading),
          yAxis: 1,
          color: textColor,
          vectorLength: 18,
          enableMouseTracking: false,
          // Les flèches restent visibles quand la souris survole les courbes.
          states: { inactive: { enabled: false } },
          showInLegend: false
        }
      ]
    }))
  }

  function renderRoseChart(_history, _criteria) {
    const textColor = getComputedStyle(container).color
    const favorableColor = themeColor('--al-success-color', '#5cb85c')
    const otherColor = themeColor('--al-info-color', '#5bc0de')
    const counts = new Array(16).fill(0)
    _history.wind_heading.forEach(function(point) { counts[Math.round(point[1] / 22.5) % 16]++ })
    const total = _history.wind_heading.length || 1

    roseChart?.destroy()
    roseChart = Highcharts.chart(container.querySelector('.eole-chart-rose'), Object.assign(baseOptions({ polar: true, type: 'column' }), {
      legend: { enabled: false },
      xAxis: { categories: eoleUtils.cardinals, gridLineColor: gridColor, lineColor: gridColor, tickmarkPlacement: 'on', labels: { step: 2, style: { color: textColor } } },
      yAxis: { min: 0, gridLineColor: gridColor, endOnTick: false, showLastLabel: false, labels: { enabled: false } },
      tooltip: { valueSuffix: ' %', valueDecimals: 0 },
      series: [{
        name: '{{Part du temps}}',
        pointPadding: 0,
        groupPadding: 0,
        pointPlacement: 'on',
        data: counts.map(function(count, sector) {
          return { y: count / total * 100, color: _criteria.headings.includes(sector) ? favorableColor : otherColor }
        })
      }]
    }))
  }

  function loadDetail() {
    const station = selectedStation()
    if (!station) return
    renderDetailHeader(station)
    const requestedHours = hours
    eoleUtils.call({ action: 'getPanelHistory', id: station.id, hours: hours }, function(history) {
      // Une réponse en retard ne doit pas remplacer la balise ou la période choisie entre-temps.
      if (!container.isConnected || station.id != selectedId || requestedHours != hours) return
      renderWindChart(history, station.criteria)
      renderRoseChart(history, station.criteria)
    }, null, true)
  }

  /* ---------- Chargement ---------- */

  function scheduleReload() {
    clearTimeout(reloadTimer)
    reloadTimer = setTimeout(load, 2000)
  }

  function load() {
    if (!container.isConnected) return
    eoleUtils.call({ action: 'getPanel' }, function(result) {
      const previousDate = selectedStation()?.measurements_date
      stations = result
      if (!selectedStation()) {
        selectedId = stations.length > 0 ? stations[0].id : null
      }
      renderCards()
      stations.forEach(function(station) {
        jeedom.cmd.addUpdateFunction(station.measurements_date_cmd_id, scheduleReload)
      })
      if (selectedStation() && selectedStation().measurements_date !== previousDate) {
        loadDetail()
      }
    }, null, true)
  }

  cards.addEventListener('click', function(event) {
    const card = event.target.closest('.eole-card')
    if (!card || card.dataset.id == selectedId) return
    selectedId = card.dataset.id
    renderCards()
    loadDetail()
  })

  container.querySelector('.eole-periods').addEventListener('click', function(event) {
    const button = event.target.closest('[data-hours]')
    if (!button) return
    hours = parseInt(button.dataset.hours)
    loadDetail()
  })

  // Sans nouvelle mesure, aucun événement n'arrive : l'âge et les couleurs sont revus chaque minute.
  const refreshTimer = setInterval(function() {
    if (!container.isConnected) {
      clearInterval(refreshTimer)
      return
    }
    load()
  }, 60000)

  load()
})()
