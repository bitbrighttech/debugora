// Optional disposable-site suite. The caller owns the temporary compatibility fixture.
import assert from 'node:assert/strict';
import { createRequire } from 'node:module';

const { chromium, firefox } = createRequire(import.meta.url)('playwright');

export async function checkGuidance(url, cookie, warning) {
	const configurations = [[chromium, { channel: 'chrome' }], [firefox, {}]];
	const shell = process.env.DEBUGORA_HEADLESS_SHELL;
	if (shell) configurations.push([chromium, { executablePath: shell }]);
	for (const [engine, options] of configurations) {
		const native = Boolean(options.executablePath);
		const browser = await engine.launch(options);
		try {
			warning(true);
			const origin = new URL(url).origin;
			const context = await browser.newContext({ viewport: { width: 1280, height: 1900 } });
			await context.addCookies(cookie.split('; ').map(pair => {
				const [name, value] = pair.split('=');
				return { name, value, url: origin, httpOnly: true };
			}));
			await context.route('**/*', route => new URL(route.request().url()).origin === origin ? route.continue() : route.abort());
			const page = await context.newPage();
			page.setDefaultTimeout(12000);
			const errors = [];
			const requests = [];
			page.on('pageerror', error => errors.push(error.name));
			page.on('request', request => {
				if (request.postData()?.startsWith('action=debugora_finding')) requests.push(new URLSearchParams(request.postData()));
			});
			await page.goto(url);
			const group = page.locator('#debugora-cards .debugora-finding').first();
			const toggle = group.locator('.debugora-prompt-toggle');
			const panel = page.locator('#debugora-prompt');
			const target = page.locator('#debugora-target');
			const generate = page.locator('#debugora-generate');
			const text = page.locator('#debugora-prompt-text');
			const copy = page.locator('#debugora-copy');
			const ready = panel.locator('[data-state="ready"]');
			const capture = async (node, name) => {
				if (options.channel && process.env.DEBUGORA_SITE_CAPTURE) {
					await page.evaluate(() => window.scrollTo(0, 0));
					await node.screenshot({ path: process.env.DEBUGORA_SITE_CAPTURE + '/' + name + '.png' });
				}
			};
			await page.locator('[data-symptom="component_compatibility"]').press('Enter');
			await group.locator(':scope > summary').press('Enter');
			assert((await group.innerText()).includes('requires at least 8.5'));
			assert(await group.getByText('Why it matters').isVisible());
			await group.locator('.debugora-evidence summary').press('Enter');
			await capture(group, 'explanation');
			await group.locator('.debugora-evidence summary').press('Enter');
			await group.locator('.debugora-steps summary').press('Enter');
			assert.equal(await group.locator('li').count(), 3);
			assert((await group.innerText()).includes('staging'));
			await capture(group, 'solution');
			await toggle.press('Enter');
			assert.equal(await target.inputValue(), 'universal');
			assert(await target.evaluate(el => el === document.activeElement));
			assert.equal(requests.length, 0);
			for (const assistant of ['universal', 'chatgpt', 'codex', 'claude', 'claude-code']) {
				await target.selectOption(assistant);
				await generate.press('Enter');
				await ready.waitFor();
				const prompt = await text.inputValue();
				assert(await page.locator('#debugora-edited').isHidden());
				assert(prompt.includes('component_compatibility') && prompt.includes('8.5'));
				assert.equal(prompt.startsWith('Inspect only'), ['codex', 'claude-code'].includes(assistant));
				if (assistant === 'universal') await capture(panel, 'prompt');
			}
			const edit = (await text.inputValue()) + '\nSynthetic local edit <script>';
			await text.fill(edit);
			assert(await page.locator('#debugora-edited').isVisible());
			await target.selectOption('chatgpt');
			await page.locator('#debugora-keep').click();
			assert.equal(await target.inputValue(), 'claude-code');
			assert.equal(await text.inputValue(), edit);
			if (native) {
				await context.grantPermissions(['clipboard-read', 'clipboard-write'], { origin });
				await copy.click();
				await panel.getByText('Prompt copied.').waitFor();
				assert(await text.evaluate(async el => (await navigator.clipboard.readText()).replaceAll('\r\n', '\n') === el.value));
				console.log('PASS native Clipboard API round trip in isolated Chrome Headless Shell', browser.version());
				continue;
			}
			await page.evaluate(() => Object.defineProperty(navigator, 'clipboard', { configurable: true,
				value: { writeText: async value => { window.syntheticCopy = value; } } }));
			await copy.click();
			await panel.getByText('Prompt copied.').waitFor();
			assert.equal(await page.evaluate(() => window.syntheticCopy), edit);
			await page.evaluate(() => { navigator.clipboard.writeText = async () => { throw Error(); }; });
			await copy.click();
			await panel.getByText(/Automatic copying/).waitFor();
			assert(await text.evaluate(el => el.selectionEnd === el.value.length && el.selectionStart === 0));
			await generate.click();
			await page.locator('#debugora-keep').click();
			assert.equal(await text.inputValue(), edit);
			await generate.click();
			await page.locator('#debugora-replace').click();
			await ready.waitFor();
			assert(!(await text.inputValue()).includes('Synthetic local'));
			assert.equal(requests.length, 6);
			for (const form of requests) {
				assert.deepEqual([...form.keys()].sort(), ['_wpnonce', 'action', 'assistant', 'check', 'stamp', 'symptom']);
				assert(!form.toString().includes('Synthetic'));
			}
			if (process.env.DEBUGORA_AXE) {
				await page.addScriptTag({ path: process.env.DEBUGORA_AXE });
				assert.deepEqual(await page.evaluate(async () => (await window.axe.run('.debugora', {
					runOnly: { type: 'tag', values: ['wcag2a', 'wcag2aa', 'wcag21aa'] },
				})).violations.map(({ id, nodes }) => [id, nodes.map(n => n.target)])), []);
			}
			const fits = async () => assert(await page.evaluate(() =>
				document.documentElement.scrollWidth <= innerWidth + 2 &&
				document.querySelector('.debugora').scrollWidth <= document.querySelector('.debugora').clientWidth + 2));
			for (const width of [1440, 1280, 1024, 768, 390, 320]) {
				await page.setViewportSize({ width, height: 1800 });
				await fits();
			}
			await page.evaluate(() => { document.documentElement.dir = 'rtl'; });
			await fits();
			await page.evaluate(() => { document.documentElement.dir = 'ltr'; });
			await text.press('Escape');
			assert(await toggle.evaluate(el => el === document.activeElement));
			await page.setViewportSize({ width: 390, height: 2100 });
			await capture(group, 'mobile-guidance');
			await page.setViewportSize({ width: 1280, height: 1900 });
			await toggle.click();
			// Ignore abort in a test double to verify response identity after a rescan.
			await page.evaluate(() => {
				const send = window.fetch;
				window.fetch = async (url, options) => {
					if (options.body.get('action') !== 'debugora_finding') return send(url, options);
					window.fetch = send;
					const response = await send(url, { ...options, signal: undefined });
					const data = await response.json();
					return { ok: true, json: () => new Promise(resolve => { window.late = () => resolve(data); }) };
				};
			});
			await generate.click();
			await page.waitForFunction(() => window.late);
			await group.locator('.debugora-recheck').click();
			await page.locator('#debugora-compare').waitFor();
			await page.evaluate(() => window.late());
			assert(await panel.isHidden());
			assert.equal(await text.inputValue(), '');
			await group.locator(':scope > summary').click();
			await toggle.click();
			warning(false);
			await generate.click();
			await panel.locator('[data-state="changed"]').waitFor();
			assert.equal(await text.inputValue(), '');
			await group.locator('.debugora-recheck').click();
			await page.locator('.debugora-manual').waitFor();
			assert((await page.locator('.debugora-manual').textContent()).includes('requirements'));
			await page.locator('#debugora-compare').click();
			await page.locator('[data-change="resolved"]').waitFor();
			await capture(page.locator('#debugora-comparison'), 'verification');
			assert.deepEqual(errors, []);
			console.log('PASS', engine.name(), 'guided warning, five targets, edit protection, simulated copy, stale responses, resolution, six widths and RTL');
		} finally {
			warning(false);
			await browser.close();
		}
	}
}
