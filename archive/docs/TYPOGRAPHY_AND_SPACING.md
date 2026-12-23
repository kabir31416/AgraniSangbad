# Typography and spacing

All values are variables at the top of `agranisangbad/assets/theme.css`.

| Token | Value | Use |
|---|---|---|
| `--text-title` | 30–46 px, by screen width | Article headline |
| `--text-xl` | 26–34 px | Page titles, lead story |
| `--text-l` | 25 px | Section titles |
| `--text-m` | 21 px | Card headlines, subtitle |
| `--text-article` | 21 px (19 or 23 by setting) | Article text |
| `--text` | 19 px | General text |
| `--text-s` | 17 px | Dates, captions |

SolaimanLipi looks smaller than most fonts at the same size, so these are larger than usual Latin sizes.

| Line height | Value | | Spacing | px |
|---|---|---|---|---|
| Headline | 1.35 | | `--s1` to `--s4` | 4, 8, 12, 16 |
| Other headings | 1.4–1.45 | | `--s5` to `--s7` | 24, 32, 48 |
| General text | 1.7 | | | |
| Article text | 1.85 | | | |

## Rules

- No letter-spacing. It breaks the headline bar joining Bengali letters.
- No `word-break: break-all`. Only words longer than the line wrap.
- No fixed heights on text boxes, and headlines are never cut off.
- No `!important`. Outranking Elementor's own font rules is done with a more specific selector.
- Wide tables scroll inside the article; images, videos and advertisements never exceed the column.
