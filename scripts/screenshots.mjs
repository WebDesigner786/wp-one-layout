// npm run screenshots. Uses the Chrome already installed on this computer.
// Set SITE_URL to use a site that is already running (npm start) instead of booting one.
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
const site = process.env.SITE_URL ? { url: process.env.SITE_URL, stop() {} } : await startPlayground();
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

  // The one form an owner fills in to add a town (local demo login).
  const admin = await browser.newPage({ viewport: { width: 1280, height: 900 } });
  await admin.goto(`${site.url}/wp-login.php`);
  await admin.fill('#user_login', 'admin');
  await admin.fill('#user_pass', 'password');
  await Promise.all([admin.waitForNavigation(), admin.click('#wp-submit')]);
  await admin.goto(`${site.url}/wp-admin/post-new.php?post_type=thornlake_location`);
  await admin.locator('#thornlake-fields').waitFor({ timeout: 180_000 });
  await admin.fill('#title', 'Willow Point'); // Typed for the picture only; nothing is saved.
  await admin.locator('#wpbody-content').screenshot({ path: join(root, 'docs', 'screenshots', 'add-a-town-form.png') });
  await admin.close();

  // The picture WordPress shows in Appearance > Themes.
  const page = await browser.newPage({ viewport: { width: 1200, height: 900 } });
  await page.goto(`${site.url}/`, { waitUntil: 'load' });
  await page.screenshot({ path: join(root, 'theme', 'thornlake', 'screenshot.png') });
} finally {
  await browser.close();
  await site.stop();
}

process.exitCode = failed ? 1 : 0;
