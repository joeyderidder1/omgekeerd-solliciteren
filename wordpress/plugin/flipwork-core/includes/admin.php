<?php
/**
 * Beheer: Instellingen > Flipwork, werkgevers goedkeuren, extra kolommen en een leesbaar overzicht
 * van profielen en aanbiedingen in wp-admin.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Instellingen > Flipwork ---------- */

add_action(
	'admin_menu',
	function () {
		add_options_page( 'Flipwork', 'Flipwork', 'manage_options', 'flipwork', 'flipwork_settings_page' );
	}
);

add_action(
	'admin_init',
	function () {
		$int = function ( $min, $max ) {
			return function ( $v ) use ( $min, $max ) {
				return max( $min, min( $max, absint( $v ) ) );
			};
		};
		$bool = function ( $v ) {
			return $v ? 1 : 0;
		};
		register_setting( 'flipwork', 'flipwork_pages', array( 'type' => 'array', 'sanitize_callback' => function ( $v ) { return array_map( 'absint', (array) $v ); } ) );
		register_setting( 'flipwork', 'flipwork_werkgever_goedkeuring', array( 'type' => 'integer', 'default' => 1, 'sanitize_callback' => $bool ) );
		register_setting( 'flipwork', 'flipwork_email_bevestigen', array( 'type' => 'integer', 'default' => 1, 'sanitize_callback' => $bool ) );
		register_setting( 'flipwork', 'flipwork_wie_keek_mee', array( 'type' => 'integer', 'default' => 1, 'sanitize_callback' => $bool ) );
		register_setting( 'flipwork', 'flipwork_reactietermijn', array( 'type' => 'integer', 'default' => 5, 'sanitize_callback' => $int( 1, 60 ) ) );
		register_setting( 'flipwork', 'flipwork_actueel_dagen', array( 'type' => 'integer', 'default' => 0, 'sanitize_callback' => $int( 0, 365 ) ) );
		register_setting( 'flipwork', 'flipwork_publiek_aan', array( 'type' => 'integer', 'default' => 1, 'sanitize_callback' => $bool ) );
		register_setting( 'flipwork', 'flipwork_publiek_alle', array( 'type' => 'integer', 'default' => 0, 'sanitize_callback' => $bool ) );
		register_setting( 'flipwork', 'flipwork_publiek_profielen', array( 'type' => 'integer', 'default' => 0, 'sanitize_callback' => $bool ) );
		register_setting( 'flipwork', 'flipwork_publiek_k', array( 'type' => 'integer', 'default' => 3, 'sanitize_callback' => $int( 2, 20 ) ) );
		register_setting( 'flipwork', 'flipwork_publiek_paginas', array( 'type' => 'integer', 'default' => 3, 'sanitize_callback' => $int( 1, 10 ) ) );
		register_setting( 'flipwork', 'flipwork_menu_max', array( 'type' => 'integer', 'default' => 6, 'sanitize_callback' => $int( 0, 12 ) ) );
		register_setting( 'flipwork', 'flipwork_contact_email', array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_email' ) );
	}
);

/** Knoppen "standaard opnieuw klaarzetten". */
add_action(
	'admin_post_flipwork_herstel',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Geen toegang.' );
		}
		check_admin_referer( 'flipwork_herstel' );
		$wat = isset( $_POST['wat'] ) ? sanitize_key( wp_unslash( $_POST['wat'] ) ) : '';
		if ( 'paginas' === $wat ) {
			flipwork_create_pages();
		} elseif ( 'menus' === $wat ) {
			flipwork_installeer_menus( true );
		} elseif ( 'home' === $wat ) {
			flipwork_installeer_homepage( true );
		} elseif ( 'menu44' === $wat ) {
			flipwork_menus_44_terugzetten();
		} elseif ( 'terug' === $wat ) {
			flipwork_homepage_herstellen();
		}
		wp_safe_redirect( admin_url( 'options-general.php?page=flipwork&flipwork_hersteld=' . $wat ) );
		exit;
	}
);

function flipwork_settings_page() {
	$labels = array(
		'inloggen'    => 'Inloggen',
		'registreren' => 'Account maken',
		'dashboard'   => 'Overzicht',
		'profiel'     => 'Mijn profiel',
		'zoeken'      => 'Kandidaten zoeken',
		'vooraanmelden' => 'Vooraanmelding (testfase)',
	);
	?>
	<div class="wrap">
		<h1>Flipwork</h1>
		<?php if ( ! empty( $_GET['flipwork_hersteld'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification ?>
			<div class="notice notice-success is-dismissible"><p>Klaar.</p></div>
		<?php endif; ?>
		<p>Teksten, afbeeldingen en blokken pas je aan op de pagina zelf (Pagina's &gt; bewerken). Menu's onder Weergave &gt; Menu's. Kleuren en lettertypes onder Weergave &gt; Editor &gt; Stijlen.</p>
		<form method="post" action="options.php">
			<?php settings_fields( 'flipwork' ); ?>
			<h2>Pagina's</h2>
			<p>Deze pagina's maakte de plugin aan. Kies je een andere pagina, zet daar dan het bijbehorende Flipwork-blok op.</p>
			<table class="form-table" role="presentation">
				<?php foreach ( $labels as $key => $label ) : ?>
					<tr>
						<th scope="row"><label for="flipwork-page-<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></label></th>
						<td>
							<?php
							wp_dropdown_pages(
								array(
									'name'              => 'flipwork_pages[' . esc_attr( $key ) . ']',
									'id'                => 'flipwork-page-' . $key,
									'selected'          => flipwork_page_id( $key ),
									'show_option_none'  => '— Kies een pagina —',
									'option_none_value' => 0,
								)
							);
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</table>
			<h2>Menu</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="flipwork-menu-max">Links in het hoofdmenu</label></th>
					<td>Hooguit <input id="flipwork-menu-max" type="number" min="0" max="12" name="flipwork_menu_max" value="<?php echo (int) flipwork_menu_max(); ?>" class="small-text"> naast elkaar
					<p class="description">Staan er meer links in een menu (Weergave &gt; Menu's), dan komen de laatste onder <em>Meer</em>. Inloggen blijft altijd zichtbaar. Uitklapmenu's maak je door in Weergave &gt; Menu's een link een stap naar rechts te slepen, onder een andere link. 0 = geen grens.</p></td>
				</tr>
			</table>
			<h2>Werkgevers</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Goedkeuring</th>
					<td><label><input type="checkbox" name="flipwork_werkgever_goedkeuring" value="1" <?php checked( get_option( 'flipwork_werkgever_goedkeuring', 1 ) ); ?>> Nieuwe werkgevers pas laten zoeken nadat ik ze heb goedgekeurd</label>
					<p class="description">Je keurt een werkgever goed bij Gebruikers. Aanbevolen, zodat alleen echte bedrijven profielen zien.</p></td>
				</tr>
			</table>
			<h2>Accounts</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">E-mailadres bevestigen</th>
					<td><input type="hidden" name="flipwork_email_bevestigen" value="0"><label><input type="checkbox" name="flipwork_email_bevestigen" value="1" <?php checked( get_option( 'flipwork_email_bevestigen', 1 ) ); ?>> Nieuwe accounts krijgen eerst een mail met een bevestigingslink</label>
					<p class="description">Aanbevolen. Zo kan niemand een account maken op het adres van een ander, en verraadt het formulier niet welke e-mailadressen al een account hebben. Werkt alleen als de site mail kan versturen (test dat eerst, bijvoorbeeld met WP Mail SMTP).</p></td>
				</tr>
			</table>
			<h2>Kandidaten</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="flipwork-termijn">Reageren binnen</label></th>
					<td><input id="flipwork-termijn" type="number" min="1" max="60" name="flipwork_reactietermijn" value="<?php echo (int) get_option( 'flipwork_reactietermijn', 5 ); ?>" class="small-text"> dagen
					<p class="description">Staat bij elk aanbod: "Reageer binnen 5 dagen".</p></td>
				</tr>
				<tr>
					<th scope="row">Wie keek mee</th>
					<td><label><input type="checkbox" name="flipwork_wie_keek_mee" value="1" <?php checked( get_option( 'flipwork_wie_keek_mee', 1 ) ); ?>> Kandidaten zien welke soort bedrijven hun profiel bekeken (zonder bedrijfsnaam)</label></td>
				</tr>
				<tr>
					<th scope="row"><label for="flipwork-actueel">Alleen actuele profielen</label></th>
					<td><input id="flipwork-actueel" type="number" min="0" max="365" name="flipwork_actueel_dagen" value="<?php echo (int) get_option( 'flipwork_actueel_dagen', 0 ); ?>" class="small-text"> dagen
					<p class="description">Profielen die langer dan zoveel dagen niet zijn bevestigd, verdwijnen uit de zoekresultaten. 0 = altijd tonen.</p></td>
				</tr>
			</table>
			<h2>Openbaar overzicht voor bezoekers</h2>
			<p>Bezoekers zonder account zien op <em>Kandidaten zoeken</em> (en waar je het blok <em>Kandidaten voor bezoekers</em> neerzet) anonieme kaarten: vakgebied, functie, provincie of landsdeel, ervaring in een band, hooguit drie vaardigheden en beschikbaarheid. Geen naam, code, salaris of vrije tekst. Alleen kandidaten die dit zelf aanzetten bij <em>Mijn profiel</em> staan erin.</p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row">Overzicht tonen</th>
					<td><input type="hidden" name="flipwork_publiek_aan" value="0"><label><input type="checkbox" name="flipwork_publiek_aan" value="1" <?php checked( get_option( 'flipwork_publiek_aan', 1 ) ); ?>> Bezoekers zien anonieme kaarten van kandidaten die daar toestemming voor gaven</label></td>
				</tr>
				<tr>
					<th scope="row">Wie staat erin</th>
					<td><input type="hidden" name="flipwork_publiek_alle" value="0"><label><input type="checkbox" name="flipwork_publiek_alle" value="1" <?php checked( get_option( 'flipwork_publiek_alle', 0 ) ); ?>> Eén vinkje voor kandidaten: kaart en openbaar profiel samen</label>
					<p class="description">Kandidaten kiezen bij <em>Mijn profiel</em> met één vinkje of bezoekers zonder account hun profiel mogen zien (standaard uit). Wie het aanzet, staat op <em>Kandidaten zoeken</em> en bij <em>Uitgelichte profielen</em>, en bezoekers kunnen het profiel openen in de anonieme weergave: geen naam, profielcode, werkgevers, klanten, contactgegevens, cv of salaris, ervaring als band en regio als provincie. De kaarten worden dan niet veralgemeend (de minimale groep hieronder geldt niet). Uit = twee aparte vinkjes: een anonieme kaart, en alleen als <em>Profielen openen</em> aanstaat ook het profiel. Tot versie 4.14 stond hiermee iedereen openbaar zonder eigen keuze; dat kan niet meer.</p></td>
				</tr>
				<tr>
					<th scope="row">Profielen openen</th>
					<td><input type="hidden" name="flipwork_publiek_profielen" value="0"><label><input type="checkbox" name="flipwork_publiek_profielen" value="1" <?php checked( get_option( 'flipwork_publiek_profielen', 0 ) ); ?>> Bezoekers zonder account kunnen het profiel openen van kandidaten die daar apart toestemming voor gaven</label>
					<p class="description">Kandidaten krijgen bij <em>Mijn profiel > Openbaar overzicht</em> een extra vinkje. Zetten ze dat aan, dan linkt hun kaart naar hun profiel. Bezoekers zien daar de publieke weergave zonder naam, profielcode, werkgevers, klanten, contactgegevens, cv en salaris, met ervaring als band en regio als provincie. Niet in zoekmachines, en het telt mee voor de grens van 40 keer in 10 minuten. Zet je dit uit, dan zijn alle openbare profielen meteen weg.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="flipwork-publiek-k">Minimale groep</label></th>
					<td><input id="flipwork-publiek-k" type="number" min="2" max="20" name="flipwork_publiek_k" value="<?php echo (int) get_option( 'flipwork_publiek_k', 3 ); ?>" class="small-text"> kandidaten
					<p class="description">Een kaart verschijnt alleen als minstens zoveel kandidaten in het overzicht precies dezelfde functie (of vakgebied), regio en ervaringsband hebben. Zeldzame combinaties worden eerst globaler getoond (landsdeel, vakgebied) en anders weggelaten. Hoger is veiliger.</p></td>
				</tr>
				<tr>
					<th scope="row"><label for="flipwork-publiek-paginas">Maximaal</label></th>
					<td><input id="flipwork-publiek-paginas" type="number" min="1" max="10" name="flipwork_publiek_paginas" value="<?php echo (int) get_option( 'flipwork_publiek_paginas', 3 ); ?>" class="small-text"> pagina's van 12 kaarten
					<p class="description">Zo kan niemand het hele bestand doorbladeren. De volgorde wisselt elke dag. Wie te vaak kijkt (40 keer in 10 minuten vanaf hetzelfde adres) krijgt een kwartier geen kaarten.</p></td>
				</tr>
			</table>
			<h2>Contact</h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="flipwork-contact-email">Berichten naar</label></th>
					<td><input id="flipwork-contact-email" type="email" name="flipwork_contact_email" value="<?php echo esc_attr( get_option( 'flipwork_contact_email', '' ) ); ?>" class="regular-text" placeholder="<?php echo esc_attr( get_option( 'admin_email' ) ); ?>">
					<p class="description">Het contactformulier stuurt berichten naar dit adres. Leeg = het e-mailadres van de beheerder (Instellingen > Algemeen). Loopt het contactformulier via Contact Form 7, dan wordt de ontvanger daar ook aangepast (zolang je die in Contact Form 7 niet zelf hebt veranderd).</p></td>
				</tr>
			</table>
			<?php flipwork_settings_juridisch(); ?>
			<?php submit_button(); ?>
		</form>

		<h2>Standaard opnieuw klaarzetten</h2>
		<p>Handig als je iets kwijt bent. Bestaande pagina's en menu-items blijven staan, tenzij hieronder anders staat.</p>
		<?php
		$knoppen = array(
			'paginas' => array( 'Ontbrekende pagina\'s aanmaken', 'Maakt alleen pagina\'s aan die er niet (meer) zijn.' ),
			'menus'   => array( 'Ontbrekende menu\'s aanmaken', 'Maakt de menu\'s per rol aan als ze er niet zijn en koppelt ze aan hun plek.' ),
			'menu44'  => array( 'Bezoekersmenu van vóór versie 4.4 terugzetten', 'Versie 4.4 zette Privacy en Vragen onder Zo werkt het, en Blog, Nieuws en Contact onder Over ons. Dit zet ze weer naast elkaar en haalt de grens van zes links weg.' ),
			'terug'   => array( 'Homepage van vóór het inkorten terugzetten', 'Heb je in versie 4.1 op Homepage inkorten geklikt? Dit zet de laatste versie mét de lange blokken en jouw teksten terug. De huidige versie blijft als revisie bewaard.' ),
			'home'    => array( 'Homepage opnieuw vullen', 'Let op: zet alle homepage-blokken terug met de standaardteksten. De oude versie blijft als revisie bewaard.' ),
		);
		// Terugzetten alleen tonen als er iets terug te zetten is.
		if ( ! flipwork_home_revisie_voor_inkorten() ) {
			unset( $knoppen['terug'] );
		}
		if ( ! get_option( 'flipwork_menus_44_terug' ) ) {
			unset( $knoppen['menu44'] );
		}
		foreach ( $knoppen as $wat => $tekst ) :
			?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="margin:0 0 12px">
				<input type="hidden" name="action" value="flipwork_herstel"><input type="hidden" name="wat" value="<?php echo esc_attr( $wat ); ?>">
				<?php wp_nonce_field( 'flipwork_herstel' ); ?>
				<button type="submit" class="button"<?php echo 'home' === $wat ? ' onclick="return confirm(\'Homepage terugzetten naar de standaard?\')"' : ''; ?>><?php echo esc_html( $tekst[0] ); ?></button>
				<span class="description"><?php echo esc_html( $tekst[1] ); ?></span>
			</form>
		<?php endforeach; ?>
	</div>
	<?php
}

/* ---------- Werkgevers goedkeuren ---------- */

/** KvK-nummer van een werkgever als link naar het KvK-register, met een waarschuwing als het niet klopt (HTML). */
function flipwork_admin_kvk_html( $user_id ) {
	$profiel = flipwork_profile_id( $user_id, 'bedrijf' );
	$kvk     = $profiel ? flipwork_kvk_schoon( get_post_meta( $profiel, 'kvk_nummer', true ) ) : '';
	if ( '' === $kvk ) {
		return '<span style="color:#b32d2e">Geen KvK-nummer ingevuld</span>';
	}
	$h = 'KvK <a href="' . esc_url( flipwork_kvk_url( $kvk ) ) . '" target="_blank" rel="noopener noreferrer" title="Opzoeken in het KvK-register">' . esc_html( $kvk ) . '</a>';
	if ( ! flipwork_kvk_geldig( $kvk ) ) {
		$h .= ' <span style="color:#b32d2e">(geen 8 cijfers)</span>';
	}
	return $h;
}

function flipwork_approve_werkgever( $user_id, $approved = true ) {
	$was = (bool) get_user_meta( $user_id, 'flipwork_goedgekeurd', true );
	update_user_meta( $user_id, 'flipwork_goedgekeurd', $approved ? 1 : 0 );
	if ( $approved && ! $was ) {
		flipwork_mail_werkgever_approved( $user_id );
	}
}

add_action( 'show_user_profile', 'flipwork_user_profile_fields' );
add_action( 'edit_user_profile', 'flipwork_user_profile_fields' );

function flipwork_user_profile_fields( $user ) {
	if ( ! flipwork_is_werkgever( $user ) || ! current_user_can( 'edit_users' ) ) {
		return;
	}
	$profile = flipwork_profile_id( $user->ID, 'bedrijf' );
	?>
	<h2>Flipwork</h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">Werkgever goedgekeurd</th>
			<td>
				<label><input type="checkbox" name="flipwork_goedgekeurd" value="1" <?php checked( get_user_meta( $user->ID, 'flipwork_goedgekeurd', true ) ); ?>> Mag kandidaten zoeken en aanbiedingen sturen</label>
				<p class="description"><?php echo flipwork_admin_kvk_html( $user->ID ); // phpcs:ignore WordPress.Security.EscapeOutput ?> · Kijk het nummer na in het KvK-register voordat je goedkeurt.</p>
				<?php if ( $profile ) : ?>
					<p class="description"><a href="<?php echo esc_url( get_edit_post_link( $profile ) ); ?>">Bedrijfsprofiel bekijken</a></p>
				<?php endif; ?>
			</td>
		</tr>
	</table>
	<?php
}

add_action( 'personal_options_update', 'flipwork_save_user_profile_fields' );
add_action( 'edit_user_profile_update', 'flipwork_save_user_profile_fields' );

function flipwork_save_user_profile_fields( $user_id ) {
	if ( ! current_user_can( 'edit_users' ) || ! flipwork_is_werkgever( $user_id ) ) {
		return;
	}
	flipwork_approve_werkgever( $user_id, ! empty( $_POST['flipwork_goedgekeurd'] ) ); // phpcs:ignore WordPress.Security.NonceVerification -- WP controleert de nonce van het profielformulier.
}

add_filter(
	'manage_users_columns',
	function ( $columns ) {
		$columns['flipwork'] = 'Flipwork';
		return $columns;
	}
);

add_filter(
	'manage_users_custom_column',
	function ( $output, $column, $user_id ) {
		if ( 'flipwork' !== $column ) {
			return $output;
		}
		if ( flipwork_is_kandidaat( $user_id ) ) {
			$id = flipwork_profile_id( $user_id, 'kandidaat' );
			return $id ? '<a href="' . esc_url( get_edit_post_link( $id ) ) . '">Kandidaat ' . esc_html( flipwork_code( $id ) ) . '</a>' : 'Kandidaat';
		}
		if ( flipwork_is_werkgever( $user_id ) ) {
			if ( get_user_meta( $user_id, 'flipwork_goedgekeurd', true ) || ! get_option( 'flipwork_werkgever_goedkeuring', 1 ) ) {
				return 'Werkgever, goedgekeurd<br>' . flipwork_admin_kvk_html( $user_id );
			}
			$url = wp_nonce_url( admin_url( 'users.php?flipwork_goedkeuren=' . $user_id ), 'flipwork_goedkeuren_' . $user_id );
			return 'Werkgever, <strong>wacht op goedkeuring</strong><br>' . flipwork_admin_kvk_html( $user_id ) . '<br><a href="' . esc_url( $url ) . '">Goedkeuren</a>';
		}
		return $output;
	},
	10,
	3
);

add_action(
	'load-users.php',
	function () {
		if ( empty( $_GET['flipwork_goedkeuren'] ) || ! current_user_can( 'edit_users' ) ) {
			return;
		}
		$user_id = absint( $_GET['flipwork_goedkeuren'] );
		check_admin_referer( 'flipwork_goedkeuren_' . $user_id );
		if ( flipwork_is_werkgever( $user_id ) ) {
			flipwork_approve_werkgever( $user_id );
		}
		wp_safe_redirect( admin_url( 'users.php?role=flipwork_werkgever&flipwork_goedgekeurd=1' ) );
		exit;
	}
);

add_action(
	'admin_notices',
	function () {
		$screen = get_current_screen();
		if ( $screen && 'users' === $screen->id && ! empty( $_GET['flipwork_goedgekeurd'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			echo '<div class="notice notice-success is-dismissible"><p>Werkgever goedgekeurd. Er is een mail verstuurd.</p></div>';
		}
		if ( ! wp_is_block_theme() || ( 'flipwork' !== get_template() ) ) {
			if ( current_user_can( 'switch_themes' ) && $screen && in_array( $screen->id, array( 'dashboard', 'plugins', 'themes' ), true ) ) {
				echo '<div class="notice notice-warning"><p>Flipwork Core werkt het best met het thema <strong>Flipwork</strong> (versie 2). Activeer het onder Weergave &gt; Thema\'s.</p></div>';
			}
		}
	}
);

/* ---------- Kolommen ---------- */

add_filter(
	'manage_aanbod_posts_columns',
	function ( $columns ) {
		return array(
			'cb'        => $columns['cb'],
			'title'     => 'Functie',
			'kandidaat' => 'Kandidaat',
			'bedrijf'   => 'Bedrijf',
			'salaris'   => 'Salaris p/m',
			'status'    => 'Status',
			'date'      => $columns['date'],
		);
	}
);

add_action(
	'manage_aanbod_posts_custom_column',
	function ( $column, $post_id ) {
		$o = flipwork_aanbod( $post_id );
		switch ( $column ) {
			case 'kandidaat':
				echo $o['kandidaat_id'] ? '<a href="' . esc_url( get_edit_post_link( $o['kandidaat_id'] ) ) . '">' . esc_html( flipwork_code( $o['kandidaat_id'] ) ) . '</a>' : '–';
				break;
			case 'bedrijf':
				echo $o['bedrijf_id'] ? esc_html( get_the_title( $o['bedrijf_id'] ) ) : '–';
				break;
			case 'salaris':
				echo esc_html( flipwork_euro( $o['salaris_min'] ) . '–' . flipwork_number( $o['salaris_max'] ) );
				break;
			case 'status':
				echo esc_html( flipwork_label( 'aanbod_status', $o['status'] ) . ( $o['ronde'] > 1 ? ' (ronde ' . $o['ronde'] . ')' : '' ) );
				break;
		}
	},
	10,
	2
);

add_filter(
	'manage_kandidaat_posts_columns',
	function ( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$new['code'] = 'Code';
			}
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['zichtbaar'] = 'Online';
				$new['compleet']  = 'Compleet';
			}
		}
		return $new;
	}
);

add_action(
	'manage_kandidaat_posts_custom_column',
	function ( $column, $post_id ) {
		if ( 'code' === $column ) {
			echo esc_html( flipwork_code( $post_id ) );
		}
		if ( 'zichtbaar' === $column ) {
			if ( flipwork_beheer_verborgen( $post_id ) ) {
				echo '<strong style="color:#b32d2e">Verborgen door beheer</strong>';
			} else {
				echo flipwork_field( $post_id, 'profiel_zichtbaar' ) ? 'Ja' : 'Nee';
			}
		}
		if ( 'compleet' === $column ) {
			$c = flipwork_compleet( flipwork_kandidaat( $post_id ) );
			echo (int) $c['procent'] . '%';
		}
	},
	10,
	2
);

/* ---------- Leesbaar overzicht in wp-admin ---------- */

add_action(
	'add_meta_boxes',
	function () {
		add_meta_box( 'flipwork-bedrijf', 'Bedrijfsprofiel', 'flipwork_metabox_bedrijf', 'bedrijf', 'normal', 'high' );
		add_meta_box( 'flipwork-aanbod', 'Aanbod', 'flipwork_metabox_aanbod', 'aanbod', 'normal', 'high' );
	}
);

/** Tabel met label en waarde. */
function flipwork_admin_tabel( $rijen ) {
	echo '<table class="widefat striped"><tbody>';
	foreach ( $rijen as $label => $waarde ) {
		if ( is_array( $waarde ) ) {
			$waarde = implode( ', ', array_filter( array_map( 'strval', $waarde ) ) );
		}
		echo '<tr><th style="width:200px">' . esc_html( $label ) . '</th><td>' . ( '' === (string) $waarde ? '<span style="color:#888">–</span>' : nl2br( esc_html( $waarde ) ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
}

function flipwork_metabox_bedrijf( $post ) {
	$b = flipwork_bedrijf( $post->ID );
	$u = $b['user_id'] ? get_userdata( $b['user_id'] ) : null;
	if ( $u ) {
		echo '<p>Account: <a href="' . esc_url( get_edit_user_link( $u->ID ) ) . '">' . esc_html( $u->user_email ) . '</a> · ' . ( flipwork_werkgever_goedgekeurd( $u ) ? 'goedgekeurd' : '<strong>wacht op goedkeuring</strong> (keur goed bij Gebruikers)' ) . ' · ' . flipwork_admin_kvk_html( $u->ID ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	flipwork_admin_tabel(
		array(
			'Soort'          => $b['soort'],
			'Plaats'         => $b['plaats'],
			'Website'        => $b['website'],
			'Medewerkers'    => $b['medewerkers'],
			'KvK'            => $b['kvk_nummer'],
			'Contactpersoon' => $b['contactpersoon'],
			'Telefoon'       => $b['telefoon'],
			'Omschrijving'   => $b['omschrijving'],
			'Zoekt'          => flipwork_bedrijf_voorkeuren_tekst( $b ),
		)
	);
}

function flipwork_metabox_aanbod( $post ) {
	$o = flipwork_aanbod( $post->ID );
	flipwork_admin_tabel(
		array(
			'Status'      => flipwork_label( 'aanbod_status', $o['status'] ) . ( $o['ronde'] > 1 ? ' (ronde ' . $o['ronde'] . ')' : '' ),
			'Kandidaat'   => $o['kandidaat_id'] ? flipwork_code( $o['kandidaat_id'] ) : '',
			'Bedrijf'     => $o['bedrijf_id'] ? get_the_title( $o['bedrijf_id'] ) : '',
			'Functie'     => $o['functie'],
			'Salaris'     => flipwork_euro( $o['salaris_min'] ) . '–' . flipwork_number( $o['salaris_max'] ),
			'Uren'        => $o['uren'],
			'Contract'    => flipwork_label( 'contract', $o['contract'] ),
			'Werkplek'    => flipwork_label( 'werkvorm', $o['werkplek'] ),
			'Standplaats' => $o['standplaats'],
			'Bericht'     => $o['bericht'],
			'Ja, maar'    => $o['tegen']['bericht'] ? implode( ', ', array_map( function ( $v ) { return flipwork_label( 'voorwaarden', $v ); }, $o['tegen']['voorwaarden'] ) ) . "\n" . $o['tegen']['bericht'] : '',
		)
	);
	$log = flipwork_list( $post->ID, 'historie' );
	if ( $log ) {
		echo '<h4>Geschiedenis</h4><ul>';
		foreach ( $log as $l ) {
			echo '<li>' . esc_html( wp_date( 'j M Y H:i', (int) $l['t'] ) . ' · ' . $l['tekst'] ) . '</li>';
		}
		echo '</ul>';
	}
}

/* ---------- Vaardigheden koppelen aan vakgebieden ---------- */

/** Vinkjes met vakgebieden in het formulier van een vaardigheid. */
function flipwork_vaardigheid_vakken_html( $gekozen ) {
	$h = '';
	foreach ( flipwork_vakgebieden_boom() as $rij ) {
		$h .= '<label style="display:block;margin:2px 0"><input type="checkbox" name="flipwork_vakgebieden[]" value="' . (int) $rij[0]->term_id . '"' . checked( in_array( (int) $rij[0]->term_id, $gekozen, true ), true, false ) . '> ' . esc_html( $rij[0]->name ) . '</label>';
	}
	return $h . '<p class="description">Kandidaten in deze vakgebieden zien deze vaardigheid als eerste. Niets aangevinkt: voor iedereen.</p>';
}

add_action(
	'vaardigheid_add_form_fields',
	function () {
		echo '<div class="form-field"><label>Vakgebieden</label>' . flipwork_vaardigheid_vakken_html( array() ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
add_action(
	'vaardigheid_edit_form_fields',
	function ( $term ) {
		echo '<tr class="form-field"><th scope="row">Vakgebieden</th><td>' . flipwork_vaardigheid_vakken_html( flipwork_vaardigheid_vakgebieden( $term->term_id ) ) . '</td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
);
foreach ( array( 'created_vaardigheid', 'edited_vaardigheid' ) as $flipwork_hook ) {
	add_action(
		$flipwork_hook,
		function ( $term_id ) {
			// De nonce van het termformulier van WordPress is hier al gecontroleerd.
			if ( ! current_user_can( 'manage_categories' ) || ! isset( $_POST['action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
				return;
			}
			$ids = isset( $_POST['flipwork_vakgebieden'] ) ? array_filter( array_map( 'absint', (array) $_POST['flipwork_vakgebieden'] ) ) : array(); // phpcs:ignore WordPress.Security.NonceVerification
			update_term_meta( $term_id, 'flipwork_vakgebieden', $ids ? implode( ',', $ids ) : 'alle' );
		}
	);
}
add_filter(
	'manage_edit-vaardigheid_columns',
	function ( $cols ) {
		$cols['flipwork_vak'] = 'Vakgebieden';
		return $cols;
	}
);
add_filter(
	'manage_vaardigheid_custom_column',
	function ( $out, $col, $term_id ) {
		if ( 'flipwork_vak' !== $col ) {
			return $out;
		}
		$ids = flipwork_vaardigheid_vakgebieden( $term_id );
		return $ids ? esc_html( implode( ', ', flipwork_term_lijst( $ids, 'specialisme' ) ) ) : 'Alle';
	},
	10,
	3
);
