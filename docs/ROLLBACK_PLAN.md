# Rollback plan

Because the switch changes no content, going back means reactivating SmartMag. **Do not restore the database for a design problem**: articles published since the backup would be lost.

## Return to SmartMag (a few minutes)

1. Plugins: activate `sphere-core`, then `smartmag-core`.
2. Appearance → Themes: activate SmartMag.
3. Keep `agrani-hotfix` active. `agrani-core` can stay active; profiles and QR codes work with SmartMag.
4. Check menus and widgets, then clear page, Elementor and CDN caches.
5. Compare with the snapshot.

## If the admin area does not open

By FTP or the hosting file manager, rename `wp-content/themes/agrani-sangbad` and, if needed, `wp-content/plugins/agrani-core`. WordPress stops loading them. Then sign in and follow the steps above.

## Restore the database only if

The snapshot comparison shows existing content changed or missing. First export everything published since the backup, then restore, then re-enter those items.

## Removing agrani-core

Deactivating or deleting it leaves staff details in user meta, so reinstalling brings them back. Profile pages revert to ordinary author archives. Custom slugs stop working while it is off, so **printed QR codes for people with a custom slug will return "not found"**.
