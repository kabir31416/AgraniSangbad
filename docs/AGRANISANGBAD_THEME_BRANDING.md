# Theme branding

| Item | Value |
|---|---|
| Name | AgraniSangbad Theme |
| Folder and text domain | `agranisangbad` (was `agrani-sangbad` in Phase 1) |
| Version | 2.0.0 |
| Author | Agrani Sangbad |
| Screenshot | A real page of this theme with sample stories. The newspaper's name is set in type; no logo was drawn |

If the Phase 1 folder was ever installed on a test site, install this one beside it, activate it, then remove the old one. Customizer choices made for the old folder have to be made again.

## Relation to SmartMag

The theme contains no SmartMag, Bunyad or ThemeSphere code, styles, icons or images, and calls none of their functions. The names still appear in three files because the theme **reads** settings SmartMag saved in the database: the logo, social links, article subtitle, featured video, "hide featured image" and main category. Removing those reads would lose information readers see today.

`AgraniSangbadTheme/` in this repository is the original SmartMag source with its notices intact. It is commercial software by ThemeSphere. Renaming a folder does not change who owns it, and it should not be distributed or described as Agrani Sangbad's work. If it is not needed here, move it to private storage.

Third-party assets and their licences are listed in `agranisangbad/LICENSES.md`.

## Logo

Used in this order: Customizer → Site Identity, then the logo already chosen in SmartMag, then the site name as text.

## Settings

Appearance → Customize → **AgraniSangbad settings** (অগ্রণী সংবাদ সেটিংস)

| Section | Settings |
|---|---|
| Header | Date, social links, sticky menu |
| Homepage | Number of top stories, up to six category sections |
| News page | Reading time, updated time, number of related stories, default image |
| Typography and colour | Article text size, accent colour |
| Social media | Facebook, X, YouTube, Instagram, Telegram, WhatsApp |
| Footer | Editor, address and contact text |

Advertisements are under **Agrani Core → Advertisements (বিজ্ঞাপন ব্যবস্থাপনা)**, so they survive a theme change. Search titles and descriptions stay in the SEO plugin.

The homepage section applies when the front page shows latest posts, or a page uses the "News homepage" template. An Elementor homepage keeps its own layout.
