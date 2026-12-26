<?php

require_once "loxberry_system.php";
require_once "loxberry_log.php";
require_once LBPBINDIR . "/defines.php";
require_once "loxberry_loxonetemplatebuilder.php";

$log = LBLog::newLog( [ "name" => "Template", "nofile" => 1, "stderr" => 1, "loglevel" => 7 ] );



// Convert commandline parameters to $_GET
foreach ($argv as $arg) {
    $e=explode("=",$arg);
    if(count($e)==2)
        $_GET[$e[0]]=$e[1];
    else   
        $_GET[$e[0]]=0;
}

// Destination template
$desttemplate = $_GET["template"];
$desttemplate = rtrim($desttemplate, '/') . '/';

// Generate human-readable name from $desttemplate
$templatename = rtrim($desttemplate, '/');
$slashpos = strrpos($templatename, "/");
if ($slashpos != false) { 
	$templatename = substr( $templatename, $slashpos+1 );
}
$templatename = ucfirst( $templatename );
LOGINF("Templatename: $templatename");

// Get topic
$mqttcfg = @json_decode(file_get_contents($mqttconfigfile));
$topic = !empty($mqttcfg->topic) ? $mqttcfg->topic : "awattar";

// How does the MQTT Gateway deliver the values? HTTP is its default.
$gwcfg = @json_decode(file_get_contents(LBSCONFIGDIR . "/mqttgateway.json"));
$use_http = !isset($gwcfg->Main->use_http) || is_enabled($gwcfg->Main->use_http);
$use_udp = isset($gwcfg->Main->use_udp) && is_enabled($gwcfg->Main->use_udp);
$as_udp = $use_udp && !$use_http;
$udpport = !empty($gwcfg->Main->udpport) ? $gwcfg->Main->udpport : 11883;
$generalcfg = @json_decode(file_get_contents(LBSCONFIGDIR . "/general.json"));
$gwversion = isset($generalcfg->Mqtt->Gatewayversion) ? intval($generalcfg->Mqtt->Gatewayversion) : 1;

// Read result file
$resultcfg = @json_decode(file_get_contents($resultfile), true );

// Create a flat array from nested array 
$flatresult = flatten( $resultcfg );

// Create the VI
if( $as_udp ) {
	$VI = new VirtualInUdp( [
		"Title" => "$templatename (aWATTar)",
		"Comment" => "created by LoxBerry aWATTar Plugin",
		"Address" => "",
		"Port" => $udpport
	] );
} else {
	// No address: Loxone does not poll, the gateway sets the inputs by their name
	$VI = new VirtualInHttp( [
		"Title" => "$templatename (aWATTar)",
		"Comment" => "created by LoxBerry aWATTar Plugin",
		"Address" => "",
		"PollingTime" => "3600"
	] );
}
LOGINF("Template for " . ( $as_udp ? "UDP, port $udpport" : "HTTP" ));
LOGINF("Destination Template: $desttemplate");
foreach($flatresult as $key=>$value) {
	if( strncmp( $key, $desttemplate, strlen($desttemplate)) != 0) {
		continue;
	}
	
	// Same name as the gateway uses: V1 replaces / and %, V2 blanks too
	$fulltopic = str_replace( $gwversion >= 2 ? array( '/', '%', ' ' ) : array( '/', '%' ), '_', $topic.'/'.$key);
	$comment = substr( strrchr( $key, '/' ), 1 );
	LOGDEB("Key $key Comment '$comment' (Topic $fulltopic)");
	// Create VI
	if( $as_udp ) {
		$VI->VirtualInUdpCmd ( [
			"Title" => "$fulltopic",
			"Comment" => $comment,
			"Check" => 'MQTT:\i' . $topic . '/' . $key . '=\i\v',
		] );
	} else {
		$VI->VirtualInHttpCmd ( [
			"Title" => "$fulltopic",
			"Comment" => $comment,
		] );
	}
}
	
$xml = $VI->output();
// Add BOM
$xml = chr(239) . chr(187) . chr(191) . $xml;

$xmlfilename = ( $as_udp ? "VIU_" : "VI_" ).$templatename." (aWATTar).xml";

// Send download response
header($_SERVER["SERVER_PROTOCOL"] . " 200 OK");
header("Cache-Control: public"); // needed for internet explorer
header("Content-Type: application/octet-stream");
header("Content-Transfer-Encoding: Binary");
header("Content-Length: ".strlen($xml));
header("Content-Disposition: attachment; filename=\"$xmlfilename\"");
echo $xml;













function flatten($array, $prefix = '') {
    $result = array();
    foreach($array as $key=>$value) {
        if(is_array($value)) {
            $result = $result + flatten($value, $prefix . $key . '/');
        }
        else {
            $result[$prefix . $key] = $value;
        }
    }
    return $result;
}
