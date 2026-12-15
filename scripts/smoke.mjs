import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import { createHash, randomBytes } from 'node:crypto';
import assert from 'node:assert/strict';
import { loadConfig } from '@wordpress/env/lib/config';

const zip = process.argv[2] === 'zip';
process.env.WP_ENV_HOME = resolve('.local/wp-env');
const config = await loadConfig(process.cwd(), zip ? '.wp-env.zip.json' : null);
const port = zip ? 18889 : 18887;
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
const fixture = readFileSync('packages/wordpress/tests/fixtures/private.txt', 'utf8');
const path = 'wp-content/debug.log';
const testUser = 'debugora_' + randomBytes(8).toString('hex');

assert.equal(docker('port', web, '80/tcp'), '127.0.0.1:' + port);
assert.equal(wp('option', 'get', 'siteurl'), base);
assert.equal(php("echo file_exists('wp-content/debug.log') || is_link('wp-content/debug.log') ? 'exists' : 'absent';"), 'absent',
	'Refusing to change an existing log. Use a clean isolated site.');
console.log('WordPress', wp('core', 'version'), 'PHP', php('echo PHP_VERSION;'));
if (zip) {
	const version = readFileSync('packages/wordpress/debugora.php', 'utf8').match(/Version: ([0-9.]+)/)[1];
	const archive = resolve('dist/debugora-wordpress-' + version + '.zip');
	assert(!docker('inspect', '-f', '{{range .Mounts}}{{println .Destination}}{{end}}', web).includes('/plugins/debugora'));
	docker('cp', archive, cli + ':/tmp/debugora.zip');
	console.log(wp('plugin', 'install', '/tmp/debugora.zip', '--force', '--activate'));
	const files = docker('exec', web, 'find', 'wp-content/plugins/debugora', '-type', 'f').split('\n');
	assert.equal(files.length, 12);
	for (const file of files) {
		const relative = file.slice('wp-content/plugins/debugora/'.length);
		assert.match(relative, /^(?:(?:admin|includes|languages)\/)?[a-zA-Z0-9-]+(?:\.[a-z]+)?$/);
		const source = relative === 'LICENSE' ? relative : 'packages/wordpress/' + relative;
		const expected = createHash('sha256').update(readFileSync(source)).digest('hex');
		assert.equal(docker('exec', web, 'sha256sum', file).split(' ')[0], expected);
	}
	console.log('PASS installed manifest and checksums');
}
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
	const result = JSON.parse(php("require 'wp-load.php'; $id=" + id + "; $exp=time()+300; $t=WP_Session_Tokens::get_instance($id)->create($exp); echo json_encode([$t,AUTH_COOKIE.'='.wp_generate_auth_cookie($id,$exp,'auth',$t).'; '.LOGGED_IN_COOKIE.'='.wp_generate_auth_cookie($id,$exp,'logged_in',$t)]);"));
	return { id, token: result[0], cookie: result[1] };
}
function request(url, user, form) {
	return fetch(base + url, {
		method: form ? 'POST' : 'GET', redirect: 'manual',
		headers: user ? { cookie: user.cookie } : {},
		body: form ? new URLSearchParams(form) : undefined,
		signal: AbortSignal.timeout(30000),
	});
}
function writeFixture(data) {
	const encoded = Buffer.from(data).toString('base64');
	assert.equal(php("$f=fopen('wp-content/debug.log','xb'); echo fwrite($f,base64_decode('" + encoded + "')); fclose($f);"), String(Buffer.byteLength(data)));
}
function removeFixture(data) {
	const encoded = Buffer.from(data).toString('base64');
	assert.equal(php("if (!is_link('" + path + "') && file_get_contents('" + path + "')===base64_decode('" + encoded + "')) echo unlink('" + path + "');"), '1', 'Log changed, preserving it');
}
let activeFixture;
let subscriber;
let subId;
const admin = session(wp('user', 'get', 'admin', '--field=ID'));
try {
	subId = wp('user', 'create', testUser, testUser + '@example.invalid', '--role=subscriber', '--porcelain');
	subscriber = session(subId);
	assert.equal((await request(dashboard)).status, 302);
	assert.equal((await request(dashboard, subscriber)).status, 403);
	const missing = await request(dashboard, admin);
	assert.equal(missing.status, 200);
	assert((await missing.text()).includes('No standard debug.log found.'));
	writeFixture('');
	activeFixture = '';
	assert((await (await request(dashboard, admin)).text()).includes('The log is empty.'));
	removeFixture(activeFixture);
	activeFixture = undefined;
	console.log('PASS missing, empty, anonymous and subscriber access');

	writeFixture(fixture);
	activeFixture = fixture;
	const response = await request(dashboard, admin);
	assert.equal(response.status, 200);
	assert.match(response.headers.get('cache-control'), /no-store/);
	const html = await response.text();
	assert(html.includes('&lt;script&gt;alert(') && !html.includes('<script>alert("synthetic")'));
	assert(html.includes('data-source="plugin"') && html.includes('data-severity="fatal"'));
	assert(html.includes('debugora/admin/admin.js') && html.includes('debugora/admin/admin.css'));
	const preview = html.match(/id="debugora-preview">([^<]*)<\/pre>/)?.[1];
	assert(preview && preview.includes('fatal | inferred plugin | 1'));
	assert(!/secret|example|synthetic|password|192\.0|private|token|\/srv/i.test(preview));
	const form = { action: 'debugora_export' };
	const exportForm = html.slice(html.indexOf('id="debugora-preview"'));
	for (const key of ['debugora_time', 'debugora_hash', '_wpnonce']) {
		form[key] = exportForm.match(new RegExp('name="' + key + '" value="([^"]+)"'))?.[1];
		assert(form[key]);
	}
	assert.equal((await request(endpoint, subscriber, form)).status, 403);
	assert((await request(endpoint, null, form)).status >= 400);
	assert.equal((await request(endpoint, admin, { ...form, _wpnonce: 'invalid' })).status, 403);
	const download = await request(endpoint, admin, form);
	assert.equal(download.status, 200);
	assert.match(download.headers.get('content-type'), /^text\/plain/);
	assert.match(download.headers.get('content-disposition'), /attachment/);
	assert.match(download.headers.get('cache-control'), /private.*no-store/);
	assert.equal(await download.text(), preview);
	removeFixture(activeFixture);
	activeFixture = undefined;
	writeFixture("Notice: changed\n");
	activeFixture = "Notice: changed\n";
	assert.equal((await request(endpoint, admin, form)).status, 409);
	console.log('PASS dashboard, escaping, private headers, export authorization, nonce, allowlist, preview equivalence and stale rejection');
} finally {
	for (const user of [admin, subscriber].filter(Boolean)) {
		assert.match(user.token, /^[a-zA-Z0-9]+$/);
		php("require 'wp-load.php'; WP_Session_Tokens::get_instance(" + user.id + ")->destroy('" + user.token + "');");
	}
	if (subId && wp('user', 'get', subId, '--field=user_login') === testUser) wp('user', 'delete', subId, '--yes');
	if (activeFixture !== undefined) removeFixture(activeFixture);
}
