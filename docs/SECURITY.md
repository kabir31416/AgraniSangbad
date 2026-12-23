# Security

## Before the theme switch

Changing the theme later does not protect the current site. Install `agrani-hotfix` first and keep it until SmartMag and its plugins are removed. It stores nothing and can be deactivated at any time.

Findings about the live site are reported to the owner privately, not in this repository.

## In the new code

- Public queries are limited to published posts, including for logged-in visitors on author pages.
- No public AJAX or REST endpoints are added.
- Every save checks a nonce and a capability, plus whether the target is an administrator.
- Input is cleaned per field; links must be http(s); photos must be real images; output is escaped.
- Private and hidden people are also removed from the user sitemap, and their details from the REST API, RSS and SmartMag's author box.
- QR codes contain only the public URL and are generated locally.

## Known limits

- An author URL slug is by default derived from the login name, as in every WordPress site. Set a different profile slug for administrators. The old address will still redirect, so also use strong passwords and two-factor login.
- "Private" and "Hidden" cover profile details. The name still appears on published articles.
