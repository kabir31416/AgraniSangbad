# Live site data preservation

The live WordPress database is the source of truth. The new theme and plugins read it; they do not migrate it.

## What was observed on the live site (public pages only, 23 December 2026)

| Item | Finding |
|---|---|
| Published articles | 5,088 (public REST API total) |
| Theme | SmartMag |
| Permalinks | category / year / ID, e.g. `/opinion/2026/22487/` |
| Homepage | Elementor page 6027 |
| Footer | Elementor layout 4088, made with sphere-core |
| Author URLs | `/author/{nicename}/` |

The admin area, database, server files, PHP version and private content were **not** accessible, so nothing below assumes them.

## What each component writes

| Action | Database writes |
|---|---|
| Activating the theme | WordPress's own records only: active theme, menu locations, widget placement. SmartMag's settings stay stored |
| Activating `agrani-core` or `agrani-hotfix` | WordPress's active-plugins list only |
| Saving a staff profile | `agrani_staff_*` rows in user meta for that one user |
| Saving Staff Settings | One option, `agrani_core_settings` |
| Changing a profile slug | `agrani_staff_slug` and `agrani_staff_old_slug` in user meta. `user_nicename` is never changed |
| Removing someone from staff | `agrani_staff_member` becomes `0`; nothing is deleted |
| Site Snapshot | A result message that expires after 60 seconds |

No code changes posts, post authors, slugs, dates, terms, attachments, comments, roles, permalink settings or SEO metadata. There is no migration, activation or uninstall routine.

## Theme-specific settings

| Setting | After the switch |
|---|---|
| Menus | Carried over: SmartMag's main and footer menus were picked up in testing. Confirm on staging |
| Main sidebar widgets | WordPress's own widgets carried over. SmartMag's own widgets disappear while its plugins are off; the settings remain stored |
| Logo | Read from SmartMag's saved option until a logo is set in the Customizer |
| Elementor footer | Read from SmartMag's saved choice and rendered as is |
| Article subtitle, featured video, "hide featured image", primary category label | Read from the existing `_bunyad_*` meta |
| SmartMag shortcodes | Text wrappers keep their text; block-only shortcodes print nothing instead of raw code |
| Reviews and ratings, sponsored-post labels, per-article layouts | Not displayed. Data remains stored |
| SmartMag header design, colours, typography | Not used |
| Use Any Font typeface | Still applied by that plugin over this theme's fonts |

## Proving nothing changed

**Agrani Core → Site Snapshot** (or `wp agrani snapshot`) records counts and fingerprints of posts, users, terms, comments, permalinks and roles. It also lists what depends on SmartMag. Download one before the switch and compare afterwards. The site keeps publishing, so pause publishing between the two snapshots or expect new articles to show as differences.
