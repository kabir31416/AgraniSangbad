# Admin branding

Controlled by one switch: **Agrani Core → Staff Settings (সেটিংস) → Dashboard branding**. Everything uses WordPress hooks; no core file is changed.

| Area | Change |
|---|---|
| Login | Site logo linking to the site, Bengali text, SolaimanLipi. Works on phones |
| Admin bar | The letter অ in place of the WordPress mark. Its links remain underneath |
| Dashboard | Welcome panel, plus widgets for news counts, latest published, quick publishing and recent activity |
| Menu | Posts are called সংবাদ; order starts Dashboard, News, Media, Comments, Agrani Core. Bengali names follow the user's language |
| Footer | Newsroom name with "powered by WordPress" |

## Where things are

| Requested item | Place |
|---|---|
| ক্যাটাগরি | Under সংবাদ, where WordPress already has it |
| লেখক ও স্টাফ, বিজ্ঞাপন ব্যবস্থাপনা | Under Agrani Core |

They were not repeated as top-level menus, to avoid duplicates.

## Permissions

- Counts come from the database. Authors see the published total and their own drafts, pending and scheduled stories; editors see all.
- Quick publishing offers "Send for review" to people who cannot publish. It replaces WordPress's Quick Draft widget.
- Recent activity lists only stories the person may edit.

## Left alone

Update notices, security warnings, Site Health, plugin menus, plugin and licence notices, Screen Options and Help. Authentication, password reset, two-factor plugins and login limits are not touched; only the appearance of the login page changes.
