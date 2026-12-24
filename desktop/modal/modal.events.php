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

// $eqLogic = eqLogic::byId(init('eqLogic_id'));
// $cmd = cmd::byEqLogicIdAndLogicalId(  init('eqLogic_id'),  'events' );
// $events = $cmd->execCmd();

$eqid = init('eqLogic_id');
$eqLogic = eqLogic::byId( $eqid );
// [fork] fetch a fresh event log from the centrale before displaying it:
// no more race with an asynchronous command execution, the modal always shows the latest events
if (is_object($eqLogic) && method_exists($eqLogic, 'getEventsFromKSenia')) {
    $eqLogic->getEventsFromKSenia();
}
$cmd = cmd::byEqLogicIdAndLogicalId(  $eqid,  'events' );
// [fork] guards: missing command or empty log must show a clean message, not an empty window
$events = (is_object($cmd)) ? json_decode($cmd->execCmd()) : null;
if (!is_array($events)) {
    $events = array();
}

//sendVarToJs('cmdid', init('cmdid'));
sendVarToJs('eqLogic_id', $eqid );
sendVarToJs('events', $events);
?>

<div class="col-lg-12">
    <legend><i class="far fa-calendar-alt"></i> {{Evenements}}</legend>
    <div class="table-responsive">
        <span id="jeeksenia-events">to do add events here</span>
    </div>
</div>

<?php include_file('desktop', 'utils', 'js', 'jeeksenia');?>
<?php include_file('desktop', 'jeeksenia', 'js', 'jeeksenia');?>
<?php include_file('desktop', 'events', 'js', 'jeeksenia'); ?>
<!-- <?php include_file('desktop', 'datatable', 'js', 'jeeksenia');?> -->
