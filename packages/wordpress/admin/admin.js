(() => {
	const root = document.querySelector('.debugora');
	if (!root) return;
	const scan = document.getElementById('debugora-scan');
	let active;

	const clearDetails = () => {
		active?.clear();
		active = undefined;
	};

	const panel = document.getElementById('debugora-prompt');
	const target = document.getElementById('debugora-target');
	const generate = document.getElementById('debugora-generate');
	const editor = document.getElementById('debugora-editor');
	const preview = document.getElementById('debugora-prompt-text');
	const edited = document.getElementById('debugora-edited');
	const copy = document.getElementById('debugora-copy');
	const profiles = document.getElementById('debugora-profile').children;
	const feedback = state => {
		for (const item of panel.querySelectorAll('[data-state]')) item.hidden = item.dataset.state !== state;
	};
	let generation;
	let revision = 0;
	let assistant = target.value;
	let pendingEdit;
	const discard = document.getElementById('debugora-discard');
	const keep = document.getElementById('debugora-keep');
	const cancelEdit = () => {
		pendingEdit = undefined;
		discard.hidden = true;
	};
	const protectEdits = change => {
		if (edited.hidden) return change();
		pendingEdit = change;
		discard.hidden = false;
		keep.focus();
	};
	keep.addEventListener('click', () => {
		cancelEdit();
		preview.focus();
	});
	document.getElementById('debugora-replace').addEventListener('click', () => {
		const change = pendingEdit;
		cancelEdit();
		change?.();
		generate.focus();
	});
	const resetPrompt = () => {
		cancelEdit();
		assistant = target.value;
		generation?.abort();
		generation = undefined;
		revision++;
		preview.value = '';
		editor.hidden = edited.hidden = copy.disabled = true;
		generate.removeAttribute('aria-disabled');
		generate.children[0].hidden = false;
		generate.children[1].hidden = true;
		feedback();
		const coding = ['codex', 'claude-code'].includes(target.value);
		profiles[0].hidden = coding;
		profiles[1].hidden = !coding;
	};
	const closePanel = () => {
		const trigger = active?.trigger;
		if (!trigger) return;
		clearDetails();
		trigger.focus();
	};
	target.addEventListener('change', () => {
		const next = target.value;
		target.value = assistant;
		protectEdits(() => {
			target.value = next;
			resetPrompt();
		});
	});
	document.getElementById('debugora-close').addEventListener('click', closePanel);
	panel.addEventListener('keydown', event => {
		if (event.key === 'Escape') {
			if (pendingEdit) keep.click();
			else closePanel();
		}
	});
	generate.addEventListener('click', () => protectEdits(requestPrompt));
	async function requestPrompt() {
		if (!active?.trigger || generate.hasAttribute('aria-disabled')) return;
		const { group, trigger, finding } = active;
		const form = finding ? scan : group.querySelector('.debugora-reveal');
		resetPrompt();
		const request = new AbortController();
		generation = request;
		// Keep keyboard focus inside the panel while blocking duplicate requests.
		generate.setAttribute('aria-disabled', 'true');
		feedback('loading');
		const body = new URLSearchParams(finding ? {
			action: 'debugora_finding', ...finding, assistant: target.value,
		} : {
			action: 'debugora_prompt', _wpnonce: trigger.dataset.nonce,
			debugora_snapshot: form.elements.debugora_snapshot.value,
			debugora_selection: form.elements.debugora_selection.value,
			debugora_target: target.value,
		});
		let failure = finding ? 'unavailable' : 'failed';
		try {
			const response = await fetch(form.getAttribute('action'), {
				method: 'POST', body, mode: 'same-origin', cache: 'no-store', redirect: 'error', signal: request.signal,
			});
			if (response.status === 409) failure = finding ? 'changed' : 'stale';
			if (!response.ok) throw Error();
			const result = await response.json();
			if (request !== generation || !group.open) return;
			if (!result.success || typeof result.data !== 'string' || !result.data || new Blob([result.data]).size > 8192) throw Error();
			preview.value = result.data;
			generate.children[0].hidden = true;
			generate.children[1].hidden = editor.hidden = copy.disabled = false;
			feedback('ready');
		} catch {
			if (request === generation && group.open) feedback(failure);
		} finally {
			if (request === generation) generate.removeAttribute('aria-disabled');
		}
	}
	preview.addEventListener('input', () => {
		revision++;
		edited.hidden = false;
		copy.disabled = !preview.value;
		feedback();
	});
	copy.addEventListener('click', async () => {
		if (editor.hidden || !preview.value) return;
		const current = ++revision;
		try {
			await navigator.clipboard.writeText(preview.value);
			if (current === revision) feedback('copied');
		} catch {
			if (current !== revision) return;
			preview.focus();
			preview.select();
			feedback('manual');
		}
	});

	function bindPrompt(group, trigger, finding) {
		trigger.addEventListener('click', () => {
			if (active?.trigger === trigger) return closePanel();
			clearDetails();
			active = {
				group, trigger, finding,
				clear: () => {
					target.value = 'universal';
					resetPrompt();
					panel.hidden = true;
					scan.closest('.debugora-site').after(panel);
					trigger.setAttribute('aria-expanded', 'false');
				},
			};
			trigger.after(panel);
			target.value = 'universal';
			resetPrompt();
			trigger.setAttribute('aria-expanded', 'true');
			panel.hidden = false;
			target.focus();
		});
		trigger.hidden = false;
	}
	scan.addEventListener('debugora-bind', event => {
		const { group, finding } = event.detail;
		bindPrompt(group, group.querySelector('.debugora-prompt-toggle'), finding);
	});
	root.addEventListener('debugora-clear', clearDetails);
	// Moving to another finding also ends any open or pending log disclosure.
	root.addEventListener('click', event => {
		if (event.target.closest('.debugora-finding > summary')) clearDetails();
	});
	root.addEventListener('toggle', event => {
		if (!event.target.open && active && event.target.contains(active.group)) clearDetails();
	}, true);
	window.addEventListener('pagehide', clearDetails);
	document.getElementById('debugora-refresh').addEventListener('click', clearDetails);
	scan.addEventListener('submit', clearDetails);
	document.querySelector('.debugora-report + form')?.addEventListener('submit', clearDetails);

	const filters = document.querySelector('.debugora .debugora-filters');
	if (!filters) return;

	const list = document.getElementById('debugora-groups');
	const groups = [...list.children];
	const cards = [...document.querySelectorAll('.debugora-count[data-filter]')];
	const search = document.getElementById('debugora-search');
	const severity = document.getElementById('debugora-severity');
	const source = document.getElementById('debugora-source');
	const sort = document.getElementById('debugora-sort');
	const results = document.getElementById('debugora-results');
	const empty = document.getElementById('debugora-none');
	const numbers = new Intl.NumberFormat(document.documentElement.lang || undefined);
	const byCount = [...groups].sort((a, b) => Number(b.dataset.count) - Number(a.dataset.count));

	for (const group of groups) {
		bindPrompt(group, group.querySelector('.debugora-prompt-toggle'));
		const form = group.querySelector('.debugora-reveal');
		const show = form.querySelector('[type="submit"]');
		const hide = form.querySelector('[type="button"]');
		const output = form.querySelector('pre');
		const visible = form.querySelector('strong');
		const pending = form.querySelector('[data-pending]');
		const stale = form.querySelector('[data-stale]');
		const error = form.querySelector('[data-error]');
		const resetDetails = () => {
			output.textContent = '';
			output.hidden = visible.hidden = hide.hidden = pending.hidden = stale.hidden = error.hidden = true;
			show.hidden = false;
		};

		form.addEventListener('submit', async event => {
			event.preventDefault();
			clearDetails();
			const request = new AbortController();
			active = {
				group,
				clear: () => {
					request.abort();
					resetDetails();
				},
			};
			show.hidden = true;
			hide.hidden = pending.hidden = false;
			hide.focus();

			let failure = error;
			try {
				const response = await fetch(form.getAttribute('action'), {
					method: 'POST', body: new FormData(form), mode: 'same-origin',
					cache: 'no-store', redirect: 'error', signal: request.signal,
				});
				if (response.status === 409) failure = stale;
				if (!response.ok) throw Error();
				const result = await response.json();
				if (request.signal.aborted || !group.open) return;
				if (!result.success) throw Error();
				output.textContent = result.data.filter(Boolean).join('\n');
				pending.hidden = true;
				output.hidden = visible.hidden = false;
			} catch {
				if (request.signal.aborted || !group.open) return;
				const restoreFocus = document.activeElement === hide;
				resetDetails();
				failure.hidden = false;
				if (restoreFocus) show.focus();
			}
		});
		hide.addEventListener('click', () => {
			clearDetails();
			show.focus();
		});
		group.querySelector('summary').addEventListener('click', clearDetails);
		form.hidden = false;
	}

	const update = () => {
		clearDetails();
		const query = search.value.trim().toLowerCase();
		let count = 0;
		for (const group of groups) {
			const text = group.querySelector('.debugora-message').textContent;
			group.hidden = Boolean(
				(severity.value && severity.value !== group.dataset.severity)
				|| (source.value && source.value !== group.dataset.source)
				|| !text.toLowerCase().includes(query)
			);
			if (!group.hidden) count++;
		}
		for (const card of cards) {
			card.setAttribute('aria-pressed', String(severity.value === card.dataset.filter));
		}
		const message = results.dataset.format.replace(/%([12])\$s/g,
			(_, position) => numbers.format(position === '1' ? count : groups.length));
		if (results.textContent !== message) results.textContent = message;
		empty.hidden = count !== 0;
	};

	const reorder = () => list.append(...(sort.value === 'count' ? byCount : groups));
	for (const card of cards) {
		card.disabled = false;
		card.addEventListener('click', () => {
			severity.value = severity.value === card.dataset.filter ? '' : card.dataset.filter;
			update();
		});
	}
	document.getElementById('debugora-reset').addEventListener('click', () => {
		search.value = severity.value = source.value = '';
		if (sort.value !== 'severity') {
			sort.value = 'severity';
			reorder();
		}
		update();
	});
	filters.hidden = results.hidden = false;
	filters.addEventListener('input', event => {
		if (event.target === sort) reorder();
		update();
	});
	update();
})();
