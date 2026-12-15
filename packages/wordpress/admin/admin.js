(() => {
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
	let active;

	const clearDetails = () => {
		active?.clear();
		active = undefined;
	};

	for (const group of groups) {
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
		group.addEventListener('toggle', () => {
			if (active && group === active.group && !group.open) clearDetails();
		});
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
	window.addEventListener('pagehide', clearDetails);
	document.querySelector('.debugora-report + form').addEventListener('submit', clearDetails);
	filters.hidden = results.hidden = false;
	filters.addEventListener('input', event => {
		if (event.target === sort) reorder();
		update();
	});
	update();
})();
