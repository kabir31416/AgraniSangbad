# Bengali interface

The public site and login page are in Bengali by default. Article content is never translated or altered.

## How it works

- Source text in the code is English, wrapped in WordPress translation functions. Bengali lives in `agranisangbad/languages/bn_BD.po` and `agrani-core/languages/agrani-core-bn_BD.po`.
- Public pages and the login page use the `bn_BD` locale. The change applies to the request only; the site language setting is not modified.
- Numbers use Bengali digits. Dates read `২৩ ডিসেম্বর ২০২৬, বিকেল ৫:২৭`.
- **Agrani Core → Staff Settings (সেটিংস) → Interface language** switches this off and follows the WordPress site language.

## Admin area

| Person | Sees |
|---|---|
| Chose a language in their profile | That language |
| Made no choice | Agrani screens and the main menu in Bengali; other WordPress screens in the site language |

No one's preference is changed. For a fully Bengali admin area, set **Settings → General → Site Language** to বাংলা. WordPress then downloads its own Bengali files, which also supply core text such as login errors and comment messages. If those files are missing, that core text stays in English.

## Changing or adding text

1. Edit the `.po` file.
2. Run `python3 tools/build-translations.py`. It compiles both packages and fails if any string is missing or a placeholder does not match. Use `--add` to add new strings to the files.

For another language, add a `.po` file for it and extend the locale choice in `class-language.php`.

## What stays as written

Text from outside this code is shown as entered: category names, menu items, Elementor headings, widget titles and other plugins' screens.

A newsletter form was not built because no newsletter service is connected.
