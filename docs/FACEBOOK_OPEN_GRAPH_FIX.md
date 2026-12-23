# Facebook preview images

**Status: fixed in code and checked in a sandbox. Not yet confirmed by Facebook.** Confirmation needs the new plugin on a public address and someone signed in to Facebook.

## What was found

Thirty public articles were read with Facebook's crawler name. Nothing on the site was changed.

| Check | Result |
|---|---|
| Page status, robots.txt, canonical, redirects | Correct |
| Open Graph tags | Present once each, printed by Rank Math |
| Image address opens, correct type | Yes |
| Image file names | **All 12 recent articles had Bengali letters in the image address, printed unencoded. All 18 older ones had plain English names** |
| Image size | Some narrower than 600 px |
| Language tag | `en_US` |

A web address may contain only ASCII; other letters must be percent-encoded. Browsers repair this silently, but a crawler may reject the address. This is the most likely cause, and it fits a problem that affects recent articles. It remains a conclusion from evidence, not a message from Facebook.

## The fix, in Agrani Core

- Image addresses are always encoded.
- A separate 1200×630 JPEG with a plain name is made in `uploads/agrani-share/` when the original has a non-English name, is not JPEG or PNG, is too small, is an unsuitable shape or exceeds 5 MB. Landscape pictures are cropped slightly; portrait or small ones are placed whole on a blurred background. **The original is never modified.**
- It is created on publishing, or at the first visit for older articles. If it cannot be created, the encoded original is used.
- Articles without a picture use the default share image from Agrani Core settings, or the theme's default image.
- Rank Math or Yoast stays in charge of the tags. The plugin corrects their image values and adds only tags that are missing, so there is one of each. The language tag becomes `bn_IN`, the Bengali code in Facebook's list.

This works with SmartMag too, so it does not have to wait for the theme.

## Sandbox results

Six articles were tested: Bengali file name, English file name, portrait, small, WebP and no picture.

| Setup | Result |
|---|---|
| Rank Math, without this plugin | Reproduced the live fault: unencoded address, `en_US` |
| Rank Math with this plugin | All six had a working ASCII image address with correct type and size; exactly one of each tag; one canonical |
| Yoast with this plugin | Same. Yoast leaves out `twitter:image`; X then uses `og:image` |
| No SEO plugin | Complete set from this plugin |

## Confirming with Facebook

1. Install Agrani Core on the public site and clear the page and CDN caches.
2. Open <https://developers.facebook.com/tools/debug/> and sign in.
3. Enter an affected article and press **Debug**, then **Scrape Again**. Facebook keeps old previews until asked again.
4. Record the response code, image and any warning below. Test at least these five.
5. Paste each address into a new Facebook post and look at the preview before cancelling.

| Article type | Response | Image shown | Warnings |
|---|---|---|---|
| Recent, Bengali image name | | | |
| Recent, portrait image | | | |
| Older article | | | |
| Without a picture | | | |
| New article, shared within a minute | | | |

Posts already on Facebook usually keep their old preview. Open the post's menu and choose Refresh share attachment if offered.

If images still fail, send the Debugger's exact message. A 403 or timeout there would point to the host or CDN blocking or slowing the crawler. In that case allow Facebook's crawler specifically; do not lower security for everyone.
