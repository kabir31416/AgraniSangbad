#!/usr/bin/env python3
"""Checks and compiles the Bengali texts for SmartMag and SmartMag Core.

    python3 tools/build-smartmag-bengali.py

Collects every translatable reader-facing text from the SmartMag sources in this
repository and fails when agrani-core/languages/smartmag/*.po does not cover it,
or when a placeholder differs. Then compiles the .mo files. Standard library only.
"""
import pathlib, re, struct, sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
OUT = ROOT / 'agrani-core/languages/smartmag'
CALL = re.compile(r"(?<![\w>:$])(__|_e|_x|_ex|_n|_nx|esc_html__|esc_html_e|esc_html_x|esc_attr__|esc_attr_e|esc_attr_x)\s*\(")
STR = re.compile(r"\s*('(?:[^'\\]|\\.)*'|\"(?:[^\"\\]|\\.)*\")\s*")
OTHER = re.compile(r"[^,()]*(?:\((?:[^()]|\([^()]*\))*\)[^,()]*)*")
SKIP = {'demos', 'vendor'}
# Shown only in the widget and page-builder settings, never to readers.
ADMIN_ONLY = {'"About" site widget.', 'Select the sidebar:', 'Tab #%s Title:', 'Tab #%s Category:', 'Tab #%s Tag:', 'Use a Tag', 'Limit to Tag (Optional):',
              'Popular Posts', 'Top Reviews', 'Recent Comments', 'Recent tabs widget still need to be configured! Add tabs, add a title, and select type for each tab in widgets area.'}

def source():
    found = {}
    for folder in ('AgraniSangbadTheme', 'smartmag-core', 'sphere-core'):
        for file in sorted((ROOT / folder).rglob('*.php')):
            if SKIP & set(file.parts):
                continue
            text = file.read_text('utf8', 'replace')
            for m in CALL.finditer(text):
                args, i = [], m.end()
                while True:
                    s = STR.match(text, i)
                    if s:
                        args.append(re.sub(r"\\(['\"])", r'\1', s[1][1:-1])); i = s.end()
                    else:
                        args.append(None); i = OTHER.match(text, i).end()
                    if i < len(text) and text[i] == ',':
                        i += 1
                    else:
                        break
                if len(args) < 2 or args[0] is None:
                    continue
                domain, where = args[-1], f'{file.relative_to(ROOT)}:{text.count(chr(10), 0, m.start()) + 1}'
                plural = args[1] if m[1] in ('_n', '_nx') else None
                context = args[-2] if m[1].endswith('x') else None
                if domain in ('bunyad', 'bunyad-widgets') and args[0] not in ADMIN_ONLY:
                    found.setdefault((domain, context, args[0]), (plural, where))
    # Sphere Core mixes settings texts in; only its breadcrumbs reach readers.
    return found

def read_po(path):
    un = lambda s: s.replace('\\n', '\n').replace('\\"', '"').replace('\\\\', '\\')
    entries = {}
    for block in re.split(r'\n\s*\n', path.read_text('utf8')):
        f = {k: un(''.join(re.findall(r'"(.*)"', v))) for k, v in re.findall(r'^(msg\w+(?:\[\d\])?) ((?:".*"\n?)+)', block + '\n', re.M)}
        if f.get('msgid'):
            forms = [f[k] for k in ('msgstr', 'msgstr[0]', 'msgstr[1]') if k in f]
            entries[(f.get('msgctxt'), f['msgid'])] = (f.get('msgid_plural'), forms)
    return entries

holes = lambda s: sorted(re.sub(r'\d\$', '', h) for h in re.findall(r'%(?:\d\$)?[sd]|\{\w+\}', s))
wanted, failed = source(), False
for path in sorted(OUT.glob('*.po')):
    domain, po = path.stem[:-6], read_po(path)
    for (d, context, text), (_, where) in wanted.items():
        if d == domain and not any((po.get((context, text)) or (0, ['']))[1]):
            failed = True
            print(f'MISSING [{domain}] {context or ""} "{text}" {where}')
    for (context, text), (_, forms) in po.items():
        for form in forms:
            if form and holes(form) != holes(text):
                failed = True
                print(f'PLACEHOLDER [{domain}] {text} -> {form}')
    head = f'Language: bn_BD\nContent-Type: text/plain; charset=UTF-8\nPlural-Forms: nplurals=2; plural=(n != 1);\nX-Domain: {domain}\n'
    rows = [('', head)] + [((c + '\x04' if c else '') + t + ('\0' + p if p else ''), '\0'.join(f)) for (c, t), (p, f) in po.items() if any(f)]
    rows = sorted((k.encode(), v.encode()) for k, v in rows)
    n, ids, strs, a, b = len(rows), b'', b'', b'', b''
    start = 28 + 16 * n
    total = sum(len(k) + 1 for k, _ in rows)
    for k, v in rows:
        a += struct.pack('<2I', len(k), start + len(ids)); ids += k + b'\0'
        b += struct.pack('<2I', len(v), start + total + len(strs)); strs += v + b'\0'
    path.with_suffix('.mo').write_bytes(struct.pack('<7I', 0x950412DE, 0, n, 28, 28 + 8 * n, 0, start) + a + b + ids + strs)
    print(f'{domain}: {len(po)} texts')
print(f'{len(wanted)} reader-facing texts found in the sources')
sys.exit(1 if failed else 0)
