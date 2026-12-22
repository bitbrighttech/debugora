// Optional local regression suite. Resolve Playwright from an isolated NODE_PATH.
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const { chromium, firefox } = createRequire(import.meta.url)('playwright');
const axe = process.env.DEBUGORA_AXE;

async function checkScans(page, engine, state, fits, clean) {
	const form = page.locator('#debugora-scan');
	const submit = form.getByRole('button');
	const symptoms = page.locator('[data-symptom]');
	const totals = page.locator('.debugora-totals button');
	const results = page.locator('#debugora-findings');
	const cards = page.locator('#debugora-cards .debugora-finding');
	const compare = page.locator('#debugora-compare');
	const all = page.locator('#debugora-all');
	const capture = async (name, selector = '.debugora') => {
		if (engine === chromium && process.env.DEBUGORA_SITE_CAPTURE) {
			await page.locator(selector).screenshot({ path: process.env.DEBUGORA_SITE_CAPTURE + '/' + name + '.png' });
		}
	};
	const errors = [];
	const listener = msg => {
		if (msg.type() === 'error') errors.push(msg.type());
	};
	page.on('console', listener);
	let calls = 0;
	const count = request => {
		if (request.url().endsWith('/admin-post.php') && request.postData()?.includes('action=debugora_scan')) ++calls;
	};
	page.on('request', count);
	assert.equal(calls, 0);
	assert(await results.isHidden());
	assert(await submit.isVisible());
	assert.equal(await symptoms.count(), 6);
	if (!state.startsWith('No debug')) {
		if (state === 'ready') {
			const group = page.locator('details[data-severity="fatal"]');
			await group.locator('summary').click();
			await group.getByRole('button', { name: 'Show unmasked details' }).click();
			await group.locator('pre').waitFor();
			await submit.click();
			await results.waitFor();
			await clean();
			await page.locator('[data-status="informational"].debugora-count').click();
			await group.getByRole('button', { name: 'Show unmasked details' }).click();
			await group.locator('pre').waitFor();
			await cards.first().locator(':scope > summary').press('Enter');
			await clean();
			assert.equal(await group.locator('pre').textContent(), '');
			await group.locator('.debugora-prompt-toggle').click();
			await page.locator('#debugora-generate').click();
			await page.locator('#debugora-prompt-text').waitFor();
			await submit.click();
			await compare.waitFor();
			assert.equal(await page.locator('#debugora-prompt-text').inputValue(), '');
			assert(await page.locator('#debugora-prompt').isHidden());
		} else {
			await submit.click();
			await results.waitFor();
		}
		assert.equal(await cards.count(), 12);
		await page.reload();
	} else {
		await page.setViewportSize({ width: 1440, height: 1024 });
		const logo = page.locator('.debugora-header h1');
		assert.equal(await logo.innerText(), 'Debugora');
		assert(await logo.evaluate(el => {
			const style = getComputedStyle(el, '::before');
			return style.width === '36px' && style.height === '36px' && style.backgroundImage.includes('debugora-logo.svg');
		}));
		const link = page.locator('#menu-tools a[href="tools.php?page=debugora"]');
		assert(await link.evaluate(el => {
			const style = getComputedStyle(el, '::before');
			return style.maskImage.includes('debugora-menu-icon.svg') && style.backgroundColor === getComputedStyle(el).color;
		}));
		await capture('first-run');
		assert.equal(calls, 0);
		let release;
		const gate = new Promise(resolve => { release = resolve; });
		await page.route('**/admin-post.php', async route => {
			await gate;
			await route.continue();
		}, { times: 1 });
		await symptoms.first().press('Enter');
		await page.locator('[data-scan="busy"]').waitFor();
		await submit.evaluate(button => button.click());
		assert(await submit.isDisabled());
		release();
		await results.waitFor();
		assert.equal(calls, 1);
		assert(await page.locator('#debugora-results-title').evaluate(el => el === document.activeElement));
		for (const symptom of await symptoms.all()) {
			await all.click();
			await symptom.click();
			assert.equal(await symptom.getAttribute('aria-pressed'), 'true');
			if (!await cards.count()) {
				assert(await page.getByText(/could not identify a cause/).isVisible());
				assert((await page.locator('.debugora-manual').innerText()).trim().length > 20);
			}
			await fits();
		}
		assert.equal(calls, 1);
		await all.click();
		assert.equal(await cards.count(), 12);
		let total = 0;
		for (const button of await totals.all()) {
			await button.press('Space');
			const count = Number(await button.locator('strong').textContent());
			total += count;
			assert.equal(await cards.count(), count);
			assert.equal(await button.getAttribute('aria-pressed'), 'true');
			await button.click();
		}
		assert.equal(total, 12);
		assert.equal(calls, 1);
		await page.locator('.debugora-bucket > summary').first().press('Enter');
		await page.locator('.debugora-finding:visible > summary').first().press('Enter');
		await page.getByRole('link', { name: 'Open Site Health' }).first().waitFor();
		await capture('results', '.debugora-site');
		for (const width of [1440, 1280, 1024, 768, 390, 320]) {
			await page.setViewportSize({ width, height: 920 });
			await fits();
			assert.deepEqual(await page.locator('.debugora-site button:visible').evaluateAll(items =>
				items.filter(item => item.scrollWidth > item.clientWidth + 2 || item.scrollHeight > item.clientHeight + 2)
					.map(item => [innerWidth, item.innerText, item.scrollWidth, item.clientWidth, item.scrollHeight, item.clientHeight])), []);
			if (width === 390) await capture('mobile', '.debugora-site');
		}
		await page.evaluate(() => { document.documentElement.dir = 'rtl'; });
		await fits();
		await page.evaluate(() => { document.documentElement.dir = 'ltr'; });
		await page.setViewportSize({ width: 1280, height: 960 });
		await page.locator('#debugora-again').click();
		await compare.waitFor();
		await compare.press('Enter');
		await page.locator('#debugora-changes').waitFor();
		assert(await page.locator('[data-change="not_comparable"]').isVisible());
		assert(await page.locator('[data-change="unchanged"]').isVisible());
		await capture('comparison', '#debugora-comparison');
		if (axe) {
			await page.addScriptTag({ path: axe });
			assert.deepEqual(await page.evaluate(async () => (await window.axe.run('.debugora', {
				runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21aa'] },
			})).violations.map(({ id, nodes }) => ({ id, nodes: nodes.map(({ target }) => target) }))), []);
		}
		await page.locator('#debugora-set').click();
		assert(await compare.isHidden());
		await page.locator('#debugora-clear').click();
		await page.locator('#debugora-cleared').waitFor();
		await submit.click();
		await results.waitFor();
		assert(await compare.isHidden());
		await clean();
		assert.deepEqual(errors, []);
		page.off('console', listener);
		await page.route('**/admin-post.php', async route => {
			const response = await route.fetch();
			const json = await response.json();
			json.data.partial = true;
			json.data.rows['wp.environment'].title = '<img src=x onerror=alert(1)>';
			await route.fulfill({ response, json });
		}, { times: 1 });
		await submit.click();
		await page.locator('#debugora-completed', { hasText: 'Scan partially completed' }).waitFor();
		assert.equal(await cards.locator('img').count(), 0);
		for (const [status, reason] of [[409, 'expired'], [403, 'session'], [500, 'error'], [0, 'error']]) {
			await page.route('**/admin-post.php', route => status ? route.fulfill({ status, body: '' }) : route.abort(), { times: 1 });
			await submit.click();
			await page.locator('[data-scan="' + reason + '"]').waitFor();
			assert(await results.isHidden());
		}
		await submit.click();
		await results.waitFor();
		assert(await compare.isHidden());
		await page.evaluate(() => {
			const now = Date.now();
			Date.now = () => now + 1801000;
			document.dispatchEvent(new Event('visibilitychange'));
		});
		await page.locator('#debugora-lost').waitFor();
		assert(await page.locator('#debugora-set').isHidden());
		assert(await page.locator('#debugora-clear').isHidden());
		console.log('PASS', engine.name(), 'website scan, filters, six symptoms, six widths, keyboard, comparison, retry and privacy');
	}
	page.off('request', count);
	page.off('console', listener);
}

export async function checkBrowser(url, cookie, leaks, state) {
	for (const engine of [chromium, firefox]) {
		const browser = await engine.launch(engine === chromium ? { channel: 'chrome' } : {});
		try {
			const context = await browser.newContext({ viewport: { width: 375, height: 820 } });
			await context.addCookies(cookie.split('; ').map(pair => {
				const [name, value] = pair.split('=');
				return { name, value, url: new URL(url).origin, httpOnly: true };
			}));
			await context.route('**/*', route => new URL(route.request().url()).origin === new URL(url).origin
				? route.continue() : route.abort());
			const page = await context.newPage();
			page.setDefaultTimeout(15000);
			const errors = [];
			page.on('pageerror', e => errors.push(e.name));
			page.on('dialog', async dialog => { errors.push('dialog'); await dialog.dismiss(); });
			const clean = async () => assert(!leaks.test(await page.content()), 'Unexpected canary in DOM');
			const fits = async () => {
				const excess = await page.evaluate(() => {
					const root = document.querySelector('.debugora');
					return Math.max(root.scrollWidth - root.clientWidth, document.documentElement.scrollWidth - window.innerWidth);
				});
				assert(excess <= 2, 'Overflow at ' + page.viewportSize().width + ' by ' + excess);
			};
			await page.goto(url);
			await clean();
			await fits();
			await checkScans(page, engine, state, fits, clean);
			if (state !== 'ready') {
				await page.getByText(state, { exact: false }).first().waitFor();
				console.log('PASS', engine.name(), state);
				continue;
			}
			const search = page.getByRole('searchbox', { name: 'Search masked messages' });
			const severity = page.getByRole('combobox', { name: 'Severity', exact: true });
			const source = page.getByRole('combobox', { name: 'Inferred source', exact: true });
			const sort = page.getByRole('combobox', { name: 'Sort by' });
			const reset = page.getByRole('button', { name: 'Reset filters' });
			const cards = page.locator('.debugora-counts button');
			const fatal = cards.filter({ hasText: 'Fatal' });
			const groups = page.locator('#debugora-groups > details');
			const group = page.locator('details[data-severity="fatal"]');
			const show = group.getByRole('button', { name: 'Show unmasked details' });
			const hide = group.getByRole('button', { name: 'Return to masked view' });
			const output = group.locator('pre');
			const preview = page.locator('#debugora-preview');
			const original = await preview.textContent();
			assert(!leaks.test(original));
			const initial = await groups.evaluateAll(rows => rows.map(row => ({ ...row.dataset })));
			const priority = ['fatal', 'parse', 'warning', 'notice', 'deprecated', 'unknown'];
			assert.deepEqual(initial, [...initial].sort((a, b) =>
				priority.indexOf(a.severity) - priority.indexOf(b.severity) || b.count - a.count));
			await sort.selectOption('count');
			assert.deepEqual(await groups.evaluateAll(rows => rows.map(row => ({ ...row.dataset }))),
				[...initial].sort((a, b) => b.count - a.count));
			await reset.click();
			assert.equal(await sort.inputValue(), 'severity');
			assert.equal(await page.locator('#debugora-results').innerText(), `Groups shown (${initial.length} of ${initial.length})`);
			await fatal.focus();
			await page.keyboard.press('Space');
			assert.equal(await severity.inputValue(), 'fatal');
			assert.equal(await fatal.getAttribute('aria-pressed'), 'true');
			await page.keyboard.press('Enter');
			assert.equal(await severity.inputValue(), '');
			for (const card of await cards.all()) {
				if (await card.locator('strong').innerText() === '0') {
					await card.click();
					await page.locator('#debugora-none').waitFor();
					await card.click();
				}
			}
			await page.getByText(/^Masking is best-effort/).waitFor();
			for (const width of [320, 375, 390, 768, 1024, 1280, 1440]) {
				await page.setViewportSize({ width, height: 820 });
				await fits();
				await search.fill('zxCanary');
				await page.locator('#debugora-none').waitFor();
				await search.fill('broken callback');
				await severity.selectOption('warning');
				assert.equal(await page.locator('#debugora-groups > details:visible').count(), 0);
				await severity.selectOption('fatal');
				assert.equal(await fatal.getAttribute('aria-pressed'), 'true');
				await source.selectOption('plugin');
				assert.equal(await page.locator('#debugora-groups > details:visible').count(), 0);
				await source.selectOption('theme');
				assert.equal(await page.locator('#debugora-groups > details:visible').count(), 1);
				assert.equal(await page.locator('#debugora-results').innerText(), `Groups shown (1 of ${initial.length})`);
				assert.equal(await preview.textContent(), original);
				await reset.focus();
				await page.keyboard.press('Tab');
				const summary = group.locator('summary');
				assert(await summary.evaluate(el => el.matches(':focus-visible') && getComputedStyle(el).outlineStyle !== 'none'));
				assert((await summary.innerText()).includes('Fatal'));
				await page.keyboard.press('Enter');
				await group.getByText(/Stop screen sharing/).waitFor();
				await page.keyboard.press('Tab');
				assert(await show.evaluate(el => el.matches(':focus-visible') && getComputedStyle(el).outlineStyle !== 'none'));
				await clean();
				await page.keyboard.press('Enter');
				await group.getByText(/Unmasked details visible|Details unavailable/).first().waitFor();
				assert(await group.getByText('Unmasked details visible').isVisible());
				assert((await output.textContent()).includes('zxCanaryTrace'));
				assert.equal(await output.locator('*').count(), 0);
				assert.equal(await group.locator('script,img,svg').count(), 0);
				await fits();
				assert(await hide.evaluate(el => el === document.activeElement));
				await page.keyboard.press('Enter');
				await clean();
				assert(await show.evaluate(el => el === document.activeElement));
				await summary.press('Enter');
				assert.equal(await group.getAttribute('open'), null);
				await reset.click();
				assert.equal(await search.inputValue(), '');
				assert.equal(await source.inputValue(), '');
				assert.equal(await severity.inputValue(), '');
			}
			const row = groups.filter({ hasText: 'Undefined array key' });
			const trigger = row.locator('.debugora-prompt-toggle');
			const panel = page.locator('#debugora-prompt');
			const target = page.getByLabel('Choose your AI assistant');
			const generate = page.locator('#debugora-generate');
			const text = page.locator('#debugora-prompt-text');
			const copy = page.locator('#debugora-copy');
			const ready = panel.locator('[data-state="ready"]');
			const requests = [];
			page.on('request', request => {
				if (request.postData()?.startsWith('action=debugora_prompt')) requests.push(new URLSearchParams(request.postData()));
			});
			const capture = async name => {
				if (engine === chromium && process.env.DEBUGORA_CAPTURE) {
					await row.screenshot({ path: process.env.DEBUGORA_CAPTURE + '/' + name + '.png' });
				}
			};
			await row.locator('summary').press('Enter');
			await trigger.press('Enter');
			assert(await target.evaluate(el => document.activeElement === el));
			assert.equal(await trigger.getAttribute('aria-expanded'), 'true');
			assert.equal(await target.inputValue(), 'universal');
			assert.equal(requests.length, 0);
			await capture('expanded');
			for (const assistant of ['universal', 'claude', 'claude-code', 'chatgpt', 'codex']) {
				await target.selectOption(assistant);
				assert.equal(await text.inputValue(), '');
				assert(await text.isHidden());
				await generate.press('Enter');
				await ready.waitFor();
				assert(await generate.evaluate(el => document.activeElement === el));
				const value = await text.inputValue();
				assert(value.includes('Undefined array key [details hidden]') && !leaks.test(value));
				const coding = ['codex', 'claude-code'].includes(assistant);
				assert(value.startsWith(coding ? 'Inspect only' : 'Explain this'));
				assert.equal(await panel.getByText(/Grant access only/).isVisible(), coding);
				if (['chatgpt', 'codex'].includes(assistant)) await capture(assistant);
			}
			assert.equal(requests.length, 5);
			const generated = await text.inputValue();
			for (const width of [320, 375, 390, 768, 1024, 1280, 1440]) {
				await page.setViewportSize({ width, height: 820 });
				await fits();
				if (width === 375) await capture('mobile');
			}
			if (engine === chromium && process.env.DEBUGORA_NATIVE_CLIPBOARD === '1') {
				// Opt in only on an isolated test desktop. Never read before a successful synthetic write.
				await context.grantPermissions(['clipboard-read', 'clipboard-write'], { origin: new URL(url).origin });
				await text.fill(generated + '\nSynthetic edit');
				await copy.click();
				await panel.getByText('Prompt copied.').waitFor();
				// Windows can expose native CRLF. Verify both the transport and the editor value.
				const exact = await text.evaluate(async (el, windows) => {
					const native = await navigator.clipboard.readText();
					const pasted = document.createElement('textarea');
					pasted.value = native;
					return pasted.value === el.value && (native === el.value ||
						(windows && native === el.value.replaceAll('\n', '\r\n')));
				}, process.platform === 'win32');
				assert(exact);
				await context.clearPermissions();
				console.log('PASS native Chrome clipboard round trip for synthetic edited prompt');
			}
			await page.evaluate(() => {
				Object.defineProperty(navigator, 'clipboard', { configurable: true, value: {
					writeText: async value => { window.lastCopy = value; },
				} });
			});
			const edit = '<script>localOnly</script>\n' + 'x'.repeat(1500);
			await text.fill(edit);
			await panel.getByText('Edited locally').waitFor();
			assert.equal(await page.evaluate(() => window.lastCopy), undefined);
			await copy.click();
			await panel.getByText('Prompt copied.').waitFor();
			assert.equal(await page.evaluate(() => window.lastCopy), edit);
			for (const denied of [true, false]) {
				await page.evaluate(reject => {
					Object.defineProperty(navigator, 'clipboard', { configurable: true, value: reject ?
						{ writeText: async () => { throw new DOMException('Denied', 'NotAllowedError'); } } : undefined });
				}, denied);
				await copy.click();
				await panel.getByText(/Automatic copying/).waitFor();
				assert(await panel.getByText('Prompt copied.').isHidden());
				assert(await text.evaluate(el => el.selectionStart === 0 && el.selectionEnd === el.value.length));
			}
			await generate.click();
			await page.locator('#debugora-keep').click();
			assert.equal(await text.inputValue(), edit);
			await generate.click();
			await page.locator('#debugora-replace').click();
			await ready.waitFor();
			assert.equal(await text.inputValue(), generated);
			for (const request of requests) {
				assert.deepEqual([...request.keys()].sort(), ['_wpnonce', 'action', 'debugora_selection', 'debugora_snapshot', 'debugora_target']);
				assert(!request.toString().includes('localOnly'));
			}
			await page.getByText('Preview text report', { exact: true }).press('Enter');
			await preview.waitFor();
			if (axe) {
				await page.addScriptTag({ path: axe });
				const violations = await page.evaluate(async () => (await window.axe.run('.debugora', {
					runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21aa'] },
				})).violations.map(({ id, nodes }) => ({ id, nodes: nodes.map(({ target }) => target) })));
				assert.deepEqual(violations, []);
			}
			await page.setViewportSize({ width: 320, height: 820 });
			await page.evaluate(() => { document.documentElement.dir = 'rtl'; });
			await fits();
			await page.evaluate(() => {
				document.documentElement.dir = 'ltr';
				document.querySelector('.debugora').style.zoom = '200%';
			});
			await page.setViewportSize({ width: 1024, height: 820 });
			await fits();
			await page.evaluate(() => { document.querySelector('.debugora').style.zoom = ''; });
			await text.press('Escape');
			assert(await trigger.evaluate(el => el === document.activeElement));
			assert.equal(await text.inputValue(), '');
			await trigger.click();
			await generate.click();
			await ready.waitFor();
			await row.locator('.debugora-reveal [type="submit"]').click();
			await row.locator('pre').waitFor();
			assert.equal(await text.inputValue(), '');
			await trigger.click();
			assert.equal(await row.locator('pre').textContent(), '');
			await generate.click();
			await ready.waitFor();
			await text.fill(edit);
			await sort.selectOption('count');
			assert.equal(await text.inputValue(), '');
			assert(await panel.isHidden());
			await reset.click();
			await trigger.click();
			await generate.click();
			await ready.waitFor();
			await text.fill(edit);
			await page.evaluate(() => window.dispatchEvent(new Event('pagehide')));
			assert.equal(await text.inputValue(), '');
			assert(await panel.isHidden());
			await row.locator('summary').press('Enter');
			await fatal.click();
			await sort.selectOption('count');
			const downloadEvent = page.waitForEvent('download');
			await page.getByRole('button', { name: 'Download text report' }).click();
			const download = await downloadEvent;
			assert.equal(download.suggestedFilename(), 'debugora-report.txt');
			assert.equal(readFileSync(await download.path(), 'utf8'), original);
			await group.locator('summary').press('Enter');
			await show.click();
			await output.waitFor();
			await page.reload();
			await clean();
			await group.locator('summary').evaluate(el => { if (!el.parentElement.open) el.click(); });
			await page.evaluate(() => {
				const realFetch = window.fetch;
				// Emulate a response that is already in flight and cannot be cancelled.
				window.fetch = async (url, { signal, ...options }) => {
					const response = await realFetch(url, options);
					return {
						ok: response.ok,
						status: response.status,
						json: async () => {
							const body = await response.json();
							await new Promise(resolve => { window.releaseReveal = resolve; });
							delete window.releaseReveal;
							return body;
						},
					};
				};
			});
			for (const cancel of [() => search.fill('callback'), () => hide.click(), () => sort.selectOption('count'),
				() => page.locator('#debugora-groups > details:not([data-severity="fatal"]) summary').first().press('Enter')]) {
				await show.click();
				await page.waitForFunction(() => Boolean(window.releaseReveal));
				await cancel();
				await page.evaluate(() => window.releaseReveal());
				await page.waitForFunction(() => !window.releaseReveal);
				await clean();
				assert.equal(await output.textContent(), '');
			}
			const openPrompt = group.locator('.debugora-prompt-toggle');
			for (const cancel of [() => target.selectOption('codex'), () => page.locator('#debugora-close').click(),
				() => search.fill('broken'), () => sort.selectOption('count'), () => row.locator('summary').press('Enter')]) {
				if (await panel.isHidden()) await openPrompt.click();
				await generate.click();
				await page.waitForFunction(() => Boolean(window.releaseReveal));
				assert(await generate.isDisabled());
				const before = requests.length;
				await generate.evaluate(el => el.click());
				assert(await panel.locator('[data-state="loading"]').isVisible());
				await cancel();
				await page.evaluate(() => window.releaseReveal());
				await page.waitForFunction(() => !window.releaseReveal);
				assert.equal(requests.length, before);
				assert.equal(await text.inputValue(), '');
				assert(await text.isHidden());
				await reset.click();
			}
			await page.route('**/admin-post.php', route => route.fulfill({ status: 409, body: '' }));
			await openPrompt.click();
			await generate.click();
			await panel.locator('[data-state="stale"]').waitFor();
			await page.route('**/admin-post.php', route => route.fulfill({ status: 403, body: '' }), { times: 1 });
			await generate.click();
			await panel.locator('[data-state="failed"]').waitFor();
			await show.click();
			await group.locator('.debugora-reveal [data-stale]').waitFor();
			await clean();
			assert.deepEqual(errors, []);
			const noScript = await browser.newContext({ javaScriptEnabled: false });
			await noScript.addCookies(await context.cookies());
			const staticPage = await noScript.newPage();
			await staticPage.goto(url);
			assert.equal(await staticPage.locator('.debugora-prompt-toggle:visible').count(), 0);
			assert(await staticPage.getByText(/Enable JavaScript to filter/).isVisible());
			await staticPage.getByText('Preview text report', { exact: true }).click();
			assert(await staticPage.locator('#debugora-preview').isVisible());
			assert(!leaks.test(await staticPage.content()));
			await staticPage.getByRole('button', { name: 'Scan My Website' }).click();
			await staticPage.getByText('Return to Debugora').waitFor();
			assert.equal(await staticPage.locator('h2').count(), 12);
			assert(await staticPage.locator('h3').count() >= 12);
			console.log('PASS', engine.name(), browser.version(), 'seven log widths, RTL, 200% CSS zoom, keyboard, filters, sorting, races, no JS, failure and download', axe ? 'and axe' : '');
		} finally {
			await browser.close();
		}
	}
}
