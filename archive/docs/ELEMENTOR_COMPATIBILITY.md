# Elementor compatibility

Elementor Pro is not required. The site also works with Elementor deactivated: pages then show the plain text WordPress stores for them.

## The main risk

The live homepage uses SmartMag's own blocks: a feature grid, a grid, news-focus blocks, post lists, headings, social icons and a links list. Elementor removes blocks whose plugin is missing, so without help most of the homepage would go blank once `smartmag-core` is off.

`agrani-core` provides replacements under the same names. They read the settings already saved in the page and show the same news selection in the new design. The saved page is not altered. They switch off while `smartmag-core` is active.

| SmartMag block | Replacement |
|---|---|
| Grid, Large, Overlay, Posts Gallery | Card grid |
| Feature Grid, Focus Grid, News Focus, Highlights | Lead story with smaller stories |
| Posts List, Posts Small | List |
| Heading, Links List, Social Icons, Ad/HTML code | Equivalent |
| Newsletter, Breadcrumbs | **Not replaced**; they disappear |

**These will not look identical.** Not supported: filter tabs, carousels, pagination inside blocks, post-format filtering, and sorting by views or rating (uses date instead).

## Fonts

Elementor text is shown in SolaimanLipi, and Elementor's Google Fonts are not loaded. See `SOLAIMANLIPI_FONT_SETUP.md`.

## New work

Use the **Agrani News** block, in the "Agrani Sangbad" group. Imported blocks remain editable but are not offered for new use.

## Templates and footer

- Pages built in Elementor, or using SmartMag's page-builder templates, are shown full width without a title.
- Extra templates: Full width, Blank canvas, News homepage (built by the theme, without Elementor). Elementor's own Canvas and Full Width templates also work.
- The Elementor footer selected in SmartMag's options is rendered as is. After `sphere-core` is off it cannot be edited until it is rebuilt, for example as footer widgets.
