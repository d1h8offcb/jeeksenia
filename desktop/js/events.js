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

/* Affichage des événements de la centrale dans le modal Events */

function type2cls(k,obj) { if (parseInt(obj.type)>2) return 'text-danger' }

// [fork] guard: no events fetched, or empty log, must show a clean message instead of a JS error
if (typeof events == 'undefined' || events == null || !events.length) {
  $("#jeeksenia-events").html('<div class="alert alert-info">{{Aucun événement remonté par la centrale.}}</div>');
} else {
  arr = $.map(events,function(v,i){
    return $.extend({}, v.trace, { type:v.type });
  })

  html = JeeKSenia.MyArray2Table(
      arr,
      'data',
      ['data','time','event','generator','means'],
      null,
      'jeeksenia-cls',
      'jeeksenia-htmlid',
      false,
      {
        'data':type2cls,
        'time':type2cls,
        'event':type2cls,
        'generator':type2cls,
        'means':type2cls,
        'type':type2cls
      }
    );
  $("#jeeksenia-events").html( html );
}
