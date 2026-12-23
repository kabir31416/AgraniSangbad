# Author profiles and QR codes

## URLs

Profiles use the existing `/author/{name}/` addresses. If a manager sets a new slug, the old address, its later pages and its feed redirect permanently (301). Every former slug is remembered, and another person cannot take it.

## Page

The page shows the photo, names, designation, department, biography, professional details, public links, QR code and published news. The news is WordPress's normal author query, limited to published posts. Changing an article's author moves it to the other profile immediately. A person with no articles gets a message instead of an empty page.

The page is rendered by the plugin, so it works with any theme.

## QR codes

- Generated on the server by [chillerlan/php-qrcode](https://github.com/chillerlan/php-qrcode) 5.0.5 (MIT / Apache 2.0), bundled in `vendor/`. No outside service is contacted.
- Contain only the profile URL.
- Never stored: each view generates the code from the current URL, so it cannot go stale. Codes printed earlier keep working through the redirects, as long as the domain and `/author/` base stay the same.
- Download (PNG card), print and copy-link buttons appear in the admin and on the public page. The card uses the logo from Staff Settings, or the Customizer logo, or the site name. The logo must be hosted on the same domain.
- Need PHP's `mbstring` extension.

## Existing attribution needs a decision

The sampled live article is attributed to a shared account, while the writer's name is typed in the text. Profiles list articles by WordPress author, so news published under a shared account will not appear on an individual's page. Going forward, choose the real author when publishing. Reassigning old articles is a bulk change that needs a mapping report, a backup and approval; none has been made.
