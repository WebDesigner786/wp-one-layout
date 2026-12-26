# Redirect map (301)

Source of truth: `theme/thornlake/inc/redirects.php`. The addresses on the left are invented examples of what an older site might have used.

| Old address | New address |
|---|---|
| `/services/decking` | `/decks/` |
| `/deck-builder.html` | `/decks/` |
| `/fencing-services` | `/fences/` |
| `/interlocking` | `/patios/` |
| `/service-areas` | `/areas/` |
| `/gallery` | `/projects/` |
| `/blog` | `/advice/` |
| `/contact-us` | `/contact/` |
| `/get-a-quote` | `/contact/` |

## Rules

- Only addresses that would otherwise be "page not found" are redirected, so an entry can never hide a real page.
- Matching ignores upper and lower case and a trailing slash. The query string is passed on byte for byte (`%3A`, `%20` and the rest stay as they are), so campaign tracking survives. Only characters that are not visible ASCII, which a browser would not send unencoded, are percent-encoded.
- Add entries with the `thornlake_redirect_map` filter, or edit the array.

## Before replacing a real site

1. Export the current addresses (Search Console "Pages" report, the sitemap, and a crawl).
2. Keep every address that can be kept. Changing none is better than redirecting many.
3. Map each changed address to the closest matching page, not to the home page.
4. After launch, watch the 404s and the Search Console coverage report for a few weeks.

A large or frequently edited map belongs in the web server's configuration or a redirect plugin instead of a theme, so it survives a theme change.
