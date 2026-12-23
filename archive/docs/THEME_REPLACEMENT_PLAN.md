# Theme replacement plan

## Components

| Folder | Installs as | Purpose |
|---|---|---|
| `agrani-hotfix/` | Plugin | Protects the live site while SmartMag is active, and repairs its share icons |
| `agrani-core/` | Plugin | Staff, profiles, QR codes, share images and SEO tags, advertisements, Bengali interface, admin branding, snapshot, compatibility with SmartMag content |
| `agranisangbad/` | Theme | The new front end |

`AgraniSangbadTheme/` is the untouched SmartMag source.

## Order

1. **Now, on the live site:** back up, then install and activate `agrani-hotfix`. It works with SmartMag.
2. **Staging:** copy the live files and database to a password-protected, noindexed staging site. Turn off outgoing email and scheduled posting there.
3. On staging, activate `agrani-core` with SmartMag still active. Open Site Snapshot, read "What depends on SmartMag", and download the snapshot.
4. Create staff profiles. This can also be done on the live site before the theme changes, because profiles work with SmartMag.
5. Activate AgraniSangbad Theme. Check the site, then deactivate `smartmag-core` and `sphere-core`.
6. Compare with the snapshot and complete the checks in `STAGING_TEST_REPORT.md`.
7. Get approval, then follow the cutover checklist.

## Production cutover checklist

- [ ] Staging approved in writing
- [ ] Full database and files backup taken today, downloaded, and test-restored
- [ ] Quiet hour chosen, publishing paused
- [ ] `agrani-hotfix` active
- [ ] `agrani-core` active, snapshot downloaded
- [ ] Theme uploaded and activated in Appearance → Themes
- [ ] Homepage, five old articles from different years, five categories, a tag, search and three profiles checked on desktop and phone
- [ ] `smartmag-core` and `sphere-core` deactivated (**not deleted**), same checks repeated
- [ ] Elementor → Tools → Regenerate CSS, and page/CDN cache cleared
- [ ] Snapshot compared: no differences
- [ ] Settings → General → Site Language set to বাংলা, if wanted
- [ ] Ads, analytics and visitor counter working
- [ ] Facebook table in `FACEBOOK_OPEN_GRAPH_FIX.md` completed
- [ ] Publishing resumed
- [ ] SmartMag kept installed for at least 30 days, for rollback

No permalink change is made, so there is no redirect plan. The only new redirects are from a staff member's old author URL when someone deliberately changes their slug.
