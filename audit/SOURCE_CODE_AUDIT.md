# SOURCE_CODE_AUDIT.md

> **Scope & method.** This document is based on direct inspection of the repository at
> `AgraniSangbadTheme/` plus the seven bundled plugin archives in
> `AgraniSangbadTheme/lib/vendor/plugins/`. To verify behaviour (not to change the
> theme), a throwaway WordPress 7.2 / PHP 8.3 + MariaDB install was created in a
> temporary sandbox, the theme and its core plugins were activated, ~130 posts plus
> draft/pending/scheduled/private posts were seeded, and real front‑end and AJAX
> requests were measured. No file in `AgraniSangbadTheme/` was modified, renamed or
> deleted. All statements below are drawn from the code or from those live tests.

---

## 1. What this theme actually is

The repository is a rebranded (directory‑renamed) copy of **SmartMag** by **ThemeSphere**.
The identity is still fully intact inside the code:

| Fact | Evidence |
|---|---|
| Theme name | `style.css` → `Theme Name: SmartMag`, `Version: 10.5.2` |
| Author / vendor | `Author: ThemeSphere`, `Author URI: https://theme-sphere.com` |
| Framework | "Bunyad" framework (`lib/bunyad.php`, `lib/core.php`) |
| Text domain | `bunyad` (front end) and `bunyad-admin` (admin) |
| Required PHP | `Requires PHP: 7.4` |
| License | `License: ThemeSphere Split Licence` (see `LICENSE.txt`, `DEPENDENCY_AND_LICENSE_AUDIT.md`) |
| Copyright | `Copyright: (c) 2026 ThemeSphere.` |

Only the containing folder has been renamed to `AgraniSangbadTheme`. The internal
slug (`smartmag`), the stylesheet header, the copyright, the update/licensing
end‑points and the demo content all still identify ThemeSphere. **The theme has not
been meaningfully customised yet — it is stock SmartMag 10.5.2.**

SmartMag is a mature, commercial magazine/news theme. It is large: 253 PHP files in
the theme (~55k lines) plus ~45k more PHP lines across the bundled plugins, a 206 KB
single stylesheet, an equally large RTL stylesheet, 63 demo imports (~137 MB), and a
full header/footer "builder" driven by the Customizer and Elementor.

---

## 2. Directory structure

```
AgraniSangbadTheme/
├── style.css                 Theme header + the entire 206 KB front-end stylesheet
├── functions.php             Bootstraps the Bunyad framework + theme
├── index.php single.php      WordPress template hierarchy (thin; delegate to blocks)
│   archive.php category.php
│   page.php search(->index)  (search handled by archive/index)
│   404.php comments.php
│   woocommerce.php bbpress.php sidebar.php content.php header.php footer.php
├── lib/                      "Bunyad" framework (service locator, options, posts,
│                             markup, autoloader, core)
│   └── vendor/
│       ├── class-tgm-plugin-activation.php   TGMPA (plugin installer)
│       └── plugins/*.zip      7 bundled plugins (see §7)
├── inc/                      Theme feature classes (one class per concern)
│   ├── theme.php             Main theme class (assets, sidebars, image sizes, body…)
│   ├── media.php lazyload.php schema.php social.php search.php dark-mode.php
│   ├── archives.php authenticate.php custom-codes.php custom-css.php navigation.php
│   ├── icons.php customizer.php legacy.php admin.php
│   ├── admin/                Dashboard, licensing, demo import, theme/plugin updates,
│   │                         migrations (version→version data upgrades)
│   ├── amp/                  AMP integration + sanitizers + map.json
│   ├── core/                 Generic Customizer engine + admin-notices (reusable)
│   └── integrations/         woocommerce.php bbpress.php debloat.php
├── blocks/                   The listing/query engine (namespaced Bunyad\Blocks)
│   ├── ajax.php              wp_ajax(+nopriv) bunyad_block  → renders a block on demand
│   ├── base/                 Block, LoopBlock (1067 lines), Query (dynamic WP_Query)
│   ├── loops/                grid, large, overlay, feat-grid, focus-grid, news-focus,
│   │                         highlights, posts-list, posts-small, timeline (each has
│   │                         a PHP class + html/ view)
│   ├── loop-posts/           per-post renderers (grid-post, list-post, overlay-post…)
│   ├── header/ heading/ breadcrumbs/ newsletter/ social-icons/ post-meta/
├── partials/                 Template parts: header/*, single/*, footer/*, auth-modal/*,
│                             slider, ticker, live-search, pagination, author, comment…
├── page-templates/           authors.php, blocks.php, no-wrapper.php, sitemap.php
├── admin/
│   ├── options.php           Full Customizer options tree (source of truth)
│   ├── options-short.php      Pre-flattened option array (loaded on every front request)
│   ├── options/*             Option definitions by section (header builder, posts,
│   │                         colors-fonts, footer, newsletter, archives, misc…)
│   └── images/               ~45 header-preset preview JPGs (admin only)
├── css/                      style helpers, skins (classic/trendy/thezine), rtl/,
│                             fontawesome/, icons/ (ts-icons font), amp.css, woocommerce
├── js/                       theme.js (2284 lines) + vendored libs (slick, flexslider,
│                             magnific-popup, sticky-sidebar, lazysizes, micromodal)
├── languages/                bunyad.pot (221), bunyad-admin.pot (1292), ar.po/.mo
├── woocommerce/ bbpress/     template overrides for those plugins
├── inc/demos/                63 demo .xml (~137 MB) + *-customizer.dat + *-widgets.json
├── wpml-config.xml           WPML custom-field translation map
├── LICENSE.txt README.txt screenshot.png
```

### Template hierarchy (how a page is built)

The top‑level template files are deliberately thin. They set up a layout then hand off
to the block engine:

- `index.php` → `get_template_part('archive')`.
- `archive.php` → the generic archive renderer. Resolves the default "loop" style
  (`Bunyad::archives()->get_default_loop()`), heading, sidebar, then
  `Bunyad::blocks()->load_loop($loop, …)->render()`. Used for home/blog, search,
  tag, author and taxonomy.
- `category.php` → reads per‑category meta (template, per‑page, pagination, sidebar)
  then delegates to `archive`.
- `single.php` → resolves a per‑post "layout template" (classic / modern / cover /
  large / large‑center / …) and includes `partials/single/layout-<template>.php`.
- `page.php`, `page-templates/*` → static pages, author index, sitemap, Elementor
  "blocks"/"no‑wrapper" canvases.
- `header.php` renders a desktop + mobile **Header block** built from Customizer
  "header builder" row data; `footer.php` renders a classic or Elementor‑built footer.

Everything visible in a listing (home sections, category feeds, related posts, the
ticker, live search results, mega‑menu panels) is produced by one engine:
`Bunyad\Blocks\Base\LoopBlock` + `Bunyad\Blocks\Base\Query`.

---

## 3. The Bunyad framework (`lib/`)

A lightweight **service locator**. `Bunyad` extends `Bunyad_Base`, which keeps a static
`$_cache` of singletons and a `$_registered` map of name → class. Components are reached
with `Bunyad::options()`, `Bunyad::posts()`, `Bunyad::blocks()`, `Bunyad::media()`,
`Bunyad::markup()`, `Bunyad::core()`, etc. `Bunyad::register('x', ['class'=>…, 'init'=>true])`
instantiates and caches a service. A custom `Loader` autoloads namespaced classes
(`Bunyad\Blocks\…`, `Bunyad\Core\…`) and converts `Bunyad_Theme_Foo_Bar` →
`inc/foo/bar.php`.

Key services:

- **`Bunyad_Options` (`lib/options.php`)** — the settings layer. On the front end it loads
  a *pre‑flattened* array from `admin/options-short.php` (a build artefact) for speed; in
  the Customizer it builds the full tree from `admin/options.php`. Values live in a single
  `wp_options` row `smartmag_theme_options`. `get()`, `get_or()`, magic `__get`, and
  `get_all('prefix_')` are used pervasively (`Bunyad::options()->single_sidebar`, etc.).
- **`Bunyad_Posts` (`lib/posts.php`)** — post helpers: `the_content()`, `excerpt()`,
  `meta()`/`get_all_meta()` (reads `_bunyad_*` post meta with option fallbacks),
  `get_related()`, gallery‑block extraction, pagination.
- **`Bunyad_Markup` (`lib/markup.php`)** — `attribs($id, $attrs)` builds HTML attribute
  strings, escaping every key/value (`esc_attr`, `esc_url` for `src`) and running a
  `bunyad_attribs_<id>` filter. This is the main output‑escaping choke point and it is
  implemented correctly.
- **`Bunyad_Core` (`lib/core.php`)** — theme bootstrap: registers supports, sidebars
  state, inline‑CSS queue, `partial()` template loader, `get_license()`.

## 4. Theme feature layer (`inc/`)

`inc/theme.php` (`Bunyad_Theme_SmartMag`, ~1200 lines) is the spine: registers image
sizes (only 3 crops generated by default — a deliberate performance choice), enqueues
all CSS/JS, registers nav menus (`smartmag-main`, `-mobile`, `-footer-links`), sidebars
(primary, shop, bbpress, off‑canvas, footer with dynamic columns), body classes, the
`theme-color` meta, gallery/video auto‑embed, the "no duplicate posts on home" feature,
skins (default/trendy/thezine/classic) and Google‑Fonts enqueue.

Each other concern is a small registered class, e.g.:

- `inc/schema.php` — JSON‑LD `Article` and `Review` schema in the footer.
- `inc/dark-mode.php` — inline head script toggling `s-dark/s-light` via `localStorage`
  with optional `prefers-color-scheme` auto‑detect.
- `inc/search.php` — live AJAX search + "limit search to posts" + WPML search fix.
- `inc/media.php` / `inc/lazyload.php` — responsive image sizing / `srcset` control and
  lazysizes‑based lazy loading (incl. background images).
- `inc/custom-codes.php` — inject arbitrary header/footer/in‑content code (ad slots) from
  options, with device/conditional targeting and after‑N‑paragraphs injection.
- `inc/authenticate.php` + `partials/auth-modal/*` — front‑end login/register modal
  (optionally wired to the WordPress Social Login plugin).
- `inc/amp/*` — AMP output via the bundled Bunyad AMP fork.
- `inc/admin/*` — dashboard, **license activation**, **demo import**, **theme & plugin
  one‑click updates**, admin notices, and versioned data **migrations**.
- `inc/integrations/*` — WooCommerce, bbPress, and "Debloat" plugin tuning.

## 5. The block / listing engine (`blocks/`)

The most important and most complex code. `LoopBlock::get_default_props()` defines ~90
props (query, columns, headings, meta items, media ratio, pagination type, etc.).
`Block::setup_props()` cleans/removes defaults; `map_global_props()` fills gaps from
Customizer options when a ThemeSphere theme is active. `process()` decides the query:

- `query_type = custom` → builds a fresh `WP_Query` via `Query::setup()`, which **forces
  `post_status => publish`**.
- `query_type = main` / empty → uses the global `$wp_query` (native archives).
- `query_type = main-custom` (and `section → main-custom`) → **clones and re‑executes the
  main query**, merging caller‑supplied query vars. This path does **not** force
  `post_status`.
- `query_type = related` → `Bunyad::posts()->get_related()`.
- `query_type = section` → a saved section query.

`blocks/ajax.php` exposes this to the browser through `wp_ajax_bunyad_block` **and
`wp_ajax_nopriv_bunyad_block`** (i.e. anonymous visitors), used for AJAX pagination,
load‑more, infinite scroll and heading filters. It caps `posts` to `min(intval,100)` and
restricts `query_type` to `section`/`custom`. The `main-custom` + unforced status
combination is the root of the disclosure described in `TECHNICAL_RISKS.md` (R1), which
was reproduced live.

Blocks render by including a matching `blocks/loops/<id>/html/<id>.php` view, which in
turn renders each post through `blocks/loop-posts/*` and the shared
`blocks/post-meta/post-meta.php` (date, author, category, comments, **read time**,
**views**, review stars, sponsor…).

## 6. Admin & Customizer

- `admin/options.php` is the full options tree; `admin/options-short.php` is a generated
  flattened cache read on every front‑end request (so editing options means editing the
  Customizer, not these files).
- `inc/core/customizer/*` is a self‑contained Customizer control framework (color, font,
  dimensions, selectize, toggles, a CSS generator, google-fonts.json with ~1950 fonts).
- The **header builder** (`admin/options/header/*`, `partials/header/*`, `blocks/header`)
  composes rows of items (logo, nav, search, social, buttons, ticker, scheme switch)
  with per‑row layout/scheme, plus ~40 preset header layouts.
- `inc/admin/dashboard.php` adds the "SmartMag" admin menu, demo importer links and the
  **license activation** flow that POSTs the key to `system.theme-sphere.com`.

## 7. Bundled plugins (`lib/vendor/plugins/*.zip`, installed via TGMPA)

| Plugin | Role | Required? |
|---|---|---|
| **sphere-core** 1.7.2 | ThemeSphere shared core: social follow/share, breadcrumbs, adblock detect, likes, Elementor "custom layouts" CPT + dynamic tags, plugin‑update checker | **Required** |
| **smartmag-core** 1.6.1 | Theme's companion: Elementor widgets, widgets, metaboxes (post/page/term options, **reviews**), social share, editor, optimize, theme‑data/licensing, v3→v5 converter. **Ships its own copy of `blocks/` and `lib/`** (authoritative when active; theme copy is the fallback) | **Required** |
| **elementor** 3.16.2 | Page builder (fetched from WordPress.org, not bundled as a zip) | **Required** |
| **sphere-post-views** 1.0.2 | Post view counter with its own `*_popularpostsdata/summary` tables; short endpoint `log-view.php` | Optional |
| **bunyad-amp** 2.5.2 | Fork of the AMP plugin (3 MB) | Optional |
| **bunyad-demo-import** 2.6.7 | Fork of "One Click Demo Import" | For demo import |
| **bunyad-instagram-widget**, **bunyad-shortcodes** (legacy) | Instagram widget / classic‑editor shortcodes | Optional/legacy |

Plus optional WordPress.org plugins offered via TGMPA: Regenerate Thumbnails, Contact
Form 7, Custom Sidebars, Self‑Hosted Google Fonts, Debloat, a crypto ticker.

> **Duplication note.** `smartmag-core` contains a near‑identical second copy of the
> theme's `blocks/` and `lib/` trees (the plugin copy even adds `*/options.php` files).
> When the plugin is active it wins; the theme copy is only a fallback. This duplication
> is intentional in SmartMag's design but is a real maintenance hazard for a fork — see
> `TECHNICAL_RISKS.md`.

## 8. Front‑end delivery (measured)

On the sandbox (default skin, no cache plugin):

- Home / archive: **~27–36 DB queries**, ~4.6 MB PHP peak, **~30 ms** render.
- Single post: ~55 KB HTML, 1 JSON‑LD Article block, correct `<h1>` for the title.
- Enqueued front‑end assets: `style.css` (**206 KB raw / 38 KB gzip** — one monolithic
  file), `theme.js` (54 KB / 16 KB gzip), `jquery.mfp-lightbox.js`, `jquery.sticky-sidebar.js`,
  `lazyload.js` (lazysizes), `icons.css` (ts‑icons), `lightbox.css`, plus Slick/FlexSlider
  only when a slider is present. jQuery + jquery‑migrate are dependencies.
- **Google Fonts are requested from `fonts.googleapis.com`** by default (Public Sans),
  unless the Self‑Hosted Google Fonts plugin is used.
- FontAwesome 4 is loaded only in legacy mode; otherwise the custom `ts-icons` font is used.
- RTL ships as a full 206 KB duplicate `css/rtl/rtl.css`.
- `style.css` uses ~227 media queries, CSS custom properties (~250 `--vars`), and a
  `s-dark` scheme — i.e. modern, variable‑driven, but hand‑authored and shipped without a
  source map or SCSS sources (none are in the repo).

## 9. Observed runtime notices

With `WP_DEBUG` on, the only theme notices observed were PHP "Undefined array key
'query'" warnings from `partials/live-search.php` when the live‑search endpoint is called
without a `query` parameter (lines 10 and 51). Everything else loaded clean on PHP 8.3,
and `php -l` passed on all 253 theme PHP files.

---

## 10. Summary — how the theme works, in one paragraph

WordPress loads `functions.php`, which boots the Bunyad service‑locator framework and the
`Bunyad_Theme_SmartMag` class; that class registers image sizes, assets, menus, sidebars
and dozens of feature hooks. Requests flow through thin standard template files that
resolve a layout and then call the block engine (`Bunyad::blocks()`), which runs a
configurable `WP_Query` and renders listing/loop views; the same engine also answers
`admin-ajax` for pagination/filters/live‑search. Settings come from the Customizer
(stored in one option, read via a flattened cache); the header/footer are composed from
Customizer "builder" data and/or Elementor; reviews, post‑views, social and AMP come from
the required ThemeSphere core plugins. It is a capable, production‑grade news theme —
but it is unmodified ThemeSphere SmartMag, it phones home to ThemeSphere for
licensing/updates, its CSS/design/assets are proprietary, and it carries one confirmed
anonymous content‑disclosure bug in its own block AJAX path (see `TECHNICAL_RISKS.md`).
