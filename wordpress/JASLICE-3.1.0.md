# 3.1.0 — Božićna dekoracija sa prezimenom (PK-06) i božićni podmetači (PK-07)

Beleška za sledećeg programera. Stanje 31. 12. 2026. Osnova je 3.0.1.

## Proizvodi
- PK-06 `bozicna-dekoracija-za-sto-sa-prezimenom`, 3.890 din, druga scena +790 din. PK-07 `bozicni-podmetaci-za-case`, 1.490 din.
- Pravi ih `bumbaru_migrate_310` kao **nacrte**, samo ako ih nema. Objavljuje ih vlasnik posle probne štampe. „Uvezi proizvode” nije potreban.
- Isti tip `jaslice` (`includes/jaslice.php`): `_bu_config` → jaslice → `stalak` (1 = scena, prezime i podmetači; 0 = samo podmetači) i `druga_scena` (doplata, 0 = ne nudi se).

## Štampa
- „Skini 3MF (ZIP)” (`includes/jaslice-admin.php`): gotovi delovi iz `assets/jaslice/3mf`, pločica sa prezimenom (`assets/jaslice-3mf.js`, prazna pločica `plocica.json`) i UPUTSTVO.txt. Proba bez porudžbine: `admin-post.php?action=bumbaru_ja_3mf&prezime=Petrović&font=pisani|klasicni`.
- Potrošnja filamenta ide iz `mere.json` (zapremina i površina po delu i boji).
- Pregled (`assets/jaslice.js`) i pločica koriste iste mere natpisa: slova 15 mm, najviše 40 mm širine.
- Svi delovi su isečeni u PrusaSlicer 2.7.2 bez grešaka: ceo komplet oko 383 g i 12,7 h bez zamena boje. Nije odštampano.

## Tema 2.7.6
- Oznaka „Izrada …” na strani proizvoda čita rok iz karakteristika. `BUMBARU_THEME_VERSION` usklađen (bio 2.6.5).
