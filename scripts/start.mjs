// npm start [-- port]. Press Ctrl+C to stop.
import { freePort, startPlayground } from './playground.mjs';

const port = Number(process.argv[2]) || (await freePort());
console.log(`Starting WordPress on port ${port} (the first run downloads WordPress)...`);
const site = await startPlayground({ port, echo: true });
console.log(`\nDemo site: ${site.url}/   Admin: ${site.url}/wp-admin/ (user "admin", password "password", local only)\n`);

for (const signal of ['SIGINT', 'SIGTERM']) {
  process.on(signal, async () => {
    await site.stop();
    process.exit(0);
  });
}
