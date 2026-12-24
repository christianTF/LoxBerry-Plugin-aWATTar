<?php

require_once "loxberry_system.php";
require_once LBPBINDIR . "/ui.php";

$config = read_json($configfile);
$today = today_result();
$days = array();
foreach (array(1, 2, 3, 4, 5, 6, 0) as $day) {
	$days[] = array('id' => $day, 'name' => $L["DAYS.LONG$day"], 'short' => $L["DAYS.SHORT$day"]);
}
$devices = array();
if (isset($config['adviser']) && is_array($config['adviser'])) {
	foreach ($config['adviser'] as $uid => $device) {
		$devices[] = array('uid' => (string)$uid, 'device' => $device,
			'today' => $today['prices'] ? html_entity_decode(advice_text(isset($today['advices'][$uid]) ? $today['advices'][$uid] : null), ENT_QUOTES, 'UTF-8') : '');
	}
}

page_start(2);
?>
<h2><?=t('ADVISER.TITLE')?></h2>
<p class="aw-intro"><?=t('ADVISER.INTRO')?></p>

<div id="devices"></div>
<p class="aw-hint" id="nodevices" hidden><?=t('ADVISER.EMPTY')?></p>
<p><button type="button" class="aw-btn" id="adddevice" data-role="none"><?=t('ADVISER.ADD')?></button></p>

<template id="device">
	<form class="aw-card" novalidate data-ajax="false">
		<div class="aw-card-head">
			<label class="aw-field aw-grow"><span><?=t('ADVISER.NAME')?></span>
				<input type="text" data-role="none" data-key="devicename" required pattern="[^+#]+" maxlength="60" autocomplete="off"></label>
			<label class="aw-field"><span><?=t('ADVISER.DURATION')?></span>
				<input type="number" data-role="none" data-key="deviceduration" required min="1" max="24" step="1" inputmode="numeric"></label>
		</div>
		<p class="aw-today" hidden></p>
		<details>
			<summary><?=t('ADVISER.BLOCKED')?> <span class="aw-sum"></span></summary>
			<p class="aw-help"><?=t('ADVISER.BLOCKED_HELP')?> <span class="aw-mouse"><?=t('ADVISER.BLOCKED_MOUSE')?></span></p>
			<div class="aw-week" role="group" aria-label="<?=t('ADVISER.BLOCKED')?>"></div>
			<p class="aw-tools"><button type="button" class="aw-link" data-do="copy" data-role="none"><?=t('ADVISER.COPY_MONDAY')?></button>
				<button type="button" class="aw-link" data-do="clear" data-role="none"><?=t('ADVISER.CLEAR')?></button></p>
		</details>
		<div class="aw-actions">
			<button type="submit" class="aw-btn aw-main" data-role="none"><?=t('ADVISER.SAVE')?></button>
			<button type="button" class="aw-btn" data-do="template" data-role="none"><?=t('ADVISER.TEMPLATE')?></button>
			<button type="button" class="aw-link aw-delete" data-do="delete" data-role="none"><?=t('ADVISER.DELETE')?></button>
			<span class="aw-msg" role="status"></span>
		</div>
	</form>
</template>
<?php
echo json_block('aw-data', array('devices' => $devices, 'days' => $days));
page_end();
