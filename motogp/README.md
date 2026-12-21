# MotoGP staze u ramu – radni alat (još nije na sajtu)
- `jerez.py` pravi `jerez.json` (isti oblik kao assets/staze/<id>.json) od ose staze i prikaza karte u `ulaz/` (OpenStreetMap, ODbL).
- `okolina.py` pretvara prikaz karte u kategorije podloge (g f Z A p w W b S M R).
- `izvoz.js` pravi 3MF, `stampa.py` A4 podloge (PNG 300 dpi, PDF), `provera.py` proverava mreže. Putanje u skriptama su /home/claude/... i /tmp/...
- MotoGP ima 4 sektora (T1–T4 u zvaničnim merenjima). 4. sektor je zelen i štampa se odvojeno: ploča 1 (bela, crvena, plava, žuta; žleb 0,6 mm na mestu sektora 4) i ploča 2 (bela, zelena; traka 2,1 mm). Zazor 0,25 mm po strani. F1 staze (3 sektora) ostaju iste.
- Jerez: motori NE voze šikanu Senna (to je F1 oblik, 4,428 km); MotoGP krug je 4,423 km, 13 krivina.
