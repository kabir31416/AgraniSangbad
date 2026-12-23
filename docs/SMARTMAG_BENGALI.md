# SmartMag in Bengali

SmartMag stays the site's theme. No file in `AgraniSangbadTheme/`, `smartmag-core/` or `sphere-core/` is changed. Everything below is done by the Agrani Core plugin (`agrani-core/`, version 3.0.0) while a page is being shown. It does not write to SmartMag's settings, menus, widgets or articles, so deactivating it brings back SmartMag exactly as it was.

## Where things are

| Part | File |
|---|---|
| Bengali texts for SmartMag, SmartMag Core, Sphere Core, WordPress and Elementor | `agrani-core/languages/smartmag/*.po` |
| Dates, digits, saved default texts, news page settings | `agrani-core/includes/class-smartmag.php` |
| Which requests are Bengali | `agrani-core/includes/class-language.php` |
| Font and news page styles | `agrani-core/assets/smartmag.css` |

## Bengali

- Texts go through WordPress translation. `python3 tools/build-smartmag-bengali.py` reads the SmartMag sources, fails if any reader-facing text has no Bengali, and compiles the files. Run it after every SmartMag update and after editing a `.po` file.
- Parts loaded by script (load more, live search, ratings) are Bengali too, also for signed-in staff.
- Dates and digits are Bengali on screen. Addresses, feeds, sitemaps and search-engine data keep their standard form.
- The header date falls back to "day, date month year" when its saved format is not a valid date format.
- English default texts saved in settings or widgets are translated when shown. A text someone wrote is shown as written.
- Category names, menu items, headlines and article text come from the database and are never translated.
- The dashboard and sign-in page follow WordPress's own language settings.

## SolaimanLipi

Served from the site itself. It replaces the fonts chosen in the Customizer, in Elementor and by Use Any Font on public pages; icon fonts and code are left alone. Letter spacing is reset because it breaks Bengali conjuncts. One rule uses `!important`, because fonts picked individually in Elementor cannot be followed otherwise. The font licence is beside the files.

## News page

Uses SmartMag's own layout, sidebar, share, author and related-news components, with different settings for the page view: sidebar with latest news, full picture with its caption underneath, clear byline and date, larger text, WhatsApp, Telegram and copy-link sharing, six related stories.

It applies only to articles without their own layout setting. To return to SmartMag's news page, turn off **Agrani Core → Staff Settings → News page**.

## Tests run in a local copy with sample content

- Header, off-canvas menu and footer markup, menu links, homepage blocks, widths and colours compared with the plugin off and on, on five page types, desktop and phone: 86 of 86 the same.
- 49 checks of Bengali text, search, load more, sharing, comments, protected and multi-page articles, meta tags, feed, sitemap, REST and dashboard passed.
- 26 staff management checks passed.
- Articles, users, terms, comments and their metadata identical with the plugin off and on.

Not tested: the live site's own content and settings, its cache and other plugins, WooCommerce, bbPress and AMP pages, Safari, Firefox, and real phones. Facebook previews need the Sharing Debugger; see [FACEBOOK_OPEN_GRAPH_FIX.md](FACEBOOK_OPEN_GRAPH_FIX.md).

## Known limits

- SolaimanLipi is wider than the previous fonts, so some headlines take one more line.
