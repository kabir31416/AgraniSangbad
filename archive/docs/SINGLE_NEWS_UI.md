# News page

The design is original. Dhaka Post's site refused automated access, so it was not inspected; the structure follows the elements listed in the brief. No code, style or asset was taken from it.

## Order on the page

1. Home › category (the category label), headline, optional subtitle
2. Author photo, name and designation linking to the profile; share buttons for Facebook, WhatsApp, Telegram, X, LinkedIn and Copy Link
3. Published time, updated time, reading time
4. Main image with caption, or the featured video
5. Article text
6. Tags, author box, related news, comments

On desktop a 320 px sidebar holds an advertisement, Latest and Popular tabs, and any widgets. Below 1040 px it moves under the article.

## Rules

| Element | Rule |
|---|---|
| Subtitle | Read from the field SmartMag already saved |
| Author | Staff profile details when public, otherwise the WordPress name. Account email is never shown |
| Updated time | Shown when the article changed more than ten minutes after publication |
| Reading time | 180 words a minute, rounded, at least one minute |
| Main image | Own proportions kept. Portrait and small images are centred, not stretched. Not lazy-loaded |
| Related news | Stories sharing a tag, then newest from the same category. Published only, never the same story |
| Popular | Views of the past seven days recorded by the installed post-views plugin, refreshed every 15 minutes. The tab is hidden when there is no data |

## Advertisements

Agrani Core → Advertisements (বিজ্ঞাপন ব্যবস্থাপনা): below the menu, before the text, after a chosen paragraph, after the text, sidebar, above the footer. Each is labelled বিজ্ঞাপন. Empty positions print nothing. Only people allowed to post unfiltered HTML can change them. Password-protected articles show no ads around the text.
