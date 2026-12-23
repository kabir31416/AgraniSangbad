# TECHNICAL_RISKS.md

Security, compatibility, performance and maintenance risks, by severity. Items marked
**(reproduced)** were confirmed on a live WordPress 7.2 / PHP 8.3 sandbox running this
theme with its required core plugins. No theme files were modified to produce them;
requests were made against an unmodified install.

Severity key: **High** = fix before any public launch · **Medium** = fix soon ·
**Low** = hygiene/maintainability.

---

## Security

### R1 — HIGH **(reproduced): Anonymous disclosure of draft, pending and scheduled posts**

**Where:** `blocks/ajax.php` (`wp_ajax_nopriv_bunyad_block`) → `blocks/base/loop-block.php`
`process()` → `main-custom` query path. Present in the **theme itself** (confirmed: the
leak still occurs with `smartmag-core`/`sphere-core` deactivated).

**What happens:** The public, unauthenticated AJAX endpoint renders a block from
caller‑supplied props. When `query_type=section` with
`section_query[query_type]=main-custom` (or `query_type=main-custom`), the engine clones
and **re‑executes the main query merging the caller's query vars but never forcing
`post_status => publish`**. Because `admin-ajax.php` runs in `is_admin() === true`
context, `WP_Query` then returns **all statuses**.

**Proven impact:** A single anonymous request to that endpoint (exact request withheld:
this repository is public and the live site runs this theme)
returned the **titles and full post content** of seeded `draft`, `pending` and `future`
(scheduled) posts. For a news portal this means **embargoed/scheduled stories and
unpublished drafts can be read before publication** by anyone. (The dedicated `custom`
query path *does* force `publish` and is safe; only the `main-custom`/`section→main-custom`
path is affected.)

**Fix direction:** In the `main-custom`/section re‑query, force
`post_status => 'publish'` (and `perm => 'readable'`) for non‑privileged contexts, or
bail out of `main-custom` entirely on `nopriv` AJAX. Because this is GPL PHP you may patch
it directly in a fork, or neutralise it from a companion plugin via the
`bunyad_block_query_args` filter (force `post_status=publish` when `!is_user_logged_in()`
/ `!current_user_can('read_private_posts')`). Report upstream to ThemeSphere as well.

**Mitigation available:** the `agrani-hotfix` plugin in this repository.

### R2 — MEDIUM **(reproduced): `posts` cap bypass → resource‑exhaustion / scraping**

**Where:** `blocks/ajax.php` caps posts with `min(intval($props['posts']), 100)`.

**What happens:** `min(intval(-1), 100)` is `-1`, which `WP_Query` treats as **unlimited**.
A request with a negative post count returned **all** posts (130 in the sandbox;
unbounded on a real site) in a single response.

**Impact:** Cheap DoS / mass content scraping — one request can force rendering of the
entire post table.

**Fix direction:** Clamp to a positive range, e.g. `max(1, min(intval($posts), 100))`.
Mitigatable from a companion plugin via `bunyad_block_query_args` (cap
`posts_per_page`).

### R3 — MEDIUM: Front‑end rating / like endpoints have no CSRF nonce

**Where:** `smartmag-core/inc/reviews/module.php` (`wp_ajax_nopriv_bunyad_rate`),
`sphere-core/components/likes/module.php` (`wp_ajax_nopriv_sphere_likes`).

**What happens:** Vote/like de‑duplication relies only on a client cookie
(`bunyad_user_ratings` / `sphere_user_likes`); the prior IP check was removed for GDPR.
No `wp_verify_nonce`. Clearing the cookie (or scripting the endpoint) allows repeated
votes/likes.

**Impact:** Rating/like manipulation (integrity, not disclosure). Lower priority unless
reviews/likes are product‑critical.

**Fix direction:** Add a nonce (as `sphere-post-views` does with its token) and/or
server‑side rate limiting. Only relevant if these features are kept.

### R4 — LOW **(reproduced): PHP notices & loose input in live search**

**Where:** `partials/live-search.php`.

**What happens:** Reads `$_GET['query']` without `isset()` → "Undefined array key
'query'" warnings (lines 10, 51) when called with no query. The value is passed to
`WP_Query` `s` via `sanitize_text_field()` (OK) and into `get_search_link()` inside
`esc_url()` (escaped — not reflected XSS). Still, unguarded superglobal access and notice
noise.

**Fix direction:** Guard the key and validate early. Low risk; cosmetic + hygiene.

### R5 — LOW: `sphere-post-views` short endpoint uses a custom token, SHORTINIT

**Where:** `sphere-post-views/log-view.php`, `inc/endpoint.php`, `inc/helper.php`.

**What happens:** A direct‑loaded endpoint (`SHORTINIT`) increments view counts, guarded
by a home‑grown `wp_hash` token rather than a WP nonce. View‑count inflation is possible;
no sensitive data is exposed.

**Fix direction:** Acceptable for analytics, but harden if view counts drive ranking
("trending"). Consider the standard admin‑ajax endpoint with a nonce.

### R6 — LOW: `extract()` and non‑public CPT queries

- `extract()` is used in `lib/core.php::partial()`, `lib/posts.php`,
  `blocks/loop-posts/base-post.php`, `partials/gallery-format.php`. Input is trusted
  (internal props), so no direct vuln, but `extract()` is fragile (variable collisions)
  and worth refactoring over time.
- A `custom` query with `post_type=wp_block` returned reusable‑block content via the AJAX
  endpoint. Low impact (reusable blocks aren't secret) but confirms the endpoint will
  query non‑public post types if asked; constrain `post_type` to intended types.

### Security positives (verified)

- Output escaping is applied widely and correctly: `Bunyad_Markup::attribs()` escapes
  every attribute key/value; blocks use `esc_url`/`esc_attr`/`esc_html`/`wp_kses_post`;
  headings run through `wp_kses_post`.
- Admin metabox/term/menu saves use capability + nonce checks
  (`wp_verify_nonce`, `current_user_can`). Dashboard license actions use short‑lived
  transient‑backed nonces.
- SQL in `sphere-post-views` uses `$wpdb->prepare()` throughout; no string‑interpolated
  user input into SQL was found.
- No obfuscation, no `eval`/`base64_decode`/`gzinflate` payloads, no committed secrets.

> A full reflected/stored **XSS sweep of block props was only partially completed** (the
> automated fuzz run was interrupted). Manual review shows props flow into `esc_attr`‑ed
> classes/attributes and into `WP_Query` args, and headings through `wp_kses_post`, so no
> obvious injection is apparent — but a complete XSS pass should be done before launch.

---

## Compatibility

### R7 — MEDIUM: Duplicated framework/blocks across theme and `smartmag-core`

`smartmag-core` ships a second, near‑identical copy of `blocks/` and `lib/`. The plugin
copy wins when active; the theme copy is a fallback. **A fix applied in one place silently
does nothing when the other copy is authoritative.** (R1/R2 exist in *both*.) This is the
single biggest maintenance trap for a fork: any patch must be applied to the active copy,
and ideally to both, or moved to a filter‑based companion plugin that works regardless.

### R8 — MEDIUM: Hard dependency on ThemeSphere plugins + Elementor

`sphere-core`, `smartmag-core` and **Elementor** are required. Homepages, custom
headers/footers/archive templates, reviews, social and post‑views live in those plugins.
You cannot run the theme "plugin‑free", and the plugins are vendor‑licensed (split
licence) and vendor‑updated. This constrains both independence and long‑term
maintenance.

### R9 — LOW: WordPress / PHP compatibility

- Installs and runs cleanly on **WordPress 7.2** and **PHP 8.3** (sandbox); `php -l`
  passes on all 253 theme PHP files; declared `Requires PHP: 7.4`.
- A few WP‑version shims exist (e.g. `WP_User_Query` `capability` vs legacy `who`,
  `cookies` comment field) — fine, but confirm against your target WP/PHP before launch.
- The theme ships a `doing_it_wrong` suppression for `_load_textdomain_just_in_time`
  (a WP 6.7 workaround); revisit as WP evolves.

### R10 — LOW: Deprecated/legacy surface

bbPress + WooCommerce template overrides, FontAwesome 4 "legacy mode", classic‑slider,
legacy shortcodes, and a v3→v5 converter are all present. Harmless but increase surface
area and should be pruned for a fresh build (see `EXISTING_FEATURES.md` E6).

---

## Performance

### R11 — MEDIUM: Monolithic, render‑blocking CSS

`style.css` is **206 KB (38 KB gzip)**, loaded on every page, with a full **206 KB RTL**
twin. No critical‑CSS split, no per‑template CSS. The Debloat integration can strip unused
CSS, but out of the box this is a large render‑blocking asset. Plan critical‑CSS / a
lighter design layer.

### R12 — LOW: External Google Fonts by default

Fonts load from `fonts.googleapis.com` unless the Self‑Hosted Google Fonts plugin is
enabled — an extra third‑party request and a privacy/latency consideration (and relevant
for Bengali font subsetting). Self‑host for our build.

### R13 — LOW: jQuery‑era front end

`theme.js` (54 KB) + jQuery + jquery‑migrate + several jQuery plugins (slick, flexslider,
magnific‑popup, sticky‑sidebar). Works and is fast enough (~30 ms server render in the
sandbox), but it's legacy tooling; modernization is optional, not urgent.

### Performance positives

- Only 3 image crops generated by default (disk‑friendly), with `srcset`/lazysizes.
- Home/archive rendered in ~27–36 queries, ~4.6 MB, ~30 ms in the sandbox (no cache).
- Options are read from a pre‑flattened `options-short.php` cache on the front end.

---

## Maintainability

### R14 — MEDIUM: Repository bloat (~150 MB)

`inc/demos/` is ~137 MB of proprietary demo XML/images/widgets. Combined with the 3 MB
AMP zip and vendored assets, the repo is heavy and the demo content isn't ours to ship.
Remove demos from distribution; keep a thin seed if needed.

### R15 — LOW: No build/source artefacts

No SCSS sources, `package.json`, `composer.json`, lockfiles, or source maps are present —
only compiled CSS/JS. Customizing the design means hand‑editing compiled CSS or building a
new layer. Establish our own tooling.

### R16 — LOW: Fork‑update strategy undefined

Because this is a licensed, vendor‑updated theme, there is no clean "pull upstream" path
once forked. Define now whether you (a) stay licensed and layer changes in a child theme +
companion plugin, or (b) hard‑fork and self‑maintain security patches (starting with
R1/R2). See `PROPOSED_ARCHITECTURE.md`.

---

## Priority order for remediation

1. **R1** (disclosure of unpublished posts) — before any public launch.
2. **R2** (posts cap bypass) — same change window.
3. **R7/R8** — decide the fork/child/plugin strategy so fixes land in the authoritative copy.
4. **R3, R4, R5, R6** — before launch if the relevant features are enabled.
5. **R11, R14** — performance + repo hygiene.
6. Remainder — ongoing hardening/modernization.
