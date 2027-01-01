# 3.2.0 — Božićna dekoracija sa prezimenom (PK-06) i podmetači sa držačem (PK-07)

Beleška za sledećeg programera. Stanje 1. 1. 2027. Osnova je 3.0.1.

## Proizvodi
- PK-06 `bozicna-dekoracija-za-sto-sa-prezimenom`, 3.890 din, druga scena +790 din. PK-07 `bozicni-podmetaci-za-case`, 2.190 din.
- Pravi ih `bumbaru_migrate_320` kao **nacrte**; nacrt iz 3.1.x se osveži, objavljen proizvod se ne dira. Objavljuje ih vlasnik posle probne štampe. „Uvezi proizvode” nije potreban.
- Isti tip `jaslice` (`includes/jaslice.php`): `_bu_config` → jaslice → `stalak` (1 = scena, prezime i podmetači; 2 = držač sa prezimenom i podmetači; 0 = samo podmetači) i `druga_scena` (doplata, 0 = ne nudi se).

## Štampa
- „Skini 3MF (ZIP)” (`includes/jaslice-admin.php`, `assets/jaslice-3mf.js`): folder `ploce` (raspoređeno za sve naručene komade), `pojedinacno` i UPUTSTVO.txt. Na istu ploču idu samo delovi iste osnove i visine sa ukupno najviše 4 boje (`slozi`).
- Natpis se pravi u pregledaču: `plocica.json` (stalak) ili `poklopac.json` (držač), mere u `MESTO`.
- Proba bez porudžbine: `admin-post.php?action=bumbaru_ja_3mf&prezime=Petrović&font=pisani|klasicni`, sa `&drzac=1` za držač.
- Pregled držača (`k3.webp`) je snimljen ortografski pod 50°, 5,6 tačaka po mm; zato `JA_Y0`, `KX`, `KY` u `jaslice.js`.
- Potrošnja filamenta ide iz `mere.json` (zapremina i površina po delu i boji).
- Pregled (`assets/jaslice.js`) i pločica koriste iste mere natpisa: slova 15 mm, najviše 40 mm širine.
- Svi delovi su isečeni u PrusaSlicer 2.7.2 bez grešaka: ceo komplet oko 383 g i 12,7 h bez zamena boje. Nije odštampano.

## Tema 2.7.6
- Oznaka „Izrada …” na strani proizvoda čita rok iz karakteristika. `BUMBARU_THEME_VERSION` usklađen (bio 2.6.5).

## 3.2.1 (1. 1. 2027)
Na poklopcu držača je hrastova grančica sa zvezdom (bež + žuta, 0,8 mm), deo je poklopac.json. Natpis je spušten i malo manji (MESTO.poklopac i MX u jaslice.js moraju da budu isti). Migracija 321 osvežava nacrte PK-06 i PK-07, objavljene ne dira.
