# PROPOSED_ARCHITECTURE.md

Recommended architecture for transforming SmartMag 10.5.2 into the AgraniSangbad news
portal. The recommendation follows from the actual audit — it does **not** assume a
rebuild.

---

## 1. Guiding principle

**Do not rebuild from scratch.** The audit found a mature, reliable reader‑facing engine
(block/query system, image handling, schema, post‑views, AMP, header builder). Rebuilding
that would discard years of hardening for no technical gain. The real work is:
localization, editorial tooling, security fixes, and progressively replacing the
*proprietary design layer* (which is also the licensing path toward independence).

Equally, **"independence" is earned by replacement, not by renaming** (see
`DEPENDENCY_AND_LICENSE_AUDIT.md`). So the architecture is designed to let us swap out
proprietary/vendor pieces incrementally without breaking the site.

---

## 2. Recommended shape: Parent (forked theme) + Child theme + Companion plugin

```
WordPress (native: posts, users/roles, scheduling, taxonomy, media, REST)
│
├── Parent theme  = forked SmartMag (GPL PHP), kept as pristine as practical
│                   + our security patches (R1/R2) if we hard‑fork
│
├── Child theme  "agranisangbad"  ← all presentation & brand
│     • Bengali‑first design system / CSS (progressively replaces style.css)
│     • template/partial overrides, our logos/icons, screenshot
│     • bn_BD translations, self‑hosted Bengali fonts
│
├── Companion plugin  "agrani-core"  ← all business logic & editorial features
│     • editorial dashboard, homepage section manager, ad manager,
│       reporter management, newsletter/ESP, push, analytics reporting
│     • security hardening via filters (force post_status=publish on anon
│       block queries; clamp posts-per-page) so fixes survive theme updates
│     • registers our settings, roles/caps, any CPTs/taxonomies we add
│
└── Vendor/ThemeSphere plugins (sphere-core, smartmag-core, Elementor)
      • kept while needed; isolated behind our plugin so they can be reduced later
```

### Why these three layers

- **Child theme** keeps *all brand/design* separate from the forked PHP. If we stay
  licensed, the parent can still receive vendor updates without clobbering our look. If we
  hard‑fork, the child still cleanly separates "ours" from "theirs".
- **Companion plugin ("agrani‑core")** keeps *business logic and editorial features* out
  of the theme, so they survive any theme change and aren't entangled with proprietary
  CSS. This is also where security fixes live as **filters** — critically, filters work
  regardless of whether the theme copy or the `smartmag-core` copy of the block engine is
  authoritative (the duplication trap, R7).
- **Native WordPress first.** News content is ordinary `post`s; reporters are `user`s with
  roles; scheduling, revisions, taxonomy and the REST API are native. Add CPTs/taxonomies
  only where justified (e.g. an `advertisement` CPT for the ad manager). Avoid
  reinventing what WP already does well.

---

## 3. Security hardening via the companion plugin (survives the duplication trap)

Rather than editing the block engine in two places, neutralise R1/R2 from `agrani-core`:

- Hook `bunyad_block_query_args`: when the request is `wp_doing_ajax()` and the user is not
  logged in / lacks `read_private_posts`, force `post_status => 'publish'` and clamp
  `posts_per_page` to `1..100` (fixes R1 + R2 regardless of which block copy runs).
- Optionally short‑circuit `main-custom` on `nopriv` AJAX.
- Add nonces to rating/like endpoints if those features are kept (R3).

If we **hard‑fork** (no vendor updates), also patch the source directly in the
authoritative copy and remove the phone‑home. If we **stay licensed**, keep the
filter‑based mitigations *and* report R1/R2 upstream so official patches land.

---

## 4. Design layer strategy (toward independence)

1. **Phase 1 — skin on top.** Override brand tokens (colors, fonts, logo, spacing) via the
   child theme and Customizer. Keep SmartMag CSS underneath. Fast, low risk.
2. **Phase 2 — Bengali‑first typography.** Self‑host a Bengali font stack (e.g. Noto
   Sans/Serif Bengali, Hind Siliguri, Anek Bangla), set the "bengali" Google‑Fonts subset
   (not currently exposed), and tune line‑height/letter‑spacing for Bengali legibility.
   LTR (no RTL needed).
3. **Phase 3 — replace proprietary assets.** Swap the `ts-icons` font for an open icon set
   / inline SVG; replace screenshots and any demo imagery with our own. This removes
   proprietary surface and moves us toward genuine independence.
4. **Phase 4 — own design system (optional, long‑term).** Introduce our own CSS (ideally
   with a real build: SCSS/PostCSS, critical‑CSS split) and retire `style.css` section by
   section. This is also the point at which the product is substantially "ours" in design.

Pair this with performance work (R11/R12): critical CSS, self‑hosted fonts, keep the
3‑crop image policy.

---

## 5. Page‑builder / homepage decision

See `NEW_FEATURES_FEASIBILITY.md` for the three options. Recommended default:

- **Short term:** keep Elementor for the homepage so editorial can launch quickly.
- **Medium term:** build a **homepage section manager** in `agrani-core` (ordered category
  rows mapped to existing `Loops\*` blocks) to reduce Elementor dependence and give
  editors a news‑specific tool. This also reduces reliance on the vendor plugins over
  time.

This keeps a fast path to launch while steering toward independence and a purpose‑built
editorial experience.

---

## 6. Vendor‑plugin containment

`sphere-core` and `smartmag-core` are required today (reviews, social, header builder,
Elementor widgets, layouts). Strategy:

- Keep them initially; treat them as external dependencies behind `agrani-core`.
- Re‑implement the few features we actually depend on (social share, reviews if kept,
  post‑views) in `agrani-core` **over time**, so the vendor plugins can eventually be
  dropped if we hard‑fork. Do this feature‑by‑feature, not big‑bang.
- `sphere-post-views` is reasonably self‑contained; it can stay or be reimplemented later.

---

## 7. What to avoid

- **Editing files inside the parent theme or `smartmag-core` directly** when a child‑theme
  override or a filter in `agrani-core` will do — it breaks updatability and loses fixes
  in the block‑engine duplication.
- **Stripping branding/notices as a substitute for actual replacement** — it confers no
  ownership and risks licence breach (see licensing doc).
- **A from‑scratch rebuild** — not justified by the audit.
- **Deep new coupling to Elementor** if we intend independence; prefer native/blocks for
  net‑new editorial tooling.

---

## 8. Target architecture summary

| Concern | Where it lives | Rationale |
|---|---|---|
| Reader‑facing rendering, queries, images, schema, AMP | Forked parent theme (GPL PHP) | Mature; reuse. |
| Brand, design, Bengali typography, templates | Child theme `agranisangbad` | Isolates presentation; updatable; path to independence. |
| Editorial dashboard, homepage sections, ads, reporters, newsletter, push, analytics, roles | Companion plugin `agrani-core` | Business logic independent of theme; survives updates. |
| Security hardening (R1–R3) | `agrani-core` filters (+ source patch if hard‑fork) | Works despite block‑engine duplication. |
| Content, users, scheduling, taxonomy, REST | Native WordPress | Don't reinvent. |
| Multilingual content | WPML/Polylang | Bengali + English. |
| Advanced search / push / ad scheduling | 3rd‑party where mature | Buy, don't build, unless differentiating. |

This delivers the vision while keeping the reliable parts, confining risk and cost to the
genuinely new work, and leaving a clear, legal path toward an independent AgraniSangbad
platform.
