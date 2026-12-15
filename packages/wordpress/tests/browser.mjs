// Optional local regression suite. Resolve Playwright from an isolated NODE_PATH.
import { createRequire } from 'node:module';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';

const { chromium, firefox } = createRequire(import.meta.url)('playwright');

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
			const group = page.locator('details[data-severity="fatal"]');
			const show = group.getByRole('button', { name: 'Show unmasked details' });
			const hide = group.getByRole('button', { name: 'Return to masked view' });
			const output = group.locator('pre');
			const preview = page.locator('#debugora-preview');
			const original = await preview.textContent();
			assert(!leaks.test(original));
			await page.getByText(/Masking is best-effort/).waitFor();
			for (const width of [320, 375, 768, 1024, 1440]) {
				await page.setViewportSize({ width, height: 820 });
				await fits();
				await search.fill('zxCanary');
				await page.locator('#debugora-none').waitFor();
				await search.fill('broken callback');
				await severity.selectOption('warning');
				assert.equal(await page.locator('.debugora details:visible').count(), 0);
				await severity.selectOption('fatal');
				await source.selectOption('plugin');
				assert.equal(await page.locator('.debugora details:visible').count(), 0);
				await source.selectOption('theme');
				assert.equal(await page.locator('.debugora details:visible').count(), 1);
				assert.equal(await preview.textContent(), original);
				await source.focus();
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
				await summary.press('Enter');
				await search.fill('');
				await severity.selectOption('');
				await source.selectOption('');
			}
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
			await page.route('**/admin-post.php', route => route.fulfill({ status: 409, body: '' }));
			await show.click();
			await group.getByText(/Details unavailable/).waitFor();
			await clean();
			assert.deepEqual(errors, []);
			console.log('PASS', engine.name(), browser.version(), 'five widths, keyboard, filters, DOM, disclosure, reset, failure and download');
		} finally {
			await browser.close();
		}
	}
}
