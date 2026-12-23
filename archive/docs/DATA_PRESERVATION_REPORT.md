# Data preservation report

The live WordPress database is the source of truth. The new theme and plugins read it; they do not migrate it.

## What was observed on the live site (public pages only, 23 December 2026)

| Item | Finding |
|---|---|
| Theme | SmartMag |
| Permalinks | category / year / ID |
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
| Saving Agrani Core settings | One option, `agrani_core_settings` |
| Saving advertisements | One option, `agrani_ads` |
| Customizer settings | The theme's own settings record |
| Quick publishing widget | One new article, when someone presses the button |
| Publishing or first viewing an article whose image does not suit Facebook | A separate file in `uploads/agrani-share/`; no database row, original untouched |
| Popular list | A cached list that expires after 15 minutes |
| Changing a profile slug | `agrani_staff_slug` and `agrani_staff_old_slug` in user meta. `user_nicename` is never changed |
| Removing someone from staff | `agrani_staff_member` becomes `0`; nothing is deleted |
| Site Snapshot | A result message that expires after 60 seconds |

Apart from articles created with the quick publishing widget, no code changes posts, post authors, slugs, dates, terms, attachments, comments, roles, permalink settings or SEO metadata. There is no migration, activation or uninstall routine.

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
| Use Any Font typeface | Not loaded while this theme is active; its settings stay stored |

## Tested in the sandbox

SmartMag → this theme → SmartMag → this theme, reading every row after each step and opening all 232 addresses:

| Data | Rows | Result |
|---|---|---|
| Posts, pages, media | 242 | Identical |
| Post meta, including SEO, featured image and subtitle | 600 | Identical |
| Categories, tags and their links to posts | 11 terms, 371 links | Identical |
| Comments | 71 | Identical |
| Users and author links | 9 | Identical |
| User meta, without sessions | 285 | Identical |
| Addresses and permalink structure | 232 | Same status every time |

Elementor's four render-cache keys and WordPress's editing locks were left out of the post meta comparison: Elementor rewrites its cache when a page is first viewed, under any theme.

**This was sample data.** The same comparison must be made on a copy of the real database before the live switch.

## Proving nothing changed on the real site

**Agrani Core → Site Snapshot** (or `wp agrani snapshot`) records counts and fingerprints of posts, users, terms, comments, permalinks and roles. It also lists what depends on SmartMag. Download one before the switch and compare afterwards. The site keeps publishing, so pause publishing between the two snapshots or expect new articles to show as differences.
