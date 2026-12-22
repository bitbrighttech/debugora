import { execFileSync } from 'node:child_process';
import { readFileSync, realpathSync, writeFileSync } from 'node:fs';
import { dirname, resolve } from 'node:path';
import { createHash, randomBytes } from 'node:crypto';
import assert from 'node:assert/strict';
import { loadConfig } from '@wordpress/env/lib/config';

const zip = process.argv[2] === 'zip';
process.env.WP_ENV_HOME = resolve('.local/wp-env');
const config = await loadConfig(process.cwd(), zip ? '.wp-env.zip.json' : null);
const port = config.env.development.port;
assert(Number.isInteger(port) && port > 1024);
const base = 'http://localhost:' + port;
const dashboard = '/wp-admin/tools.php?page=debugora';
const endpoint = '/wp-admin/admin-post.php';
const docker = (...args) => execFileSync('docker', args, { encoding: 'utf8' }).trim();
const service = name => {
	const id = docker('compose', '-f', config.dockerComposeConfigPath, 'ps', '-q', name);
	assert.match(id, /^[a-f0-9]{12,64}$/);
	return id;
};
const web = service('wordpress');
const cli = service('cli');
const wp = (...args) => docker('exec', cli, 'wp', ...args);
const php = code => docker('exec', '-u', '1000', web, 'php', '-r', code);
const fixture = Buffer.concat([
	readFileSync('packages/wordpress/tests/fixtures/canaries.txt'),
	Buffer.from('Notice: zxCanaryInvalid\xff\nNotice: zxCanaryControl\x01\n', 'latin1'),
	Buffer.from('Notice: zxCanaryNull\0\nWarning: zxCanaryVertical\v\r\n'),
	Buffer.from('Notice: Repeated browser fixture\n'.repeat(3)),
	Buffer.from('Warning: Undefined array key "layout" in /srv/wp-content/themes/demo/functions.php:42\n'.repeat(2)),
	Buffer.from('Warning: zxCanaryCut' + 'a'.repeat(4200) + '\nWarning: ' + 'b'.repeat(900) + '\n'),
]);
const path = 'wp-content/debug.log';
const testUser = 'debugora_' + randomBytes(8).toString('hex');
const version = readFileSync('packages/wordpress/debugora.php', 'utf8').match(/Version: ([0-9.]+)/)[1];

assert.equal(docker('port', web, '80/tcp'), '127.0.0.1:' + port);
assert.equal(wp('option', 'get', 'siteurl'), base);
assert.equal(php("echo file_exists('wp-content/debug.log') || is_link('wp-content/debug.log') ? 'exists' : 'absent';"), 'absent',
	'Refusing to change an existing log. Use a clean isolated site.');
console.log('WordPress', wp('core', 'version'), 'PHP', php('echo PHP_VERSION;'));
if (zip) {
	const archive = resolve('dist/debugora-wordpress-' + version + '.zip');
	assert(!docker('inspect', '-f', '{{range .Mounts}}{{println .Destination}}{{end}}', web).includes('/plugins/debugora'));
	docker('cp', archive, cli + ':/tmp/debugora.zip');
	const installed = php("echo is_dir('wp-content/plugins/debugora') ? 'yes' : 'no';");
	console.log(installed === 'yes' ? 'Replacing previous build' : 'Clean installation');
	console.log(wp('plugin', 'install', '/tmp/debugora.zip', ...(installed === 'yes' ? ['--force'] : []), '--activate'));
	const files = docker('exec', web, 'find', 'wp-content/plugins/debugora', '-type', 'f').split('\n');
	assert.equal(files.length, 24);
	for (const file of files) {
		const relative = file.slice('wp-content/plugins/debugora/'.length);
		assert.match(relative, /^(?:(?:admin|includes|languages)\/)?[a-zA-Z0-9-]+(?:\.[a-z]+)?$/);
		const source = relative === 'LICENSE' ? relative : 'packages/wordpress/' + relative;
		const expected = createHash('sha256').update(readFileSync(source)).digest('hex');
		assert.equal(docker('exec', web, 'sha256sum', file).split(' ')[0], expected);
	}
	console.log('PASS installed manifest and checksums');
}
assert.equal(wp('plugin', 'get', 'debugora', '--field=version'), version);
wp('plugin', 'is-active', 'debugora');
wp('plugin', 'deactivate', 'debugora');
try {
	assert.equal(wp('plugin', 'get', 'debugora', '--field=status'), 'inactive');
} finally {
	wp('plugin', 'activate', 'debugora');
}
wp('plugin', 'is-active', 'debugora');
console.log('PASS activation and deactivation');

// Issue short-lived local test sessions without printing credentials.
function session(id) {
	assert.match(id, /^\d+$/);
	const result = JSON.parse(php("require 'wp-load.php'; $id=" + id + "; $exp=time()+600; $t=WP_Session_Tokens::get_instance($id)->create($exp); echo json_encode([$t,AUTH_COOKIE.'='.wp_generate_auth_cookie($id,$exp,'auth',$t).'; '.LOGGED_IN_COOKIE.'='.wp_generate_auth_cookie($id,$exp,'logged_in',$t)]);"));
	return { id, token: result[0], cookie: result[1] };
}
function request(url, user, form, accept = '*/*') {
	return fetch(base + url, {
		method: form ? 'POST' : 'GET', redirect: 'manual',
		headers: user ? { cookie: user.cookie, accept } : { accept },
		body: form ? new URLSearchParams(form) : undefined,
		signal: AbortSignal.timeout(30000),
	});
}
function writeFixture(data) {
	const encoded = Buffer.from(data).toString('base64');
	// Fix mtime on our new fixture so metadata alone cannot detect a content change.
	assert.equal(php("$p='wp-content/debug.log'; $f=fopen($p,'xb'); if (!$f) exit(1); $n=fwrite($f,base64_decode('" + encoded + "')); fclose($f); if (touch($p,1767225600)) echo $n;"), String(Buffer.byteLength(data)));
}
function removeFixture(data) {
	const encoded = Buffer.from(data).toString('base64');
	assert.equal(php("if (!is_link('" + path + "') && file_get_contents('" + path + "')===base64_decode('" + encoded + "')) echo unlink('" + path + "');"), '1', 'Log changed, preserving it');
}
let activeFixture;
let subscriber;
let subId;
let roleCreated = false;
const leaks = /zxCanary|192\.0\.2\.193|2001:db8:ff|555-0198|eyJhbGci|example\.invalid/i;
function clean(text) {
	assert(!leaks.test(text), 'Unexpected fixture value in response');
}
function formFor(html, action) {
	const form = { action };
	for (const key of ['debugora_snapshot', 'debugora_selection', '_wpnonce']) {
		form[key] = html.match(new RegExp('name="' + key + '" value="([^"]+)"'))?.[1];
		assert(form[key]);
	}
	return form;
}
function previewFor(html) {
	return html.match(/<pre\b[^>]*\bid="debugora-preview"[^>]*>([^<]*)<\/pre>/)?.[1];
}
function promptFor(html) {
	const row = html.split('data-severity="fatal"')[1].split('</details>')[0];
	return { ...formFor(row, 'debugora_prompt'), _wpnonce: row.match(/data-nonce="([^"]+)"/)[1], debugora_target: 'universal' };
}
function privateResponse(response) {
	assert.equal(response.status, 200);
	assert.match(response.headers.get('cache-control'), /private.*no-store/);
	clean(JSON.stringify([...response.headers]));
}
async function denied(response, status) {
	assert.equal(response.status, status);
	const body = await response.text();
	clean(body);
	assert(!body.includes('debugora-preview') && !body.includes('Sample occurrences'));
}
// Reproduce WordPress's expired (two ticks old) nonce for this synthetic session.
function expired(form, user) {
	const action = form.action === 'debugora_scan' ? form.action : [form.action, form.debugora_snapshot, form.debugora_selection].join('_');
	assert.match(action, /^[a-z0-9_]+$/);
	assert.match(user.token, /^[a-zA-Z0-9]+$/);
	return php("require 'wp-load.php'; echo substr(wp_hash((wp_nonce_tick()-2).'|" + action + "|" + user.id + "|" + user.token + "','nonce'),-12,10);");
}
const admin = session(wp('user', 'get', 'admin', '--field=ID'));
function scanForm(html) {
	const _wpnonce = html.split('id="debugora-scan"')[1].split('</form>')[0].match(/name="_wpnonce" value="(\w+)"/)[1];
	return { action: 'debugora_scan', _wpnonce };
}
async function scan(user, fields) {
	const response = await request(endpoint, user, fields, 'application/json');
	privateResponse(response);
	assert.equal(response.headers.get('x-content-type-options'), 'nosniff');
	const body = await response.text();
	clean(body);
	assert(Buffer.byteLength(body) <= 65536);
	assert(!/\/var\/|wp-content|localhost|Broken callback|password|Cookie|<script/i.test(body));
	const { success, data } = JSON.parse(body);
	assert(success && /^[a-f0-9]+$/.test(data.token));
	if (!scan.measured && !fields.baseline) {
		console.log('Scan response and baseline bytes', Buffer.byteLength(body), data.token.length);
		scan.measured = true;
	}
	const rows = Object.values(data.rows);
	assert.equal(rows.length, 12);
	for (const [status, count] of Object.entries(data.counts)) assert.equal(rows.filter(row => row.status === status).length, count);
	for (const id of ['rest.availability', 'loopback.availability']) {
		assert.equal(data.rows[id].status, 'unavailable');
		assert.equal(data.rows[id].delegated, true);
	}
	assert(data.rows['upload.limits'].facts.some(([label]) => label === 'WordPress upload limit'));
	return data;
}
async function browser(state) {
	if (process.argv.includes('--browser')) {
		const { checkBrowser } = await import('../packages/wordpress/tests/browser.mjs');
		await checkBrowser(base + dashboard, admin.cookie, leaks, state);
	}
}

// Opt in only on a disposable copy. Keep the installed ZIP intact by varying the test theme.
async function findingChecks(start) {
	let file;
	if (zip) {
		assert.equal(port, 19401);
		assert(realpathSync('.').replaceAll('\\', '/').endsWith('/.local/phase6e/stable'));
		assert.equal(wp('option', 'get', 'stylesheet'), 'ipsum');
		const theme = resolve(dirname(config.dockerComposeConfigPath), 'WordPress/wp-content/themes/ipsum/style.css');
		assert.equal(realpathSync(theme), theme);
		assert(theme.startsWith(resolve('.local/wp-env') + (process.platform === 'win32' ? '\\' : '/')));
		file = theme;
	} else {
		file = realpathSync('packages/wordpress/debugora.php');
		assert(file.replaceAll('\\', '/').endsWith('/.local/phase6d/packages/wordpress/debugora.php'));
		assert.equal(port, 19331);
	}
	const original = readFileSync(file, 'utf8');
	const minimum = zip ? 'Requires PHP: 7.4' : 'Requires PHP: 8.3';
	const warning = original.replace(minimum, 'Requires PHP: 8.5');
	const changed = original.replace(minimum, 'Requires PHP: 8.6');
	assert.notEqual(warning, original);
	let expected = original;
	const set = value => {
		assert.equal(readFileSync(file, 'utf8'), expected, 'Unexpected fixture change');
		writeFileSync(file, value);
		expected = value;
	};
	try {
		set(warning);
		const first = await scan(admin, start);
		const row = first.rows['components.minimums'];
		assert.equal(row.status, 'warning');
		assert(row.guide.meaning.includes('8.5') && row.guide.steps.length);
		assert(!first.rows['rest.availability'].prompt);
		const post = { action: 'debugora_finding', ...row.prompt, assistant: 'universal', symptom: 'component_compatibility' };
		const durations = [];
		for (const assistant of ['universal', 'chatgpt', 'codex', 'claude', 'claude-code']) {
			const t = performance.now();
			const response = await request(endpoint, admin, { ...post, assistant });
			privateResponse(response);
			const raw = await response.text();
			durations.push([Math.round(performance.now() - t), Buffer.byteLength(raw)]);
			const { success, data } = JSON.parse(raw);
			assert(success && Buffer.byteLength(data) <= 8192);
			clean(data);
			assert(!/localhost|wp-content|debug\.log|nonce|cookie|password|token|\/var\//i.test(data));
			assert(data.startsWith(['codex', 'claude-code'].includes(assistant) ? 'Inspect only' : 'Advise a WordPress'));
			const context = JSON.parse(data.split('Diagnostic data (JSON):\n')[1]);
			assert.equal(context.observations.required.php, '8.5');
			assert.equal(context.reported_symptom, post.symptom);
		}
		console.log('Finding POST [ms, response bytes]', durations);
		await denied(await request(endpoint, null, post), 400);
		await denied(await request(endpoint, subscriber, post), 403);
		await denied(await request(endpoint + '?action=debugora_finding', admin), 405);
		const { _wpnonce, ...withoutNonce } = post;
		await denied(await request(endpoint, admin, withoutNonce), 403);
		for (const patch of [{ check: 'upload.limits' }, { check: 'components.minimums!' }, { _wpnonce: start._wpnonce },
			{ stamp: post.stamp + 'a' }, { _wpnonce: 'invalid' }, { _wpnonce: post._wpnonce + ' ' }]) {
			await denied(await request(endpoint, admin, { ...post, ...patch }), 403);
		}
		for (const patch of [{ assistant: 'Codex' }, { assistant: 'other' }, { assistant: 'codex!' }, { symptom: 'component_compatibility!' }, { symptom: 'editor' }, { evidence: 'zxCanary' }, { symptom: 'a'.repeat(1100) }]) {
			await denied(await request(endpoint, admin, { ...post, ...patch }), 400);
		}
		assert.match(admin.token, /^[a-zA-Z0-9]+$/);
		assert.match(post.stamp, /^\d{10}\.[a-f0-9]{64}$/);
		const [expiredNonce, expiredStamp, foreign] = JSON.parse(php(`require 'wp-load.php';
			$token='${admin.token}'; $id=${admin.id}; $stamp='${post.stamp}';
			$pair=static function($value,$age=0) use ($token,$id) {
				return ['stamp'=>$value,'_wpnonce'=>substr(wp_hash((wp_nonce_tick()-$age).'|debugora_finding_components.minimums_'.$value.'|'.$id.'|'.$token,'nonce'),-12,10)];
			};
			$old=(time()-1801).substr($stamp,10);
			$other=time().'.'.hash_hmac('sha256','synthetic foreign reference',wp_salt('nonce'));
			echo json_encode([$pair($stamp,2),$pair($old),$pair($other)]);`));
		await denied(await request(endpoint, admin, { ...post, ...expiredNonce }), 403);
		for (const patch of [expiredStamp, foreign]) await denied(await request(endpoint, admin, { ...post, ...patch }), 409);
		set(changed);
		await denied(await request(endpoint, admin, post), 409);
		set(original);
		await denied(await request(endpoint, admin, post), 409);
		if (process.argv.includes('--browser')) {
			const { checkGuidance } = await import('../packages/wordpress/tests/findings.mjs');
			await checkGuidance(base + dashboard, admin.cookie, enabled => set(enabled ? warning : original));
		}
		console.log('PASS finding authorization, integrity, changed and resolved evidence, all profiles');
		return post;
	} finally {
		if (expected !== original) set(original);
	}
}
try {
	subId = wp('user', 'create', testUser, testUser + '@example.invalid', '--role=subscriber', '--porcelain');
	subscriber = session(subId);
	assert.equal((await request(dashboard)).status, 302);
	assert.equal((await request(dashboard, subscriber)).status, 403);
	const missing = await request(dashboard, admin);
	assert.equal(missing.status, 200);
	const first = await missing.text();
	assert(first.includes('No standard debug.log found.'));
	const neutral = 'No debug log is available. You can still use Website Diagnostics to check your website.';
	assert(first.includes(neutral));
	assert(first.includes('WP_DEBUG_DISPLAY'));
	assert.equal(first.includes('With WP_DEBUG off'), !config.env.development.config.WP_DEBUG);
	for (const path of ['/', '/wp-admin/index.php']) {
		const page = await request(path, admin);
		assert.equal(page.status, 200);
		const html = await page.text();
		const menu = '/plugins/debugora/admin/menu.css?ver=' + version;
		assert.equal(html.includes(menu), path === '/wp-admin/index.php');
		assert(!html.replace(menu, '').includes('/plugins/debugora/admin/'));
	}
	for (const asset of ['admin.js', 'scan.js', 'admin.css', 'menu.css']) {
		const url = '/wp-content/plugins/debugora/admin/' + asset + '?ver=' + version;
		assert(first.includes(url));
		const response = await request(url);
		assert.equal(response.status, 200);
		assert.deepEqual(Buffer.from(await response.arrayBuffer()), readFileSync('packages/wordpress/admin/' + asset));
	}
	for (const asset of ['debugora-logo.svg', 'debugora-menu-icon.svg']) {
		const response = await request('/wp-content/plugins/debugora/admin/' + asset);
		assert.equal(response.status, 200);
		assert.match(response.headers.get('content-type'), /^image\/svg\+xml/);
		const svg = await response.text();
		assert.equal(svg, readFileSync('packages/wordpress/admin/' + asset, 'utf8'));
		assert.match(svg, /^<svg xmlns="http:\/\/www\.w3\.org\/2000\/svg" viewBox="0 0 512 512">(?:<path d="[MmLlHhVvCcSsQqTtAaZz0-9., -]+" fill="#[0-9a-f]+"\/>){2}<\/svg>\s*$/);
	}
	const start = scanForm(first);
	const finding = process.argv.includes('--findings') ? await findingChecks(start) : null;
	await denied(await request(endpoint, null, start), 400);
	await denied(await request(endpoint, subscriber, start), 403);
	await denied(await request(endpoint + '?action=debugora_scan', admin), 405);
	await denied(await request(endpoint, admin, { action: start.action }), 403);
	for (const _wpnonce of ['wrong', start._wpnonce + ' ', expired(start, admin)]) await denied(await request(endpoint, admin, { ...start, _wpnonce }), 403);
	await denied(await request(endpoint, admin, { ...start, check: 'database.connection' }), 400);
	const durations = [];
	let result;
	for (let i = 0; i < 7; ++i) {
		const t = performance.now();
		result = await scan(admin, start);
		durations.push(Math.round(performance.now() - t));
	}
	console.log('Scan HTTP round trips in ms', durations.sort((a, b) => a - b));
	assert.equal(result.changes, null);
	const compare = { ...start, baseline: result.token };
	const next = await scan(admin, compare);
	assert.equal(next.changes['rest.availability'].change, 'not_comparable');
	assert.equal(next.changes['debug.configuration'].change, 'unchanged');
	for (const baseline of ['', result.token + 'ff', 'f'.repeat(65538)]) {
		await denied(await request(endpoint, admin, { ...start, baseline }), 409);
	}
	const fallback = await request(endpoint, admin, start);
	privateResponse(fallback);
	assert.match(await fallback.text(), /Return to Debugora/);
	console.log('PASS protected scan, no-script fallback, baseline, malformed fields and expired nonce');
	await browser(neutral);
	writeFixture('Synthetic unreadable log');
	activeFixture = 'Synthetic unreadable log';
	try {
		assert.equal(php("echo chmod('wp-content/debug.log',0000);"), '1');
		assert((await (await request(dashboard, admin)).text()).includes('Log cannot be read'));
		await scan(admin, start);
		await browser('Log cannot be read');
	} finally {
		assert.equal(php("echo chmod('wp-content/debug.log',0644);"), '1');
	}
	removeFixture(activeFixture);
	activeFixture = undefined;
	writeFixture('');
	activeFixture = '';
	const empty = await (await request(dashboard, admin)).text();
	assert(empty.includes('The log is empty.'));
	assert(empty.includes('Website Diagnostics works without log entries.'));
	await browser('The log is empty.');
	removeFixture(activeFixture);
	activeFixture = undefined;
	console.log('PASS missing, empty, anonymous and subscriber access');

	writeFixture(fixture);
	activeFixture = fixture;
	const response = await request(dashboard + '&path=ignored&file=../other', admin);
	privateResponse(response);
	const html = await response.text();
	await scan(admin, scanForm(html));
	clean(html);
	assert(html.includes('Version ' + version));
	assert(html.includes('&lt;script&gt;alert(') && !html.includes('<script>alert("synthetic")'));
	assert(html.includes('&lt;svg onload=') && !html.includes('<img src=x'));
	assert(html.includes('[EMAIL HIDDEN]') && html.includes('[MESSAGE HIDDEN]') && html.includes('[PASSWORD HIDDEN]'));
	assert(html.includes('data-source="plugin"') && html.includes('data-severity="fatal"'));
	assert(html.includes('debugora/admin/admin.js') && html.includes('debugora/admin/admin.css'));
	clean(await (await request('/wp-content/plugins/debugora/admin/admin.js')).text());
	await denied(await request(dashboard, subscriber), 403);
	await denied(await request(dashboard), 302);
	const preview = previewFor(html);
	assert(preview?.startsWith('Debugora ' + version + '\n') && preview.includes('fatal | inferred theme | 1'));
	assert(!/secret|example|synthetic|password|192\.0|private|token|\/srv|Broken|\.php|alert|[a-f0-9]{64}/i.test(preview));
	const form = formFor(html.slice(html.indexOf('id="debugora-preview"')), 'debugora_export');
	assert.equal(form.debugora_selection.split('_')[1], createHash('sha256').update(preview).digest('hex'));
	const reveal = formFor(html.split('data-severity="fatal"')[1], 'debugora_reveal');
	const prompt = promptFor(html);
	assert(!html.includes('Diagnostic data (JSON)'));
	for (const post of [form, reveal, prompt]) {
		await denied(await request(endpoint, subscriber, post), 403);
		await denied(await request(endpoint, null, post), 400);
		await denied(await request(endpoint + '?action=' + post.action, admin), 405);
		const { _wpnonce, ...missingNonce } = post;
		await denied(await request(endpoint, admin, missingNonce), 403);
		for (const nonce of ['invalid', expired(post, admin)]) {
			await denied(await request(endpoint, admin, { ...post, _wpnonce: nonce }), 403);
		}
		await denied(await request(endpoint, admin, { ...post, debugora_selection: '99' }), 403);
		await denied(await request(endpoint, admin, { ...post, debugora_snapshot: '0'.repeat(64) }), 403);
	}
	for (const target of ['chatgpt', 'codex', 'claude', 'claude-code', 'universal']) {
		const generated = await request(endpoint, admin, { ...prompt, debugora_target: target, message: 'zxCanary', severity: 'notice', wordpress: '99.9' });
		privateResponse(generated);
		assert.equal(generated.headers.get('x-content-type-options'), 'nosniff');
		const { success, data } = await generated.json();
		assert(success && Buffer.byteLength(data) <= 8192);
		clean(data);
		assert(!/script|alert|Broken|99\.9|Stack trace/i.test(data));
		assert(data.startsWith(['codex', 'claude-code'].includes(target) ? 'Inspect only' : 'Explain this'));
		const fields = JSON.parse(data.split('Diagnostic data (JSON):\n')[1]);
		assert.equal(fields.severity, 'fatal');
		assert.equal(fields.inferred_source, 'theme');
		assert.equal(fields.line, 17);
		assert.equal(fields.debugora, version);
	}
	const { debugora_target, ...missingTarget } = prompt;
	await denied(await request(endpoint, admin, missingTarget), 400);
	for (const value of ['', 'Codex', 'codex!', 'other', 'codex ']) {
		await denied(await request(endpoint, admin, { ...prompt, debugora_target: value }), 400);
	}
	for (const value of ['-1', '100', '00', prompt.debugora_selection + ' ']) {
		await denied(await request(endpoint, admin, { ...prompt, debugora_selection: value }), 403);
	}
	await denied(await request(endpoint, admin, { ...prompt, _wpnonce: reveal._wpnonce }), 403);
	await denied(await request(endpoint, admin, { ...reveal, _wpnonce: prompt._wpnonce }), 403);
	console.log('PASS prompt profiles, bounded masked JSON, invalid selectors and nonce separation');
	const raw = await request(endpoint, admin, reveal);
	privateResponse(raw);
	assert.match(raw.headers.get('content-type'), /^application\/json/);
	assert.equal(raw.headers.get('x-content-type-options'), 'nosniff');
	const details = (await raw.json()).data;
	assert.equal(details.length, 3);
	assert(details[0].includes('<script>') && details[1].includes('zxCanaryWindows') && details[2].includes('zxCanaryTrace'));
	assert(!/zxCanary(?:KeyBody|Pass|Mail|Linux|Multiline)/.test(details.join('')));
	clean(await (await request(dashboard, admin)).text());
	const download = await request(endpoint, admin, form);
	privateResponse(download);
	assert.match(download.headers.get('content-type'), /^text\/plain/);
	assert.equal(download.headers.get('content-disposition'), 'attachment; filename="debugora-report.txt"');
	assert.equal(download.headers.get('x-content-type-options'), 'nosniff');
	assert.equal(await download.text(), preview);
	await browser('ready');
	console.log('PASS masking, response source, escaping, action authorization, session nonces, bounded reveal and exact preview download');

	wp('role', 'create', testUser, 'Synthetic diagnostics');
	roleCreated = true;
	wp('cap', 'add', testUser, 'read', 'manage_options');
	wp('user', 'set-role', subId, testUser);
	const custom = await request(dashboard, subscriber);
	privateResponse(custom);
	const page = await custom.text();
	const customScan = scanForm(page);
	if (finding) await denied(await request(endpoint, subscriber, finding), 403);
	await scan(subscriber, customScan);
	await denied(await request(endpoint, subscriber, { ...customScan, baseline: result.token }), 409);
	clean(page);
	await denied(await request(endpoint, subscriber, reveal), 403);
	await denied(await request(endpoint, subscriber, prompt), 403);
	privateResponse(await request(endpoint, subscriber, promptFor(page)));
	privateResponse(await request(endpoint, subscriber, formFor(page.split('data-severity="fatal"')[1], 'debugora_reveal')));
	privateResponse(await request(endpoint, subscriber, formFor(page.slice(page.indexOf('id="debugora-preview"')), 'debugora_export')));
	wp('cap', 'remove', testUser, 'manage_options');
	await denied(await request(endpoint, subscriber, customScan), 403);
	await denied(await request(endpoint, subscriber, promptFor(page)), 403);
	await denied(await request(dashboard, subscriber), 403);
	await denied(await request(endpoint, subscriber, formFor(page.split('data-severity="fatal"')[1], 'debugora_reveal')), 403);
	await denied(await request(endpoint, subscriber, formFor(page.slice(page.indexOf('id="debugora-preview"')), 'debugora_export')), 403);
	console.log('PASS custom role, session isolation and capability revocation');
	removeFixture(activeFixture);
	activeFixture = undefined;
	const changed = Buffer.from(fixture);
	const offset = changed.indexOf('zxCanaryPass');
	assert(offset > 0);
	changed[offset] = 88;
	writeFixture(changed);
	activeFixture = changed;
	const fresh = await (await request(dashboard, admin)).text();
	const normalizeTime = report => report.replace(/^Analysis UTC .*$/m, '');
	assert.equal(normalizeTime(previewFor(fresh)), normalizeTime(preview));
	assert.notEqual(formFor(fresh, 'debugora_reveal').debugora_snapshot, reveal.debugora_snapshot);
	for (const post of [form, reveal, prompt]) await denied(await request(endpoint, admin, post), 409);
	console.log('PASS changed content with unchanged size, mtime and diagnostic metadata rejects all actions');
} finally {
	for (const user of [admin, subscriber].filter(Boolean)) {
		assert.match(user.token, /^[a-zA-Z0-9]+$/);
		php("require 'wp-load.php'; WP_Session_Tokens::get_instance(" + user.id + ")->destroy('" + user.token + "');");
	}
	if (subId && wp('user', 'get', subId, '--field=user_login') === testUser) wp('user', 'delete', subId, '--yes');
	if (roleCreated) wp('role', 'delete', testUser);
	if (activeFixture !== undefined) removeFixture(activeFixture);
}
