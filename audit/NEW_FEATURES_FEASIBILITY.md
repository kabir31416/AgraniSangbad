# NEW_FEATURES_FEASIBILITY.md

Feasibility of the proposed AgraniSangbad features against the **existing** architecture.
These are proposed requirements, not an instruction to build now.

Legend:
- **Exists** — shipped and usable (maybe needs localization/polish).
- **Partial** — building blocks exist; needs assembly/integration.
- **New (native)** — not present, but buildable with native WordPress + our companion
  plugin, no heavy lifting.
- **New (custom)** — requires meaningful custom development (admin UI / integration).
- **3rd‑party** — best served by an external service/plugin.

Effort: S (≤ days) · M (1–2 weeks) · L (multi‑week).

---

## A. Frontend

| Feature | Status | Effort | How / notes |
|---|---|---|---|
| Professional Bengali news homepage | Partial | M–L | Layout blocks exist (A1); homepage is assembled in **Elementor** today. Decide builder strategy (§Homepage below). Needs Bengali typography + our design. |
| Breaking‑news ticker | **Exists** | S | `partials/header/ticker.php`, query‑driven; add as a header row. Localize label. |
| Featured news | **Exists** | S | Featured area / sticky / `featured_post` meta + feat‑grid/large blocks. |
| Latest news | **Exists** | S | Default archive/grid loops. |
| Category‑wise sections | **Exists** | S | Multiple `Loops\*` blocks with `cat`/`terms` props. |
| Popular & trending news | **Exists** | S–M | `sort_by=views`/`views-7days` via `sphere-post-views`; falls back to comment count without it. |
| Video news | **Exists** | S | `video`/`audio` post formats + featured‑video auto‑embed; filter blocks by post format. |
| Advanced single‑news page | **Exists** | S–M | 8 single layouts (classic/modern/cover/large…); pick/skin ours. |
| Related news | **Exists** | S | `Bunyad::posts()->get_related()` (tags/cats/YARPP). |
| Reporter profiles | **Exists / Partial** | S–M | Author archive + author social meta fields (`partials/author.php`). Extend with designation/bio/photo for a richer reporter page. |
| Advertisement placements | **Exists** | S | "Custom Codes" (header/footer/in‑content, device + after‑N‑paragraphs) + an Ads widget + Elementor. Good enough for manual placement. |
| Responsive mobile‑first layout | **Exists** | S | ~227 media queries; dedicated mobile header. Verify against our design. |
| Bengali + English language support | Partial | M | Infra present (text domains `bunyad`/`bunyad-admin`, WPML config, Bengali fonts in picker). **No Bengali translation shipped.** Needs: `bn_BD` `.po/.mo`, self‑hosted Bengali font + "bengali" subset (the subset isn't in the current charset option list), multilingual plugin (WPML/Polylang) if truly bilingual content. |
| Dark mode | **Exists** | S | `inc/dark-mode.php` (localStorage + `prefers-color-scheme`). |

## B. Advanced Admin Dashboard

| Feature | Status | Effort | How / notes |
|---|---|---|---|
| Custom editorial dashboard | New (custom) | L | No bespoke editorial dashboard today (only the SmartMag theme/license/demos admin). Build in our companion plugin. |
| Breaking‑news management | Partial → New (custom) | M | Ticker reads a query/tag today. A managed UI (pick/order breaking items, expiry) is custom. |
| Featured‑news management | Partial | M | Via `featured_post` meta + sticky + block config now; a dedicated manager is custom. |
| Homepage section manager | New (custom) | L | Today homepages are Elementor pages. A non‑Elementor "section manager" (drag/order category rows) is a custom build — a major decision (see §Homepage). |
| Advertisement manager | Partial → New (custom) | M | Custom Codes cover placement; a manager (ad units, scheduling, targeting, reporting) is custom or **3rd‑party** (e.g. Ad Inserter / Advanced Ads). |
| Reporter management | New (native/custom) | M | Native users/roles + extended profile fields; custom UI if you want an editor‑facing reporter manager. |
| Editorial workflow (draft→review→publish) | New (custom) / 3rd‑party | M–L | Not present. Use **PublishPress** (statuses, calendar, notifications) or build. |
| User & role management | New (native) / 3rd‑party | S–M | Native WP roles/caps; **Members**/**User Role Editor** for UI. Reporter/Editor/Contributor map to WP roles. |
| News analytics | Partial | M | `sphere-post-views` gives view data; a dashboard/report view is custom, or integrate GA4. |
| Theme branding & settings | **Exists** | S | Customizer options framework; add our settings section in the companion plugin. |
| Language management | 3rd‑party | M | WPML/Polylang for content; our `.mo` files for UI strings. |

## C. Future Advanced Features

| Feature | Status | Effort | How / notes |
|---|---|---|---|
| Advanced live search | Partial | M | Live AJAX search exists (`inc/search.php`); "advanced" (filters, suggestions, relevance) needs work or **3rd‑party** (SearchWP / Relevanssi), especially for Bengali stemming. |
| News scheduling | **Exists (native)** | S | WordPress scheduled posts. (Fix R1 so scheduled posts aren't leaked.) |
| Social sharing | **Exists** | S | `sphere-core`/`smartmag-core` social share. |
| Article reading time | **Exists** | S | `read_time` meta item (`blocks/post-meta`, `get_read_time()`). |
| News view analytics | **Exists/Partial** | S–M | `sphere-post-views`; dashboard/reporting custom. |
| Editor's choice | **Exists** | S | Sticky/`featured_post` meta + a dedicated block/heading. |
| Trending news | **Exists** | S | `sort_by=views-7days`. |
| Advertisement scheduling | New (custom) / 3rd‑party | M | Custom Codes have no scheduling; use an ad plugin or build. |
| Newsletter integration | Partial → New | M | Newsletter block exists but needs a real ESP (Mailchimp/Sendy/Brevo) integration in the companion plugin. |
| Push notification integration | New (3rd‑party) | M | Not present. Use OneSignal / web‑push service + our hooks. |
| Advanced SEO compatibility | **Exists/Partial** | S–M | JSON‑LD Article/Review present; Yoast "primary category" integration present. Add NewsArticle/Breadcrumb/Organization schema, sitemaps via Yoast/Rank Math. |

---

## Homepage / page‑builder decision (critical, affects effort everywhere)

Today the homepage and custom headers/footers/archive templates are built with
**Elementor** + the ThemeSphere layout plugins. Three paths:

1. **Keep Elementor** — fastest; editors use Elementor to arrange sections. Ties you to
   Elementor + `sphere-core`/`smartmag-core`. Lowest effort, least independence.
2. **Block‑theme / section manager (custom)** — build an AgraniSangbad "homepage section
   manager" (ordered category rows, each a `Loops\*` block). Highest editorial control and
   independence; **L** effort; this is where most custom work concentrates.
3. **Hybrid** — ship a curated set of homepage templates (our PHP + blocks) with a small
   settings UI, Elementor optional. Balanced.

Recommendation and rationale are in `PROPOSED_ARCHITECTURE.md` and sequenced in
`IMPLEMENTATION_ROADMAP.md`.

---

## What's genuinely ready vs. what needs building

- **Ready now (just localize/skin):** ticker, featured, latest, category sections,
  popular/trending, video, single layouts, related, reading time, dark mode, social
  share, native scheduling, ad placement via Custom Codes, author/reporter pages,
  view tracking, base schema.
- **Needs integration (companion plugin):** editorial dashboard, homepage section
  manager, ad manager/scheduling, newsletter ESP, push notifications, editorial
  workflow/roles UI, analytics reporting, full Bengali localization.
- **Needs 3rd‑party:** push notifications, advanced search (Bengali‑aware), possibly ad
  management and editorial workflow.

The architecture supports the vision well; the net‑new work is admin/editorial tooling +
localization, not the reader‑facing front end.
