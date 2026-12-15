(() => {
	const filters = document.querySelector('.debugora .debugora-filters');
	if (!filters) return;
	const groups = [...document.querySelectorAll('.debugora details')];
	const search = document.getElementById('debugora-search');
	const severity = document.getElementById('debugora-severity');
	const source = document.getElementById('debugora-source');
	const update = () => {
		const query = search.value.trim().toLowerCase();
		for (const group of groups) {
			const text = group.querySelector('.debugora-message').textContent + ' ' + group.querySelector('code').textContent;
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
