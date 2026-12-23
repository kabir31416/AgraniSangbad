# Test report

**These tests ran on a sandbox, not on a copy of the live site.** A staging copy has not been made: it needs hosting access. Production was not changed.

Sandbox: WordPress 7.2, PHP 8.3, MariaDB, Elementor 4.4.4, SmartMag 10.5.2 with sphere-core, smartmag-core and sphere-post-views, Chromium. Sample content: about 200 published articles over three years, plus draft, pending, scheduled and private ones, on the live site's permalink pattern.

## Passed

| Area | Result |
|---|---|
| Content before and after the switch | No differences in posts, users, terms, comments, permalinks or roles |
| URLs | 222 addresses gave the same status before and after. The XML sitemap address failed in both cases because of the sandbox web server; the user sitemap was checked directly |
| Menus and text widget | Carried over, and restored on return to SmartMag |
| Rollback to SmartMag | Site, menus, widgets and profiles worked |
| Theme without `agrani-core`, and without Elementor | Pages load |
| Staff admin (26 browser checks) | Create, edit, validation, search, filters, permissions, forged and nonce-less requests refused, snapshot |
| Public site (42 browser checks) | Profiles for administrator, editor and author; private and hidden profiles; old-address redirects; author box; sharing; metadata; no horizontal overflow at iPhone 13 size |
| Empty profile, changed article author | Message shown; article moved to the new author |
| QR codes | On-page code and downloaded card both decoded to the exact profile URL |
| Sharing | All seven icons drawn; URLs carry the canonical address and headline; clipboard contained the right URL |
| SEO plugin present | No duplicate canonical, description, Open Graph, card or schema tags (simulated SEO plugin) |
| Elementor 4.4.4 | 13 blocks modelled on the live homepage and footer kept the same story counts. The editor opened and saved the page with no settings lost |
| Security | Hotfix behaviour confirmed with SmartMag active. Unpublished articles absent from search, categories, feed, REST and profiles |
| PHP errors from this code | None logged |

## Not tested

- The real database, homepage, footer, ads and older articles
- The live site's other plugins and its caching/CDN setup running together with the new theme
- PHP versions other than 8.3 (the code targets 7.4 and later)
- Posting through the social networks themselves, and scanning with a physical phone
- Printing on paper; the print command was only confirmed to be called with the card
- Safari and Firefox; load with 5,000+ articles
- A full accessibility audit

## To complete on staging

- [ ] Snapshot comparison shows no differences
- [ ] Homepage and footer compared side by side with the live site
- [ ] Ten old articles from different years and categories, including galleries, videos and embeds
- [ ] Every plugin active on the live site
- [ ] One profile each for administrator, editor, author and reporter; QR scanned with a phone; card printed
- [ ] Every share button on a real phone
- [ ] Anonymous check that a test draft cannot be found
