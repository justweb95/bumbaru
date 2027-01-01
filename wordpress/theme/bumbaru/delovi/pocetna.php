<?php
/**
 * Početna od 1. januara do 31. oktobra. Do 6. januara u vrhu su božićne modlice i dekoracija,
 * a od 7. januara CS2 mape i trkačke staze. Fazu bira bu_pocetna_faza() u inc/pocetna.php.
 */
defined( 'ABSPATH' ) || exit;

$bozic = 'bozic' === bu_pocetna_faza();
$rok   = bu_bozic_rok();
$faq   = bu_pocetna_faq();
if ( $bozic ) {
	bu_set_seo( 'Modlice za česnicu i božićni kolač, pokloni | Bumbaru', 'Božićne modlice za česnicu i kolač: badnjak, Hristos se rodi, krst i žito, od 150 din. CS2 mape, F1 staze i pokloni sa imenom. Plaćanje pouzećem.' );
} else {
	bu_set_seo( 'CS2 mape, F1 staze i pokloni sa imenom | Bumbaru', 'CS2 mape, F1 i MotoGP staze u ramu, slovo za bebu, slavske modlice i pokloni sa imenom iz 3D štampe. Izrada 1–2 radna dana, plaćanje pouzećem.' );
}
bu_pocetna_faq_ld( $faq );

$shop   = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'shop' ) : home_url( '/katalog/' );
$set    = bu_prvi( 'slavske-modlice-sastavite-svoj-set' );
$deko   = bu_prvi( 'bozicna-dekoracija-za-sto-sa-prezimenom' );
$podm   = bu_prvi( 'bozicni-podmetaci-za-case' );
$cs2    = bu_prvi( 'cs2-mapa-u-ramu' );
$f1     = bu_prvi( 'f1-staza-u-ramu' );
$gp     = bu_prvi( 'motogp-staza-u-ramu' );
$slovo  = bu_prvi( array( 'slovo-sa-imenom-bebe', 'slovo-za-bebu' ) );
$slave  = bu_sledece_slave();
$boz_u  = bu_bozic_url();
$ime_u  = bu_cat_url( 'pokloni-sa-imenom' );
$deko_u = $deko ? $deko['url'] : bu_messenger_url( 'Zdravo, zanima me božićna dekoracija sa prezimenom. Javite mi kad krene izrada.', 'dekoracija' );
$deko_c = $deko ? $deko['cena'] : 'uskoro, 3.890 din';

// slika, naziv, adresa proizvoda
$modlice = array(
	array( 'hristos', 'Христос се роди', 'bozicna-modlica-hristos-se-rodi' ),
	array( 'badnjak', 'Badnjak', 'bozicna-modlica-badnjak' ),
	array( 'krst', 'Krst', 'slavska-modlica-krst' ),
	array( 'zito', 'Žito', 'slavska-modlica-zito' ),
);
$podmetaci = array( 'ovca' => 'Ovca', 'koza' => 'Koza', 'magarac' => 'Magarac', 'zec' => 'Zec', 'vo' => 'Vo', 'golub' => 'Golub', 'badnjak' => 'Badnjak', 'vino' => 'Vino', 'sekira' => 'Sekira', 'kolac' => 'Kolač', 'opanci' => 'Opanci', 'manastir' => 'Manastir' );
$n_bozic = 0;
foreach ( bu_category_products( 'slavske-modlice' ) as $p ) {
	$n_bozic += has_term( 'bozic', 'product_tag', $p->get_id() ) ? 1 : 0;
}

get_header();
?>
<div class="poc">
<?php if ( $bozic ) : ?>
	<section class="wrap poc-vrh" aria-labelledby="hero-title">
		<div class="poc-hero">
			<picture class="poc-hero-bg">
				<source media="(min-width: 901px)" srcset="<?php echo esc_url( bu_img( 'poc/hero-bozic.webp' ) ); ?>" />
				<img src="<?php echo esc_url( bu_img( 'poc/hero-bozic-tel.webp' ) ); ?>" alt="" width="844" height="823" fetchpriority="high" />
			</picture>
			<div class="poc-hero-t">
				<span class="poc-oznaka">Božićna ponuda, do 6. januara</span>
				<h1 id="hero-title">Modlice za česnicu i božićni kolač</h1>
				<p class="poc-uvod">Badnjak, „Христос се роди”, krst i žito. Utisnete, podignete i ukras je gotov, isti svaki put.</p>
				<div class="poc-btns">
					<a class="btn btn-primary btn-lg" href="<?php echo esc_url( $set ? $set['url'] : $boz_u ); ?>">Složite božićni set</a>
					<a class="btn btn-lg poc-krem" href="<?php echo esc_url( $boz_u ); ?>">Sve modlice, od 150 din</a>
				</div>
				<?php if ( $rok ) : ?><p class="poc-rok" data-do="<?php echo esc_attr( $rok['iso'] ); ?>"><?php echo esc_html( $rok['slanje'] ); ?></p><?php endif; ?>
			</div>
			<div class="poc-hero-k">
				<a class="poc-slicica poc-mala" href="<?php echo esc_url( bu_product_url( 'bozicna-modlica-badnjak' ) ); ?>">
					<img src="<?php echo esc_url( bu_img( 'poc/badnjak.webp' ) ); ?>" alt="Božićna modlica Badnjak na stolu sa brašnom" width="600" height="600" />
					<strong>Badnjak</strong><span>od 150 din</span>
				</a>
				<a class="poc-slicica poc-velika" href="#dekoracija">
					<img src="<?php echo esc_url( bu_img( 'poc/deko-kartica.webp' ) ); ?>" alt="Božićna dekoracija sa prezimenom porodice i podmetačima u držaču" width="900" height="643" />
					<strong>Dekoracija sa prezimenom</strong><span class="poc-crv"><?php echo esc_html( $deko_c ); ?></span>
				</a>
			</div>
		</div>
	</section>

	<section class="wrap section" aria-labelledby="trpeza-title">
		<div class="sec-head">
			<h2 id="trpeza-title" class="h1">Za božićnu trpezu</h2>
			<a class="link-arrow" href="<?php echo esc_url( $boz_u ); ?>">Sve za Božić<?php echo $n_bozic ? ' (' . (int) $n_bozic . ')' : ''; ?><?php echo bu_icon( 'arrow' ); ?></a>
		</div>
		<div class="poc-trpeza">
			<article class="poc-set">
				<div class="poc-set-sl">
					<?php foreach ( array( 'badnjak', 'hristos', 'krst', 'zito', 'golub', 'pecat' ) as $m ) : ?>
						<img src="<?php echo esc_url( bu_img( 'poc/' . $m . '.webp' ) ); ?>" alt="" width="600" height="600" loading="lazy" />
					<?php endforeach; ?>
				</div>
				<div class="poc-set-t">
					<h3>Božićni set, šest modlica</h3>
					<p>Badnjak, „Христос се роди”, krst, žito, golub i pečat. Svaku možete da zamenite drugom, a platite pet umesto šest.</p>
					<dl class="poc-cene">
						<div><dt>Mala</dt><dd>750 din</dd></div>
						<div><dt>Srednja</dt><dd>1.000 din</dd></div>
						<div><dt>Velika</dt><dd>1.490 din</dd></div>
					</dl>
					<a class="btn btn-primary btn-lg" href="<?php echo esc_url( $set ? $set['url'] : $boz_u ); ?>">Izaberite šest motiva</a>
				</div>
			</article>
			<div class="poc-cetiri">
				<?php foreach ( $modlice as $m ) : $mp = bu_prvi( $m[2] ); ?>
					<a href="<?php echo esc_url( $mp ? $mp['url'] : $boz_u ); ?>">
						<img src="<?php echo esc_url( bu_img( 'poc/' . $m[0] . '.webp' ) ); ?>" alt="Modlica <?php echo esc_attr( $m[1] ); ?>" width="600" height="600" loading="lazy" />
						<span><strong><?php echo esc_html( $m[1] ); ?></strong><b><?php echo esc_html( $mp ? $mp['cena'] : 'od 150 din' ); ?></b></span>
					</a>
				<?php endforeach; ?>
			</div>
		</div>
	</section>

	<section class="wrap section" id="dekoracija" aria-labelledby="deko-title">
		<div class="poc-deko dark">
			<div class="poc-deko-h">
				<div>
					<h2 id="deko-title" class="h1">Božićna dekoracija sa vašim prezimenom</h2>
					<p>Birate scenu, upisujete prezime ćirilicom ili latinicom i odabirate šest podmetača. Kad stignu gosti, samo ih izvučete ispod scene.</p>
				</div>
				<a class="btn btn-primary btn-lg" href="<?php echo esc_url( $deko_u ); ?>"<?php echo $deko ? '' : ' target="_blank" rel="noopener"'; ?>><?php echo $deko ? 'Izaberite scenu i prezime' : 'Javite mi kad krene izrada'; ?></a>
			</div>
			<div class="poc-scene">
				<figure><img src="<?php echo esc_url( bu_img( 'poc/deko-s1.webp' ) ); ?>" alt="Božićna dekoracija Rođenje Hristovo sa natpisom Porodica Petrović" width="1200" height="880" loading="lazy" /><figcaption><strong>Rođenje Hristovo</strong>Marija, Josif i mali Isus u pećini, pod Vitlejemskom zvezdom.</figcaption></figure>
				<figure><img src="<?php echo esc_url( bu_img( 'poc/deko-s2.webp' ) ); ?>" alt="Scena seče badnjaka sa natpisom Породица Петровић" width="1200" height="880" loading="lazy" /><figcaption><strong>Seča badnjaka</strong>Deda drži sekiru, a unuk žito kojim se badnjak pospe pre sečenja.</figcaption></figure>
			</div>
			<h3 class="h2">Dvanaest podmetača, birate šest</h3>
			<ul class="poc-podm">
				<?php foreach ( $podmetaci as $k => $n ) : ?>
					<li><img src="<?php echo esc_url( bu_img( 'poc/p-' . $k . '.webp' ) ); ?>" alt="" width="320" height="320" loading="lazy" /><?php echo esc_html( $n ); ?></li>
				<?php endforeach; ?>
			</ul>
			<p class="poc-nap">
				<?php if ( $deko ) : ?>
					Dekoracija sa šest podmetača je <?php echo esc_html( $deko['cena'] ); ?>, a druga scena 790 din.
				<?php else : ?>
					Dekoracija sa šest podmetača biće 3.890 din, a druga scena 790 din. Pišite nam i javljamo čim krene izrada.
				<?php endif; ?>
				<?php if ( $podm ) : ?>Hoćete samo podmetače? <a href="<?php echo esc_url( $podm['url'] ); ?>">Sa držačem i prezimenom su <?php echo esc_html( $podm['cena'] ); ?></a>.<?php endif; ?>
				Slike su 3D prikaz modela.
			</p>
		</div>
	</section>
<?php else : ?>
	<section class="wrap poc-vrh" aria-labelledby="hero-title">
		<div class="poc-hero poc-trka">
			<img class="poc-hero-bg" src="<?php echo esc_url( bu_img( 'poc/trka.webp' ) ); ?>" alt="" width="1464" height="823" fetchpriority="high" />
			<div class="poc-trka-t">
				<h1 id="hero-title">CS2 mape i trkačke staze u&nbsp;ramu</h1>
				<p class="poc-uvod">Izaberite mapu ili stazu i odmah vidite kako ram izgleda. Štampamo u 3D reljefu, pa stiže spremno za zid.</p>
				<div class="poc-btns">
					<a class="btn btn-primary btn-lg" href="<?php echo esc_url( $f1 ? $f1['url'] : $ime_u ); ?>">Izaberite stazu</a>
					<a class="btn btn-lg" href="<?php echo esc_url( $cs2 ? $cs2['url'] : $ime_u ); ?>">Izaberite CS2 mapu</a>
				</div>
				<?php if ( $cs2 && $f1 ) : ?><p class="poc-rok">CS2 mapa <?php echo esc_html( $cs2['cena'] ); ?>, F1 i MotoGP staza <?php echo esc_html( $f1['cena'] ); ?></p><?php endif; ?>
			</div>
			<a class="poc-slicica poc-ram" href="<?php echo esc_url( $f1 ? $f1['url'] : $ime_u ); ?>">
				<img src="<?php echo esc_url( bu_img( 'poc/f1.webp' ) ); ?>" alt="F1 staza Silverstone u crnom ramu" width="700" height="700" />
				<strong>F1 staza u ramu</strong>
			</a>
		</div>
	</section>
<?php endif; ?>

	<section class="poc-belo" aria-labelledby="stalno-title">
		<div class="wrap">
			<h2 id="stalno-title" class="h1"><?php echo $bozic ? 'Pokloni koji ne čekaju praznik' : 'Pokloni za njega, za nju i za bebu'; ?></h2>
			<p class="lead">Mapa na kojoj igra, staza koju prati ili slovo za bebu koja je upravo stigla. Izrada traje 1–2 radna dana.</p>
			<div class="poc-stalno">
				<a class="poc-cs2" href="<?php echo esc_url( $cs2 ? $cs2['url'] : $ime_u ); ?>">
					<img src="<?php echo esc_url( bu_img( 'poc/cs2.webp' ) ); ?>" alt="CS2 mapa Dust II u crnom ramu na gejming stolu" width="900" height="900" loading="lazy" />
					<span><strong>CS2 mapa u ramu</strong><b><?php echo esc_html( $cs2 ? $cs2['cena'] : '' ); ?></b><i>Sedam mapa u 3D reljefu, sa imenom igrača.</i></span>
				</a>
				<div class="poc-desno">
					<?php
					foreach ( array(
						array( $f1, 'f1', 'F1 staza u ramu', 'Sve staze iz kalendara za 2027.', 'F1 staza Silverstone u crnom ramu' ),
						array( $gp, 'motogp', 'MotoGP staza u ramu', '20 staza, sektori u bojama', 'MotoGP staza Jerez u crnom ramu' ),
					) as $s ) :
						?>
						<a class="poc-staza" href="<?php echo esc_url( $s[0] ? $s[0]['url'] : $ime_u ); ?>">
							<img src="<?php echo esc_url( bu_img( 'poc/' . $s[1] . '.webp' ) ); ?>" alt="<?php echo esc_attr( $s[4] ); ?>" width="700" height="700" loading="lazy" />
							<span><strong><?php echo esc_html( $s[2] ); ?></strong><i><?php echo esc_html( $s[3] ); ?></i><b><?php echo esc_html( $s[0] ? $s[0]['cena'] : '' ); ?></b></span>
						</a>
					<?php endforeach; ?>
					<a class="poc-slovo" href="<?php echo esc_url( $slovo ? $slovo['url'] : $ime_u ); ?>">
						<img src="<?php echo esc_url( bu_img( 'poc/slovo-m.webp' ) ); ?>" alt="Roze slovo M sa imenom Mila, težinom, datumom i vremenom rođenja" width="600" height="600" loading="lazy" />
						<span><strong>Slovo za bebu</strong><i>Ime, težina, dužina i vreme rođenja na jednom slovu.</i><b><?php echo esc_html( $slovo ? $slovo['cena'] : '' ); ?></b></span>
					</a>
				</div>
			</div>
		</div>
	</section>

	<?php if ( $slave ) : ?>
	<section class="wrap section" aria-labelledby="slave-title">
		<h2 id="slave-title" class="h1">Uskoro vam je slava?</h2>
		<p class="lead">Medaljon vašeg sveca i osam modlica po izboru.</p>
		<div class="poc-slave">
			<?php foreach ( $slave as $s ) : ?>
				<a href="<?php echo esc_url( $s['url'] ); ?>">
					<img src="<?php echo esc_url( $s['slika'] ); ?>" alt="Slavski set modlica: <?php echo esc_attr( $s['ime'] ); ?>" width="600" height="600" loading="lazy" />
					<span><strong><?php echo esc_html( $s['ime'] ); ?></strong><i><?php echo esc_html( $s['dan'] ); ?></i><b><?php echo esc_html( $s['cena'] ); ?></b><u>Pogledajte set</u></span>
				</a>
			<?php endforeach; ?>
		</div>
	</section>
	<?php endif; ?>

	<section class="wrap section" aria-labelledby="ostalo-title">
		<div class="poc-ostalo">
			<h2 id="ostalo-title" class="h2">Ostatak kataloga</h2>
			<nav aria-label="Kategorije">
				<?php
				foreach ( bu_menu_categories() as $k ) :
					if ( $k['soon'] ) {
						continue;
					}
					?>
					<a class="btn" href="<?php echo esc_url( $k['url'] ); ?>"><?php echo esc_html( 'nova-godina' === $k['term']->slug ? 'Novogodišnji ukrasi' : $k['ime'] ); ?></a>
				<?php endforeach; ?>
				<a class="btn btn-primary" href="<?php echo esc_url( $shop ); ?>">Ceo katalog</a>
			</nav>
		</div>
	</section>
	<div class="wrap"><?php echo bu_nedavno(); // phpcs:ignore ?></div>
</div>

<?php
$korak = array(
	'slike' => array( 'poc/cs2.webp', 'poc/slovo-m.webp', 'poc/krst.webp' ),
	'korpa' => array( 'CS2 mapa u ramu', 'Ime: Luka', 'Mapa: Mirage' ),
);
include __DIR__ . '/pocetna-dno.php';
?>
<script>document.querySelectorAll('[data-do]').forEach(function(e){if(Date.now()>Date.parse(e.getAttribute('data-do')))e.hidden=true;});</script>
<?php
get_footer();
