# Wraps lines that are longer than 122 characters: python3 test/bench/wrap.py docs/ROADMAP.md. Tables, headings and code stay as they are
import io, re, textwrap
P=__import__('sys').argv[1]
text = io.open(P, encoding='utf-8', newline='').read()
out, block, fence = [], [], False
def flush():
    if not block: return
    if block[0].startswith(('|', '#', '    ')) or max(map(len, block)) <= 122: out.extend(block); block.clear(); return
    items, cur = [], []
    for line in block:
        if re.match(r'(\* |\d+\. )', line) and cur: items.append(cur); cur = []
        cur.append(line)
    items.append(cur)
    for item in items:
        if max(map(len, item)) <= 122: out.extend(item); continue
        mark = re.match(r'(\* |\d+\. )?', item[0]).group(0)
        out.extend(textwrap.wrap(' '.join(l.strip() for l in item)[len(mark):], 120, initial_indent=mark, subsequent_indent=' ' * len(mark), break_long_words=False, break_on_hyphens=False))
    block.clear()
for line in text.split('\n'):
    if line.lstrip().startswith('```'): flush(); out.append(line); fence = not fence
    elif fence: out.append(line)
    elif line.strip() == '': flush(); out.append(line)
    else: block.append(line)
flush()
io.open(P, 'w', encoding='utf-8', newline='').write('\n'.join(out))
