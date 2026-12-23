# DEPENDENCY_AND_LICENSE_AUDIT.md

> **This is not legal advice.** It records what the files assert and what that implies.
> Decisions about redistribution, rebranding and "independence" need review by someone
> qualified, and ideally confirmation from ThemeSphere about your specific purchased
> licence. The project rules for this audit are followed: **no copyright or licence
> notice was removed, and no claim of legal independence is made.**

---

## 1. The governing licence — ThemeSphere "Split Licence"

`LICENSE.txt` and the `style.css` header state the theme is a **split licence** in three
parts:

1. **PHP code + integrated HTML → GPL.** You may copy, modify and deploy it, *provided you
   comply with the GPL*. You may **not** represent the original author's code as your own,
   nor redistribute it under terms incompatible with the GPL. Trademarks are explicitly
   excluded.
2. **Some bundled libraries/plugins that use an API → may not be GPL** PHP/HTML.
3. **"All other parts — including but not limited to the CSS code, images, APIs, datasets
   and design — are proprietary"** and licensed only per the terms of *your purchased
   licence*.

- `License URI: https://theme-sphere.com/terms-of-service/#license`
- `Copyright: (c) 2026 ThemeSphere.`

### What this means in practice

| Part of the theme | Licence | Can we modify? | Can we redistribute / "own" it? |
|---|---|---|---|
| PHP + inline HTML (`*.php`, templates, framework, block engine) | **GPL** | Yes | Yes, **but it stays GPL** and ThemeSphere's authorship/copyright must be preserved; you cannot pass it off as original or relicense it restrictively. |
| **CSS** (`style.css`, `css/rtl/rtl.css`, `css/skin-*`, Customizer CSS) | **Proprietary** | Only under your purchased licence | **No** — not yours to redistribute or to claim as an independent design. |
| **Design / layout / look‑and‑feel** | **Proprietary** | — | **No.** |
| **Images** (`screenshot.png`, `admin/images/*`, demo images) | **Proprietary** | — | **No.** |
| **`ts-icons` icon font** (`css/icons/fonts/*`) | **Proprietary** | — | **No.** |
| **Demo datasets** (`inc/demos/*.xml/.dat/.json`) | **Proprietary** | — | **No.** |
| Trademarks "SmartMag", "ThemeSphere", "Bunyad" | Trademark | — | **No** — do not reuse the names/branding. |

**Consequence for the project vision.** Rebranding the theme to "AgraniSangbad" does
**not** make it legally independent. It remains a derivative of SmartMag. The GPL parts
can be forked (keeping notices and GPL); the CSS, design, icon font, images and demos
are proprietary and cannot simply be rebranded and shipped as your own. Genuine
independence requires **replacing the proprietary layer with your own** (new CSS/design
system, your own icons, your own images/demos) and, even then, the underlying forked PHP
is a GPL derivative that must credit ThemeSphere. If you intend to **sell or
redistribute** the result, get the purchased‑licence terms reviewed first.

> **Do not** remove or alter the `style.css` header, `LICENSE.txt`, or any copyright
> notice as a way to "make it ours". That does not create ownership and may breach both
> the GPL (for the PHP) and the proprietary terms (for the rest).

---

## 2. Original‑vendor branding & references still in the code

These confirm the theme is unmodified SmartMag and must be addressed for any
"independent" product (changing them is allowed for the GPL PHP, but changing them does
not confer ownership):

- `style.css`: `Theme Name: SmartMag`, `Author: ThemeSphere`, theme URI
  `smartmag.theme-sphere.com`.
- Footer default copyright string `{copy} {year} ThemeSphere. Designed by ThemeSphere`
  (`admin/options/footer.php`, `admin/options-short.php`).
- Admin dashboard, "Buy SmartMag", docs/support links to `theme-sphere.com`
  (`inc/admin/*`, `admin/options/*`).
- `README.txt` → ThemeSphere docs/support URLs.
- Text domain `bunyad`, framework name "Bunyad", slug `smartmag` throughout.
- 63 demo imports referencing `smartmag.theme-sphere.com` and ThemeSphere demo articles.

---

## 3. Vendor services / APIs the theme depends on (phone‑home)

| Endpoint | Purpose | File |
|---|---|---|
| `https://system.theme-sphere.com/wp-json/api/v1/verify-key` | License key verification | `inc/admin/dashboard.php` |
| `https://system.theme-sphere.com/wp-json/api/v2/update` | Theme update check (sends `X-API-KEY` license, theme, version, skin) | `inc/admin/theme-updates.php` |
| `https://updates-cdn.theme-sphere.com` | Update package downloads (only this host is accepted as a package source) | `inc/admin/theme-updates.php` |
| `https://system.theme-sphere.com/wp-json/api/v1/theme-data` | "Theme data" / support/subscription status | `smartmag-core/inc/theme-data.php` |
| `https://system.theme-sphere.com/plugin-versions.json` | Bundled‑plugin updates | `sphere-core/lib/plugin-updates.php` |
| `https://theme-sphere.com/member-area/` | License de‑activation redirect | `inc/admin/dashboard.php` |
| `https://use.typekit.net/…` , `https://fonts.googleapis.com/…` | Typekit / Google Fonts (optional/opt‑in) | `inc/theme.php`, `inc/admin/editor.php` |

**Implications.** Updates, security notifications and support are gated on a ThemeSphere
licence. If you fork and strip the phone‑home (permitted for the GPL PHP), you lose
official updates and security patches and must maintain the code yourself. Keeping the
phone‑home requires a valid licence and keeps you tied to the vendor. **Either way, don't
present the product as ThemeSphere's, and don't fabricate a licence/update server that
impersonates theirs.**

---

## 4. Third‑party components (redistributable, with notices)

These carry their own open licences and may be redistributed if their notices are kept.
Several are ThemeSphere **forks** of GPL plugins:

| Component | Upstream | Licence (as declared) |
|---|---|---|
| TGM Plugin Activation (`lib/vendor/class-tgm-plugin-activation.php`) | tgmpluginactivation.com | GPL‑2.0+ |
| Slick (`js/jquery.slick.js`) | Ken Wheeler | MIT |
| FlexSlider (`js/*flexslider*`) | WooThemes | GPL‑2.0 |
| Magnific Popup (`js/jquery.mfp-lightbox.js`) | Dmitry Semenov | MIT |
| Theia Sticky Sidebar (`js/jquery.sticky-sidebar.js`) | WeCodePixels | MIT |
| lazysizes (`js/lazyload.js`) | — | MIT |
| MicroModal (`js/micro-modal.js`) | Ghosh | MIT |
| FontAwesome 4 (`css/fontawesome/*`) | Dave Gandy | Font: SIL OFL 1.1, CSS: MIT |
| Selectize (`inc/core/assets/js/selectize.js`) | selectize.js | Apache‑2.0 |
| fitVids (in `theme.js`) | — | WTFPL |
| **Bunyad AMP** (`bunyad-amp.zip`) | ampproject/amp‑wp (fork) | GPL‑2.0+ |
| **Bunyad Demo Import** (`bunyad-demo-import.zip`) | One Click Demo Import + awesomemotive importer (fork) | GPL‑3.0 |
| **sphere‑post‑views** | based on WP Popular Posts | GPL‑2.0+ |
| Elementor (required, from wp.org) | Elementor Ltd | GPL‑3.0 (free edition) |

> `sphere-core` and `smartmag-core` are themselves declared **"ThemeSphere Split"** (the
> same split licence as the theme) — so their PHP is GPL but any bundled proprietary CSS/
> assets inside them are not. The `bunyad-amp`, `bunyad-demo-import` and `sphere-post-views`
> plugins declare standard GPL.

No obfuscated, encoded, or malicious code was found (no `eval`/`base64_decode`/
`gzinflate` payloads; `extract()` appears only on trusted internal data). No API keys,
tokens, passwords or secrets are committed in the theme or plugins, and none were found
embedded in the demo `.dat`/`.xml`/`.json` files.

---

## 5. Components that cannot safely be redistributed "as our own"

- The proprietary **CSS / design / skins** (`style.css`, `css/rtl/rtl.css`, `css/skin-*`,
  Customizer CSS).
- The **`ts-icons`** icon font and **all theme/admin/demo images**.
- The **demo datasets** in `inc/demos/*` (ThemeSphere demo articles/images, plus embedded
  third‑party media such as Twitter/Vimeo/SoundCloud embeds).
- The **SmartMag/ThemeSphere/Bunyad names and branding**.

These are exactly the parts a real "AgraniSangbad" product must build itself.

---

## 6. Recommendations (licensing)

1. **Confirm your purchased licence terms** with ThemeSphere before any redistribution,
   resale, or public "independent theme" claim. A single‑site end‑user licence does not
   grant redistribution of the proprietary parts.
2. **Keep all copyright/licence notices intact** during development. Attribute
   ThemeSphere for the forked GPL PHP.
3. **Treat the proprietary layer as replaceable, not reusable**: plan to build your own
   CSS/design system, icon set and demo content. This is both the licensing path toward
   independence and good engineering (see `PROPOSED_ARCHITECTURE.md`).
4. **Decide on updates deliberately.** Either retain the vendor relationship (licence +
   phone‑home) for security updates, or fork and self‑maintain — but do not run an
   unlicensed, unpatched copy of a commercial theme on a public news site.
5. **Do not impersonate.** Never ship anything that presents your site/product as
   ThemeSphere, nor stand up a fake licence/update endpoint.
6. Remove the ThemeSphere demo content from your distribution (also fixes ~137 MB of
   repo bloat).
