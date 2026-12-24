<?php

require_once "loxberry_system.php";
require_once "loxberry_io.php";
require_once LBPBINDIR . "/ui.php";

// Check if MQTT Gateway is installed
$mqttcred = mqtt_connectiondetails();
$mqtt_installed = !empty($mqttcred['brokerhost']);

$config = read_json($configfile);
$general = isset($config['general']) && is_array($config['general']) ? $config['general'] : array();
$mqtt = read_json($mqttconfigfile);
$value = function ($data, $key, $default = '') {
	return h(isset($data[$key]) && is_scalar($data[$key]) ? $data[$key] : $default);
};
$usegateway = isset($mqtt['usemqttgateway']) && is_enabled($mqtt['usemqttgateway']);
$country = isset($general['country']) ? $general['country'] : 'AT';

page_start(3);
?>
<form id="settings" novalidate data-ajax="false">
	<section class="aw-group">
		<h2><?=t('SETTINGS.PRICE')?></h2>
		<div class="aw-row">
			<label for="country"><?=t('SETTINGS.COUNTRY')?></label>
			<div>
				<select name="CONFIG.general.country" id="country" data-role="none">
					<option value="AT"<?=$country == 'AT' ? ' selected' : ''?>><?=t('SETTINGS.AUSTRIA')?></option>
					<option value="DE"<?=$country == 'DE' ? ' selected' : ''?>><?=t('SETTINGS.GERMANY')?></option>
				</select>
				<p class="aw-help"><?=t('SETTINGS.COUNTRY_HELP')?></p>
			</div>
		</div>
		<div class="aw-row">
			<label for="pricemodifier"><?=t('SETTINGS.FORMULA')?></label>
			<div>
				<input type="text" name="CONFIG.general.pricemodifier" id="pricemodifier" data-role="none" value="<?=$value($general, 'pricemodifier')?>" placeholder="(p+7.5)*1.2" autocomplete="off" spellcheck="false" autocapitalize="off" class="aw-mono">
				<output class="aw-preview" id="preview" for="pricemodifier"></output>
				<p class="aw-help"><?=t('SETTINGS.FORMULA_HELP')?> <?=t('SETTINGS.FORMULA_EXAMPLE')?> <code>(p+7.5)*1.2</code></p>
			</div>
		</div>
	</section>

	<section class="aw-group">
		<h2>MQTT</h2>
		<div class="aw-row">
			<label for="MQTTTopic"><?=t('MQTT.LABEL_MQTTTOPIC')?></label>
			<div>
				<input type="text" name="MQTT.topic" id="MQTTTopic" data-role="none" value="<?=$value($mqtt, 'topic', 'awattar')?>" required pattern="(?!.*//)[^+#]+" data-error="<?=t('MQTT.MSG_VALINVALID_MQTTTOPIC')?>" autocomplete="off" spellcheck="false" autocapitalize="off">
				<p class="aw-help"><?=t('MQTT.HINT_MQTTTOPIC')?></p>
			</div>
		</div>
<?php if ($mqtt_installed) { ?>
		<div class="aw-row">
			<span><?=t('SETTINGS.BROKER')?></span>
			<div>
				<label class="aw-check"><input type="checkbox" name="MQTT.usemqttgateway" id="MQTTUseMQTTGateway" data-role="none"<?=$usegateway ? ' checked' : ''?>> <?=t('MQTT.LABEL_MQTTUseMQTTGateway')?></label>
				<p class="aw-help"><?=t('MQTT.HINT_MQTTUseMQTTGateway')?> <a href="/admin/system/mqtt-gateway.cgi?form=incoming" target="_blank"><?=t('MQTT.LABEL_MQTT_GATEWAY_LINK')?></a></p>
			</div>
		</div>
<?php } else { ?>
		<p class="aw-hint"><?=t('SETTINGS.NO_GATEWAY')?></p>
<?php } ?>
		<div id="ownbroker">
			<div class="aw-row">
				<label for="BrokerServer"><?=t('MQTT.LABEL_BROKERSERVER')?></label>
				<div><input type="text" name="MQTT.server" id="BrokerServer" data-role="none" value="<?=$value($mqtt, 'server')?>" required pattern="[A-Za-z0-9._:\-]+" data-error="<?=t('MQTT.MSG_VALINVALID_BROKERSERVER')?>" autocomplete="off" spellcheck="false" autocapitalize="off"></div>
			</div>
			<div class="aw-row">
				<label for="BrokerPort"><?=t('MQTT.LABEL_BROKERPORT')?></label>
				<div><input type="number" name="MQTT.port" id="BrokerPort" data-role="none" value="<?=$value($mqtt, 'port')?>" required min="1" max="65000" step="1" placeholder="1883" data-error="<?=t('MQTT.MSG_VALINVALID_BROKERPORT')?>"></div>
			</div>
			<div class="aw-row">
				<label for="BrokerUsername"><?=t('MQTT.LABEL_BROKERUSERNAME')?></label>
				<div><input type="text" name="MQTT.username" id="BrokerUsername" data-role="none" value="<?=$value($mqtt, 'username')?>" autocomplete="off" spellcheck="false" autocapitalize="off"></div>
			</div>
			<div class="aw-row">
				<label for="BrokerPassword"><?=t('MQTT.LABEL_BROKERPASSWORD')?></label>
				<div><input type="password" name="MQTT.password" id="BrokerPassword" data-role="none" value="<?=$value($mqtt, 'password')?>" autocomplete="new-password"></div>
			</div>
		</div>
	</section>

	<div class="aw-actions aw-save">
		<button type="submit" class="aw-btn aw-main" id="saveapply" data-role="none"><?=t('COMMON.SAVEAPPLY')?></button>
		<span class="aw-msg" id="savemessages" role="status"></span>
	</div>

	<section class="aw-group">
		<h2><?=t('TEMPLATES.TITLE')?></h2>
		<p class="aw-help"><?=t('TEMPLATES.HELP')?> <a href="adviser.php"><?=t('NAV.ADVISER')?></a></p>
		<ul class="aw-templates">
<?php foreach (array('price', 'prices', 'threshold', 'date') as $template) { ?>
			<li><div><b><?=ucfirst($template)?></b><p><?=t('TEMPLATES.' . strtoupper($template))?></p></div>
				<button type="button" class="aw-btn" data-template="<?=$template?>" aria-label="<?=ucfirst($template)?>: <?=t('TEMPLATES.DOWNLOAD')?>" data-role="none"><?=t('TEMPLATES.DOWNLOAD')?></button></li>
<?php } ?>
		</ul>
	</section>
</form>
<?php
page_end();
