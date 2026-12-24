<?php

// Common parts of the web pages

require_once "loxberry_web.php";
require_once LBPBINDIR . "/defines.php";

$L = LBSystem::readlanguage("language.ini");

$navbar[1]['Name'] = $L['NAV.PRICE'];
$navbar[2]['Name'] = $L['NAV.ADVISER'];
$navbar[3]['Name'] = $L['NAV.SETTINGS'];
$navbar[99]['Name'] = $L['NAV.LOG'];

// Escape text for html
function h($text)
{
	return htmlspecialchars(is_scalar($text) ? (string)$text : '', ENT_QUOTES, 'UTF-8');
}

// Escaped phrase, optionally with sprintf arguments
function t($key, ...$args)
{
	global $L;
	$text = isset($L[$key]) ? $L[$key] : $key;
	return h($args ? vsprintf($text, $args) : $text);
}

// Number in the notation of the user's language
function num($value, $decimals = 2)
{
	return LBSystem::lblanguage() == 'de' ? number_format($value, $decimals, ',', '.') : number_format($value, $decimals);
}

function price($value)
{
	return num($value) . ' ct/kWh';
}

function read_json($file)
{
	$data = is_readable($file) ? json_decode(file_get_contents($file), true) : null;
	return is_array($data) ? $data : array();
}

// Data for the scripts. HEX_TAG and HEX_AMP: a device name must not end the script element
function json_block($id, $data)
{
	return '<script type="application/json" id="' . $id . '">' . json_encode($data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) . "</script>\n";
}

function page_start($active)
{
	global $navbar;
	$navbar[$active]['active'] = true;
	LBWeb::lbheader("aWATTar Plugin", "https://www.loxwiki.eu/x/woDPAw", "help.html");
	echo '<link rel="stylesheet" href="awattar.css?v=' . filemtime(LBPHTMLAUTHDIR . '/awattar.css') . '">' . "\n";
	echo '<div class="aw">' . "\n";
}

// Phrases for the scripts are those of the section JS
function page_end()
{
	global $L;
	$phrases = array();
	foreach ($L as $key => $text) {
		if (strncmp($key, 'JS.', 3) == 0) {
			$phrases[substr($key, 3)] = $text;
		}
	}
	echo "</div>\n" . json_block('aw-phrases', $phrases);
	echo '<script src="awattar.js?v=' . filemtime(LBPHTMLAUTHDIR . '/awattar.js') . '"></script>' . "\n";
	LBWeb::lbfooter();
}

// Result of the last run (awattar.php), prepared for today
function today_result()
{
	global $resultfile;
	$result = read_json($resultfile);
	$run = isset($result['date']['now_epoch']) ? intval($result['date']['now_epoch']) : 0;
	$prices = array();
	if (date('Y-m-d', $run) == date('Y-m-d') && isset($result['prices']) && is_array($result['prices'])) {
		// The hour that does not exist on the day of the time change is missing
		for ($hour = 0; $hour < 24; $hour++) {
			$key = sprintf('hour_%02d', $hour);
			if (isset($result['prices'][$key]) && is_numeric($result['prices'][$key])) {
				$prices[$hour] = floatval($result['prices'][$key]);
			}
		}
	}
	$advices = array();
	if ($prices && isset($result['advise']) && is_array($result['advise'])) {
		foreach ($result['advise'] as $advice) {
			if (isset($advice['deviceuid'])) {
				$advices[$advice['deviceuid']] = $advice;
			}
		}
	}
	return array('run' => $run, 'prices' => $prices, 'advices' => $advices, 'result' => $result);
}

// Best start of a device in words
function advice_text($advice)
{
	if (!$advice) {
		return t('ADVICE.PENDING');
	}
	if (!isset($advice['low_hour']) || !is_numeric($advice['low_hour'])) {
		return t('ADVICE.NOSTART');
	}
	$start = intval($advice['low_hour']);
	$now = intval(date('G'));
	if ($now < $start) {
		$when = $start - $now == 1 ? t('ADVICE.IN_ONE') : t('ADVICE.IN', $start - $now);
	} elseif ($now < $start + intval($advice['duration'])) {
		$when = t('ADVICE.ACTIVE');
	} else {
		$when = t('ADVICE.OVER');
	}
	return t('ADVICE.START', $start) . ', ' . $when;
}
