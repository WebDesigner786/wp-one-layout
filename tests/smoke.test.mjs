// End-to-end smoke test against a real WordPress (Playground). Run with: npm test
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { readdirSync, statSync } from 'node:fs';
import { join, relative } from 'node:path';
import { after, before, describe, test } from 'node:test';
import { root, startPlayground } from '../scripts/playground.mjs';

const PAGES = {
  home: '/',
  service: '/decks/',
  location: '/areas/alder-bay/',
  'case study': '/projects/paver-patio-alder-bay/',
  'blog post': '/advice/before-you-ask-for-a-deck-quote/',
  contact: '/contact/',
  404: '/no-such-page/',
  'town list': '/areas/',
  'project list': '/projects/',
  'blog list': '/advice/',
};

let site;

const files = (dir) =>
  readdirSync(dir).flatMap((name) => {
    const path = join(dir, name);
    return statSync(path).isDirectory() ? files(path) : [path];
  });

async function get(path, options) {
  const response = await fetch(site.url + path, { redirect: 'manual', ...options });
  return { status: response.status, headers: response.headers, html: await response.text() };
}

const api = async (path, method = 'GET') => (await fetch(`${site.url}/wp-json/tl-test/v1${path}`, { method })).json();
const count = (html, pattern) => (html.match(pattern) || []).length;
const block = (html, pattern) => {
  const found = html.match(pattern);
  assert.ok(found, `missing ${pattern}`);
  return found[0].replaceAll(' aria-current="page"', '');
};
const jsonLd = (html) => [...html.matchAll(/<script type="application\/ld\+json">(.*?)<\/script>/gs)].map((m) => JSON.parse(m[1]));
const noPhpMessages = (html) => assert.doesNotMatch(html, /(Warning|Notice|Deprecated|Fatal error|Parse error)(<\/b>)?:\s/);

async function nonce() {
  const { html } = await get('/contact/');
  return html.match(/name="tl_nonce" value="([^"]+)"/)[1];
}

// Logs in to wp-admin and returns a function that submits the "add new" form of a post type.
async function adminForms() {
  const jar = new Map();
  const request = async (path, options = {}) => {
    const cookie = [...jar].map(([name, value]) => `${name}=${value}`).join('; ');
    const response = await fetch(site.url + path, { redirect: 'manual', ...options, headers: { cookie } });
    for (const line of response.headers.getSetCookie()) {
      const [pair] = line.split(';');
      jar.set(pair.slice(0, pair.indexOf('=')), pair.slice(pair.indexOf('=') + 1));
    }
    return response;
  };
  jar.set('wordpress_test_cookie', 'WP%20Cookie%20check');
  const login = await request('/wp-login.php', { method: 'POST', body: new URLSearchParams({ log: 'admin', pwd: 'password' }) });
  assert.equal(login.status, 302, 'logged in');

  return async function submit(type, title, fields, existingId) {
    const path = existingId ? `/wp-admin/post.php?post=${existingId}&action=edit` : `/wp-admin/post-new.php?post_type=${type}`;
    const editor = await (await request(path)).text();
    const field = (name) => editor.match(new RegExp(`name=["']${name}["'][^>]*?value=["']([^"']+)`))[1];
    const id = existingId ?? editor.match(/name=['"]post_ID['"][^>]*?value=['"](\d+)/)[1];
    const body = new URLSearchParams({
      action: 'editpost',
      post_ID: id,
      post_type: type,
      _wpnonce: field('_wpnonce'),
      thornlake_fields_nonce: field('thornlake_fields_nonce'),
      post_title: title,
      post_status: 'publish',
      publish: 'Publish',
    });
    for (const [name, value] of fields) body.append(`thornlake_fields${name}`, value);
    assert.equal((await request('/wp-admin/post.php', { method: 'POST', body })).status, 302);
    return { id, editor };
  };
}

const good = () => ({
  tl_name: "Sam O'Neil",
  tl_email: 'sam@example.com',
  tl_phone: '(555) 555-0101',
  tl_town: 'Alder Bay',
  tl_service: 'decks',
  tl_message: 'A small raised deck behind the house.\nIt slopes a little.',
});

async function send(fields = {}, query = '') {
  const body = new URLSearchParams({ ...good(), tl_nonce: await nonce(), tl_website: '', thornlake_quote: '1', ...fields });
  return get(`/contact/${query}`, { method: 'POST', body });
}

describe('PHP syntax', () => {
  test('every PHP file parses (PHP 8.3, TOKEN_PARSE)', () => {
    const cli = join(root, 'node_modules', '@wp-playground', 'cli', 'wp-playground.js');
    const php = [...files(join(root, 'theme')), ...files(join(root, 'tests', 'mu-plugins'))].filter((f) => f.endsWith('.php'));
    // PHP is not installed here, so Playground's PHP parses every file in one run (a syntax check like php -l).
    const script = `foreach (${JSON.stringify(php.map((f) => relative(root, f).replaceAll('\\', '/')))} as $f) {
      try { token_get_all(file_get_contents($f), TOKEN_PARSE); echo "OK $f\\n"; }
      catch (ParseError $e) { echo "FAIL $f: ", $e->getMessage(), "\\n"; } }`;
    const run = spawnSync(process.execPath, [cli, 'php', '--', '-r', script], { cwd: root, encoding: 'utf8', timeout: 600_000 });
    assert.doesNotMatch(run.stdout, /^FAIL/m, run.stdout);
    assert.equal(count(run.stdout, /^OK /gm), php.length, run.stdout + run.stderr);
    console.log(`# ${php.length} PHP files parsed`);
  });
});

describe('theme on a running WordPress', () => {
  before(async () => {
    // TEST_SITE_URL reuses a server from scripts/test-server.mjs, so single tests run in seconds.
    if (process.env.TEST_SITE_URL) {
      site = { url: process.env.TEST_SITE_URL, stop() {} };
      return;
    }
    site = await startPlayground({ testPlugin: join(root, 'tests', 'mu-plugins', 'test-helper.php') });
    // The very first request to a new Playground server is a one-off redirect.
    await fetch(site.url, { redirect: 'manual' });
  }, { timeout: 900_000 });
  after(() => site?.stop());

  test('each page type answers with one h1, one title, a description and no PHP messages', async () => {
    for (const [type, path] of Object.entries(PAGES)) {
      const { status, html } = await get(path);
      assert.equal(status, type === '404' ? 404 : 200, type);
      assert.equal(count(html, /<h1[\s>]/g), 1, `${type}: h1 count`);
      assert.equal(count(html, /<title>/g), 1, `${type}: title count`);
      assert.equal(count(html, /<meta name="description"/g), type === '404' ? 0 : 1, `${type}: description`);
      noPhpMessages(html);
    }
  });

  test('all page types share one header, call-to-action bar and footer', async () => {
    const home = (await get('/')).html;
    const patterns = [/<header class="site-header">.*?<\/header>/s, /<aside class="cta".*?<\/aside>/s, /<footer class="site-footer">.*?<\/footer>/s];
    for (const [type, path] of Object.entries(PAGES)) {
      const { html } = await get(path);
      for (const pattern of patterns) assert.equal(block(html, pattern), block(home, pattern), `${type}: ${pattern}`);
      assert.equal(count(html, /class="breadcrumb"/g), type === 'home' ? 0 : 1, `${type}: breadcrumb`);
    }
  });

  test('front end loads one stylesheet, no scripts, nothing external, and sized images', async () => {
    for (const [type, path] of Object.entries(PAGES)) {
      const { html } = await get(path);
      assert.equal(count(html, /<link[^>]+rel=['"]stylesheet['"]/g), 1, `${type}: stylesheets`);
      assert.equal(count(html, /<script(?![^>]*application\/ld\+json)/g), 0, `${type}: scripts`);
      for (const [, url] of html.matchAll(/<(?:img|link rel=['"]stylesheet['"])[^>]+?(?:src|href)=['"]([^'"]+)/g)) {
        assert.ok(url.startsWith(site.url), `${type}: external asset ${url}`);
      }
      for (const [img] of html.matchAll(/<img[^>]*>/g)) {
        assert.match(img, /\swidth="\d+"/, `${type}: ${img}`);
        assert.match(img, /\sheight="\d+"/, `${type}: ${img}`);
        assert.match(img, /\salt="/, `${type}: ${img}`);
        const asset = await fetch(img.match(/src="([^"]+)"/)[1]);
        assert.equal(asset.status, 200, img);
      }
    }
    const css = await (await fetch(`${site.url}/wp-content/themes/thornlake/style.css`)).text();
    assert.ok(css.length < 16_000, `stylesheet is ${css.length} bytes`);
    console.log(`# stylesheet: ${css.length} bytes`);
  });

  test('JSON-LD: a LocalBusiness on every page, breadcrumbs that match the visible trail', async () => {
    const [business, crumbs] = jsonLd((await get('/areas/alder-bay/')).html);
    assert.equal(business['@type'], 'HomeAndConstructionBusiness');
    assert.deepEqual(business.areaServed, ['Alder Bay', 'Cedar Ridge', 'Pine Hollow']);
    assert.equal(business.aggregateRating, undefined);
    assert.equal(crumbs['@type'], 'BreadcrumbList');
    assert.deepEqual(crumbs.itemListElement.map((i) => i.name), ['Home', 'Areas we serve', 'Alder Bay']);
    assert.equal(jsonLd((await get('/')).html).length, 1);
  });

  test('title and description step aside when Yoast is active', async () => {
    const own = (await get('/areas/alder-bay/')).html;
    assert.match(own, /<title>Decks, fences and patios in Alder Bay/);
    assert.match(own, /<meta name="description"/);
    const yoast = (await get('/areas/alder-bay/?tl_fake_yoast=1')).html;
    assert.match(yoast, /<title>Alder Bay /);
    assert.doesNotMatch(yoast, /<meta name="description"/);
    assert.deepEqual(jsonLd(yoast).map((d) => d['@type']), ['HomeAndConstructionBusiness']);
  });

  test('old addresses give 301, keep the query string, and unknown ones stay 404', async () => {
    const map = {
      '/services/decking': '/decks/',
      '/services/decking/': '/decks/',
      '/deck-builder.html': '/decks/',
      '/Fencing-Services': '/fences/',
      '/interlocking': '/patios/',
      '/service-areas': '/areas/',
      '/gallery': '/projects/',
      '/blog': '/advice/',
      '/contact-us?utm_source=old': '/contact/?utm_source=old',
      '/get-a-quote': '/contact/',
    };
    for (const [from, to] of Object.entries(map)) {
      const { status, headers } = await get(from);
      assert.equal(status, 301, from);
      assert.equal(headers.get('location'), site.url + to, from);
      assert.equal((await get(to)).status, 200, to);
    }
    assert.equal((await get('/gallery-of-nothing')).status, 404);
  });

  test('a new town needs only its fields, and hostile text is escaped', async () => {
    const { id, url } = await api('/hostile-town', 'POST');
    try {
      const { status, html } = await get(new URL(url).pathname);
      assert.equal(status, 200);
      assert.equal(count(html, /<h1[\s>]/g), 1, 'editor h1 is demoted');
      assert.match(html, /<h2>A second top heading<\/h2>/);
      assert.doesNotMatch(html, /<script>alert|<img src=x/);
      assert.equal(jsonLd(html).length, 2, 'JSON-LD still parses');
      assert.match((await get('/')).html, /class="chips"/);
    } finally {
      await api(`/delete/${id}`, 'POST');
    }
  });

  test('admin: a town is added with one form and gets a finished page', async () => {
    const submit = await adminForms();
    const { id, editor } = await submit('thornlake_location', 'Willow Point', [
      ['[neighbourhoods]', 'East Quay, West Quay'],
      ['[ground]', 'Wet ground close to the river.'],
      ['[art]', '../../wp-config'],
      ['[services][]', 'fences'],
      ['[services][]', 'roofing'],
    ]);
    try {
      assert.match(editor, /Neighbourhoods, separated by commas/);
      const { status, html } = await get('/areas/willow-point/');
      assert.equal(status, 200);
      assert.match(html, /<h1>Decks, fences and patios in Willow Point<\/h1>/);
      assert.match(html, /East Quay, West Quay/);
      assert.match(html, /Wet ground close to the river\./);
      assert.match(block(html, /<div class="facts">.*?<\/div>/s), /href="[^"]+\/fences\/"/);
      assert.doesNotMatch(html, /roofing|wp-config/i, 'values outside the allowed lists are dropped');
      assert.match(block(html, /<footer class="site-footer">.*?<\/footer>/s), /Willow Point/, 'footer lists the new town');
    } finally {
      await api(`/delete/${id}`, 'POST');
    }
  });

  test('admin: a town with an apostrophe and & lists its projects, also after a rename', async () => {
    const submit = await adminForms();
    const name = "Saint Anne's Port & Vale";
    const town = await submit('thornlake_location', name, []);
    const project = await submit('thornlake_project', 'Gate for the vale', [
      ['[town_id]', town.id],
      ['[town]', name],
    ]);
    try {
      const path = new URL(await api(`/link/${town.id}`)).pathname;
      const projects = (html) => html.split('<main id="main">')[1].split('</main>')[0];
      assert.match(projects((await get(path)).html), /Gate for the vale/);
      const areas = jsonLd((await get(path)).html)[0].areaServed;
      assert.ok(areas.includes(name.replace("'", '\u2019')) || areas.includes(name), `plain text in JSON-LD: ${areas}`);

      await submit('thornlake_location', 'Renamed Vale', [], town.id);
      assert.match(projects((await get(path)).html), /Gate for the vale/, 'still linked after the rename');
      assert.match((await get('/projects/gate-for-the-vale/')).html, /<dd>Renamed Vale<\/dd>/);
    } finally {
      await api(`/delete/${project.id}`, 'POST');
      await api(`/delete/${town.id}`, 'POST');
    }
  });

  test('redirects keep an encoded query string byte for byte, and never leave the site', async () => {
    for (const query of [
      'ref=https%3A%2F%2Fexample.org%2Fa',
      'q=a%20b+c&tick=%E2%9C%93&empty=&a[]=1&a[]=2',
      'x=%0d%0aSet-Cookie:%20stolen=1&next=//evil.example/&u=https://evil.example/@x',
    ]) {
      const { status, headers } = await get(`/gallery?${query}`);
      assert.equal(status, 301, query);
      assert.equal(headers.get('location'), `${site.url}/projects/?${query}`);
      assert.equal(headers.get('set-cookie'), null);
    }
  });

  test('quote form: a good request is stored privately and mailed', async () => {
    await api('/reset', 'POST');
    const response = await send();
    assert.equal(response.status, 303);
    assert.match(response.headers.get('location'), /\/contact\/\?sent=1#quote-form$/);
    assert.match((await get('/contact/?sent=1')).html, /your request is in/);

    const { requests, mail } = await api('/state');
    assert.equal(requests.length, 1);
    assert.equal(requests[0].status, 'private');
    assert.equal(requests[0].title, "Sam O'Neil - Decks");
    assert.match(requests[0].content, /behind the house\.\nIt slopes/);
    assert.equal(requests[0].mail, 'yes');
    assert.equal(mail.length, 1);
    assert.deepEqual(mail[0].headers, ['Reply-To: sam@example.com']);
  });

  test('quote requests are not reachable by visitors', async () => {
    const { requests } = await api('/state');
    const { id } = requests[0];
    assert.equal((await get('/wp-json/wp/v2/thornlake_request')).status, 404);
    assert.equal((await get(`/?post_type=thornlake_request&p=${id}`)).status, 404);
    assert.doesNotMatch((await get('/?s=behind+the+house')).html, /sam@example\.com/);
  });

  test('quote form: a mail failure does not lose the request', async () => {
    await api('/reset', 'POST');
    assert.equal((await send({}, '?tl_mail_fails=1')).status, 303);
    const { requests } = await api('/state');
    assert.equal(requests.length, 1);
    assert.equal(requests[0].mail, 'no');
  });

  test('quote form: bad or missing nonce, honeypot and empty input are refused', async () => {
    await api('/reset', 'POST');

    for (const tl_nonce of ['0000000000', '']) {
      const response = await send({ tl_nonce });
      assert.equal(response.status, 403);
      assert.match(response.html, /open for too long/);
      assert.match(response.html, /value="sam@example\.com"/, 'typed values are kept');
    }

    const bot = await send({ tl_website: 'http://spam.example' });
    assert.equal(bot.status, 400);
    assert.match(bot.html, /could not accept this form/);

    const empty = await send({ tl_name: '', tl_email: '', tl_phone: '', tl_town: '', tl_service: '', tl_message: '' });
    assert.equal(empty.status, 200);
    assert.match(empty.html, /role="alert"/);
    assert.equal(count(empty.html, /aria-invalid="true"/g), 4, 'name, email, service, message');
    for (const field of ['name', 'email', 'service', 'message']) {
      assert.match(empty.html, new RegExp(`href="#tl-${field}"`));
      assert.match(empty.html, new RegExp(`aria-describedby="tl-${field}-error"`));
    }
    noPhpMessages(empty.html);

    const { requests, mail } = await api('/state');
    assert.equal(requests.length, 0);
    assert.equal(mail.length, 0);
  });

  test('quote form: hostile and malformed values are rejected or escaped', async () => {
    await api('/reset', 'POST');

    const injected = await send({ tl_email: 'a@example.com\r\nBcc: x@example.com', tl_service: 'roofing', tl_phone: 'call me' });
    assert.equal(injected.status, 200);
    for (const field of ['email', 'service', 'phone']) assert.match(injected.html, new RegExp(`id="tl-${field}-error"`));

    const xss = await send({ tl_name: '"><script>alert(1)</script>', tl_email: 'bad', tl_message: '</textarea><script>alert(2)</script>' });
    assert.doesNotMatch(xss.html, /<script>alert/);

    const long = await send({ tl_name: 'x'.repeat(81), tl_message: 'y'.repeat(2001) });
    assert.match(long.html, /id="tl-name-error"/);
    assert.match(long.html, /id="tl-message-error"/);

    const array = await send({ tl_name: undefined, 'tl_name[]': 'x' });
    noPhpMessages(array.html);
    assert.equal(array.status, 200);

    assert.equal((await api('/state')).requests.length, 0);
  });

  test('quote form: the sixth request in ten minutes is refused', async () => {
    await api('/reset', 'POST');
    for (let i = 0; i < 5; i += 1) assert.equal((await send()).status, 303, `request ${i + 1}`);
    assert.equal((await send()).status, 429);
    assert.equal((await api('/state')).requests.length, 5);
    await api('/reset', 'POST');
  });

  test('quote form: simultaneous posts cannot get past the limit', async () => {
    await api('/reset', 'POST');
    const body = new URLSearchParams({ ...good(), tl_nonce: await nonce(), tl_website: '', thornlake_quote: '1' }).toString();
    const headers = { 'content-type': 'application/x-www-form-urlencoded' };
    const statuses = await Promise.all(
      Array.from({ length: 16 }, async () => (await get('/contact/', { method: 'POST', body, headers })).status),
    );
    const { requests } = await api('/state');
    assert.equal(statuses.filter((status) => status === 303).length, 5, statuses.join(' '));
    assert.equal(statuses.filter((status) => status === 429).length, 11, statuses.join(' '));
    assert.equal(requests.length, 5);
  });

  test('quote form: a place frees up ten minutes after it was used', async () => {
    await api('/reset', 'POST');
    for (let i = 0; i < 5; i += 1) await send();
    assert.equal((await send()).status, 429);
    await api('/expire-slots', 'POST');
    assert.equal((await send()).status, 303);
    await api('/reset', 'POST');
  });

  test('quote form: a line break counts as one character, as it does in the browser', async () => {
    await api('/reset', 'POST');
    const message = `${'a'.repeat(99)}\r\n`.repeat(19) + 'b'.repeat(100); // 2000 as typed, 2019 on the wire
    assert.equal((await send({ tl_message: message })).status, 303);
    await api('/reset', 'POST');
  });

  test('the theme raised no PHP warning or notice during the run', async () => {
    assert.deepEqual((await api('/state')).errors, []);
  });
});
