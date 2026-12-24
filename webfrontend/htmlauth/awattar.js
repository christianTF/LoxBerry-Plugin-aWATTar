/* aWATTar plugin: save, price chart, blocked hours of the devices */
(function () {
	'use strict';
	const $ = (selector, root = document) => root.querySelector(selector);
	const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];
	const data = id => JSON.parse($('#' + id).textContent);
	const phrases = data('aw-phrases');

	function say(target, text, kind = '') {
		target.textContent = text;
		target.dataset.kind = kind;
	}

	// Sends all named fields. Unset checkboxes are sent as "off", a browser would leave them out.
	async function send(action, values, target) {
		say(target, phrases.SAVING);
		try {
			const response = await fetch('ajax-handler.php?action=' + action, { method: 'POST', body: new URLSearchParams(values), credentials: 'same-origin' });
			if (!response.ok) throw new Error(response.status + ' ' + response.statusText);
			say(target, phrases.SAVED, 'ok');
			return true;
		} catch (error) {
			say(target, phrases.FAILED + ' ' + error.message, 'error');
			return false;
		}
	}
	const fields = form => [...form.elements].filter(e => e.name).map(e => [e.name, e.type === 'checkbox' ? (e.checked ? 'on' : 'off') : e.value]);

	// Hidden fields cannot be wrong for the user, the browser would refuse to submit them
	function valid(form, target) {
		$$('[aria-invalid]', form).forEach(e => e.removeAttribute('aria-invalid'));
		const wrong = [...form.elements].find(e => e.offsetParent && e.willValidate && !e.checkValidity());
		if (!wrong) return true;
		wrong.setAttribute('aria-invalid', 'true');
		wrong.focus();
		say(target, wrong.validity.customError ? wrong.validationMessage : wrong.dataset.error || phrases.INVALID, 'error');
		return false;
	}
	const download = name => { window.location.href = 'gettemplate.php?template=' + encodeURIComponent(name); };

	/* ---- Price of the day ---- */
	const day = $('.aw-day');
	if (day) {
		const start = Date.now() - day.dataset.seconds * 1000;
		const move = () => day.style.setProperty('--now', Math.min((Date.now() - start) / 86400000, 1));
		move();
		setInterval(move, 60000);
		// The cronjob sends new values 10 seconds after the full hour
		setTimeout(() => window.location.reload(), 3600000 - (Date.now() - start) % 3600000 + 45000);

		const bars = $$('.aw-bars li');
		$('.aw-bars').addEventListener('keydown', event => {
			const next = { ArrowLeft: -1, ArrowRight: 1 }[event.key];
			const bar = bars[bars.indexOf(document.activeElement) + next];
			if (!next || !bar) return;
			event.preventDefault();
			document.activeElement.tabIndex = -1;
			bar.tabIndex = 0;
			bar.focus();
		});
	}

	const fetchButton = $('#fetch');
	if (fetchButton) fetchButton.addEventListener('click', async () => {
		fetchButton.disabled = true;
		// Saving nothing starts awattar.php
		if (await send('saveconfig', [], $('#fetch-msg'))) {
			const page = await (await fetch(window.location.href, { credentials: 'same-origin' })).text();
			if (page.includes('class="aw-day"')) window.location.reload();
			else say($('#fetch-msg'), phrases.NO_PRICES, 'error');
		}
		fetchButton.disabled = false;
	});

	/* ---- Settings ---- */
	const settings = $('#settings');
	if (settings) {
		const message = $('#savemessages');
		const gateway = $('#MQTTUseMQTTGateway');
		const broker = () => { $('#ownbroker').hidden = !!gateway && gateway.checked; };
		if (gateway) gateway.addEventListener('change', broker);
		broker();

		const formula = $('#pricemodifier');
		const preview = () => {
			const text = formula.value.trim();
			const out = $('#preview');
			let price = 10;
			out.dataset.kind = '';
			if (text) {
				// Only numbers, p and operators, everything else is left to the script
				if (text.includes(',')) price = NaN;
				else if (/^[\dp.+\-*/() ]+$/.test(text) && !/\/\/|\/\*/.test(text)) {
					try { price = Function('p', '"use strict"; return (' + text + ')')(10); } catch (error) { price = NaN; }
				} else { out.textContent = ''; return; }
			}
			if (Number.isFinite(price)) {
				out.textContent = phrases.PREVIEW.replace('%s', price.toLocaleString(document.documentElement.lang || undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
			} else {
				out.textContent = text.includes(',') ? phrases.COMMA : phrases.FORMULA_ERROR;
				out.dataset.kind = 'error';
			}
		};
		formula.addEventListener('input', preview);
		preview();

		settings.addEventListener('input', () => say(message, ''));
		const save = async () => valid(settings, message) && await send('saveconfig', fields(settings), message);
		settings.addEventListener('submit', event => { event.preventDefault(); event.stopPropagation(); save(); });
		$$('[data-template]').forEach(button => button.addEventListener('click', async () => { if (await save()) download(button.dataset.template); }));
	}

	/* ---- Devices ---- */
	const list = $('#devices');
	if (list) {
		const { devices, days } = data('aw-data');
		const enabled = value => ['true', '1', 'on', 'yes', 'enable', 'enabled', 'select', 'selected', 'checked'].includes(String(value).trim().toLowerCase());
		const unsaved = new Set();
		const empty = () => { $('#nodevices').hidden = !!list.children.length; };
		window.addEventListener('beforeunload', event => { if (unsaved.size) event.preventDefault(); });

		// Paint with the mouse: the first cell decides between block and release
		let paint = null;
		document.addEventListener('pointerup', () => { paint = null; });

		const card = (uid, device, today, open) => {
			const form = $('#device').content.firstElementChild.cloneNode(true);
			const message = $('.aw-msg', form);
			const week = $('.aw-week', form);
			const cells = [];
			const prefix = 'CONFIG.adviser.' + uid + '.';

			$$('[data-key]', form).forEach(input => { input.name = prefix + input.dataset.key; input.value = device[input.dataset.key] ?? ''; });
			if (today) { $('.aw-today', form).textContent = phrases.TODAY + ' ' + today; $('.aw-today', form).hidden = false; }

			const head = (text, label, own) => {
				const button = document.createElement('button');
				button.type = 'button';
				button.textContent = text;
				button.dataset.role = 'none';
				button.setAttribute('aria-label', label);
				button.title = label;
				button.addEventListener('click', () => { const state = !own().every(c => c.checked); own().forEach(c => { c.checked = state; }); changed(); });
				week.append(button);
			};
			week.append(document.createElement('span'));
			for (let hour = 0; hour < 24; hour++) head(hour, phrases.TOGGLE_HOUR.replace('%s', hour + '–' + (hour + 1)), () => cells.filter((c, i) => i % 24 === hour));
			days.forEach((weekday, row) => {
				head(weekday.short, phrases.TOGGLE_DAY.replace('%s', weekday.name), () => cells.slice(row * 24, row * 24 + 24));
				for (let hour = 0; hour < 24; hour++) {
					const cell = document.createElement('input');
					cell.type = 'checkbox';
					cell.dataset.role = 'none';
					cell.name = prefix + 'excludes.' + weekday.id + '.' + hour;
					cell.checked = enabled(device.excludes?.[weekday.id]?.[hour] ?? 'off');
					cell.title = weekday.name + ' ' + hour + '–' + (hour + 1);
					cell.setAttribute('aria-label', cell.title);
					cells.push(cell);
					week.append(cell);
				}
			});
			const sum = () => { $('.aw-sum', form).textContent = phrases.SUM.replace('%s', cells.filter(c => c.checked).length); };
			const changed = () => { sum(); unsaved.add(uid); say(message, phrases.UNSAVED); };

			let painted = null;
			week.addEventListener('pointerdown', event => {
				painted = null;
				if (event.pointerType !== 'mouse' || event.button || !cells.includes(event.target)) return;
				paint = { week, state: !event.target.checked };
				painted = event.target;
				event.target.checked = paint.state;
				changed();
			});
			week.addEventListener('pointerover', event => {
				if (!paint || paint.week !== week || !cells.includes(event.target) || event.target.checked === paint.state) return;
				event.target.checked = paint.state;
				changed();
			});
			// The mouse has already set the cell, the click would turn it back. Keyboard and touch use the click.
			week.addEventListener('click', event => { if (event.detail && event.target === painted) event.preventDefault(); });
			week.addEventListener('keydown', event => {
				const upright = getComputedStyle(week).gridAutoFlow.startsWith('column');
				const step = { ArrowLeft: upright ? -24 : -1, ArrowRight: upright ? 24 : 1, ArrowUp: upright ? -1 : -24, ArrowDown: upright ? 1 : 24 }[event.key];
				const next = step && cells[cells.indexOf(event.target) + step];
				if (!next || !cells.includes(event.target)) return;
				event.preventDefault();
				next.focus();
			});
			form.addEventListener('input', changed);

			const name = $('[data-key=devicename]', form);
			const save = async () => {
				name.value = name.value.trim();
				const others = $$('[data-key=devicename]', list).filter(e => e !== name).map(e => e.value.trim());
				name.setCustomValidity(others.includes(name.value) && name.value ? phrases.DUPLICATE : '');
				if (!valid(form, message) || !await send('saveconfig', fields(form), message)) return false;
				unsaved.delete(uid);
				$('.aw-today', form).hidden = true;
				return true;
			};
			form.addEventListener('submit', event => { event.preventDefault(); event.stopPropagation(); save(); });
			form.addEventListener('click', async event => {
				const action = event.target.dataset.do;
				if (action === 'copy') { cells.forEach((c, i) => { c.checked = cells[i % 24].checked; }); changed(); }
				if (action === 'clear') { cells.forEach(c => { c.checked = false; }); changed(); }
				if (action === 'template' && await save()) download('advise/' + name.value);
				if (action === 'delete') {
					if (!window.confirm(phrases.DELETE.replace('%s', name.value))) return;
					if (await send('deletetree', { deletetree: 'CONFIG.adviser.' + uid }, message)) { unsaved.delete(uid); form.remove(); empty(); }
				}
			});
			sum();
			$('details', form).open = open;
			list.append(form);
			return form;
		};

		devices.forEach(d => card(d.uid, d.device || {}, d.today, devices.length === 1));
		empty();
		$('#adddevice').addEventListener('click', () => {
			// crypto.randomUUID() needs https
			const uid = '10000000-1000-4000-8000-100000000000'.replace(/[018]/g, c => (c ^ crypto.getRandomValues(new Uint8Array(1))[0] & 15 >> c / 4).toString(16));
			const form = card(uid, { deviceduration: 2 }, '', true);
			unsaved.add(uid);
			say($('.aw-msg', form), phrases.UNSAVED);
			empty();
			$('[data-key=devicename]', form).focus();
		});
	}
})();
