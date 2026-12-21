(() => {
	const get = name => document.getElementById('debugora-' + name);
	const form = get('scan');
	if (!form || !window.fetch || !window.AbortController || !form.requestSubmit) return;

	const submit = form.querySelector('button');
	const symptoms = [...get('symptoms').querySelectorAll('[data-symptom]')];
	const totals = [...get('findings').querySelectorAll('button[data-status]')];
	const labels = Object.fromEntries(totals.map(button => [button.dataset.status, button.firstElementChild.textContent]));
	const changes = [...get('changes').querySelectorAll('[data-change]')];
	const feedback = state => {
		for (const node of get('scan-feedback').children) node.hidden = node.dataset.scan !== state;
	};
	const text = (tag, value) => {
		const node = document.createElement(tag);
		node.textContent = value;
		return node;
	};
	const time = (node, date) => {
		node.dateTime = date.toISOString();
		node.textContent = date.toLocaleTimeString();
	};
	let request, baseline, current, expiry, selected;
	const card = row => {
		const item = get('card').content.firstElementChild.cloneNode(true);
		item.dataset.status = row.status;
		item.querySelector('.debugora-severity').textContent = labels[row.status];
		item.querySelector('.debugora-category').textContent = row.category;
		item.querySelector('strong').textContent = row.title;
		item.querySelector('.debugora-observation').textContent = row.summary;
		const facts = item.querySelector('dl');
		for (const [label, value] of row.facts) {
			const pair = document.createElement('div');
			pair.append(text('dt', label), text('dd', value));
			facts.append(pair);
		}
		const note = item.querySelector('.debugora-note');
		note.textContent = row.note;
		if (!row.delegated) item.querySelector('.debugora-detail').lastElementChild.remove();
		facts.parentElement.hidden = !row.facts.length;
		facts.parentElement.open = !row.guide.steps;
		const guide = item.querySelector('.debugora-guide');
		const verify = item.querySelector('.debugora-verify');
		if (selected?.dataset.symptom && row.guide.related) guide.append(text('p', row.guide.related));
		for (const key of ['meaning', 'impact', 'cause', 'host', 'verify']) {
			if (!row.guide[key]) continue;
			const section = ['host', 'verify'].includes(key) ? verify : guide;
			section.append(text('h3', current.sections[key]), text('p', row.guide[key]));
		}
		const steps = item.querySelector('.debugora-steps');
		steps.hidden = !row.guide.steps?.length;
		if (row.status === 'informational') steps.querySelector('summary').textContent = current.sections.investigate;
		for (const step of row.guide.steps || []) steps.querySelector('ol').append(text('li', step));
		item.querySelector('.debugora-check-again').hidden = steps.hidden;
		item.querySelector('.debugora-recheck').addEventListener('click', () => get('again').click());
		if (row.prompt) {
			const finding = { ...row.prompt, symptom: selected?.dataset.symptom || '' };
			form.dispatchEvent(new CustomEvent('debugora-bind', { detail: { group: item, finding } }));
		}
		return item;
	};
	const select = button => {
		selected = button;
		for (const choice of [...symptoms, ...totals]) choice.setAttribute('aria-pressed', String(choice === selected));
	};
	const filter = () => {
		form.dispatchEvent(new Event('debugora-clear', { bubbles: true }));
		const rows = Object.values(current.rows);
		const shown = rows.filter(row => !selected || row.status === selected.dataset.status ||
			row.symptoms.includes(selected.dataset.symptom));
		const [label, none, empty, delegated, manual] = get('filter-info').children;
		label.textContent = selected ? selected.firstElementChild.textContent.trim() || selected.textContent.trim() : '';
		none.hidden = shown.length > 0 || !selected?.dataset.symptom;
		manual.hidden = none.hidden;
		manual.textContent = none.hidden ? '' : selected.dataset.manual;
		empty.hidden = shown.length > 0 || !selected?.dataset.status;
		delegated.hidden = !shown.some(row => row.delegated);
		get('filter-info').hidden = !selected && delegated.hidden;
		const list = get('cards');
		list.replaceChildren();
		const groups = new Map();
		for (const row of shown) {
			if (selected || ['critical', 'warning'].includes(row.status)) {
				list.append(card(row));
				continue;
			}
			if (!groups.has(row.status)) {
				const group = document.createElement('details');
				group.className = 'debugora-bucket';
				group.append(text('summary', labels[row.status] + ' (' + current.counts[row.status] + ')'));
				list.append(group);
				groups.set(row.status, group);
			}
			groups.get(row.status).append(card(row));
		}
	};
	const comparison = state => {
		clearTimeout(expiry);
		get('changes').hidden = true;
		get('compare').setAttribute('aria-expanded', 'false');
		get('compare').hidden = !current.changes;
		get('set').hidden = current === baseline || !current.token;
		get('clear').hidden = get('baseline').hidden = !baseline;
		get('cleared').hidden = state !== 'cleared';
		get('lost').hidden = state !== 'expired';
		for (const group of changes) group.querySelector('ul').replaceChildren();
		if (baseline) time(get('baseline').querySelector('time'), baseline.date);
		const next = baseline || current;
		if (next.token) expiry = setTimeout(expire, Math.max(0, next.until - Date.now()));
	};
	function expire() {
		const now = Date.now();
		if (!current) {
			if (baseline && baseline.until <= now) baseline = null;
			return;
		}
		if (current.until <= now) current.token = null;
		if (baseline && baseline.until <= now) {
			baseline = current.changes = null;
			comparison('expired');
		} else if (!baseline) comparison(get('lost').hidden ? 'cleared' : 'expired');
	}
	get('compare').addEventListener('click', () => {
		expire();
		if (!current?.changes) return;
		for (const group of changes) {
			const key = group.dataset.change;
			const list = group.querySelector('ul');
			list.replaceChildren();
			for (const [id, delta] of Object.entries(current.changes)) {
				if (key === delta.change || (delta.change === 'persistent' && key === delta.direction && key !== 'unchanged')) {
					const previous = baseline.rows[id];
					const latest = current.rows[id];
					const item = text('li', latest.title);
					if (previous.status !== latest.status) {
						item.append(text('div', labels[previous.status] + ' → ' + labels[latest.status]));
					}
					if (!['not_comparable', 'became_unavailable', 'unchanged'].includes(key)) {
						const facts = new Map(previous.facts);
						for (const [label, value] of latest.facts) {
							if (facts.has(label) && facts.get(label) !== value) {
								item.append(text('div', label + ' · ' + facts.get(label) + ' → ' + value));
							}
						}
					}
					list.append(item);
				}
			}
			group.hidden = !list.children.length;
			group.open = !['unchanged', 'not_comparable'].includes(key);
			group.querySelector('strong').textContent = '(' + list.children.length + ')';
		}
		const panel = get('changes');
		panel.hidden = !panel.hidden;
		get('compare').setAttribute('aria-expanded', String(!panel.hidden));
	});
	get('set').addEventListener('click', () => {
		expire();
		if (!current?.token) return;
		current.changes = null;
		baseline = current;
		comparison();
		get('again').focus();
	});
	get('clear').addEventListener('click', () => {
		baseline = current.changes = null;
		comparison('cleared');
		get('again').focus();
	});
	document.addEventListener('visibilitychange', () => {
		if (!document.hidden) expire();
	});
	const reset = () => {
		current = null;
		get('cards').replaceChildren();
		for (const group of changes) group.querySelector('ul').replaceChildren();
		get('findings').hidden = get('comparison').hidden = get('all').hidden = true;
	};
	const busy = pending => {
		for (const button of [submit, ...symptoms]) button.setAttribute('aria-disabled', String(pending));
		form.setAttribute('aria-busy', String(pending));
	};
	const action = index => {
		[...submit.children].forEach((span, i) => { span.hidden = i !== 0 && i !== index; });
	};
	form.addEventListener('submit', async event => {
		event.preventDefault();
		if (request) return;
		expire();
		clearTimeout(expiry);
		if (selected?.dataset.status) select();
		reset();
		busy(true);
		feedback('busy');
		const controller = new AbortController();
		request = controller;
		const timer = setTimeout(() => controller.abort(), 5000);
		let error = 'error';
		try {
			const body = new URLSearchParams(new FormData(form));
			if (baseline) body.set('baseline', baseline.token);
			const response = await fetch(form.getAttribute('action'), {
				method: 'POST', body, mode: 'same-origin', cache: 'no-store', redirect: 'error',
				headers: { Accept: 'application/json' }, signal: controller.signal,
			});
			if ([400, 401, 403].includes(response.status)) error = 'session';
			if (response.status === 409) error = 'expired';
			if (!response.ok) throw Error();
			const { success, data } = await response.json();
			if (request !== controller || controller.signal.aborted) throw Error();
			if (!success || typeof data.token !== 'string' || !/^[a-f0-9]+$/.test(data.token) || data.token.length > 65536 ||
				data.lifetime !== 1800 || typeof data.partial !== 'boolean' ||
				Object.keys(data.rows).length !== 12 || Boolean(baseline) !== Boolean(data.changes)) throw Error();
			const rows = Object.values(data.rows);
			if (rows.some(row => !Object.hasOwn(labels, row.status) || !Array.isArray(row.symptoms) || !Array.isArray(row.facts)) ||
				(baseline && Object.keys(baseline.rows).some(id => !data.rows[id] || !data.changes[id]))) throw Error();
			for (const button of totals) {
				const status = button.dataset.status;
				if (data.counts[status] !== rows.filter(row => row.status === status).length) throw Error();
				button.querySelector('strong').textContent = data.counts[status].toLocaleString();
			}
			const date = new Date();
			current = { ...data, date, until: date.getTime() + data.lifetime * 1000 };
			filter();
			baseline ??= current;
			comparison();
			const state = data.partial ? 'partial' : 'complete';
			get('completed').textContent = get('scan-feedback').querySelector('[data-scan="' + state + '"]').textContent;
			time(get('findings').querySelector('time'), date);
			get('findings').hidden = get('comparison').hidden = get('all').hidden = false;
			action(2);
			feedback(state);
			get('results-title').focus();
		} catch {
			if (controller !== request) return;
			reset();
			if (error === 'expired' || error === 'session') baseline = null;
			if (baseline) expiry = setTimeout(expire, Math.max(0, baseline.until - Date.now()));
			feedback(controller.signal.aborted ? 'timeout' : error);
			action(3);
			submit.focus();
		} finally {
			clearTimeout(timer);
			if (controller === request) {
				request = null;
				busy(false);
			}
		}
	});
	get('again').addEventListener('click', () => {
		submit.focus();
		form.requestSubmit();
	});
	for (const button of [...symptoms, ...totals, get('all')]) {
		button.addEventListener('click', () => {
			if (request) return;
			select(button === get('all') || (current && selected === button) ? null : button);
			if (!current) form.requestSubmit();
			else {
				filter();
				if (!button.dataset.status) get('results-title').focus();
			}
		});
	}
	window.addEventListener('pagehide', () => {
		request?.abort();
		request = baseline = null;
		clearTimeout(expiry);
		reset();
		select();
		busy(false);
		action(1);
		feedback();
	});
	get('symptoms').hidden = false;
})();
