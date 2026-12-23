# SolaimanLipi

| Item | Detail |
|---|---|
| Version | 2.002, designed by Solaiman Karim, developed by Al Mamun Hossen, © Ekushey |
| Licence | SIL Open Font License 1.1, as stated inside the font. Text in `assets/fonts/OFL-SolaimanLipi.txt` |
| Files | `solaimanlipi-regular.woff2` (83 KB), `solaimanlipi-bold.woff2` (82 KB) |
| Weights | 400 and 700, the only two that exist. Other weights are not declared |
| Stack | `SolaimanLipi, "Noto Sans Bengali", sans-serif` |

The files are declared once, in `assets/fonts.css`, with `font-display: swap`. The regular weight is preloaded. They load on the public site, the login page, the dashboard and Agrani Core screens. Nothing is fetched from another server.

## Other font sources

- **Use Any Font** forces its own typeface on every element with `!important`. While this theme is active its public stylesheet is not loaded. The plugin's settings are untouched, and its font returns with any other theme. It can be deactivated once this theme is live.
- **Elementor** normally loads fonts from Google. This theme stops that and shows Elementor text in SolaimanLipi. Sizes, colours and layout from Elementor remain. The font chosen in the editor is still saved, but not displayed.

## Checked

In Chromium, SolaimanLipi drew all Bengali text on the homepage, an article, a profile, search, the 404 page and the login page. A few symbols missing from the font, up to 20 per page, came from the fallback.
