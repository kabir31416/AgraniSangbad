#!/usr/bin/env python3
"""Checks and compiles the Bengali translations. Standard library only.

    python3 tools/build-translations.py          compile .mo files
    python3 tools/build-translations.py --add    also list untranslated strings in the .po

Fails when a source string has no translation or a placeholder differs.
"""
import pathlib, re, struct, sys

ROOT = pathlib.Path(__file__).resolve().parent.parent
JOBS = [('agranisangbad', 'agranisangbad', 'bn_BD'), ('agrani-core', 'agrani-core', 'agrani-core-bn_BD')]
CALL = re.compile(r"\b(?:__|_e|esc_html__|esc_html_e|esc_attr__|esc_attr_e)\(\s*'((?:[^'\\]|\\.)*)'\s*,\s*'([\w-]+)'\s*\)")
quote = lambda s: '"' + s.replace('\\', '\\\\').replace('"', '\\"').replace('\n', '\\n') + '"'
unquote = lambda s: s.replace('\\n', '\n').replace('\\"', '"').replace('\\\\', '\\')

def read_po(path):
    text = path.read_text('utf8') if path.exists() else ''
    pairs = re.findall(r'^msgid "(.*)"\nmsgstr ((?:".*"\n?)+)', text, re.M)
    return {unquote(k): unquote(''.join(re.findall(r'"(.*)"', v))) for k, v in pairs}

failed = False
for folder, domain, name in JOBS:
    source, wrong = {}, []
    for file in sorted((ROOT / folder).rglob('*.php')):
        if 'vendor' in file.parts:
            continue
        for text, used in CALL.findall(file.read_text('utf8')):
            source.setdefault(text.replace("\\'", "'"), file.relative_to(ROOT / folder))
            if used != domain:
                wrong.append((file, text, used))
    path = ROOT / folder / 'languages' / (name + '.po')
    po = read_po(path)
    header = f'Project-Id-Version: {domain}\nLanguage: bn_BD\nMIME-Version: 1.0\nContent-Type: text/plain; charset=UTF-8\nContent-Transfer-Encoding: 8bit\nX-Domain: {domain}\n'
    if '--add' in sys.argv or not path.exists():
        body = ''.join(f'\n#: {source[k]}\nmsgid {quote(k)}\nmsgstr {quote(po.get(k, ""))}\n' for k in source)
        path.write_text(f'msgid ""\nmsgstr {quote(header)}\n{body}', 'utf8')
    missing = [k for k in source if not po.get(k)]
    holders = [k for k in source if po.get(k) and sorted(re.findall(r'%(?:\d\$)?[sd]', k)) != sorted(re.findall(r'%(?:\d\$)?[sd]', po[k]))]
    unused = [k for k in po if k and k not in source]
    for label, items in (('MISSING', missing), ('PLACEHOLDER', holders), ('WRONG DOMAIN', wrong)):
        for item in items:
            failed = True
            print(f'{label} [{domain}] {item}')
    for item in unused:
        print(f'unused [{domain}] {item}')
    entries = sorted([('', header)] + [(k, po[k]) for k in source if po.get(k)], key=lambda e: e[0].encode())
    ids, strs, table = b'', b'', []
    for k, v in entries:
        k, v = k.encode(), v.encode()
        table.append((len(k), len(ids), len(v), len(strs)))
        ids += k + b'\0'
        strs += v + b'\0'
    n = len(entries)
    start = 28 + 16 * n
    out = struct.pack('<7I', 0x950412DE, 0, n, 28, 28 + 8 * n, 0, start)
    out += b''.join(struct.pack('<2I', a, start + b) for a, b, _, _ in table)
    out += b''.join(struct.pack('<2I', c, start + len(ids) + d) for _, _, c, d in table)
    (ROOT / folder / 'languages' / (name + '.mo')).write_bytes(out + ids + strs)
    print(f'{domain}: {len(source)} strings, {len(source) - len(missing)} translated')
sys.exit(1 if failed else 0)
