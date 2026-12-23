# Social sharing fix

## Cause, confirmed on the live site

The Use Any Font plugin prints:

```css
h1, …, li, a, strong, b, em, … { font-family: 'tirobd' !important; }
```

SmartMag's bottom share buttons put the icon class directly on the link: `<a class="service tsi tsi-facebook">`. The `!important` rule replaces the icon font on those links with the Bengali font, which has no such symbols, so the browser shows boxes. The share icons at the top of the article use an `<i>` inside the link and are unaffected. The icon font itself downloads correctly.

Measured in Chromium: the broken icons had the computed font `tirobd`, the working ones `ts-icons`. Adding `.tsi{font-family:'ts-icons'!important}` to a local browser copy of the live page restored them.

The "Website" icon in the author box is broken for the same reason.

Also found in SmartMag's source: its Telegram link passes the headline as `title`; Telegram's share link expects `text`.

## Fix on the current site

`agrani-hotfix` prints that one CSS rule while SmartMag is active.

## Fix in the new theme

Icons are inline SVG, so no font rule can affect them. Buttons: Facebook, WhatsApp, Telegram, X, LinkedIn and Copy Link, each with an accessible label and tooltip. Links use the canonical URL and an encoded headline. Copy Link shows a confirmation and has a fallback for browsers that refuse clipboard access.

## Share metadata

Rank Math already prints title, description, image, canonical URL and article data on the live site. `agrani-core` reads the finished page head and adds only what is missing, so nothing is duplicated. Image problems on Facebook are covered in `FACEBOOK_OPEN_GRAPH_FIX.md`.
