# Changelog

## 1.0.1 (2026-12-27)

Fixes from an independent review, each with a test:

- A town with an apostrophe or `&` in its name listed no projects. Projects are now linked to a town by post ID, chosen from a list, so renaming a town keeps the link.
- Redirects damaged percent-encoded query strings. The query string is now passed on unchanged.
- The form limit could be passed by simultaneous posts. Each address now has five places claimed through a unique database key.

Also: the footer and structured data list the real towns, line breaks count as one character in the message limit, the header button sits at the right on wide screens, and the web demo logs in so the admin forms can be tried.

## 1.0.0 (2026-12-26)

- Thornlake demo theme: one master layout for home, service, town, case study, blog post, contact, list and 404 pages.
- Town and project post types filled in through one form each.
- Quote form without a plugin, 301 redirect map, structured data, Yoast-aware titles and descriptions.
- Playground blueprint with demo content, smoke test and screenshots.
