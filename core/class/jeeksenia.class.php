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

/* * ***************************Includes********************************* */
require_once dirname(__FILE__) . '/../../../../core/php/core.inc.php';
const JEEKSENIA = 'jeeksenia';     // plugin logical name

class jeeksenia extends eqLogic {
	// prefix by underscore : https://community.jeedom.com/t/mysql-error-code-42s22-1054-unknown-column-utils-in-field-list/64274/6

	// for some other KSENIA models, these urls are likely to have to change ( 32, 48 instead of 16 )
	private static $_urls = [
		"generalInfo" => "xml/info/generalInfo.xml",
		"zoneStatus" => "xml/zones/zonesStatus16IP.xml",
		"zoneDescription" => "xml/zones/zonesDescription16IP.xml",
		"partitionStatus" => "xml/partitions/partitionsStatus16IP.xml",
		"partitionDescription" => "xml/partitions/partitionsDescription16IP.xml",
		"scenarioDescription" => "xml/scenarios/scenariosDescription.xml",
		"scenarioOptions" => "xml/scenarios/scenariosOptions.xml",
		"events" => "xml/log/log60.xml"
	];

	/*     * *************************Attributs****************************** */

	/*
	* Permet de définir les possibilités de personnalisation du widget (en cas d'utilisation de la fonction 'toHtml' par exemple)
	* Tableau multidimensionnel - exemple : array('custom' => true, 'custom::layout' => false)
	public static $_widgetPossibility = array();
	*/

	/*
	* Permet de crypter/décrypter automatiquement des champs de configuration du plugin
	* Exemple : "param1" & "param2" seront cryptés mais pas "param3"
	*/
public static $_encryptConfigKey = array('pincode', 'password');

	/*     * ***********************Methode static*************************** */

public static function daemon() {
	log::add(JEEKSENIA, 'debug', __METHOD__ . ' running: start');
	$starttime = microtime (true);   // current time in sec as a float

	// for all root equipments
	foreach (self::byType(JEEKSENIA) as $eqLogic) {
		// only the root equipment must refresh data from the KSENIA
		// [fork] do not poll disabled equipments
		if (is_null( $eqLogic->getConfiguration('type',null) ) && $eqLogic->getIsEnable() == 1) {
			$eqLogic->refreshFromKSenia();
		}
	}

	$seconds = config::byKey('refresh_freq', JEEKSENIA, 120, true);
	$endtime = microtime (true);     // current time in sec as a float
	if ( $endtime - $starttime < $seconds )
	{
		$ms = floor(($seconds - ($endtime - $starttime))*1000000);
		log::add(JEEKSENIA, 'info', sprintf('%s refresh_freq:%d sleeping for millisec:%d',__METHOD__,$seconds,$ms/1000) );
		usleep($ms);
	}
}

public static function deamon_info() {
	//log::add(JEEKSENIA, 'debug', __METHOD__);
	$return = array();
	$return['log'] = __CLASS__;
	$return['state'] = 'nok';
	$cron = cron::byClassAndFunction(JEEKSENIA, 'daemon');
	if (is_object($cron) && $cron->running()) {
		$return['state'] = 'ok';
	}
	$return['launchable'] = 'ok';
	return $return;
}

public static function deamon_start($debug = false) {
	log::add(JEEKSENIA, 'debug', __METHOD__);
	self::deamon_stop();
	$deamon_info = self::deamon_info();
	if ($deamon_info['launchable'] != 'ok') {
		throw new Exception(__('Veuillez vérifier la configuration', __FILE__));
	}
	$cron = cron::byClassAndFunction(JEEKSENIA, 'daemon');
	if (!is_object($cron)) {
		throw new Exception(__('Tâche cron introuvable', __FILE__));
	}
	$cron->run();
}

public static function deamon_stop() {
	log::add(JEEKSENIA, 'debug', __METHOD__);
	$cron = cron::byClassAndFunction(JEEKSENIA, 'daemon');
	if (!is_object($cron)) {
		throw new Exception(__('Tâche cron introuvable', __FILE__));
	}
	$cron->halt();
}

public static function deamon_changeAutoMode($mode) {
	log::add(JEEKSENIA, 'debug', __METHOD__.'('.$mode.')');
	$cron = cron::byClassAndFunction(JEEKSENIA, 'daemon');
	if (!is_object($cron)) {
		throw new Exception(__('Tâche cron introuvable', __FILE__));
	}
	$cron->setEnable($mode);
	$cron->save();
}

	/*
	* Fonction exécutée automatiquement toutes les minutes par Jeedom
	public static function cron() {}
	*/

	/*     * *********************Méthodes d'instance************************* */

	// Fonction exécutée automatiquement avant la création de l'équipement
	public function preInsert() {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' id:' . $this->getId());
		$this->setEqType_name('jeeksenia');
	}

	// Fonction exécutée automatiquement après la création de l'équipement
	public function postInsert() {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' id:' . $this->getId());
	}

	// Fonction exécutée automatiquement avant la mise à jour de l'équipement
	public function preUpdate() {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' id:' . $this->getId());
	}

	// Fonction exécutée automatiquement après la mise à jour de l'équipement
	public function postUpdate() {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' id:' . $this->getId());
	}

	// Fonction exécutée automatiquement avant la sauvegarde (création ou mise à jour) de l'équipement
	public function preSave() {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' id:' . $this->getId());
	}

	// Fonction exécutée automatiquement après la sauvegarde (création ou mise à jour) de l'équipement
	public function postSave() {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' id:' . $this->getId());

		$type = $this->getConfiguration('type',null);
		switch($type) {
			case 'zone': {	// Zone Equipment
				$this->createOrUpdateCommand( 'Présence', 'presence', 'info', 'binary', 1, 'PRESENCE',true,'timePresence', null, false, 2 );
				$this->createOrUpdateCommand( 'Etat', 'status', 'info', 'string', 1, 'GENERIC_INFO', false, 'jeeksenia::ksstatus', null, false, 1 );
				break;
			}
			default: {  // Root Equipment
					// do this only for update such that the initial parameters are set ( ipaddr etc ) and comm can happen with KSENIA
				$this->createOrUpdateCommand( 'Etat', 'status', 'info', 'binary', 1, 'ENERGY_STATE', false, null, null, false, 30 );
				$this->createOrUpdateCommand( 'Présence', 'presence', 'info', 'numeric', 1, 'GENERIC_INFO', false, null, null, false, 31 );
				// [fork] new info commands usable as scenario triggers
				$this->createOrUpdateCommand( 'Armement', 'armement', 'info', 'binary', 1, 'GENERIC_INFO', false, 'jeeksenia::ksarmed', null, true, 1 );
				$this->createOrUpdateCommand( 'Intrusion', 'intrusion', 'info', 'binary', 1, 'GENERIC_INFO', false, 'jeeksenia::ksalarm', null, true, 2 );
				$this->createOrUpdateCommand( 'Sabotage', 'sabotage', 'info', 'binary', 1, 'SABOTAGE', false, 'jeeksenia::ksalarm', null, false, 3 );
				$this->createOrUpdateCommand( 'Product Name', 'productname', 'info', 'string', 1, 'GENERIC_INFO', false, null, null, false, 40 );
				$this->createOrUpdateCommand( 'Product Version', 'productversion', 'info', 'string', 1, 'GENERIC_INFO', false, null, null, false, 41 );
				$this->createOrUpdateCommand( 'Scénarios', 'scenarios', 'info', 'string', 0, 'GENERIC_INFO', false, null, null, false, 90 );
				$this->createOrUpdateCommand( 'Events', 'events', 'info', 'string', 0, 'GENERIC_INFO', false, null, null, false, 91 );
				$this->createOrUpdateCommand( 'Show Events', 'getevents', 'action', 'other', 1, 'GENERIC_ACTION',false,'jeeksenia::dispevents', null, false, 99 );
				//plugin specific template must be written plugin::templatename

				//$this->setConfiguration('scenarios',array());
				$this->updateConfigurationFromKsenia();
				break;
			}
		}
	}

	// Fonction exécutée automatiquement avant la suppression de l'équipement
	public function preRemove() {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' id:' . $this->getId());

		// if this is a root EqLogic then lets search for all its children
		$type = $this->getConfiguration('type',null);

		if (is_null($type)) { 
			$idroot = $this->getId();
			foreach (self::byType(JEEKSENIA) as $eqLogic) {
				// if it is a children, then remove it
				if ($idroot == $eqLogic->getConfiguration('rootid',null) ) {
					$eqLogic->remove();    
				}
			}
		}    
	}

	// Fonction exécutée automatiquement après la suppression de l'équipement
	public function postRemove() {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' id:' . $this->getId());
	}

	/*
	* Permet de crypter/décrypter automatiquement des champs de configuration des équipements
	* Exemple avec le champ "Mot de passe" (password)
	public function decrypt() {
		$this->setConfiguration('password', utils::decrypt($this->getConfiguration('password')));
	}
	public function encrypt() {
		$this->setConfiguration('password', utils::encrypt($this->getConfiguration('password')));
	}
	*/

	/*
	* Permet de modifier l'affichage du widget (également utilisable pour les commandes)
	public function toHtml($_version = 'dashboard') {}
	*/

	/*
	* Permet de déclencher une action avant modification d'une variable de configuration du plugin
	* Exemple avec la variable "param3"
	public static function preConfig_param3( $value ) {
		// do some checks or modify on $value
		return $value;
	}
	*/

	/*
	* Permet de déclencher une action après modification d'une variable de configuration du plugin
	* Exemple avec la variable "param3"
	public static function postConfig_param3($value) {
		// no return value
	}
	*/

	// Logical ID for child equipment
	// rootid_xxx n xxx is ksenia class and n is the index
	public function buildLogicalID($suffix) {
		return $this->getId()."_".$suffix;
	}

	public function splitLogicalID($lid){
		return preg_split('/_/',$lid);
	}

	// find the root equiment from any equipment, return $this is the eq is a root
	public function getRoot()
	{
		 log::add(JEEKSENIA, 'debug', __METHOD__);
		 $idroot = $this->getConfiguration('rootid',null);
		 return ( $idroot==null) ? $this : eqLogic::byId($idroot);
	}

	// get root URL of the IPX800 finishing by a /
	private function getUrl() {
		$url = 'http://';
		$url .= $this->getConfiguration('ipaddr');
		if ($this->getConfiguration('port') != '') {
			$url .= ':' . $this->getConfiguration('port');
		}
		return $url."/";
	}

	private function getConfigCredentials() {
		$user = $this->getConfiguration('username',null);
		$pwd = $this->getConfiguration('password',null);
		return $user.':'.$pwd ;//'Authorization: Basic '. base64_encode( $user .':' . $pwd);
	}

	// return eqlogic's icon
	public function getImage() 
	{
		//log::add(JEEKSENIA, 'debug', __METHOD__);	   $icon = null;
		$configtype = $this->getConfiguration('type',null);
		if (isset($configtype)) {
			$icon = 'jeeksenia_' . $configtype . '.png';
		}
		return isset($icon) ? 'plugins/jeeksenia/desktop/img/'.$icon : parent::getImage();
	}

	// callback not used
	public function event() 
	{
		log::add(JEEKSENIA, 'debug', __METHOD__ .' $_GET:'.json_encode($_GET));
		//log::add(JEEKSENIA, 'debug', __METHOD__ .' $_POST:'.json_encode($_POST));
		//log::add(JEEKSENIA, 'debug', __METHOD__ .' $_REQUEST:'.json_encode($_REQUEST));
		log::add(JEEKSENIA, 'debug', __METHOD__ .' eqlogic id:'.init('id'));
	}
	
	private function KSeniaHttpCall($action) {
        $result = array();
		$result['ok']=false;
		$url = $this->getUrl() . $action . "&_=" . rand(0 , PHP_INT_MAX );
		log::add(JEEKSENIA, 'debug', __METHOD__ .sprintf(' id:%s url:%s',$this->getId(),$url ));
		$ch = curl_init();

		curl_setopt_array($ch, [
			CURLOPT_URL => $url ,					// set the url
			CURLOPT_RETURNTRANSFER => true,			// return the transfer as a string
			CURLOPT_HTTPHEADER => [					// headers
//				'Content-Type: application/xml',
				'Authorization: Basic '. base64_encode($this->getConfigCredentials())
			],
			CURLOPT_TIMEOUT => 30
		]);	

		$result['response'] = curl_exec($ch);						// output string
		$result['http_code'] = curl_getinfo($ch,CURLINFO_HTTP_CODE);	// HTTP Return code
		$result['ok'] =  ($result['response'] !== false) && ($result['http_code'] == 200) ;
		if ( ! $result['ok'] ) {
			$this->checkAndUpdateCmd('status', 0);
			$result['curl_error'] = curl_error($ch);
			log::add(JEEKSENIA, 'error', __METHOD__ .' Http code: ' . $result['http_code']  . ' Curl error: ' . $result['curl_error']);
			// [fork] explicit diagnosis on authentication failures
			if ($result['http_code'] == 401) {
				log::add(JEEKSENIA, 'error', __METHOD__ .' authentification refusée par la centrale (401) : vérifier et re-saisir User Name et Mot de passe dans la configuration de l\'équipement');
			}
			// [fork] encrypted credentials can come out empty after a Jeedom core update : warn instead of failing silently
			if ($this->getConfiguration('username','') == '' || $this->getConfiguration('password','') == '') {
				log::add(JEEKSENIA, 'error', __METHOD__ .' identifiants vides : après une mise à jour du core Jeedom, le mot de passe chiffré doit être re-saisi dans la configuration de l\'équipement');
			}
		} else {
			log::add(JEEKSENIA, 'debug', __METHOD__ .sprintf(' response:%s',$result['response']));
			$this->checkAndUpdateCmd('status', 1);
		}
		// $header_size = curl_getinfo($ch,CURLINFO_HEADER_SIZE);
        // $result['header'] = substr($response, 0, $header_size);
        // $result['body'] = substr( $response, $header_size );
        // $result['last_url'] = curl_getinfo($ch,CURLINFO_EFFECTIVE_URL);

		curl_close($ch);	// close curl resource to free up system resources
		return $result;
	}

	private function xmlKSeniaHttpCall($actionxml) {
		log::add(JEEKSENIA, 'debug', __METHOD__ .sprintf(' id:%s action:%s',$this->getId(),$actionxml));
		$portmodel =  $this->getConfiguration('portmodel','16');
		$newaction = str_replace( '16' , $portmodel , $actionxml );
		log::add(JEEKSENIA, 'debug', __METHOD__ .sprintf(' portmodel:%s newaction:%s',$portmodel, $newaction));
		$result = $this->KSeniaHttpCall($newaction);
		if (!$result['ok']) {
			return null;
		}
		$xml = simplexml_load_string( $result['response'] );
		log::add(JEEKSENIA, 'debug', __METHOD__ .sprintf(' result:%s',json_encode($xml)));
		return $xml;
	}

	private function updateChildEQStatus($idx,string $status,string $bypass) {
		log::add(JEEKSENIA, 'debug', __METHOD__ .sprintf(' id:%s idx:%s status:%s bypass:%s',$this->getId(),$idx,$status,$bypass));
		$presence = ($status=="ALARM") ? 1 : 0;
		$eqLogic = self::byLogicalId($this->buildLogicalID('Z'.$idx), JEEKSENIA);
		if ( is_object($eqLogic) ) {
			$eqLogic->checkAndUpdateCmd('presence', $presence);	// NORMAL ou ALARM ou LOST
			$eqLogic->checkAndUpdateCmd('status', ($status=="LOST") ? "LOST" : $bypass);
		} else {
			log::add(JEEKSENIA, 'warning', __METHOD__ .' equipment '.'Z'.$idx.'not found');
		}
		return $presence;
	}

	public function getEventsFromKSenia() {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' id:' . $this->getId());
		$xml = $this->xmlKSeniaHttpCall( self::$_urls['events'] );
		if (is_object($xml)) {
			$arr = $xml->xpath("//log");
			$json = json_encode($arr);
			log::add(JEEKSENIA, 'debug', __METHOD__ .' arr:' . $json);
			$this->checkAndUpdateCmd('events', $json);	
			return true;
		}
		return false;
	}

	// [fork] return the current value of an info command, or null if unknown or not set yet
	private function getCmdCurrentValue($logicalid) {
		$cmd = $this->getCmd('info', $logicalid);
		if (!is_object($cmd)) {
			return null;
		}
		$value = $cmd->execCmd();
		return ($value === '' || $value === null) ? null : $value;
	}

	// [fork] execute the action list stored in a configuration key (JSON array: [{"cmd":id,"human":"...","value":"..."}])
	public function fireConfiguredActions($configkey) {
		$json = $this->getConfiguration($configkey, '');
		if ($json == '') {
			return;
		}
		$actions = json_decode($json, true);
		if (!is_array($actions) || count($actions) == 0) {
			return;
		}
		foreach ($actions as $action) {
			if (!isset($action['cmd']) || $action['cmd'] == '') {
				continue;
			}
			$cmd = cmd::byId($action['cmd']);
			if (!is_object($cmd)) {
				log::add(JEEKSENIA, 'warning', __METHOD__ . ' ('.$configkey.') commande introuvable id:' . $action['cmd']);
				continue;
			}
			$options = array();
			if (isset($action['value']) && $action['value'] !== '') {
				switch ($cmd->getSubType()) {
					case 'slider':  $options['slider']  = $action['value']; break;
					case 'color':   $options['color']   = $action['value']; break;
					case 'message': $options['message'] = $action['value']; break;
				}
			}
			log::add(JEEKSENIA, 'info', __METHOD__ . ' ('.$configkey.') exécution de ' . $cmd->getHumanName());
			try {
				$cmd->execCmd($options);
			} catch (Exception $e) {
				log::add(JEEKSENIA, 'error', __METHOD__ . ' ('.$configkey.') erreur à l\'exécution de ' . $cmd->getHumanName() . ' : ' . $e->getMessage());
			}
		}
	}

	// [fork] fire the on/off action lists when a binary state changes
	// never fires when the previous value is unknown (first population after install) to avoid spurious actions
	private function fireOnChange($old, $new, $keyOn, $keyOff, $label) {
		if (is_null($old) || is_null($new)) {
			return;
		}
		if ((string)$old === (string)$new) {
			return;
		}
		log::add(JEEKSENIA, 'info', __METHOD__ . ' ' . $label . ' : ' . $old . ' -> ' . $new);
		$this->fireConfiguredActions( ((int)$new == 1) ? $keyOn : $keyOff );
	}

	public function refreshFromKSenia() {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' id:' . $this->getId());
		// [fork] capture previous binary states to detect transitions and fire configured actions
		$old_intrusion = $this->getCmdCurrentValue('intrusion');
		$old_sabotage = $this->getCmdCurrentValue('sabotage');
		$old_armement = $this->getCmdCurrentValue('armement');

		// [fork] poll partitions: the centrale manages the alarm itself, it reports status ALARM
		// on a partition only when that partition is armed and an intrusion is in progress
		$xml = $this->xmlKSeniaHttpCall( self::$_urls['partitionStatus'] );
		$anyarmed = null;
		$intrusion = null;
		if (is_object($xml)) {
			$arr = $xml->xpath("//partition");
			$anyarmed = 0;
			$intrusion = 0;
			foreach( $arr as $key=>$partition ) {
				$status = (string)$partition;
				$this->checkAndUpdateCmd('P_'.$key, $status);
				// [fork] binary arming state per partition, robust to ARMED / PART_ARMED / DISARMED
				$armed = ( (stripos($status,'DISARM') === false) && (stripos($status,'ARM') !== false) ) ? 1 : 0;
				$this->checkAndUpdateCmd('A_'.$key, $armed);
				if ($armed) { $anyarmed = 1; }
				// [fork] intrusion as reported by the centrale itself: a partition in ALARM
				if ($status == 'ALARM') { $intrusion = 1; }
			}
			// [fork] global arming state: 1 if at least one partition is armed
			$this->checkAndUpdateCmd('armement', $anyarmed);
			// [fork] global intrusion state straight from the centrale (ARMED + real intrusion)
			$this->checkAndUpdateCmd('intrusion', $intrusion);
		}
		// [fork] fire user-configured actions on arming / intrusion transitions
		$this->fireOnChange($old_armement, $anyarmed, 'actions_armement', 'actions_desarmement', 'armement');
		$this->fireOnChange($old_intrusion, $intrusion, 'actions_intrusion', 'actions_fin_intrusion', 'intrusion');

		$xml = $this->xmlKSeniaHttpCall( self::$_urls['zoneStatus'] );
		$sabotage = null;
		if (is_object($xml)) {
			$arr = $xml->xpath("//zone");
			$count = 0;
			$sabotage = 0;
			foreach( $arr as $key=>$zone ) {
				$count += $this->updateChildEQStatus($key,$zone->status, $zone->bypass);
				// [fork] compute global sabotage flag (zone LOST = communication lost)
				if ((string)$zone->status == 'LOST') { $sabotage = 1; }
			}
			$this->checkAndUpdateCmd('presence', $count);	// NORMAL ou ALARM ou LOST
			$this->checkAndUpdateCmd('sabotage', $sabotage);
		}
		// [fork] fire user-configured actions on sabotage transitions
		$this->fireOnChange($old_sabotage, $sabotage, 'actions_sabotage', 'actions_fin_sabotage', 'sabotage');
		return null;
	}

	public function updateConfigurationFromKsenia() {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' id:' . $this->getId());
		$xml = $this->xmlKSeniaHttpCall( self::$_urls["generalInfo"] );
		if (is_object($xml)) {
			$this->checkAndUpdateCmd('productname', (string) $xml->productName[0]);
			$this->checkAndUpdateCmd('productversion',  sprintf('%s.%s.%s',(string)$xml->productHighRevision[0],(string)$xml->productLowRevision[0],(string)$xml->productBuildRevision[0]));
		} else
			return false;

		$xml = $this->xmlKSeniaHttpCall( self::$_urls["zoneDescription"] );
		if (is_object($xml)) {
			$arr = $xml->xpath("//zone");
			foreach( $arr as $key=>$zone ) {
				if (strlen($zone)>0) {
					$this->createOrUpdateChildEQ('security','zone','Z'.$key,1,1,$zone);
				}
			}
		} else
			return false;

		$xml = $this->xmlKSeniaHttpCall( self::$_urls["scenarioDescription"]);
		if (is_object($xml)) {
			$result = array();
			$scenario_names = $xml->xpath("//scenario");
			$xml = $this->xmlKSeniaHttpCall( self::$_urls["scenarioOptions"] );
			// [fork] guard against a failed http call on scenario options
			if (!is_object($xml)) {
				log::add(JEEKSENIA, 'warning', __METHOD__ .' impossible de récupérer scenariosOptions depuis la centrale');
				return false;
			}
			$arr = $xml->xpath("//scenario");
			foreach ($arr as $idx=>$sc_descr) {
				if ((string)$sc_descr->abil == "TRUE") {					
					$result['S_'.$idx]=[ 'id'=>$idx, 'name'=>(string)$scenario_names[$idx] ,'nopin'=>(string)$sc_descr->nopin];
					// [fork] styled button template for scenario actions (icon/color guessed from the scenario name)
					$this->createOrUpdateCommand( $scenario_names[$idx], 'S_'.$idx, 'action', 'other', 1, 'GENERIC_ACTION', false, 'jeeksenia::ksaction', null, false, 50 + $idx );
				}
			}
			$this->checkAndUpdateCmd('scenarios', json_encode($result));
			//$this->setConfiguration('scenarios',$result);  NOT GOOD because a save is required, and save in PostSave context is recursive
		} else
			return false;

		$xml = $this->xmlKSeniaHttpCall( self::$_urls["partitionDescription"] );
		if (is_object($xml)) {
			$arr = $xml->xpath("//partition");
			foreach( $arr as $key=>$partition ) {
				if (strlen($partition)>0) {
					// [fork] partition status text uses ALARM_MODE generic type, and a binary arming command is created alongside
					$this->createOrUpdateCommand( $partition, 'P_'.$key, 'info', 'string', 1, 'ALARM_MODE', false, 'jeeksenia::ksstatus', null, false, 10 + (int)$key );
					$this->createOrUpdateCommand( (string)$partition.' (armé)', 'A_'.$key, 'info', 'binary', 1, 'GENERIC_INFO', false, 'jeeksenia::ksarmed', null, true, 20 + (int)$key );
				}
			}
		}
		return true; 
	}

	// execute the scenario specified bythe logical cmdid  S_nnn
	public function executeKSeniaScenario($cmdid) {
		log::add(JEEKSENIA, 'debug', __METHOD__ .sprintf(' for root:%d cmdid:%s',$this->getId(),$cmdid));
		// find scenario description map decode it as an associative array
		$cmd_scenario = $this->getCmd('info','scenarios');
		if (!is_null($cmd_scenario)) {
			$map = json_decode( $cmd_scenario->execCmd() ,true );
			//$map = $this->getConfiguration('scenarios',array());
			if (!is_null($map)) {
				if ( !isset($map[$cmdid]) ) {
					// [fork] scenario unknown: probably reprogrammed on the centrale, ask for a re-save of the root equipment
					log::add(JEEKSENIA, 'warning', __METHOD__ .sprintf(' scénario inconnu:%s. Sauvegarder l\'équipement racine pour rafraichir la liste des scénarios',$cmdid));
					return null;
				}
				// remove S_ from cmd logical id				
				$sc_id = substr( $cmdid,2 );
				
				// add the pincode if necessary
				$pinstr = '';
				if ($map[$cmdid]['nopin']=="FALSE") {
					// [fork] empty pincode happens after a Jeedom core update: encrypted value must be re-entered
					$pincode = $this->getConfiguration('pincode','');
					if ($pincode == '') {
						log::add(JEEKSENIA, 'error', __METHOD__ .' PIN code vide : re-saisir le PIN code dans la configuration de l\'équipement (après une mise à jour du core, les valeurs chiffrées doivent être re-saisies)');
						return null;
					}
					$pinstr = "&pin=" . $pincode;
				}
				
				//make the call
				$url = "xml/cmd/cmdOk.xml?cmd=setMacro" . $pinstr . "&macroId=" . $sc_id . "&redirectPage=/xml/cmd/cmdError.xml";
				$xml = $this->xmlKSeniaHttpCall($url);
				if (is_object($xml)) {
					return $xml;
				}
				log::add(JEEKSENIA, 'error', __METHOD__ .sprintf('scenario call failed. url:%s',$url));
			} else {
				log::add(JEEKSENIA, 'warning', __METHOD__ .sprintf("error decoding json for command 'scenario' from EqLogic %s",$this->getId()));
			}
		} else {
			log::add(JEEKSENIA, 'warning', __METHOD__ .sprintf("cmd scenarios does not exist on EqLogic %s",$this->getId()));
		}
		return null;
	}

	public function createOrUpdateChildEQ($category,$type,$child,$enable=0,$visible=0,$name=null) {
		// [fork] fixed undefined variable in the log line
		log::add(JEEKSENIA, 'debug', __METHOD__ .sprintf(' for root:%d child:%s name:%s',$this->getId(),$child,$name??''));
		//$child = ;
		$eqLogic = self::byLogicalId( $this->buildLogicalID($child) , JEEKSENIA);

		if (!is_object($eqLogic)) {
			 log::add(JEEKSENIA, 'info', __METHOD__.sprintf(' create for child:%s',$child));
			 $eqLogic = new jeeksenia();
			 $eqLogic->setEqType_name(JEEKSENIA);
			 $eqLogic->setLogicalId( $this->buildLogicalID($child) );
			 $eqLogic->setConfiguration('type', $type);
			 $eqLogic->setConfiguration('rootid', $this->getId());
			 $eqLogic->setIsEnable($enable);
			 $eqLogic->setIsVisible($visible);
			 $eqLogic->setCategory( $category ,'1');
			 $eqLogic->setObject_id($this->getObject_id());  // same parent as root parent
			 $eqLogic->setName( is_null($name) ? ($this->getName() . "_" . $child) : $name );
			 $eqLogic->save(); 
		}
		else {
		 // todo : if object is not new, try not to change its parent ID
		 // but should we verify that the old parent id is still a valid object ???
		 //$eqLogic->setObject_id($this->getObject_id());  // same parent as root parent
		}
	}

	public function createOrUpdateCommand( $name, $logicalid, $type, $subtype, $is_visible, $generic_type, $is_inverted=false, $template=null, $targetcmdid=null, $is_historized=false, $order=null) {
		log::add(JEEKSENIA, 'debug', __METHOD__ .' name:' . $name);
		$cmd = $this->getCmd(null, $logicalid);
		if (!is_object($cmd)) {
			$cmd = new jeekseniaCmd();
			$cmd->setName($name);
			$cmd->setEqLogic_id($this->getId());
			$cmd->setType($type);
			$cmd->setSubType($subtype);
			$cmd->setLogicalId($logicalid);
			$cmd->setIsVisible($is_visible);
			// [fork] isHistorized must always be set explicitly (MySQL strict mode)
			$cmd->setIsHistorized($is_historized ? 1 : 0);
			//$cmd->setDisplay('generic_type', $generic_type);
			$cmd->setGeneric_type($generic_type);
			$cmd->setDisplay('invertBinary',$is_inverted ? 1 : 0);
			
			if (!is_null($targetcmdid)) {
				$cmd->setValue( (int) $targetcmdid );
			} 
			if (!is_null($template)) {
				$cmd->setTemplate('dashboard',$template );    	//template pour le dashboard
				$cmd->setTemplate('mobile',$template );    		//template pour le mobile
			}
			// $cmd->setUnite('');
			// [fork] plugin-managed display order in the tile
			if (!is_null($order)) {
				$cmd->setOrder($order);
			}
			$cmd->save();
		} else {
			$changed = false;
			if ($cmd->getDisplay('generic_type') == "") {
				$cmd->setDisplay('generic_type', $generic_type);
				$changed = true;
			}
			// [fork] apply the plugin widget template to existing commands, unless the user has chosen a custom widget
			// [fork] jeedom core preSave forces empty cmd templates to 'core::default', so it must be in the default list
			if (!is_null($template)) {
				if (in_array($cmd->getTemplate('dashboard'), array('', 'default', 'core::default'))) {
					$cmd->setTemplate('dashboard',$template );   	//template pour le dashboard
					$changed = true;
				}
				if (in_array($cmd->getTemplate('mobile'), array('', 'default', 'core::default'))) {
					$cmd->setTemplate('mobile',$template );   		//template pour le mobile
					$changed = true;
				}
			}
			// [fork] plugin-managed display order in the tile (info badges first, action buttons last)
			if (!is_null($order) && $cmd->getOrder() != $order) {
				$cmd->setOrder($order);
				$changed = true;
			}
			if ($changed) {
				$cmd->save();
			}
		}
		return $cmd;
	}

	/*     * **********************Getteur Setteur*************************** */

}


class jeekseniaCmd extends cmd {
	/*     * *************************Attributs****************************** */

	/*
	public static $_widgetPossibility = array();
	*/

	/*     * ***********************Methode static*************************** */

	/*     * *********************Methode d'instance************************* */

	/*
	* Permet d'empêcher la suppression des commandes même si elles ne sont pas dans la nouvelle configuration de l'équipement envoyé en JS
	public function dontRemoveCmd() {
		return true;
	}
	*/

	// Exécution d'une commande
	public function execute($_options = array()) {
		$cmdid = $this->getLogicalId();
		log::add(JEEKSENIA, 'debug', __METHOD__ .' cmd:'. $cmdid .' options:' . json_encode($_options));
		$eqLogic = $this->getEqLogic(); //Récupération de l’eqLogic
		$root = $eqLogic->getRoot();
		
		log::add(JEEKSENIA, 'debug', __METHOD__ . sprintf(' root:%s eqlogic:%s cmd:%s',$root->getId(),$eqLogic->getId(), $cmdid));

		//Cmd for scenario
		if (substr($cmdid,0,2)=='S_') {
			$root->executeKSeniaScenario($cmdid);
			$root->refreshFromKSenia();		// immediate refresh
		} else {
			// other command
			switch ($cmdid) {
				case 'getevents':
					$root->getEventsFromKSenia();
					break;

				default:
					log::add(JEEKSENIA, 'info', __METHOD__ .' ignoring unknown command');
			}
		}
	}

	/*     * **********************Getteur Setteur*************************** */

}
