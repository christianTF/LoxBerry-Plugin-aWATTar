<?php

require_once "loxberry_system.php";
require_once LBPBINDIR . "/ui.php";

$config = read_json($configfile);
$today = today_result();
$prices = $today['prices'];
$now = intval(date('G'));
$weekday = date('w');

page_start(1);

if (!$prices) {
?>
<section class="aw-empty">
	<h2><?=t('PRICE.EMPTY_TITLE')?></h2>
	<p><?=t('PRICE.EMPTY_TEXT')?></p>
	<p><button type="button" class="aw-btn aw-main" id="fetch" data-role="none"><?=t('PRICE.FETCH')?></button></p>
	<p class="aw-msg" id="fetch-msg" role="status"></p>
</section>
<?php
	page_end();
	exit;
}

// Scale: always with zero, prices can be negative
$sorted = array_values($prices);
sort($sorted);
$count = count($sorted);
$median = ($sorted[intval(($count - 1) / 2)] + $sorted[intval($count / 2)]) / 2;
$low = $sorted[0];
$high = $sorted[$count - 1];
$span = max($high, 0) - min($low, 0);
$step = 1;
foreach (array(0.5, 1, 2, 5, 10, 20, 50, 100, 200, 500, 1000, 2000, 5000) as $step) {
	if ($span / $step <= 4.5) {
		break;
	}
}
$bottom = floor(min($low, 0) / $step) * $step;
$top = max(ceil(max($high, 0) / $step) * $step, $bottom + $step);
$pos = function ($value) use ($bottom, $top) {
	return round(($value - $bottom) / ($top - $bottom) * 100, 2);
};

$current = isset($prices[$now]) ? $prices[$now] : null;
?>
<section>
<?php if ($current !== null) {
	$cheaper = count(array_filter($prices, function ($price) use ($current) { return $price < $current; }));
	if ($low == $high) {
		$rank = t('PRICE.RANK_SAME');
	} elseif ($cheaper == 0) {
		$rank = t('PRICE.RANK_LOWEST');
	} elseif ($current == $high) {
		$rank = t('PRICE.RANK_HIGHEST');
	} else {
		$rank = $cheaper == 1 ? t('PRICE.RANK_ONE') : t('PRICE.RANK', $cheaper);
	}
?>
	<h2 class="aw-now"><b><?=num($current)?></b> ct/kWh <span><?=t('PRICE.NOW', $now, $now + 1)?></span></h2>
	<p class="aw-rank"><?=$rank?></p>
<?php } ?>
	<dl class="aw-facts">
		<div><dt><?=t('PRICE.LOWEST')?></dt><dd><?=price($low)?><small><?=t('PRICE.FROM_TO', array_search($low, $prices), array_search($low, $prices) + 1)?></small></dd></div>
		<div><dt><?=t('PRICE.MEDIAN')?></dt><dd><?=price($median)?></dd></div>
		<div><dt><?=t('PRICE.HIGHEST')?></dt><dd><?=price($high)?><small><?=t('PRICE.FROM_TO', array_search($high, $prices), array_search($high, $prices) + 1)?></small></dd></div>
	</dl>

	<div class="aw-day" data-seconds="<?=date('G') * 3600 + date('i') * 60 + date('s')?>">
		<div class="aw-plot">
<?php for ($i = 0; $bottom + $i * $step <= $top + $step / 2; $i++) { $tick = $bottom + $i * $step; ?>
			<i class="aw-line<?=$tick == 0 ? ' aw-zero' : ''?>" style="bottom:<?=$pos($tick)?>%"><small><?=num($tick, $step < 1 ? 1 : 0)?></small></i>
<?php } ?>
			<ol class="aw-bars" aria-label="<?=t('PRICE.CHART')?>">
<?php for ($hour = 0; $hour < 24; $hour++) {
	$text = t('PRICE.HOUR', $hour, $hour + 1) . ' ' . (isset($prices[$hour]) ? price($prices[$hour]) : t('PRICE.NO_VALUE'));
	$class = $hour < $now ? 'aw-past' : ($hour == $now ? 'aw-current' : '');
	$from = isset($prices[$hour]) ? $pos(min($prices[$hour], 0)) : 0;
	$size = isset($prices[$hour]) ? round($pos(max($prices[$hour], 0)) - $from, 2) : 0;
?>
				<li class="<?=$class?>" tabindex="<?=$hour == $now ? 0 : -1?>" data-text="<?=$text?>" aria-label="<?=$text?>"><?php if (isset($prices[$hour])) { ?><i<?=$prices[$hour] < 0 ? ' class="aw-negative"' : ''?> style="bottom:<?=$from?>%;height:<?=$size?>%"></i><?php } ?></li>
<?php } ?>
			</ol>
			<div class="aw-marker" aria-hidden="true"><span><?=t('PRICE.MARKER')?></span></div>
		</div>
		<div class="aw-hours" aria-hidden="true"><?php for ($hour = 0; $hour < 24; $hour += 3) { ?><small><?=$hour?></small><?php } ?></div>

<?php
$devices = isset($config['adviser']) && is_array($config['adviser']) ? $config['adviser'] : array();
foreach ($devices as $uid => $device) {
	$name = isset($device['devicename']) ? $device['devicename'] : '';
	$duration = isset($device['deviceduration']) ? intval($device['deviceduration']) : 0;
	$advice = isset($today['advices'][$uid]) ? $today['advices'][$uid] : null;
	$blocked = array();
	if (isset($device['excludes'][$weekday]) && is_array($device['excludes'][$weekday])) {
		foreach ($device['excludes'][$weekday] as $hour => $value) {
			if (is_enabled($value)) {
				$blocked[$hour] = true;
			}
		}
	}
	$hasstart = $advice && isset($advice['low_hour'], $advice['low_price_avg']) && is_numeric($advice['low_hour']);
?>
		<div class="aw-device">
			<h3><?=h($name)?> <span><?=$duration == 1 ? t('ADVICE.HOUR') : t('ADVICE.HOURS', $duration)?></span></h3>
			<p><b><?=advice_text($advice)?></b><?php if ($hasstart) { ?><br><?=t('ADVICE.AVERAGE', price($advice['low_price_avg']))?><?php if (isset($advice['high_hour'], $advice['high_price_avg']) && $advice['high_price_avg'] > $advice['low_price_avg']) { ?> <?=t('ADVICE.EXPENSIVE', $advice['high_hour'], price($advice['high_price_avg']))?><?php } ?><?php } ?></p>
			<div class="aw-lane" aria-hidden="true">
<?php for ($hour = 0; $hour < 24; $hour++) { ?><i<?=isset($blocked[$hour]) ? ' class="aw-blocked"' : ''?>></i><?php } ?>
<?php if ($hasstart) { ?><b style="left:<?=round($advice['low_hour'] / 24 * 100, 3)?>%;width:<?=round(min(intval($advice['duration']), 24 - $advice['low_hour']) / 24 * 100, 3)?>%"></b><?php } ?>
			</div>
		</div>
<?php } ?>
	</div>
<?php if ($devices) { ?>
	<p class="aw-legend"><span><i class="aw-l-best"></i><?=t('ADVICE.LEGEND_BEST')?></span> <span><i class="aw-blocked"></i><?=t('ADVICE.LEGEND_BLOCKED')?></span></p>
<?php } else { ?>
	<p class="aw-hint"><?=t('ADVICE.NO_DEVICES')?> <a href="adviser.php"><?=t('ADVICE.ADD_LINK')?></a></p>
<?php } ?>

	<details class="aw-table">
		<summary><?=t('PRICE.TABLE')?></summary>
		<table>
			<thead><tr><th scope="col"><?=t('PRICE.COL_HOUR')?></th><th scope="col">ct/kWh</th></tr></thead>
			<tbody>
<?php foreach ($prices as $hour => $value) { ?>
				<tr<?=$hour == $now ? ' class="aw-current"' : ''?>><th scope="row"><?=t('PRICE.HOUR', $hour, $hour + 1)?></th><td><?=num($value)?></td></tr>
<?php } ?>
			</tbody>
		</table>
	</details>

<?php
$modifier = isset($config['general']['pricemodifier']) && is_scalar($config['general']['pricemodifier']) ? trim($config['general']['pricemodifier']) : '';
$country = isset($config['general']['country']) && $config['general']['country'] == 'DE' ? t('SETTINGS.GERMANY') : t('SETTINGS.AUSTRIA');
?>
	<p class="aw-foot"><?=t('PRICE.SOURCE', html_entity_decode($country, ENT_QUOTES, 'UTF-8'))?> <?=$modifier !== '' ? t('PRICE.WITH_FORMULA') . ' <code>' . h($modifier) . '</code>.' : t('PRICE.WITHOUT_FORMULA')?> <a href="settings.php"><?=t('PRICE.CHANGE')?></a><br><?=t('PRICE.RUN', date('H:i', $today['run']))?></p>
</section>
<?php
page_end();
