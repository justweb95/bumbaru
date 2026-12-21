# MotoGP staze u ramu – radni alat (još nije na sajtu)
- `jerez.py` pravi `jerez.json` (isti oblik kao assets/staze/<id>.json) od ose staze i prikaza karte u `ulaz/` (OpenStreetMap, ODbL).
- `okolina.py` pretvara prikaz karte u kategorije podloge (g f Z A p w W b S M R).
- `izvoz.js` pravi 3MF, `stampa.py` A4 podloge (PNG 300 dpi, PDF), `provera.py` proverava mreže. Putanje u skriptama su /home/claude/... i /tmp/...
- MotoGP ima 4 sektora: `sb()` / `boja()` u staze-3mf.js i staze.js daju 4. sektoru opet crvenu (ostaju 4 boje filamenta). F1 staze (3 sektora) ostaju iste.
- Jerez: motori NE voze šikanu Senna (to je F1 oblik, 4,428 km); MotoGP krug je 4,423 km, 13 krivina.
