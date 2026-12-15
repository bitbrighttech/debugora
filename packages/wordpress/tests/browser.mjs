// Optional local regression suite. Resolve Playwright from an isolated NODE_PATH.
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const { chromium, firefox } = createRequire(import.meta.url)('playwright');
const axe = process.env.DEBUGORA_AXE;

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
			await page.getByText(/Masking is best-effort/).waitFor();
			for (const width of [320, 375, 768, 1024, 1440]) {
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
			await page.route('**/admin-post.php', route => route.fulfill({ status: 409, body: '' }));
			await show.click();
			await group.getByText(/sample changed/).waitFor();
			await clean();
			assert.deepEqual(errors, []);
			const noScript = await browser.newContext({ javaScriptEnabled: false });
			await noScript.addCookies(await context.cookies());
			const staticPage = await noScript.newPage();
			await staticPage.goto(url);
			assert(await staticPage.getByText(/Enable JavaScript to filter/).isVisible());
			await staticPage.getByText('Preview text report', { exact: true }).click();
			assert(await staticPage.locator('#debugora-preview').isVisible());
			assert(!leaks.test(await staticPage.content()));
			console.log('PASS', engine.name(), browser.version(), 'five widths, RTL, 200% CSS zoom, keyboard, filters, sorting, races, no JS, failure and download', axe ? 'and axe' : '');
		} finally {
			await browser.close();
		}
	}
}
