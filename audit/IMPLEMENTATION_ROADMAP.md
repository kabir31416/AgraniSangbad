# IMPLEMENTATION_ROADMAP.md

A phased plan to turn SmartMag 10.5.2 into the AgraniSangbad portal, ordered by priority
and dependency. Phases are sequential where dependencies require it; within a phase,
items can parallelize. Effort: S (≤ days) · M (1–2 weeks) · L (multi‑week). **No code has
been written — this is the plan to execute after your approval.**

Cross‑references: `TECHNICAL_RISKS.md` (R#), `EXISTING_FEATURES.md`,
`NEW_FEATURES_FEASIBILITY.md`, `DEPENDENCY_AND_LICENSE_AUDIT.md`,
`PROPOSED_ARCHITECTURE.md`.

---

## Phase 0 — Decisions & legal (gate; do first)

Nothing downstream is safe to finalize until these are settled.

| # | Task | Effort | Depends on | Output |
|---|---|---|---|---|
| 0.1 | **Confirm the purchased ThemeSphere licence** terms (redistribution? resale? independence?) | S | — | Go/no‑go for any public "independent theme" claim |
| 0.2 | Decide **stay‑licensed vs hard‑fork** (updates/support vs self‑maintenance) | S | 0.1 | Update/security strategy (R16) |
| 0.3 | Decide **page‑builder strategy** (keep Elementor / section manager / hybrid) | S | — | Scope for Phase 4 |
| 0.4 | Decide **which optional features are in scope** (reviews, WooCommerce, bbPress, AMP, membership) | S | — | Prune list for Phase 1 |

**Gate:** do not proceed to distribution‑affecting work until 0.1–0.2 are answered.

---

## Phase 1 — Safety, scaffolding & hygiene (highest priority)

Make the site safe to run and establish the architecture before building features.

| # | Task | Effort | Depends on | Notes |
|---|---|---|---|---|
| 1.1 | **Fix R1** — stop anonymous disclosure of draft/pending/scheduled posts | S–M | 0.2 | Filter in `agrani-core` (`bunyad_block_query_args`: force `post_status=publish` for anon/non‑priv AJAX) **and** patch source if hard‑fork. Verify with the reproduction in `TECHNICAL_RISKS.md`. |
| 1.2 | **Fix R2** — clamp `posts` to `1..100` | S | 1.1 | Same filter. |
| 1.3 | Create **child theme `agranisangbad`** + **companion plugin `agrani-core`** scaffolding | S | 0.3 | Architecture foundation. |
| 1.4 | Remove ThemeSphere **demo content** from our distribution (`inc/demos/*`, ~137 MB) | S | 0.1 | Repo hygiene (R14); keep a thin optional seed if useful. |
| 1.5 | Decide + implement **update/phone‑home** posture (keep licensed, or disable `system.theme-sphere.com`/`updates-cdn` calls) | S–M | 0.2 | Don't run unlicensed+unpatched in public; don't impersonate vendor. |
| 1.6 | Prune out‑of‑scope legacy (bbPress, legacy shortcodes/classic slider/FA4 legacy, WooCommerce if unused) | S–M | 0.4 | R10/E6. |
| 1.7 | Harden rating/like/search endpoints if those features stay (R3, R4, R5) | S–M | 0.4 | Nonces + input guards. |
| 1.8 | Finish the **XSS sweep** of block props left incomplete in audit | S | 1.3 | Pre‑launch assurance. |

**Exit criteria:** anonymous AJEX endpoints expose only published content; architecture
layers exist; repo is lean; licence/update posture decided.

---

## Phase 2 — Localization (Bengali‑first)

Core to the product identity; mostly independent of feature work.

| # | Task | Effort | Depends on | Notes |
|---|---|---|---|---|
| 2.1 | Create **`bn_BD` translations** for `bunyad` + `bunyad-admin` (1500+ strings; prioritize front‑end 221 first) | M | 1.3 | Ship `.po/.mo` in child theme/plugin. |
| 2.2 | **Self‑host Bengali fonts** + enable "bengali" subset (not currently exposed) | S–M | 1.3 | Noto Sans/Serif Bengali, Hind Siliguri, Anek Bangla; tune line‑height for Bengali; self‑host (fixes R12). |
| 2.3 | Bengali typography pass in child‑theme CSS | M | 2.2 | Legibility, numerals, headings. |
| 2.4 | **Bilingual content** decision + plugin (WPML/Polylang) if EN+BN content required | M | 0.4 | WPML config already present; update field map as meta is added. |

**Exit criteria:** admin + front end render correctly in Bengali; fonts self‑hosted.

---

## Phase 3 — Brand & design layer

| # | Task | Effort | Depends on | Notes |
|---|---|---|---|---|
| 3.1 | Brand tokens via Customizer + child theme (colors, logo, spacing, dark mode) | S–M | 1.3 | Phase‑1 skinning (PROPOSED_ARCHITECTURE §4.1). |
| 3.2 | Replace **`ts-icons`** font + screenshots/imagery with open/own assets | M | 0.1 | Removes proprietary surface (licensing + independence). |
| 3.3 | Performance: critical CSS / reduce the 206 KB monolith; enable Debloat | M | 3.1 | R11. |
| 3.4 | Choose/retain one skin; drop the rest | S | 3.1 | E/F3. |

**Exit criteria:** site looks like AgraniSangbad, not SmartMag; proprietary assets being
retired; faster CSS delivery.

---

## Phase 4 — Reader‑facing news features (assemble existing)

Most are already present — this phase is configuration + light build.

| # | Task | Effort | Depends on | Notes |
|---|---|---|---|---|
| 4.1 | Homepage per strategy 0.3 (Elementor now, or **section manager** build) | M–L | 0.3, 1.3 | Section manager is the main custom build if chosen. |
| 4.2 | Breaking ticker, featured, latest, category sections, popular/trending, editor's choice, video | S–M | 4.1 | Wire existing blocks/props. |
| 4.3 | Single‑post layout selection + related + reading time + share | S | 3.1 | Pick layouts; localize. |
| 4.4 | Reporter/author profile pages (designation, bio, photo, social) | S–M | 1.3 | Extend existing author system. |
| 4.5 | Ad **placements** via Custom Codes (header/footer/in‑content) | S | — | Manual placement ready now. |
| 4.6 | SEO: NewsArticle/Breadcrumb/Organization schema + Yoast/Rank Math | S–M | — | Builds on existing JSON‑LD. |

**Exit criteria:** a complete, localized reader experience.

---

## Phase 5 — Editorial & admin tooling (companion plugin)

The bulk of genuinely new development. Build in `agrani-core`.

| # | Task | Effort | Depends on | Notes |
|---|---|---|---|---|
| 5.1 | Custom **editorial dashboard** (today's queue, scheduled, drafts, quick stats) | L | 1.3, 5.7 | New. |
| 5.2 | **Breaking‑news** manager (select/order/expiry) feeding the ticker | M | 4.2 | Elevates existing ticker. |
| 5.3 | **Featured‑news** / section curation UI | M | 4.1 | If not using Elementor. |
| 5.4 | **Advertisement manager** (ad units + scheduling + targeting) or integrate Ad Inserter/Advanced Ads | M–L | 4.5 | R‑free custom or 3rd‑party. |
| 5.5 | **Reporter management** + roles/caps (Editor/Reporter/Contributor) | M | 4.4 | Native roles + UI; Members/PublishPress optional. |
| 5.6 | **Editorial workflow** (statuses, calendar, notifications) | M–L | 5.5 | PublishPress or custom. |
| 5.7 | **News analytics** dashboard (views via `sphere-post-views` + GA4) | M | — | Reporting layer over existing data. |
| 5.8 | AgraniSangbad **settings/branding** panel | S | 1.3 | Central config. |

**Exit criteria:** editors manage the portal through purpose‑built, Bengali tooling.

---

## Phase 6 — Advanced / integrations

| # | Task | Effort | Depends on | Notes |
|---|---|---|---|---|
| 6.1 | Advanced live search (filters/suggestions, Bengali‑aware) | M | Phase 4 | SearchWP/Relevanssi or extend existing. |
| 6.2 | Newsletter ESP integration (Mailchimp/Brevo/Sendy) | M | 5.8 | Upgrade the newsletter block. |
| 6.3 | Push notifications (OneSignal/web‑push) | M | — | New 3rd‑party + hooks. |
| 6.4 | Advertisement scheduling | M | 5.4 | If not covered by ad plugin. |
| 6.5 | AMP decision (keep/drop `bunyad-amp`) | S–M | 0.4 | Relevance declining for news. |

---

## Phase 7 — Independence & long‑term

| # | Task | Effort | Depends on | Notes |
|---|---|---|---|---|
| 7.1 | Reimplement depended‑on vendor features (social/reviews/views) in `agrani-core` | L | Phase 5 | Enables dropping `smartmag-core`/`sphere-core` if hard‑fork. |
| 7.2 | Reduce/replace Elementor dependence (if 0.3 chose section manager) | L | 5.3 | Independence. |
| 7.3 | Own CSS/design system with a real build (SCSS/PostCSS, critical CSS) retiring `style.css` | L | Phase 3 | Final step toward genuine design independence. |
| 7.4 | Ongoing security maintenance / upstream‑patch monitoring | ongoing | 0.2 | Especially if hard‑forked. |

---

## Critical path & dependencies (at a glance)

```
0 (decisions/legal)
   └─> 1 (security + scaffolding + hygiene)   ← MUST precede public launch
         ├─> 2 (Bengali localization)
         ├─> 3 (brand/design)
         └─> 4 (reader features) ──> 5 (editorial tooling) ──> 6 (integrations)
                                                               └─> 7 (independence)
```

## Priorities (if resources are constrained)

1. **Phase 0 + 1.1/1.2/1.5** — legal clarity + stop the data leak + sane update posture.
   Non‑negotiable before going live.
2. **Phase 2** — Bengali is the product's reason to exist.
3. **Phase 4** — assemble the (already‑built) reader experience.
4. **Phase 3** — brand it.
5. **Phase 5** — editorial tooling (largest new build).
6. **Phases 6–7** — advanced features and the long march to independence.

## Reminder

This roadmap is planning only. Per the project rules, **no theme source has been
modified and no features have been implemented.** Await explicit approval before starting
Phase 1.
