# Test report, Phase 2

**These tests ran on a sandbox, not on a copy of the live site.** A staging copy needs hosting access, so it has not been made. Production was not changed.

Sandbox: WordPress 7.2, PHP 8.3, MariaDB, Elementor 4.4.4, SmartMag 10.5.2 with its plugins, Rank Math and Yoast (one at a time), Chromium. Sample content: about 200 published articles, plus draft, pending, scheduled and private ones, on the live permalink pattern.

## Passed

| Area | Result |
|---|---|
| Data preservation | Content tables identical through switch, rollback and second switch; 232 addresses unchanged. See `DATA_PRESERVATION_REPORT.md` |
| Staff admin | 26 browser checks: create, edit, validation, search, filters, permissions, forged requests refused, snapshot |
| Public site | 42 browser checks: profiles, privacy, old-address redirects, QR card, share links, clipboard, metadata, phone layout, no unpublished articles exposed |
| Phase 2 features | 29 browser checks: login, menus, widgets, quick publishing, advertisements, news page, related and popular, Customizer, layout |
| Bengali | All 302 strings translated. No English interface text on the homepage, article, profile, search, 404 and login pages, except the login page's own language list |
| Language preference | A user who chose English kept an English admin; one who chose Bengali saw Bengali |
| Font | SolaimanLipi rendered on those six pages; no request to an outside server |
| Layout | No sideways scrolling on six page types at 320, 390, 768, 1024 and 1440 px |
| Open Graph | Six article types with Rank Math, Yoast and neither. See `FACEBOOK_OPEN_GRAPH_FIX.md` |
| Elementor | Homepage and footer blocks rendered; editor opened and saved with no settings lost |
| Theme without Agrani Core | Homepage, article, author, category and 404 pages loaded without errors |
| PHP and JavaScript | No errors from this code |

## Not tested

- **Facebook's Sharing Debugger and real Facebook previews**
- The real database, homepage, footer, advertisements and older articles
- The live site's other plugins, cache and CDN together with this theme
- Two-factor or login-limiting plugins with the branded login page
- PHP versions other than 8.3 (the code is written for 7.4 and later)
- Safari, Firefox and physical phones; printing on paper; scanning a QR code with a phone
- Load with thousands of articles, page speed scores, a full accessibility audit

## To complete on staging

- [ ] Snapshot comparison shows no differences
- [ ] Homepage and footer compared side by side with the live site
- [ ] Ten old articles from different years and categories, including galleries, videos and embeds
- [ ] Every plugin active on the live site, including security plugins at login
- [ ] The real logo on header, login page and dashboard
- [ ] Facebook table completed, once on a public address
- [ ] One profile each for administrator, editor, author and reporter; QR scanned with a phone; card printed
- [ ] Every share button on a real phone
- [ ] Anonymous check that a test draft cannot be found
