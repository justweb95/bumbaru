# 2.9.0 — MotoGP staza u ramu (PK-05)

Beleška za sledećeg agenta/programera. Stanje 21. 12. 2026. Osnova je 2.8.3 (sadrži i 2.8.2: sve staze 1 mm niže).

## Proizvod
- PK-05, slug `motogp-staza-u-ramu`, „Auto i moto” i „Pokloni sa imenom”, 2.290 din (isto kao F1; cenu menja vlasnik).
  Pravi ga `bumbaru_migrate_290` (setup.php) pri nadogradnji, samo ako PK-05 ne postoji. Ne dira druge proizvode.
- Naziv prati F1 proizvod, koji je vlasnik na sajtu preimenovao u „F1 staza u ramu” (`f1-staza-u-ramu`). Isti naziv i SEO
  su upisani i u `data/products.json`, da ih uvoz ne vrati na staro. Na štampi i podlozi nema zaštićenih naziva.
- PAŽNJA: „Uvezi proizvode” i dalje prepisuje opise i fotografije iz paketa preko izmena iz administracije. Zato migracija
  sklanja poruku koja na to poziva.

## Serije staza
- Isti tip „staza”, isti kod. `_bu_config` → staza → `serija`: `f1` (podrazumevano) ili `moto`. Oznake moto staza počinju sa
  `moto-` (`assets/staze/moto-<id>.json`, u `staze.json` imaju `"serija":"moto"`), jer su neke staze u oba kalendara.
- 20 od 22 staze. Buenos Aires i Adelejd: staze se grade, nema zvanične karte sektora. Nova staza = JSON + red u `staze.json`
  (+ zastavica); ako je proizvod sačuvan u administraciji sa spiskom staza, tamo je treba i označiti.
- Alat kojim su podaci napravljeni: folder `motogp/`.

## Štampa (samo moto, 4 sektora; F1 ostaje u jednoj štampi)
- „Skini 3MF staze (ZIP, 7 fajlova)”: bela osnova sa žlebom, 4 jednobojne trake, 2 ploče sa oznakama i UPUTSTVO.txt.
- Zazor žleba 0,15 / 0,25 / 0,35 bira se na strani i pamti u pregledaču (localStorage); „Skini probu žleba” pravi probni komad.
