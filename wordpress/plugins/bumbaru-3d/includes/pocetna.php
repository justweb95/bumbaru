<?php
/**
 * Bumbaru 3D → Početna (3.0): pregled prodavnice na jednom mestu.
 * Šta čeka štampu, porudžbine po statusu i ovog meseca, filament na stanju po bojama i koliko će
 * otići na porudžbine koje još nisu skinute (procena iz Kalkulatora cene), poslednja potrošnja.
 */

defined( 'ABSPATH' ) || exit;

/** Statusi u radu (porudžbina još nije spakovana). */
function bumbaru_pocetna_u_radu() {
	return array( 'pending', 'on-hold', 'processing', 'potvrdjena', 'stampa' );
}

/** Link na listu porudžbina sa statusom (radi i sa novim tabelama porudžbina). */
function bumbaru_pocetna_lista_url( $status = '' ) {
	$hpos = class_exists( '\Automattic\WooCommerce\Utilities\OrderUtil' ) && \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled();
	$url  = $hpos ? admin_url( 'admin.php?page=wc-orders' ) : admin_url( 'edit.php?post_type=shop_order' );
	return $status ? add_query_arg( $hpos ? 'status' : 'post_status', 'wc-' . $status, $url ) : $url;
}

/**
 * Procena filamenta za porudžbine u radu čije stavke još nisu oduzete: [ boja => g ], '' = boja nepoznata.
 * Iz obračuna proizvoda u Kalkulatoru cene (grami po štampi / komada iz štampe × količina) + otpad.
 */
function bumbaru_pocetna_procena() {
	$p = get_transient( 'bumbaru_fil_procena' );
	if ( is_array( $p ) ) {
		return $p;
	}
	$p = array( 'g' => array(), 'stavki' => 0, 'bez' => 0 );
	if ( function_exists( 'wc_get_orders' ) ) {
		$fil = array();
		foreach ( bumbaru_filaments() as $f ) {
			$fil[ $f['id'] ] = $f;
		}
		$otpad = 1 + (float) bumbaru_fil_set()['otpad'] / 100;
		foreach ( wc_get_orders( array( 'limit' => 200, 'status' => bumbaru_pocetna_u_radu() ) ) as $o ) {
			if ( ! is_a( $o, 'WC_Order' ) ) {
				continue;
			}
			foreach ( $o->get_items() as $it ) {
				if ( $it->get_meta( '_bu_fil' ) || ! is_callable( array( $it, 'get_product' ) ) ) {
					continue;
				}
				$pr = $it->get_product();
				$id = $pr ? ( $pr->get_parent_id() ? $pr->get_parent_id() : $pr->get_id() ) : 0;
				$c  = $id ? get_post_meta( $id, '_bu_calc', true ) : null;
				$p['stavki']++;
				if ( ! is_array( $c ) || empty( $c['filaments'] ) ) {
					$p['bez']++;
					continue;
				}
				$kom = max( 1, (int) $it->get_quantity() ) / max( 1, (int) ( isset( $c['pieces'] ) ? $c['pieces'] : 1 ) );
				foreach ( $c['filaments'] as $r ) {
					$g = (float) ( isset( $r['g'] ) ? $r['g'] : 0 ) * $kom * $otpad;
					$b = isset( $r['id'], $fil[ $r['id'] ] ) ? (string) $fil[ $r['id'] ]['color'] : '';
					if ( $g > 0 ) {
						$p['g'][ $b ] = ( isset( $p['g'][ $b ] ) ? $p['g'][ $b ] : 0 ) + $g;
					}
				}
			}
		}
	}
	set_transient( 'bumbaru_fil_procena', $p, 10 * MINUTE_IN_SECONDS );
	return $p;
}
foreach ( array( 'woocommerce_new_order', 'woocommerce_order_status_changed', 'woocommerce_update_order' ) as $h ) {
	add_action( $h, function () {
		delete_transient( 'bumbaru_fil_procena' );
	} );
}

function bumbaru_page_pocetna() {
	$ime = wp_get_current_user()->display_name;
	bumbaru_admin_head( 'Dobro došli' . ( $ime ? ', ' . $ime : '' ), ucfirst( date_i18n( 'l, j. F Y.' ) ) . ' Šta čeka štampu, porudžbine i koliko filamenta imate.' );
	$set    = bumbaru_fil_set();
	$stanje = bumbaru_fil_stanje();
	$ukupno = array_sum( wp_list_pluck( $stanje, 'ostalo' ) );
	$ceka   = function_exists( 'bumbaru_gen_pending_count' ) ? bumbaru_gen_pending_count() : 0;
	$proc   = bumbaru_pocetna_procena();
	$pocetak = strtotime( current_time( 'Y-m-01' ) . ' 00:00:00' );

	// Porudžbine
	$statusi = array( 'pending' => 'Čeka uplatu', 'on-hold' => 'Na čekanju', 'processing' => 'Nova', 'potvrdjena' => 'Potvrđena', 'stampa' => 'Štampa se', 'ceka-kurira' => 'Čeka kurira', 'poslata' => 'Poslata' );
	$broj    = array();
	foreach ( $statusi as $s => $n ) {
		$broj[ $s ] = function_exists( 'wc_orders_count' ) ? (int) wc_orders_count( $s ) : 0;
	}
	$u_radu = 0;
	foreach ( bumbaru_pocetna_u_radu() as $s ) {
		$u_radu += isset( $broj[ $s ] ) ? $broj[ $s ] : 0;
	}
	$mesec = array( 'n' => 0, 'din' => 0 );
	$posl  = array();
	if ( function_exists( 'wc_get_orders' ) ) {
		$ok = array_diff( array_keys( wc_get_order_statuses() ), array( 'wc-cancelled', 'wc-failed', 'wc-refunded', 'wc-checkout-draft' ) );
		foreach ( wc_get_orders( array( 'limit' => -1, 'status' => $ok, 'date_created' => '>=' . gmdate( 'Y-m-d', $pocetak ) ) ) as $o ) {
			if ( is_a( $o, 'WC_Order' ) ) {
				$mesec['n']++;
				$mesec['din'] += (float) $o->get_total();
			}
		}
		$posl = wc_get_orders( array( 'limit' => 8, 'orderby' => 'date', 'order' => 'DESC', 'status' => $ok ) );
	}
	$potroseno = 0;
	foreach ( bumbaru_fil_dnevnik() as $z ) {
		if ( strtotime( $z['t'] ) >= $pocetak ) {
			$potroseno += array_sum( $z['grami'] );
		}
	}
	$nisko = array_filter( $stanje, function ( $s ) use ( $set ) {
		return $s['ostalo'] < (float) $set['prag'];
	} );
	?>
	<div class="bu-dash-kpi">
		<a class="bu-card bu-kpi<?php echo $ceka ? ' honey' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=bumbaru-generator' ) ); ?>">
			<span>Čeka štampu</span><b><?php echo (int) $ceka; ?></b><small><?php echo $ceka ? 'stavki još nije skinuto · Generator modela' : 'sve je skinuto'; ?></small>
		</a>
		<a class="bu-card bu-kpi" href="<?php echo esc_url( bumbaru_pocetna_lista_url() ); ?>">
			<span>Porudžbine u radu</span><b><?php echo (int) $u_radu; ?></b><small><?php echo (int) $broj['ceka-kurira']; ?> čeka kurira · <?php echo (int) $broj['poslata']; ?> poslato</small>
		</a>
		<div class="bu-card bu-kpi">
			<span><?php echo esc_html( ucfirst( date_i18n( 'F', $pocetak ) ) ); ?></span><b><?php echo esc_html( number_format( $mesec['din'], 0, ',', '.' ) ); ?> <em>din</em></b><small><?php echo (int) $mesec['n']; ?> porudžbina ovog meseca</small>
		</div>
		<a class="bu-card bu-kpi<?php echo $nisko ? ' is-upoz' : ''; ?>" href="<?php echo esc_url( admin_url( 'admin.php?page=bumbaru-filament' ) ); ?>">
			<span>Filament na stanju</span><b><?php echo esc_html( bumbaru_fil_g( $ukupno ) ); ?></b><small><?php echo esc_html( bumbaru_fil_g( $potroseno ) ); ?> potrošeno ovog meseca<?php echo $nisko ? ' · ' . count( $nisko ) . ' boja pri kraju' : ''; ?></small>
		</a>
	</div>

	<div class="bu-dash">
		<div class="bu-card">
			<h2>Filament po bojama <a class="bu-dash-link" href="<?php echo esc_url( admin_url( 'admin.php?page=bumbaru-filament' ) ); ?>">+ kalem / izmeni</a></h2>
			<?php if ( ! $stanje ) : ?>
				<p>Još nema upisanih kalemova. <a href="<?php echo esc_url( admin_url( 'admin.php?page=bumbaru-filament' ) ); ?>">Upišite ih</a>.</p>
			<?php else : ?>
			<table class="bu-table bu-dash-fil">
				<thead><tr><th>Boja</th><th></th><th class="w-s">Na stanju</th><th class="w-s">Za porudžbine</th></tr></thead>
				<tbody>
				<?php
				uasort( $stanje, function ( $a, $b ) {
					return $a['ostalo'] < $b['ostalo'] ? -1 : ( $a['ostalo'] > $b['ostalo'] ? 1 : 0 );
				} );
				foreach ( $stanje as $id => $s ) :
					$treba = isset( $proc['g'][ $id ] ) ? $proc['g'][ $id ] : 0;
					$malo  = $s['ostalo'] < (float) $set['prag'] || ( $treba && $treba > $s['ostalo'] );
					?>
					<tr class="<?php echo $malo ? 'is-nisko' : ''; ?>">
						<td><?php echo bumbaru_fil_tacka( $s['hex'] ); // phpcs:ignore ?><?php echo esc_html( $s['naziv'] ); ?></td>
						<td><?php echo bumbaru_fil_traka( $s['ostalo'], $s['kupljeno'], $s['hex'], $malo ); // phpcs:ignore ?></td>
						<td><b><?php echo esc_html( bumbaru_fil_g( $s['ostalo'] ) ); ?></b><?php echo $s['ostalo'] <= 0 ? '<br /><span class="bu-fil-fali">nema</span>' : ( $s['ostalo'] < (float) $set['prag'] ? '<br /><span class="bu-fil-fali">pri kraju</span>' : '' ); ?></td>
						<td><?php echo $treba ? esc_html( '~' . bumbaru_fil_g( $treba ) ) . ( $treba > $s['ostalo'] ? '<br /><span class="bu-fil-fali">nedostaje ' . esc_html( bumbaru_fil_g( $treba - $s['ostalo'] ) ) . '</span>' : '' ) : '—'; ?></td>
					</tr>
				<?php endforeach; ?>
				<?php foreach ( $proc['g'] as $id => $g ) : if ( isset( $stanje[ $id ] ) ) { continue; } $b = bumbaru_fil_boja( $id ); ?>
					<tr class="is-nisko"><td><?php echo bumbaru_fil_tacka( $b['hex'] ); // phpcs:ignore ?><?php echo esc_html( $id ? $b['naziv'] : 'Boja nije upisana u proizvodu' ); ?></td><td></td><td><?php echo $id ? '<span class="bu-fil-fali">nema kalema</span>' : '—'; ?></td><td>~<?php echo esc_html( bumbaru_fil_g( $g ) ); ?></td></tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<p class="bu-note">„Za porudžbine” je procena za stavke u radu koje još nisu skinute (<?php echo (int) $proc['stavki']; ?>), iz grama upisanih u Kalkulatoru cene, uz <?php echo esc_html( $set['otpad'] ); ?> % otpada.<?php echo $proc['bez'] ? ' Za ' . (int) $proc['bez'] . ' stavki proizvod nema upisane grame, pa nisu uračunate.' : ''; ?> Kad skinete 3MF, oduzima se tačnije, iz samog modela.</p>
			<?php endif; ?>
		</div>

		<div class="bu-card">
			<h2>Porudžbine <a class="bu-dash-link" href="<?php echo esc_url( bumbaru_pocetna_lista_url() ); ?>">sve porudžbine</a></h2>
			<div class="bu-dash-statusi">
				<?php foreach ( $statusi as $s => $n ) : ?>
					<a href="<?php echo esc_url( bumbaru_pocetna_lista_url( $s ) ); ?>" class="<?php echo $broj[ $s ] ? '' : 'is-nula'; ?>"><b><?php echo (int) $broj[ $s ]; ?></b><?php echo esc_html( $n ); ?></a>
				<?php endforeach; ?>
			</div>
			<?php if ( $posl ) : ?>
			<table class="bu-table">
				<thead><tr><th>Porudžbina</th><th>Kupac</th><th>Status</th><th class="w-s">Iznos</th></tr></thead>
				<tbody>
				<?php foreach ( $posl as $o ) : if ( ! is_a( $o, 'WC_Order' ) ) { continue; } ?>
					<tr>
						<td><a href="<?php echo esc_url( $o->get_edit_order_url() ); ?>">#<?php echo esc_html( $o->get_order_number() ); ?></a><br /><span class="description"><?php echo esc_html( $o->get_date_created() ? $o->get_date_created()->date_i18n( 'j. n. \u H:i' ) : '' ); ?></span></td>
						<td><?php echo esc_html( trim( $o->get_billing_first_name() . ' ' . $o->get_billing_last_name() ) ); ?><br /><span class="description"><?php echo esc_html( implode( ', ', array_map( function ( $i ) { return $i->get_name() . ( $i->get_quantity() > 1 ? ' × ' . $i->get_quantity() : '' ); }, array_slice( array_values( $o->get_items() ), 0, 2 ) ) ) . ( count( $o->get_items() ) > 2 ? '…' : '' ) ); ?></span></td>
						<td><mark class="order-status status-<?php echo esc_attr( $o->get_status() ); ?>"><span><?php echo esc_html( wc_get_order_status_name( $o->get_status() ) ); ?></span></mark></td>
						<td><?php echo esc_html( number_format( (float) $o->get_total(), 0, ',', '.' ) ); ?> din</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			<?php else : ?>
				<p>Još nema porudžbina.</p>
			<?php endif; ?>
		</div>
	</div>

	<div class="bu-dash">
		<div class="bu-card">
			<h2>Poslednja potrošnja <a class="bu-dash-link" href="<?php echo esc_url( admin_url( 'admin.php?page=bumbaru-filament' ) ); ?>">sve</a></h2>
			<?php echo bumbaru_fil_dnevnik_tabela( 6 ); // phpcs:ignore ?>
		</div>
		<div class="bu-card">
			<h2>Boje na sajtu</h2>
			<?php
			$poruke = array();
			foreach ( bumbaru_colors() as $c ) {
				$ima = isset( $stanje[ $c['id'] ] ) ? $stanje[ $c['id'] ]['ostalo'] : 0;
				if ( ! empty( $c['dostupna'] ) && $ima <= 0 ) {
					$poruke[] = bumbaru_fil_tacka( $c['face'] ) . '<b>' . esc_html( $c['label'] ) . '</b>: kupci je biraju na sajtu, a nema je na stanju.';
				} elseif ( empty( $c['dostupna'] ) && $ima >= (float) $set['prag'] ) {
					$poruke[] = bumbaru_fil_tacka( $c['face'] ) . '<b>' . esc_html( $c['label'] ) . '</b>: imate ' . esc_html( bumbaru_fil_g( $ima ) ) . ', a na sajtu nije „na stanju”.';
				}
			}
			echo $poruke ? '<ul class="bu-dash-lista"><li>' . implode( '</li><li>', $poruke ) . '</li></ul><p class="bu-note">Šta kupac bira menjate u <a href="' . esc_url( admin_url( 'admin.php?page=bumbaru-boje' ) ) . '">Boje</a>; ovde se ništa ne menja samo.</p>' : '<p>Boje koje kupci biraju na sajtu imate na stanju.</p>'; // phpcs:ignore
			?>
			<h2 style="margin-top:20px">Brzo</h2>
			<p class="bu-dash-brzo">
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=bumbaru-generator' ) ); ?>">Generator modela</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=bumbaru-filament' ) ); ?>">+ Kalem</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=bumbaru-kalkulator' ) ); ?>">Kalkulator cene</a>
				<a class="button" href="<?php echo esc_url( admin_url( 'post-new.php?post_type=product' ) ); ?>">Novi proizvod</a>
				<a class="button" href="<?php echo esc_url( home_url( '/' ) ); ?>" target="_blank">Sajt</a>
			</p>
		</div>
	</div>
	</div>
	<?php
}
