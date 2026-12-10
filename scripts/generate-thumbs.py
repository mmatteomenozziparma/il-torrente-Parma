#!/usr/bin/env python3
# Rigenera le miniature degli articoli (public/media/thumbs/<slug>.jpg) da database/content/articles.json.
# Uso: python3 scripts/generate-thumbs.py database/content/articles.json public/media/thumbs
# Richiede Pillow e il font Inter (variabile INTER_FONT_DIR, default /usr/share/fonts/opentype/inter/).
import json, sys, math, random, textwrap
from PIL import Image, ImageDraw, ImageFont, ImageFilter
src, out = sys.argv[1], sys.argv[2]
W, H = 1280, 720
import os
F = os.environ.get('INTER_FONT_DIR', '/usr/share/fonts/opentype/inter/').rstrip('/') + '/'
font = lambda w, s: ImageFont.truetype(F + f'Inter-{w}.otf', s)
NAVY = (11, 18, 32); YEL = (255, 210, 63); RED = (200, 36, 27); WHITE = (255, 255, 255)
ACC = {'street-tutor': (255, 210, 63), 'sicurezza': (200, 36, 27), 'eventi': (124, 92, 255),
       'territorio': (32, 160, 120), 'lavoro': (230, 126, 34), 'web-tv': (236, 72, 153)}
LABEL = {'street-tutor': 'STREET TUTOR', 'sicurezza': 'SICUREZZA', 'eventi': 'EVENTI', 'territorio': 'TERRITORIO', 'lavoro': 'LAVORO', 'web-tv': 'WEB TV'}

def bg(acc, seed):
    im = Image.new('RGB', (W, H), NAVY)
    d = ImageDraw.Draw(im)
    for y in range(H):  # gradiente verticale
        t = y / H
        d.line([(0, y), (W, y)], fill=tuple(int(NAVY[i] * (1 - t * .35) + acc[i] * t * .18) for i in range(3)))
    rnd = random.Random(seed)
    # onde del "torrente"
    for k in range(7):
        amp = rnd.randint(10, 26); per = rnd.randint(220, 420); ph = rnd.random() * 6; y0 = 120 + k * 85
        pts = [(x, y0 + amp * math.sin(x / per * 2 * math.pi + ph)) for x in range(0, W + 10, 10)]
        d.line(pts, fill=tuple(min(255, int(c * .25 + 30)) for c in acc), width=2)
    return im

def icon(d, cat, cx, cy, acc, video):
    if cat == 'street-tutor':
        for dx in (-70, 70):
            d.ellipse([cx + dx - 34, cy - 150, cx + dx + 34, cy - 82], fill=(230, 214, 190))
            d.rounded_rectangle([cx + dx - 58, cy - 72, cx + dx + 58, cy + 90], 26, fill=acc)
            d.rectangle([cx + dx - 58, cy - 10, cx + dx + 58, cy + 6], fill=(200, 200, 200))
            d.rectangle([cx + dx - 40, cy + 90, cx + dx - 8, cy + 170], fill=(40, 52, 75))
            d.rectangle([cx + dx + 8, cy + 90, cx + dx + 40, cy + 170], fill=(40, 52, 75))
    elif cat == 'sicurezza':
        s = [(cx, cy - 160), (cx + 130, cy - 110), (cx + 115, cy + 40), (cx, cy + 160), (cx - 115, cy + 40), (cx - 130, cy - 110)]
        d.polygon(s, fill=acc)
        d.line([(cx - 55, cy), (cx - 10, cy + 50), (cx + 65, cy - 55)], fill=WHITE, width=24, joint='curve')
    elif cat == 'eventi':
        d.polygon([(cx - 170, cy + 120), (cx + 170, cy + 120), (cx + 130, cy + 40), (cx - 130, cy + 40)], fill=(60, 70, 100))
        for i, dx in enumerate((-110, 0, 110)):
            d.polygon([(cx + dx, cy - 150), (cx + dx - 60, cy + 40), (cx + dx + 60, cy + 40)], fill=tuple(min(255, c + 40 * i) for c in acc))
        d.ellipse([cx - 20, cy - 175, cx + 20, cy - 135], fill=YEL)
    elif cat == 'territorio':
        d.ellipse([cx - 95, cy - 170, cx + 95, cy + 20], fill=acc)
        d.polygon([(cx - 82, cy - 30), (cx + 82, cy - 30), (cx, cy + 110)], fill=acc)
        d.ellipse([cx - 40, cy - 115, cx + 40, cy - 35], fill=NAVY)
        d.line([(x, cy + 150 + 14 * math.sin(x / 40)) for x in range(cx - 200, cx + 200, 6)], fill=(80, 170, 230), width=14)
    elif cat == 'lavoro':
        d.rounded_rectangle([cx - 160, cy - 80, cx + 160, cy + 130], 24, fill=acc)
        d.rounded_rectangle([cx - 60, cy - 140, cx + 60, cy - 70], 18, outline=acc, width=22)
        d.rectangle([cx - 160, cy - 5, cx + 160, cy + 10], fill=NAVY)
        d.rounded_rectangle([cx - 25, cy - 20, cx + 25, cy + 25], 6, fill=YEL)
    if cat == 'bilancia':
        d.rectangle([cx - 8, cy - 150, cx + 8, cy + 130], fill=(200, 200, 210))
        d.rectangle([cx - 90, cy + 120, cx + 90, cy + 140], fill=(200, 200, 210))
        d.line([(cx - 160, cy - 110), (cx + 160, cy - 70)], fill=(200, 200, 210), width=10)
        for x, y, col in ((cx - 160, cy - 110, WHITE), (cx + 160, cy - 70, (20, 20, 20))):
            d.line([(x, y), (x - 60, y + 110)], fill=(200, 200, 210), width=4); d.line([(x, y), (x + 60, y + 110)], fill=(200, 200, 210), width=4)
            d.chord([x - 75, y + 60, x + 75, y + 160], 0, 180, fill=col, outline=(200, 200, 210), width=4)
    if cat == 'municipio':
        d.rectangle([cx - 40, cy - 170, cx + 40, cy + 120], fill=(120, 130, 150))
        d.polygon([(cx - 55, cy - 170), (cx + 55, cy - 170), (cx, cy - 230)], fill=(120, 130, 150))
        d.ellipse([cx - 24, cy - 140, cx + 24, cy - 92], fill=YEL)
        d.rectangle([cx - 170, cy - 20, cx + 170, cy + 120], fill=(90, 100, 125))
        for i in range(5):
            h = [60, 95, 40, 120, 75][i]
            d.rectangle([cx - 150 + i * 62, cy + 100 - h, cx - 110 + i * 62, cy + 100], fill=tuple(int(c * .55) for c in RED) if i % 2 else (160, 168, 185))
        d.rectangle([cx - 200, cy + 120, cx + 200, cy + 135], fill=(60, 70, 95))
    if video or cat == 'web-tv':
        r = 120 if cat == 'web-tv' else 70
        ox, oy = (cx, cy) if cat == 'web-tv' else (cx + 140, cy + 130)
        d.ellipse([ox - r, oy - r, ox + r, oy + r], fill=RED if cat != 'web-tv' else acc, outline=WHITE, width=8)
        d.polygon([(ox - r * .3, oy - r * .45), (ox - r * .3, oy + r * .45), (ox + r * .5, oy)], fill=WHITE)

def wrap(text, f, width, d):
    words, lines, cur = text.split(), [], ''
    for w in words:
        t = (cur + ' ' + w).strip()
        if d.textlength(t, font=f) <= width: cur = t
        else: lines.append(cur); cur = w
    lines.append(cur); return lines

arts = json.load(open(src))
for a in arts:
    cat = a['categories'][0]
    if 'web-tv' in a['categories'] and a.get('video_url'): cat_icon = 'web-tv'
    else: cat_icon = cat
    acc = ACC[cat]
    cat_icon = {'il-bianco-e-il-nero': 'bilancia', 'i-sindaci-dellignoto': 'municipio'}.get(a['slug'], cat_icon)
    im = bg(acc, a['slug']); d = ImageDraw.Draw(im)
    icon(d, cat_icon, 1000, 360, ACC.get(cat_icon, acc), bool(a.get('video_url')))
    # testo
    d.rectangle([70, 70, 70 + 10, 650], fill=acc)
    kf = font('Bold', 30)
    d.text((110, 78), ('OPINIONE · ' if a.get('byline') not in (None, 'Redazione') else '') + LABEL[cat], font=kf, fill=acc)
    size = 64
    while True:
        tf = font('ExtraBold', size); lines = wrap(a['title'], tf, 680, d)
        if len(lines) <= 4 or size <= 40: break
        size -= 4
    y = 140
    for ln in lines[:5]:
        d.text((110, y), ln, font=tf, fill=WHITE); y += int(size * 1.18)
    # firma testata
    d.rounded_rectangle([110, 588, 158, 636], 8, fill=YEL)
    d.text((134, 612), 'T', font=font('Black', 34), fill=NAVY, anchor='mm')
    d.text((172, 594), 'Il Torrente', font=font('ExtraBold', 30), fill=WHITE)
    im.save(f"{out}/{a['slug']}.jpg", quality=82, optimize=True, progressive=True)
print(len(arts), 'miniature')
