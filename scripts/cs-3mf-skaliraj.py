#!/usr/bin/env python3
"""CS2 mapa u ramu: skalira 3MF mape na meru za štampu (X 70 %, Y 70 %, Z 60 %).

Originalni 3MF (najduža strana 160 mm) se štampa na 70 / 70 / 60 % – najduža strana 112 mm.
Skripta menja same koordinate mreže (vertex x/y/z) u svim 3D/Objects/*.model, pa svaki slicer
otvara fajl već u pravoj veličini, bez ručnog skaliranja. Postavka na ploči (build item i
assemble_item) se pomera tako da sredina mape ostane na istom mestu.

Upotreba:
  python3 scripts/cs-3mf-skaliraj.py wordpress/plugins/bumbaru-3d/assets/cs/3mf/*.3mf

Fajl koji je već skaliran (najduža strana ispod 150 mm) se preskače, pa je bezbedno pokrenuti
skriptu više puta.
"""
import re
import sys
import zipfile
import shutil
import tempfile
from pathlib import Path

SX, SY, SZ = 0.70, 0.70, 0.60
VERTEX = re.compile(r'<vertex x="([^"]+)" y="([^"]+)" z="([^"]+)"')
ITEM_TR = re.compile(r'(<(?:item|assemble_item)\b[^>]*?\btransform=")([^"]+)(")')


def fmt(v):
    s = f"{v:.6f}".rstrip("0").rstrip(".")
    return "0" if s in ("-0", "") else s


def bounds(texts):
    lo = [float("inf")] * 3
    hi = [float("-inf")] * 3
    for t in texts:
        for m in VERTEX.finditer(t):
            for i in range(3):
                v = float(m.group(i + 1))
                lo[i] = min(lo[i], v)
                hi[i] = max(hi[i], v)
    return lo, hi


def scale_vertices(text):
    return VERTEX.sub(
        lambda m: f'<vertex x="{fmt(float(m.group(1)) * SX)}" y="{fmt(float(m.group(2)) * SY)}" z="{fmt(float(m.group(3)) * SZ)}"',
        text,
    )


def shift_items(text, dx, dy):
    def fix(m):
        t = [float(x) for x in m.group(2).split()]
        if len(t) == 12:
            t[9] += dx
            t[10] += dy
        return m.group(1) + " ".join(fmt(x) for x in t) + m.group(3)

    return ITEM_TR.sub(fix, text)


def skaliraj(path):
    path = Path(path)
    with zipfile.ZipFile(path) as z:
        infos = z.infolist()
        data = {i.filename: z.read(i.filename) for i in infos}

    objekti = [n for n in data if n.startswith("3D/Objects/") and n.endswith(".model")]
    if not objekti:  # mreža u glavnom modelu
        objekti = ["3D/3dmodel.model"]
    tekst = {n: data[n].decode("utf-8") for n in objekti}
    lo, hi = bounds(tekst.values())
    w, h, d = hi[0] - lo[0], hi[1] - lo[1], hi[2] - lo[2]
    if max(w, h) < 150:
        print(f"{path.name}: već skalirano ({w:.1f} × {h:.1f} × {d:.2f} mm), preskačem")
        return

    for n in objekti:
        data[n] = scale_vertices(tekst[n]).encode("utf-8")

    # sredina mape ostaje na istom mestu na ploči
    dx = (lo[0] + w / 2) * (1 - SX)
    dy = (lo[1] + h / 2) * (1 - SY)
    for n in ("3D/3dmodel.model", "Metadata/model_settings.config"):
        if n in data:
            data[n] = shift_items(data[n].decode("utf-8"), dx, dy).encode("utf-8")

    tmp = Path(tempfile.mkstemp(suffix=".3mf", dir=path.parent)[1])
    with zipfile.ZipFile(tmp, "w", zipfile.ZIP_DEFLATED) as out:
        for i in infos:
            out.writestr(i, data[i.filename], compress_type=zipfile.ZIP_DEFLATED)
    mode = path.stat().st_mode
    shutil.move(tmp, path)
    path.chmod(mode)
    print(f"{path.name}: {w:.1f} × {h:.1f} × {d:.2f} mm → {w*SX:.1f} × {h*SY:.1f} × {d*SZ:.2f} mm")


if __name__ == "__main__":
    if len(sys.argv) < 2:
        sys.exit(__doc__)
    for p in sys.argv[1:]:
        skaliraj(p)
