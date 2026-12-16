# 2.8.0 – Slovo za bebu sa imenom (PK-04)

- Novi tip proizvoda `slovo` (includes/slovo.php, slovo-admin.php; assets/slovo.js, slovo-geo.js, slovo-3mf.js; podaci assets/slovo/).
- Cena 3.490 din (pločice u ceni), ukras +200 din (najviše 4) – podešava se u proizvodu (Bumbaru 3D → Slovo za bebu).
- Kupac: ime (latinica/ćirilica, do 14 slova), izgled slova (Yeseva One / Gabriela / Lora), slova imena (Pacifico, Lobster, Marck Script, Great Vibes),
  pol, pločice (datum, vreme, kilaža, dužina, stopice, znak), ukrasi (patkica, bumbar, zeka, meda, oblačić, zvezdica), boje sa stanja.
  Elementi se prevlače po slovu; crveno = manje od 60 % na slovu, preklapanje ili ispod dna. Tri brza rasporeda.
- Boje: slovo, ime, pločice (ne bela – natpis na pločicama je uvek beo); ukrasi u svojim bojama, kupac menja boju dela ukrasa.
- Mere: slovo 24 cm (najveća mera), debljina 27 mm; udubljenja 2 mm (zazor 0,3); ime 5 mm, pločice 3 + 1 mm, ukrasi do 4,2 mm → ukupno oko 30 mm.
  Pozadi dve ključaonice: ulaz Ø9, prorez 4,4 mm (0–3 mm), kanal 9 mm za glavu šrafa (3–6 mm).
- Porudžbina: „Skini 3MF slova” (u stavci i u Za štampu) – dva 3MF: slovo (ploča 1) i delovi (ploča 2), licem nagore.
- Migracija 2.8.0 pravi proizvod iz data/products.json ako ga nema (slike pregleda u import/p/slovo-za-bebu/).
- Uključeno i 2.7.9: zastavice država u konfiguratoru trkačke staze.
