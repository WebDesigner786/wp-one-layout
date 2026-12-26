// Starts a throwaway local WordPress with WordPress Playground CLI (PHP in WebAssembly, SQLite).
import { spawn } from 'node:child_process';
import { createServer } from 'node:net';
import { mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

export const root = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const cli = join(root, 'node_modules', '@wp-playground', 'cli', 'wp-playground.js');
const themeDir = join(root, 'theme', 'thornlake');

export function freePort() {
  return new Promise((done, fail) => {
    const probe = createServer().on('error', fail);
    probe.listen(0, '127.0.0.1', () => {
      const { port } = probe.address();
      probe.close(() => done(port));
    });
  });
}

// blueprint.json is written for playground.wordpress.net, where the theme comes from GitHub.
// Locally the theme folder is mounted, so only that one step is swapped for "activate".
export function localBlueprint() {
  const blueprint = JSON.parse(readFileSync(join(root, 'blueprint.json'), 'utf8'));
  delete blueprint.login; // Visitors stay logged out locally; the admin login is printed by npm start.
  blueprint.steps = blueprint.steps.map((step) =>
    step.step === 'installTheme' ? { step: 'activateTheme', themeFolderName: 'thornlake' } : step,
  );
  return blueprint;
}

export async function startPlayground({ port, testPlugin, echo = false } = {}) {
  port ??= await freePort();
  const temp = mkdtempSync(join(tmpdir(), 'thornlake-'));
  const blueprintFile = join(temp, 'blueprint.json');
  const blueprint = localBlueprint();
  if (testPlugin) {
    blueprint.steps.push({
      step: 'writeFile',
      path: '/wordpress/wp-content/mu-plugins/test-helper.php',
      data: readFileSync(testPlugin, 'utf8'),
    });
  }
  writeFileSync(blueprintFile, JSON.stringify(blueprint));

  const args = [
    cli, 'server',
    `--port=${port}`,
    '--workers=2',
    `--blueprint=${blueprintFile}`,
    '--mount-dir', themeDir, '/wordpress/wp-content/themes/thornlake',
    '--define-bool', 'WP_DEBUG', 'true',
    '--define-bool', 'WP_DEBUG_DISPLAY', 'true',
    '--define-bool', 'SCRIPT_DEBUG', 'false',
  ];

  const child = spawn(process.execPath, args, { cwd: temp, stdio: ['ignore', 'pipe', 'pipe'] });
  let log = '';
  for (const stream of [child.stdout, child.stderr]) {
    stream.on('data', (chunk) => {
      log += chunk;
      if (echo) process.stdout.write(chunk);
    });
  }

  const url = `http://127.0.0.1:${port}`;
  const stop = async () => {
    if (child.exitCode === null && child.signalCode === null) {
      const closed = new Promise((done) => child.once('close', done));
      child.kill();
      await closed;
    }
    try {
      rmSync(temp, { recursive: true, force: true, maxRetries: 5, retryDelay: 200 });
    } catch {
      // A temp folder that is still locked is left for the operating system to clean.
    }
  };

  // The CLI prints this line once WordPress is installed and the blueprint has run.
  const deadline = Date.now() + 600_000;
  while (!/Ready!|WordPress is running on/i.test(log)) {
    if (child.exitCode !== null || Date.now() > deadline) {
      await stop();
      throw new Error(`Playground did not start:\n${log}`);
    }
    await new Promise((done) => setTimeout(done, 500));
  }

  return { url, port, stop, child, log: () => log };
}
