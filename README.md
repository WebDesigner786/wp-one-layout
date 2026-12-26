# Thornlake: one master layout for a whole WordPress site

A small, complete WordPress theme for an outdoor contractor (decks, fences, patios).

**This is a demo, built with Claude Code by a computer science student. It is not client work.** Thornlake Outdoor Works, its towns, its projects and its contact details are invented. There are no reviews and no performance claims about the business.

![Home page](docs/screenshots/home-1280.png)

## The problem it solves

Small business sites often grow by copying pages. After a while every page has its own header spacing, its own buttons and its own version of the contact block, and changing the phone number means editing dozens of pages.

Here there is one layout and reusable parts:

| Need | Where it lives (in `theme/thornlake/`) |
|---|---|
| Header, menu, breadcrumb | `header.php` |
| Call-to-action bar and footer | `footer.php`, `parts/cta.php` |
| Page opening and the only `h1` | `parts/hero.php` |
| Card used for services, towns, projects, articles | `parts/card.php`, `parts/grid.php` |
| Phone, email, business name | `thornlake_business()` in `inc/setup.php` |

Home, service, town, case study, blog post, contact, list and 404 pages all use the same header and footer. A test compares them.

**Adding a town is one form, not a copied page.** In the admin, choose Towns, then "Add a town", type the name and fill in the fields. Towns and projects open as a plain form with every field visible. The page, its breadcrumb, its card and its entry in the structured data follow.

![The "add a town" form](docs/screenshots/add-a-town-form.png)

## Also included

- **Quote form without a plugin.** Works without JavaScript. Nonce, honeypot, server-side validation, a limit of 5 requests per 10 minutes per address, errors tied to their fields. Each request is saved as a private post that only administrators can open, then emailed with `wp_mail`. If the email fails, the request is still saved.
- **SEO safety.** A [301 redirect map](docs/redirects.md), one `h1` per page (an `h1` typed into the editor becomes an `h2`), titles and descriptions that step aside when Yoast SEO is active, `LocalBusiness` and `BreadcrumbList` JSON-LD.
- **Light pages.** No JavaScript and no jQuery on the front end, no external fonts or CDNs, one stylesheet (about 10 KB before compression), SVG pictures drawn for this demo, width and height on every image.
- **WordPress basics.** Output escaped, input sanitised, strings translatable, names prefixed `thornlake_`, no direct file access, GPL-2.0-or-later.

## Try it

Needs Node 22 or newer. No PHP, MySQL or Docker: [WordPress Playground CLI](https://wordpress.github.io/wordpress-playground/developers/local-development/wp-playground-cli/) runs WordPress in WebAssembly with SQLite.

```sh
npm install
npm start            # picks a free port; or: npm start -- 9400
```

The terminal prints the address. The local admin login is `admin` / `password`. The first start downloads WordPress and can take a few minutes. Press Ctrl+C to stop. Nothing is kept: every start is a fresh site.

### In the browser, once this repository is public

`blueprint.json` installs the theme from `github.com/WebDesigner786/wp-one-layout` and fills in the demo pages:

```
https://playground.wordpress.net/?blueprint-url=https://raw.githubusercontent.com/WebDesigner786/wp-one-layout/main/blueprint.json
```

This has **not** been tried yet, because the repository is not published. Locally, `scripts/playground.mjs` runs the same blueprint with one step changed: the theme folder is mounted and activated instead of downloaded from GitHub. Playground sends no real email, so the form stores requests but mails nothing there.

The blueprint also writes a few lines of Playground-only code: Playground sets `PHP_SELF` to the requested address, which makes WordPress show the home page where it should show "not found". Normal hosting does not need it.

## What was tested

Run `npm test`. It starts a real WordPress and checks it over HTTP. Results on 27 December 2026 (PHP 8.3, latest WordPress, Playground CLI 3.1.72, Windows 11):

**16 of 16 tests passed.**

- All PHP files parse (PHP's own parser through Playground; PHP itself is not installed on the test machine).
- Ten page types: expected status, exactly one `h1` and `title`, a description, no PHP warnings or notices.
- Identical header, call-to-action bar and footer on all of them.
- One stylesheet, no scripts, no external assets, every image sized and present.
- Structured data parses, and breadcrumbs match the visible trail.
- Titles and descriptions step aside when Yoast is active (simulated by defining its version constant; the real plugin was not installed).
- Old addresses answer 301 and keep the query string; unknown ones answer 404.
- A town added through the admin form gets a finished page; values outside the allowed lists are dropped.
- Hostile text in a town's title and fields is escaped.
- Form: good input stored privately and mailed (mail captured by the test); wrong or missing nonce, filled honeypot, empty, malformed and over-long input refused; mail failure keeps the request; sixth request refused; requests not visible to visitors.

Screenshots at 360 px and 1280 px are in [`docs/screenshots`](docs/screenshots), with no horizontal scrolling at either width. `npm run screenshots` remakes them and needs Chrome installed.

### Lighthouse (mobile, local)

Home page, three runs one after another, 27 December 2026, Lighthouse 13.9.1:

| Category | Runs | Median |
|---|---|---|
| Performance | 98, 91, 90 | **91** |
| Accessibility | 100, 100, 100 | **100** |
| Best practices | 100, 100, 100 | **100** |
| SEO | 92, 92, 92 | **92** |

Median first contentful paint 0.9 s, largest contentful paint 1.2 s, total blocking time 160 ms, layout shift 0, page weight 54 KiB. One earlier single run on a town page gave 89 / 100 / 100 / 92.

Read the performance score as low. The server was WordPress in WebAssembly with two workers, on a laptop busy with other heavy work: the HTML alone took 2 to 5 seconds. The missing SEO points are one audit, "robots.txt is not valid", because Lighthouse's fetch of it timed out; the file is served correctly when requested directly.

## Not done, not proven

- **Hosting:** never installed on a real host (Apache or Nginx with PHP and MySQL). It has only run in Playground, with SQLite.
- **Email delivery:** never tested. The test captures the message before it is sent; a real site needs SMTP set up.
- **The browser link:** the playground.wordpress.net address above has not been tried.
- The menu is a list in code (filter `thornlake_nav_items`), not the WordPress Menus screen.
- No translation files (`.pot`), although strings are wrapped for translation.
- No automated accessibility check beyond Lighthouse, and no screen reader or Safari/Firefox testing.
- With full-page caching, the form's nonce can expire in a cached page: keep the contact page out of the cache. Behind a proxy such as Cloudflare, make sure PHP receives the visitor's real address, or the request limit is shared by everyone.
- Block styles are limited to what the demo uses; unusual blocks may need a few more CSS rules.

## Licence

GPL-2.0-or-later. See [LICENSE](LICENSE).
