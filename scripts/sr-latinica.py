#!/usr/bin/env python3
"""Ricava i testi serbi in alfabeto latino (latinica) da quelli in cirillico.

La traslitterazione serba è uno a uno, quindi la versione latina non va ritradotta:
    python3 scripts/sr-latinica.py
rigenera lang/sr-Latn.json e i file sr-Latn.html in database/content/translations e easy.
I tag HTML, gli indirizzi e le parole già in alfabeto latino restano invariati.
"""
import json
import re
from pathlib import Path

ROOT = Path(__file__).resolve().parent.parent
MAP = {
    'А': 'A', 'Б': 'B', 'В': 'V', 'Г': 'G', 'Д': 'D', 'Ђ': 'Đ', 'Е': 'E', 'Ж': 'Ž', 'З': 'Z', 'И': 'I',
    'Ј': 'J', 'К': 'K', 'Л': 'L', 'Љ': 'Lj', 'М': 'M', 'Н': 'N', 'Њ': 'Nj', 'О': 'O', 'П': 'P', 'Р': 'R',
    'С': 'S', 'Т': 'T', 'Ћ': 'Ć', 'У': 'U', 'Ф': 'F', 'Х': 'H', 'Ц': 'C', 'Ч': 'Č', 'Џ': 'Dž', 'Ш': 'Š',
}
MAP.update({k.lower(): v.lower() for k, v in MAP.items()})
DIGRAPHS = {'Lj': 'LJ', 'Nj': 'NJ', 'Dž': 'DŽ'}


def latin(text: str) -> str:
    # Lettere doppie in parole tutte maiuscole: ЉУБАВ -> LJUBAV, non LjUBAV.
    text = re.sub(r'([ЉЊЏ])(?=[А-ЯЂЈЉЊЋЏ])', lambda m: DIGRAPHS[MAP[m.group(1)]], text)
    return ''.join(MAP.get(c, c) for c in text)


def html_latin(html: str) -> str:
    # Solo il testo, non i tag (attributi e indirizzi restano come sono).
    return re.sub(r'(<[^>]*>)|([^<]+)', lambda m: m.group(1) or latin(m.group(2)), html)


def main() -> None:
    src = json.loads((ROOT / 'lang/sr.json').read_text(encoding='utf-8'))
    out = {k: latin(v) for k, v in src.items()}
    (ROOT / 'lang/sr-Latn.json').write_text(json.dumps(out, ensure_ascii=False, indent=4) + '\n', encoding='utf-8')
    for folder in ('translations', 'easy'):
        f = ROOT / 'database/content' / folder / 'sr.html'
        if f.exists():
            (f.parent / 'sr-Latn.html').write_text(html_latin(f.read_text(encoding='utf-8')), encoding='utf-8')


if __name__ == '__main__':
    main()
