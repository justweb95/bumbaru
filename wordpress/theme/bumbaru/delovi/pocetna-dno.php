<?php
/**
 * Donji deo svake početne: po meri, kako poručiti, česta pitanja. Očekuje $faq i $korak (ili null).
 */
defined( 'ABSPATH' ) || exit;
if ( empty( $korak ) ) {
	$korak = array(
		'slike' => array( 'p/patuljak-sa-led-svecicom/1-sq.webp', 'c/ukras-sofija-sm.webp', 'p/mini-jelka-za-sto/1-sq.webp' ),
		'korpa' => array( 'Ukras za jelku sa imenom', 'Ime: Mila', 'Motiv: Zvezde i jelke' ),
	);
}
?>
<!-- Po meri -->
<section class="wrap section reveal" aria-labelledby="pomeri-title">
	<div class="pomeri dark">
		<img src="<?php echo esc_url( bu_img( 'bg/po-meri.webp' ) ); ?>" alt="3D štampač u radionici sa odštampanim delovima" width="1000" height="750" loading="lazy" />
		<div class="pomeri-text">
			<span class="label" style="color:var(--honey)">3D štampa po meri</span>
			<h2 id="pomeri-title" class="h1">Treba vam deo po meri?</h2>
			<p class="lead" style="color:var(--cream-muted)">Pošaljite meru, skicu ili fotografiju dela koji vam treba. Javljamo cenu i rok izrade, a gotov deo šaljemo kurirom.</p>
			<ul class="checks">
				<li><span><?php echo bu_icon( 'check', 14, 3.2 ); ?></span>Deo koji je pukao ili se više ne prodaje</li>
				<li><span><?php echo bu_icon( 'check', 14, 3.2 ); ?></span>Držač za alat drugog brenda</li>
				<li><span><?php echo bu_icon( 'check', 14, 3.2 ); ?></span>Poklon sa imenom kog nema u katalogu</li>
			</ul>
			<div><a class="btn btn-primary btn-lg" href="<?php echo esc_url( bu_page_url( 'po-meri' ) ); ?>">Pošaljite upit</a></div>
			<p class="small" style="color:var(--cream-muted)">Upit je besplatan. Ne plaćate ništa do potvrde cene i roka.</p>
		</div>
	</div>
</section>

<!-- Kako poručiti -->
<section class="wrap section reveal" aria-labelledby="kako-title">
	<div class="kako">
		<div class="sec-head" style="margin-bottom:24px">
			<div><h2 id="kako-title" class="h1">Kako poručiti</h2><p style="color:var(--ink-muted)">Tri koraka i paket je na putu.</p></div>
			<div class="chips"><span class="pill">Preko sajta ili Messengera</span><span class="pill">Besplatna dostava od <?php echo esc_html( bu_free_ship_label() ); ?></span><span class="pill">Plaćanje pouzećem</span></div>
		</div>
		<ol class="steps">
			<li>
				<div class="step-art art-1">
					<img class="s1a" src="<?php echo esc_url( bu_img( $korak['slike'][0] ) ); ?>" alt="" width="900" height="900" loading="lazy" />
					<img class="s1b" src="<?php echo esc_url( bu_img( $korak['slike'][1] ) ); ?>" alt="" width="640" height="640" loading="lazy" />
					<img class="s1c" src="<?php echo esc_url( bu_img( $korak['slike'][2] ) ); ?>" alt="" width="900" height="900" loading="lazy" />
				</div>
				<div class="step-txt"><span class="num">1</span><div><h3 class="h3">Izaberite proizvod</h3><p class="small muted">Upišite ime, izaberite motiv ili boju i odmah vidite pregled.</p></div></div>
			</li>
			<li>
				<div class="step-art art-2">
					<div class="bubble">
						<span class="small muted">Vaša korpa</span>
						<p><strong><?php echo esc_html( $korak['korpa'][0] ); ?></strong><br /><?php echo esc_html( $korak['korpa'][1] ); ?><br /><?php echo esc_html( $korak['korpa'][2] ); ?></p>
					</div>
					<span class="send"><?php echo bu_icon( 'bag', 18 ); ?>Poruči preko sajta</span>
				</div>
				<div class="step-txt"><span class="num">2</span><div><h3 class="h3">Poručite</h3><p class="small muted">Preko sajta (upišete adresu i telefon, bez naloga) ili preko Messengera, gde se poruka složi sama.</p></div></div>
			</li>
			<li>
				<div class="step-art art-3">
					<svg viewBox="0 0 300 210" fill="none" aria-hidden="true">
						<path d="M14 112h50M30 136h34M6 160h58" stroke="#335A22" stroke-width="6" stroke-linecap="round" stroke-dasharray="0 13" />
						<path d="M86 78 L176 106 L176 198 L86 170 Z" fill="#C99A5E" />
						<path d="M176 106 L266 78 L266 170 L176 198 Z" fill="#D9B07A" />
						<path d="M86 78 L176 50 L266 78 L176 106 Z" fill="#E6C291" />
						<path d="M122 67 L140 61 L230 89 L212 95 Z" fill="#F5E2A8" />
						<path d="M212 95 L230 89 L230 181 L212 187 Z" fill="#F5E2A8" />
						<path d="M100 120 L150 135 L150 162 L100 147 Z" fill="#EEEAE3" stroke="#312018" stroke-width="2.5" stroke-linejoin="round" />
						<path d="M108 132 L140 142 M108 141 L132 148" stroke="#312018" stroke-width="2.5" stroke-linecap="round" />
						<path d="M86 78 L176 50 L266 78 L266 170 L176 198 L86 170 Z M86 78 L176 106 L266 78 M176 106 L176 198" stroke="#312018" stroke-width="4" stroke-linejoin="round" />
					</svg>
					<img class="s3bee" src="<?php echo esc_url( bu_img( 'brand/pcelica.webp' ) ); ?>" alt="" width="320" height="320" loading="lazy" />
					<span class="pay"><?php echo bu_icon( 'cash', 16, 2.2 ); ?>Plaćate kuriru</span>
				</div>
				<div class="step-txt"><span class="num">3</span><div><h3 class="h3">Stiže Post Expressom</h3><p class="small muted">Plaćate kuriru kad paket stigne. Od <?php echo esc_html( bu_free_ship_label() ); ?> dostava je besplatna.</p></div></div>
			</li>
		</ol>
	</div>
</section>

<!-- Česta pitanja -->
<section class="wrap section" aria-labelledby="faq-title">
	<div class="faq-wrap">
		<div class="faq-side">
			<h2 id="faq-title" class="h1">Česta pitanja</h2>
			<p class="muted" style="margin-top:8px">Plaćanje, dostava, rokovi i povraćaj, ukratko.</p>
			<div class="help-card">
				<img src="<?php echo esc_url( bu_img( 'brand/pcelica.webp' ) ); ?>" alt="" width="320" height="320" loading="lazy" style="width:64px;height:64px" />
				<h3 class="h3">Niste našli odgovor?</h3>
				<p class="small">Pišite nam na Messenger-u ili pogledajte sva pitanja u Pomoći.</p>
				<a class="btn btn-paper" href="<?php echo esc_url( bu_messenger_url() ); ?>" target="_blank" rel="noopener"><?php echo bu_icon( 'messenger' ); ?>Pišite nam</a>
				<a class="link-arrow small" href="<?php echo esc_url( bu_page_url( 'pomoc' ) ); ?>">Sva pitanja u Pomoći<?php echo bu_icon( 'arrow', 18 ); ?></a>
			</div>
		</div>
		<div class="faq-panel"><?php bu_accordion( $faq ); ?></div>
	</div>
</section>
