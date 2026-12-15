import { execFileSync } from 'node:child_process';
import { mkdirSync, writeFileSync, existsSync } from 'node:fs';
import { resolve } from 'node:path';
import { loadConfig } from '@wordpress/env/lib/config';

const command = process.argv[2];
if (!['start', 'stop'].includes(command)) throw Error('Expected start or stop');
const zip = process.argv[3] === 'zip';
const custom = zip ? '.wp-env.zip.json' : null;
if (existsSync(zip ? '.wp-env.zip.override.json' : '.wp-env.override.json')) throw Error('Review local overrides before using the isolated environment');
for (const key of Object.keys(process.env)) {
	if (/^(WP_ENV_|COMPOSE_)/i.test(key)) delete process.env[key];
}
process.env.WP_ENV_HOME = resolve('.local/wp-env');
const config = await loadConfig(process.cwd(), custom);
const { port, mysqlPort, phpmyadmin } = config.env.development;
if (config.testsEnvironment || phpmyadmin || !port || !mysqlPort) throw Error('Unexpected wp-env services');

// wp-env needs numeric ports. Give only Compose the host-qualified mappings.
mkdirSync('.local', { recursive: true });
process.env.COMPOSE_ENV_FILES = resolve(zip ? '.local/zip-ports.env' : '.local/ports.env');
writeFileSync(process.env.COMPOSE_ENV_FILES, `WP_ENV_PORT=127.0.0.1:${port}\nWP_ENV_MYSQL_PORT=127.0.0.1:${mysqlPort}\n`);
const run = (action) => execFileSync(process.execPath, ['node_modules/@wordpress/env/bin/wp-env', action, ...(custom ? ['--config', custom] : [])], { stdio: 'inherit' });
if (command === 'start') {
	const probe = 'services:\n  probe:\n    image: wordpress\n    ports:\n      - "${WP_ENV_PORT}:80"\n      - "${WP_ENV_MYSQL_PORT}:3306"\n';
	const result = execFileSync('docker', ['compose', '-f', '-', 'config', '--format', 'json'], { input: probe });
	const bindings = JSON.parse(result).services.probe.ports;
	if (bindings.length !== 2 || bindings.some(p => p.host_ip !== '127.0.0.1')) throw Error('Loopback preflight failed');
}
run(command);
if (command === 'start') {
	try {
		const output = execFileSync('docker', ['compose', '-f', config.dockerComposeConfigPath, 'ps', '--format', 'json'], { encoding: 'utf8' });
		const rows = output.trim().split('\n').map(line => JSON.parse(line)).flat();
		const published = rows.flatMap(row => row.Publishers ?? []).filter(p => p.PublishedPort);
		if (published.length !== 2 || published.some(p => p.URL !== '127.0.0.1')) throw Error('Unexpected Docker port exposure');
		console.log(published);
	} catch (error) {
		run('stop');
		throw error;
	}
}
