// Keeps one WordPress with the test helper running, for single tests:
//   node scripts/test-server.mjs 9472
//   TEST_SITE_URL=http://127.0.0.1:9472 node --test --test-name-pattern="redirects" tests/smoke.test.mjs
import { join } from 'node:path';
import { root, startPlayground } from './playground.mjs';

const site = await startPlayground({ port: Number(process.argv[2]) || 9472, testPlugin: join(root, 'tests', 'mu-plugins', 'test-helper.php') });
await fetch(site.url, { redirect: 'manual' });
console.log(`Ready: ${site.url}`);
process.on('SIGINT', async () => {
  await site.stop();
  process.exit(0);
});
