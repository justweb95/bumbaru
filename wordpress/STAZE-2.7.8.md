# 2.7.8 — Trkačka staza u ramu (PK-03)

Beleška za sledećeg agenta/programera. Stanje 16. 12. 2026.

## Proizvod
- PK-03, slug `trkacka-staza-u-ramu`, kategorije „Auto i moto” i „Pokloni sa imenom”, cena 2.290 din (vlasnik).
  Pravi ga `bumbaru_migrate_278` (setup.php) odmah posle nadogradnje, iz `data/products.json`, sa 3 pregleda
  (`import/p/trkacka-staza-u-ramu/`, računarski pregledi, nisu fotografije).
- U nazivu i na štampi NEMA „F1”, „Formula 1”, „Grand Prix” (zaštićeni znaci). Vlasnik je pomenuo F1 logo na papiru
  „za kasnije” — nije urađeno, odluka je njegova.
- Fizički: A4 ram (dubok, ≥10 mm do stakla), sjajna A4 podloga sa infrastrukturom oko staze i 3D staza preko nje.

## Konfigurator
- `includes/staze.php` (spisak, polja, izbor za korpu), `assets/staze.js` (pregled i podloga; isti crtež za stranu
  „Štampaj podlogu A4”), fontovi iz `assets/fonts/csmapa.css` (Montserrat 800, Geologica 600).
- Izbori: staza (24 iz kalendara 2027.), podloga info | pobednici | posveta (ime do 28, tekst do 40, datum do 20),
  jezik sr | en. Boje sektora su uvek crvena / plava / žuta (vlasnik). Kupac ne vidi A4 štampu.
- Podaci: `assets/staze/staze.json` + `assets/staze/<id>.json` (mapa po kategorijama kao SVG putanje, staza, sektori,
  krivine [x, y, broj, sektor], pločice sektora, start/cilj, pit sa PIT IN / PIT OUT, činjenice).
  Izvori: oblik staza bacinger/f1-circuits (MIT); okolina © OpenStreetMap contributors (ODbL, natpis je na podlozi);
  krivine i start/cilj iz zvaničnih podataka o stazi (MultiViewer circuit API), poravnati sa oblikom; rezultati f1db
  (CC BY 4.0) provereni sa Jolpica/Ergast. Madring nema zvanične krivine (izračunate). Melburn i Portimão nemaju pit
  (nije u OSM-u). Sektori su trećine dužine (približno). Skripte su van repoa (radni folder Claude-a).

## Štampa i 3MF (admin)
- `includes/staze-admin.php`: `action=bumbaru_st_podloga` (A4, isprekidane oznake gde se lepe delovi, PNG 300 dpi),
  `action=bumbaru_st_3mf` (3MF se pravi u pregledaču: `assets/staze-3mf.js` + `assets/gen/bumbaru-gen.js`, font
  Montserrat-ExtraBold.ttf). Oznake stavke: `_bu_st_3mf`, `_bu_gen_skinuto`. Kartica i u „Za štampu”.
- 3MF: delovi u pravom položaju na A4 (kao oznake na papiru). Staza: bela osnova 5 mm × 4 mm, pit 2,4 mm × 3 mm,
  sektori 2,6 mm od 4 do 5,5 mm, bela start/cilj linija. Kružići Ø9 × 3 mm, pločice sektora 26 × 8 × 3 mm,
  PIT IN/OUT 19 × 7 × 3 mm, natpisi u boji sektora +0,6 mm (štampa licem nagore, ironing). 4 boje.
  Svih 24 provereno: sve mreže zatvorene, ceo raspored ≤ 200 × 210 mm.

## Otvoreno
- Probna štampa jedne staze (grami/vreme za kalkulator; PK-03 nema `calc`).
- Žuta je na sajtu „nije na stanju” — potrebna za sektor 3.
