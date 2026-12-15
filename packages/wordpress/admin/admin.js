(() => {
	const filters = document.querySelector('.debugora .debugora-filters');
	if (!filters) return;
	const groups = [...document.querySelectorAll('.debugora details')];
	const search = document.getElementById('debugora-search');
	const severity = document.getElementById('debugora-severity');
	const source = document.getElementById('debugora-source');
	let clearDetails;

	for (const group of groups) {
		const form = group.querySelector('.debugora-reveal');
		const show = form.querySelector('[type="submit"]');
		const hide = form.querySelector('[type="button"]');
		const output = form.querySelector('pre');
		const visible = form.querySelector('strong');
		const error = form.querySelector('span');
		const clear = () => {
			output.textContent = '';
			output.hidden = visible.hidden = hide.hidden = error.hidden = true;
			show.hidden = false;
		};
		form.addEventListener('submit', async event => {
			event.preventDefault();
			clearDetails?.();
			const controller = new AbortController();
			clearDetails = () => {
				controller.abort();
				clear();
				clearDetails = undefined;
			};
			show.hidden = true;
			hide.hidden = false;
			hide.focus();
			try {
				const response = await fetch(form.getAttribute('action'), {
					method: 'POST', body: new FormData(form), mode: 'same-origin',
					cache: 'no-store', redirect: 'error', signal: controller.signal,
				});
				if (!response.ok) throw Error();
				const result = await response.json();
				if (controller.signal.aborted) return;
				if (!result.success) throw Error();
				output.textContent = result.data.filter(Boolean).join('\n');
				output.hidden = visible.hidden = false;
			} catch {
				if (controller.signal.aborted) return;
				clearDetails();
				error.hidden = false;
				show.focus();
			}
		});
		hide.addEventListener('click', () => {
			clearDetails?.();
			show.focus();
		});
		group.addEventListener('toggle', () => {
			if (!group.open && !hide.hidden) clearDetails?.();
		});
		form.hidden = false;
	}
	window.addEventListener('pagehide', () => clearDetails?.());
	const update = () => {
		clearDetails?.();
		const query = search.value.trim().toLowerCase();
		for (const group of groups) {
			const text = group.querySelector('.debugora-message').textContent;
			group.hidden = (severity.value && severity.value !== group.dataset.severity)
				|| (source.value && source.value !== group.dataset.source)
				|| !text.toLowerCase().includes(query);
		}
		document.getElementById('debugora-none').hidden = groups.some(group => !group.hidden);
	};
	filters.hidden = false;
	filters.addEventListener('input', update);
	update();
})();
