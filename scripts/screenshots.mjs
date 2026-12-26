// npm run screenshots. Uses the Chrome already installed on this computer.
import { mkdirSync } from 'node:fs';
import { join } from 'node:path';
import { chromium } from 'playwright-core';
import { root, startPlayground } from './playground.mjs';

const PAGES = [
  ['home', '/'],
  ['location', '/areas/alder-bay/'],
  ['contact-error', '/contact/'],
];
const WIDTHS = [360, 1280];

mkdirSync(join(root, 'docs', 'screenshots'), { recursive: true });
const site = await startPlayground();
const browser = await chromium.launch({ channel: 'chrome' });
let failed = false;

try {
  await fetch(site.url, { redirect: 'manual' });
  for (const width of WIDTHS) {
    const page = await browser.newPage({ viewport: { width, height: 800 } });
    for (const [name, path] of PAGES) {
      await page.goto(site.url + path, { waitUntil: 'load' });
      if (name === 'contact-error') {
        await page.fill('#tl-name', 'Sam Example');
        await page.fill('#tl-email', 'sam@example');
        // Skip the browser's own checks so the server-side errors show.
        await page.$eval('#quote-form', (form) => (form.noValidate = true));
        await Promise.all([page.waitForNavigation(), page.click('button[name="thornlake_quote"]')]);
      }
      // Lazy pictures must load before a full-page shot.
      await page.$$eval('img[loading="lazy"]', (images) =>
        Promise.all(
          images.map((image) => {
            image.loading = 'eager';
            return image.decode().catch(() => {});
          }),
        ),
      );
      await page.evaluate(() => window.scrollTo(0, 0));
      const overflow = await page.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
      if (overflow > 0) failed = true;
      console.log(`${name} at ${width}px: horizontal overflow ${Math.max(overflow, 0)}px`);
      await page.screenshot({ path: join(root, 'docs', 'screenshots', `${name}-${width}.png`), fullPage: true });
    }
    await page.close();
  }

  // The picture WordPress shows in Appearance > Themes.
  const page = await browser.newPage({ viewport: { width: 1200, height: 900 } });
  await page.goto(`${site.url}/`, { waitUntil: 'load' });
  await page.screenshot({ path: join(root, 'theme', 'thornlake', 'screenshot.png') });
} finally {
  await browser.close();
  await site.stop();
}

process.exitCode = failed ? 1 : 0;
