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
/* Fonctions communes à la page Santé et au panel */
window.eoleUtils = {
  cardinals: '{{N,NNE,NE,ENE,E,ESE,SE,SSE,S,SSO,SO,OSO,O,ONO,NO,NNO}}'.split(',').map(function(name) { return name.trim() }),

  /* _silent : sans le voile de chargement, pour les actualisations automatiques */
  call: function(_data, _success, _error, _silent) {
    const fail = function(_message) {
      jeedomUtils.showAlert({ message: _message, level: 'warning' })
      if (_error) _error()
    }
    domUtils.ajax({
      type: 'POST',
      url: 'plugins/eole/core/ajax/eole.ajax.php',
      data: _data,
      dataType: 'json',
      global: !_silent,
      error: function() {
        fail('{{Erreur de communication avec Jeedom}}')
      },
      success: function(data) {
        if (data.state != 'ok') {
          fail(data.result)
          return
        }
        _success(data.result)
      }
    })
  },

  createLabel: function(_text, _level) {
    const label = document.createElement('span')
    label.className = 'label label-' + _level
    label.textContent = _text
    return label
  },

  /* Même sens que le widget : la flèche montre où va le vent, la valeur d'où il vient */
  createArrow: function(_heading) {
    const arrow = document.createElement('i')
    arrow.className = 'fas fa-arrow-down'
    arrow.style.transform = 'rotate(' + _heading + 'deg)'
    return arrow
  },

  formatHeading: function(_heading) {
    return eoleUtils.cardinals[Math.round(_heading / 22.5) % 16] + ' ' + Math.round(_heading) + '°'
  },

  formatAge: function(_seconds) {
    if (_seconds === null) return '-'
    const minutes = Math.floor(_seconds / 60)
    if (minutes < 1) return '{{à l\'instant}}'
    if (minutes < 60) return '{{il y a %s min}}'.replace('%s', minutes)
    if (minutes < 1440) return '{{il y a %s h}}'.replace('%s', Math.floor(minutes / 60))
    return '{{il y a %s j}}'.replace('%s', Math.floor(minutes / 1440))
  },

  formatNumber: function(_value, _unit) {
    const number = parseFloat(_value)
    return isNaN(number) ? '-' : number.toLocaleString(undefined, { maximumFractionDigits: 2 }) + ' ' + _unit
  }
}
