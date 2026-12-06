import { execFileSync } from 'node:child_process';
import concurrently from 'concurrently';

const ssr = process.argv.includes('--ssr');
const hasPcntl = execFileSync('php', ['-r', "echo function_exists('pcntl_fork') ? '1' : '0';"], { encoding: 'utf8' }).trim() === '1';
// Keep the PHP runtime environment when Laravel starts the server on Windows.
const serverCommand = process.platform === 'win32' ? 'php artisan serve --no-reload' : 'php artisan serve';

const commands = [
    { name: 'server', command: serverCommand, prefixColor: '#93c5fd' },
    { name: 'queue', command: ssr ? 'php artisan queue:listen --tries=1' : 'php artisan queue:listen --tries=1 --timeout=0', prefixColor: '#c4b5fd' },
];

if (hasPcntl) {
    commands.push({ name: 'logs', command: 'php artisan pail --timeout=0', prefixColor: '#fb7185' });
}

commands.push({
    name: ssr ? 'ssr' : 'vite',
    command: ssr ? 'php artisan inertia:start-ssr' : 'npm run dev',
    prefixColor: '#fdba74',
});

const { result } = concurrently(commands, { killOthersOn: ['success', 'failure'] });
await result.catch(() => {
    process.exitCode = 1;
});
