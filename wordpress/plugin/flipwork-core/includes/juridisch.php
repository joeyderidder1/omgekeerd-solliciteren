<?php
/**
 * Bedrijfsgegevens, privacyverklaring, testfase en kosten.
 *
 * - Bedrijfsgegevens (naam, KvK, adres, e-mail, telefoon) vul je in onder Instellingen > Flipwork. Ze staan
 *   op de pagina Bedrijfsgegevens, in de privacyverklaring en onderaan elke pagina. Lege velden worden
 *   niet getoond; een beheerder ziet wel wat er nog ontbreekt.
 * - De pagina's Privacyverklaring, Bedrijfsgegevens en Algemene voorwaarden maakt de plugin één keer aan.
 *   Sinds 4.14 met volledige teksten. Laat ze nakijken door een jurist.
 * - Testfase: een melding bovenaan de homepage en bij het aanmelden.
 * - Kosten: gratis (testfase) of betaald. Betaald is één model voor iedereen (4.15): een vast bedrag per ja en
 *   een percentage van het jaarsalaris bij een aanname, min het bedrag dat voor die ja al betaald is. Dat staat
 *   in het aanbodformulier en bij "Kandidaat aangenomen melden".
 */

defined( 'ABSPATH' ) || exit;

/* =========================================================================
 * Instellingen
 * ========================================================================= */

/** De velden van de bedrijfsgegevens. Sleutel => label. */
function flipwork_bedrijfsgegevens_velden() {
	return array(
		'naam'     => 'Bedrijfsnaam (zoals bij de KvK)',
		'kvk'      => 'KvK-nummer',
		'btw'      => 'Btw-nummer (optioneel)',
		'adres'    => 'Adres',
		'postcode' => 'Postcode en plaats',
		'email'    => 'E-mailadres',
		'telefoon' => 'Telefoon (optioneel)',
	);
}

/** Verplicht op een zakelijke website (KvK en Dienstenrichtlijn): naam, KvK, adres en e-mail. */
function flipwork_bedrijfsgegevens_verplicht() {
	return array( 'naam', 'kvk', 'adres', 'postcode', 'email' );
}

function flipwork_bedrijfsgegevens() {
	$g = get_option( 'flipwork_bedrijfsgegevens', array() );
	$g = is_array( $g ) ? $g : array();
	$uit = array();
	foreach ( array_keys( flipwork_bedrijfsgegevens_velden() ) as $k ) {
		$uit[ $k ] = isset( $g[ $k ] ) ? trim( (string) $g[ $k ] ) : '';
	}
	return $uit;
}

/** Welke verplichte bedrijfsgegevens nog leeg zijn (labels). */
function flipwork_bedrijfsgegevens_ontbreekt() {
	$g      = flipwork_bedrijfsgegevens();
	$labels = flipwork_bedrijfsgegevens_velden();
	$mist   = array();
	foreach ( flipwork_bedrijfsgegevens_verplicht() as $k ) {
		if ( '' === $g[ $k ] ) {
			$mist[] = $labels[ $k ];
		}
	}
	return $mist;
}

/** Staat de testfase aan? */
function flipwork_testfase() {
	return (bool) get_option( 'flipwork_testfase', 1 );
}

/**
 * Welk tarief geldt nu voor werkgevers: gratis (testfase) of betaald.
 * Tot 4.15 waren er twee losse tarieven (contact en aanname); die tellen nu als betaald.
 */
function flipwork_tarief() {
	$t = (string) get_option( 'flipwork_tarief', 'gratis' );
	return in_array( $t, array( 'betaald', 'contact', 'aanname' ), true ) ? 'betaald' : 'gratis';
}

/** Het bedrag per ja (de kandidaat zegt ja op een aanbod), exclusief btw. */
function flipwork_tarief_contact() {
	return round( max( 0, (float) get_option( 'flipwork_tarief_contact', 49.95 ) ), 2 );
}

/** Het percentage van het bruto jaarsalaris bij een aanname. Het bedrag per ja gaat daar af. */
function flipwork_tarief_aanname() {
	return (float) get_option( 'flipwork_tarief_aanname', 7.5 );
}

/** Wat een aanname in totaal nog kost bij een bruto maandsalaris: het percentage van 12 × het maandsalaris, min het bedrag per ja. */
function flipwork_kosten_aanname( $maandsalaris ) {
	return max( 0, round( 12 * (float) $maandsalaris * flipwork_tarief_aanname() / 100 - flipwork_tarief_contact(), 2 ) );
}

/** "10%" of "7,5%" */
function flipwork_procent( $p ) {
	return str_replace( '.', ',', rtrim( rtrim( number_format( (float) $p, 1, '.', '' ), '0' ), '.' ) ) . '%';
}

/** Hoe en wanneer er betaald wordt (eigen tekst). */
function flipwork_tarief_betaling() {
	return trim( (string) get_option( 'flipwork_tarief_betaling', 'Je ontvangt de factuur per e-mail.' ) );
}

/**
 * De kosten in één of twee zinnen.
 * $moment: 'aanbod' (in het aanbodformulier), 'aanname' (bij aangenomen melden) of 'gemeld' (na het melden).
 */
function flipwork_kosten_tekst( $moment = 'aanbod' ) {
	$tarief  = flipwork_tarief();
	$euro    = flipwork_bedrag( flipwork_tarief_contact() );
	$pct     = flipwork_procent( flipwork_tarief_aanname() );
	$betalen = flipwork_tarief_betaling();
	$teksten = array(
		'gratis'  => array(
			'aanbod'  => 'Tijdens de testfase betaal je niets: niet voor een aanbod, niet als de kandidaat ja zegt en niet als je iemand aanneemt.',
			'aanname' => 'Tijdens de testfase kost een aanname niets.',
			'gemeld'  => 'Gemeld. Tijdens de testfase betaal je hier niets voor.',
		),
		'betaald' => array(
			'aanbod'  => 'Zegt de kandidaat ja, dan betaal je ' . $euro . ', ook als je daarna niemand aanneemt. Neem je de kandidaat aan, dan betaal je ' . $pct . ' van het bruto jaarsalaris, min de ' . $euro . ' die je al betaalde. Zegt de kandidaat nee of reageert die niet, dan betaal je niets. Bedragen exclusief btw. ' . $betalen,
			'aanname' => 'Je betaalt ' . $pct . ' van het bruto jaarsalaris (twaalf keer het bruto maandsalaris), min de ' . $euro . ' die je na de ja al betaalde. Bedragen exclusief btw. ' . $betalen,
			'gemeld'  => 'Gemeld. Je betaalt ' . $pct . ' van het bruto jaarsalaris, min de ' . $euro . ' die je al betaalde. ' . $betalen,
		),
	);
	return trim( $teksten[ $tarief ][ $moment ] );
}

add_action(
	'admin_init',
	function () {
		register_setting(
			'flipwork',
			'flipwork_bedrijfsgegevens',
			array(
				'type'              => 'array',
				'default'           => array(),
				'sanitize_callback' => function ( $v ) {
					$uit = array();
					foreach ( array_keys( flipwork_bedrijfsgegevens_velden() ) as $k ) {
						$w         = isset( $v[ $k ] ) ? (string) $v[ $k ] : '';
						$uit[ $k ] = 'email' === $k ? sanitize_email( $w ) : sanitize_text_field( $w );
					}
					return $uit;
				},
			)
		);
		register_setting( 'flipwork', 'flipwork_testfase', array( 'type' => 'integer', 'default' => 1, 'sanitize_callback' => function ( $v ) { return $v ? 1 : 0; } ) );
		register_setting( 'flipwork', 'flipwork_testfase_tekst', array( 'type' => 'string', 'default' => '', 'sanitize_callback' => 'sanitize_text_field' ) );
		register_setting( 'flipwork', 'flipwork_tarief', array( 'type' => 'string', 'default' => 'gratis', 'sanitize_callback' => function ( $v ) { return 'betaald' === $v ? 'betaald' : 'gratis'; } ) );
		register_setting( 'flipwork', 'flipwork_tarief_contact', array( 'type' => 'number', 'default' => 49.95, 'sanitize_callback' => function ( $v ) { return max( 0, round( (float) str_replace( ',', '.', (string) $v ), 2 ) ); } ) );
		register_setting( 'flipwork', 'flipwork_tarief_aanname', array( 'type' => 'number', 'default' => 7.5, 'sanitize_callback' => function ( $v ) { return max( 0, min( 100, (float) str_replace( ',', '.', (string) $v ) ) ); } ) );
		register_setting( 'flipwork', 'flipwork_tarief_betaling', array( 'type' => 'string', 'default' => 'Je ontvangt de factuur per e-mail.', 'sanitize_callback' => 'sanitize_text_field' ) );
	}
);

/** De standaardtekst van de testfase-melding. */
function flipwork_testfase_standaard() {
	return 'Flipwork is nog in de testfase. We verbeteren de site op basis van jullie reacties.';
}

/** De testfase-melding als tekst, met de kosten erbij als de test gratis is. */
function flipwork_testfase_tekst() {
	$t = trim( (string) get_option( 'flipwork_testfase_tekst', '' ) );
	$t = '' !== $t ? $t : flipwork_testfase_standaard();
	// Echte aantallen, ook als ze klein zijn (testfeedback 4.12): geen verzonnen getallen.
	$n = function_exists( 'flipwork_zichtbare_ids' ) ? count( flipwork_zichtbare_ids() ) : 0;
	if ( $n > 0 ) {
		$t .= ' ' . sprintf( 1 === $n ? 'Er staat nu %d profiel online.' : 'Er staan nu %d profielen online.', $n );
	}
	if ( 'gratis' === flipwork_tarief() ) {
		$t .= ' Tijdens de test is Flipwork gratis, ook voor bedrijven.';
	}
	return $t;
}

/** Deel van Instellingen > Flipwork (zie admin.php). */
function flipwork_settings_juridisch() {
	$g = flipwork_bedrijfsgegevens();
	?>
	<h2 id="bedrijfsgegevens">Bedrijfsgegevens</h2>
	<p>Deze gegevens staan op de pagina <em>Bedrijfsgegevens</em>, in de privacyverklaring en onderaan elke pagina. Wettelijk verplicht op een zakelijke site: bedrijfsnaam, KvK-nummer, adres en e-mailadres. Lege velden worden niet getoond.</p>
	<table class="form-table" role="presentation">
		<?php foreach ( flipwork_bedrijfsgegevens_velden() as $k => $label ) : ?>
			<tr>
				<th scope="row"><label for="flipwork-bg-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $label ); ?></label></th>
				<td><input id="flipwork-bg-<?php echo esc_attr( $k ); ?>" type="<?php echo 'email' === $k ? 'email' : 'text'; ?>" name="flipwork_bedrijfsgegevens[<?php echo esc_attr( $k ); ?>]" value="<?php echo esc_attr( $g[ $k ] ); ?>" class="regular-text"></td>
			</tr>
		<?php endforeach; ?>
	</table>

	<h2 id="testfase">Testfase</h2>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">Melding</th>
			<td><input type="hidden" name="flipwork_testfase" value="0"><label><input type="checkbox" name="flipwork_testfase" value="1" <?php checked( flipwork_testfase() ); ?>> Toon bovenaan de homepage en bij inloggen en aanmelden dat Flipwork in de testfase is</label></td>
		</tr>
		<tr>
			<th scope="row"><label for="flipwork-testfase-tekst">Tekst</label></th>
			<td><input id="flipwork-testfase-tekst" type="text" name="flipwork_testfase_tekst" value="<?php echo esc_attr( get_option( 'flipwork_testfase_tekst', '' ) ); ?>" class="large-text" placeholder="<?php echo esc_attr( flipwork_testfase_standaard() ); ?>">
			<p class="description">Leeg = de tekst die je hier grijs ziet. Staat het tarief hieronder op <em>Gratis</em>, dan komt er vanzelf bij: "Tijdens de test is Flipwork gratis, ook voor bedrijven."</p></td>
		</tr>
	</table>

	<h2 id="kosten">Kosten voor werkgevers</h2>
	<p>Eén model voor alle werkgevers: een vast bedrag als een kandidaat ja zegt, en bij een aanname een percentage van het jaarsalaris, min het bedrag dat voor die ja al betaald is. Dit staat in het aanbodformulier, bij <em>Kandidaat aangenomen melden</em>, in de calculator bij de prijzen, in de vragen op <em>Voor bedrijven</em> en in de algemene voorwaarden. Pas je de bedragen aan, kijk dan ook de teksten in het blok <em>Prijzen</em> na.</p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">Tarief dat nu geldt</th>
			<td><fieldset>
				<?php
				foreach ( array(
					'gratis'  => 'Gratis (testfase)',
					'betaald' => 'Betaald: een bedrag per ja en een percentage bij aanname, min het bedrag per ja',
				) as $v => $l ) :
					?>
					<label style="display:block;margin-bottom:4px"><input type="radio" name="flipwork_tarief" value="<?php echo esc_attr( $v ); ?>" <?php checked( flipwork_tarief(), $v ); ?>> <?php echo esc_html( $l ); ?></label>
				<?php endforeach; ?>
			</fieldset></td>
		</tr>
		<tr>
			<th scope="row"><label for="flipwork-tarief-contact">Bedrag per ja</label></th>
			<td>€ <input id="flipwork-tarief-contact" type="text" inputmode="decimal" name="flipwork_tarief_contact" value="<?php echo esc_attr( flipwork_bedrag_getal( flipwork_tarief_contact() ) ); ?>" class="small-text"> exclusief btw</td>
		</tr>
		<tr>
			<th scope="row"><label for="flipwork-tarief-aanname">Percentage bij aanname</label></th>
			<td><input id="flipwork-tarief-aanname" type="text" inputmode="decimal" name="flipwork_tarief_aanname" value="<?php echo esc_attr( str_replace( '.', ',', (string) flipwork_tarief_aanname() ) ); ?>" class="small-text"> % van het bruto jaarsalaris, min het bedrag per ja</td>
		</tr>
		<tr>
			<th scope="row"><label for="flipwork-tarief-betaling">Hoe er betaald wordt</label></th>
			<td><input id="flipwork-tarief-betaling" type="text" name="flipwork_tarief_betaling" value="<?php echo esc_attr( flipwork_tarief_betaling() ); ?>" class="large-text">
			<p class="description">Bijvoorbeeld de betaaltermijn. Staat achter de kosten in het aanbodformulier.</p></td>
		</tr>
	</table>
	<?php
}

/** Melding in wp-admin zolang de site onderdelen mist die er vóór de testfase moeten zijn. */
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$scherm = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( $scherm && ! in_array( $scherm->id, array( 'dashboard', 'settings_page_flipwork', 'options-general' ), true ) ) {
			return;
		}
		$punten = array();
		if ( '' === trim( (string) get_bloginfo( 'name' ) ) ) {
			$punten[] = 'De naam van de site is leeg. Vul hem in bij <a href="' . esc_url( admin_url( 'options-general.php' ) ) . '">Instellingen &gt; Algemeen</a> (Sitetitel), dan staat hij in het logo en in de titel van elke pagina.';
		}
		$mist = flipwork_bedrijfsgegevens_ontbreekt();
		if ( $mist ) {
			$punten[] = 'Nog in te vullen bij <a href="' . esc_url( admin_url( 'options-general.php?page=flipwork#bedrijfsgegevens' ) ) . '">Bedrijfsgegevens</a>: ' . esc_html( implode( ', ', $mist ) ) . '.';
		}
		$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
		if ( ! $privacy || 'publish' !== get_post_status( $privacy ) ) {
			$punten[] = 'Er is geen gepubliceerde privacyverklaring. Kies of publiceer hem bij <a href="' . esc_url( admin_url( 'options-privacy.php' ) ) . '">Instellingen &gt; Privacy</a>.';
		}
		$vw = flipwork_page_id( 'voorwaarden' );
		if ( $vw && 'publish' !== get_post_status( $vw ) ) {
			$punten[] = 'De pagina Algemene voorwaarden staat nog als concept. <a href="' . esc_url( get_edit_post_link( $vw, 'url' ) ) . '">Vul hem in en publiceer hem</a>, dan staat hij vanzelf in de footer.';
		}
		if ( ! $punten ) {
			return;
		}
		echo '<div class="notice notice-warning"><p><strong>Flipwork: nog te doen vóór de testfase</strong></p><ul style="list-style:disc;padding-left:20px">';
		foreach ( $punten as $p ) {
			echo '<li>' . wp_kses_post( $p ) . '</li>';
		}
		echo '</ul></div>';
	}
);

/* =========================================================================
 * Blok: bedrijfsgegevens
 * ========================================================================= */

/** De bedrijfsgegevens als lijst. Ontbreekt er iets, dan ziet alleen een beheerder dat. */
function flipwork_bedrijfsgegevens_html( $kop = '' ) {
	$g      = flipwork_bedrijfsgegevens();
	$labels = array(
		'naam'     => 'Bedrijfsnaam',
		'kvk'      => 'KvK-nummer',
		'btw'      => 'Btw-nummer',
		'adres'    => 'Adres',
		'email'    => 'E-mail',
		'telefoon' => 'Telefoon',
	);
	$adres = trim( $g['adres'] . ( $g['adres'] && $g['postcode'] ? ', ' : '' ) . $g['postcode'] );
	$rijen = '';
	foreach ( $labels as $k => $label ) {
		$w = 'adres' === $k ? $adres : $g[ $k ];
		if ( '' === $w ) {
			continue;
		}
		if ( 'email' === $k ) {
			$w = '<a href="mailto:' . esc_attr( antispambot( $w ) ) . '">' . esc_html( antispambot( $w ) ) . '</a>';
		} elseif ( 'telefoon' === $k ) {
			$w = '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $w ) ) . '">' . esc_html( $w ) . '</a>';
		} else {
			$w = esc_html( $w );
		}
		$rijen .= '<dt>' . esc_html( $label ) . '</dt><dd>' . $w . '</dd>';
	}
	$h = '<div class="fw-bedrijfsgegevens">' . ( $kop ? '<h2>' . esc_html( $kop ) . '</h2>' : '' );
	if ( $rijen ) {
		$h .= '<dl class="kv">' . $rijen . '</dl>';
	}
	$mist = flipwork_bedrijfsgegevens_ontbreekt();
	if ( $mist && ( current_user_can( 'manage_options' ) || flipwork_in_editor() ) ) {
		$h .= flipwork_notice( 'Alleen voor beheerders: vul nog in bij <a href="' . esc_url( admin_url( 'options-general.php?page=flipwork#bedrijfsgegevens' ) ) . '">Instellingen &gt; Flipwork</a>: ' . esc_html( implode( ', ', $mist ) ) . '.', 'warn' );
	} elseif ( ! $rijen ) {
		$h .= '<p>Een vraag? Gebruik het <a href="' . esc_url( flipwork_page_url( 'contact' ) ) . '">contactformulier</a>.</p>';
	}
	return $h . '</div>';
}

flipwork_blok(
	'bedrijfsgegevens',
	array(
		'titel'        => 'Bedrijfsgegevens',
		'beschrijving' => 'Bedrijfsnaam, KvK-nummer, adres en contactgegevens uit Instellingen > Flipwork.',
		'icoon'        => 'building',
		'uitleg'       => 'De gegevens zelf vul je in onder Instellingen > Flipwork > Bedrijfsgegevens.',
		'velden'       => array(
			'kop' => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => '' ),
		),
		'render'       => function ( $a ) {
			return flipwork_bedrijfsgegevens_html( isset( $a['kop'] ) ? $a['kop'] : '' );
		},
	)
);

add_shortcode(
	'flipwork_bedrijfsgegevens',
	function () {
		return flipwork_bedrijfsgegevens_html();
	}
);

/** Korte regel voor de footer: "Flipwork · KvK 12345678 · Straat 1, 1234 AB Plaats". */
function flipwork_bedrijfsgegevens_regel() {
	$g = flipwork_bedrijfsgegevens();
	return implode(
		' · ',
		array_filter(
			array(
				$g['naam'],
				$g['kvk'] ? 'KvK ' . $g['kvk'] : '',
				trim( $g['adres'] . ( $g['adres'] && $g['postcode'] ? ', ' : '' ) . $g['postcode'] ),
			)
		)
	);
}

/* =========================================================================
 * Testfase-melding
 * ========================================================================= */

/** Op welke pagina's de band bovenaan staat: de homepage en de vooraanmelding. */
function flipwork_testfase_hier() {
	if ( ! flipwork_testfase() ) {
		return false;
	}
	if ( is_front_page() ) {
		return true;
	}
	// Bij inloggen en account maken staat de melding in het formulier zelf (zie flipwork_render_inloggen).
	foreach ( array( 'vooraanmelden' ) as $key ) {
		if ( flipwork_is_page( $key ) ) {
			return true;
		}
	}
	return false;
}

/** Bovenaan de pagina, boven de (vaste) kop, zodat hij wegscrolt. */
add_action(
	'wp_body_open',
	function () {
		echo flipwork_testfase_band(); // phpcs:ignore WordPress.Security.EscapeOutput
	}
);

function flipwork_testfase_band() {
	if ( ! flipwork_testfase_hier() ) {
		return '';
	}
	return '<div class="testfase-band" role="note"><div class="wrap"><strong>Testfase</strong> <span>' . esc_html( flipwork_testfase_tekst() ) . '</span></div></div>';
}

/* =========================================================================
 * Pagina's: privacyverklaring, bedrijfsgegevens, algemene voorwaarden
 * ========================================================================= */

function flipwork_p( $tekst ) {
	return "<!-- wp:paragraph -->\n<p>" . $tekst . "</p>\n<!-- /wp:paragraph -->";
}

function flipwork_h( $tekst ) {
	return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">" . $tekst . "</h2>\n<!-- /wp:heading -->";
}

function flipwork_ul( $items ) {
	$li = '';
	foreach ( $items as $i ) {
		$li .= "<!-- wp:list-item -->\n<li>" . $i . "</li>\n<!-- /wp:list-item -->\n";
	}
	return "<!-- wp:list -->\n<ul class=\"wp-block-list\">" . $li . "</ul>\n<!-- /wp:list -->";
}

/**
 * De privacyverklaring, op basis van wat Flipwork echt doet (versie 4.14). Laat hem nakijken door een jurist.
 * De bedrijfsgegevens komen uit Instellingen > Flipwork. Wat een bedrijf na een ja ziet, komt uit
 * flipwork_na_ja_lijst(), dezelfde lijst als op de profielpagina.
 * Sinds 4.14 is dit de enige privacypagina: de oude pagina Jouw privacy stuurt hierheen door.
 */
function flipwork_privacy_inhoud() {
	$na_ja = array_map(
		function ( $t ) {
			return function_exists( 'mb_strtolower' ) ? mb_strtolower( mb_substr( $t, 0, 1 ) ) . mb_substr( $t, 1 ) : lcfirst( $t );
		},
		flipwork_na_ja_lijst()
	);
	$na_ja_zin = str_replace( 'als de kandidaat dat uploadde', 'als je dat uploadde', implode( '; ', $na_ja ) );
	$voorwaarden = flipwork_voorwaarden_url();
	$delen = array(
		flipwork_p( '<em>Laatst bijgewerkt: ' . esc_html( date_i18n( 'j F Y' ) ) . '.</em>' ),
		flipwork_p( 'Flipwork is een platform waar bedrijven zelf hun nieuwe medewerkers kiezen. Werkzoekenden maken een anoniem profiel, bedrijven zoeken daarin en sturen een aanbod. In deze verklaring lees je welke gegevens we daarvoor gebruiken, wie ze ziet, hoe lang we ze bewaren en wat je rechten zijn.' ),
		flipwork_h( 'Kort gezegd' ),
		flipwork_ul(
			array(
				'Bedrijven met een goedgekeurd account zien je profiel zonder naam, werkgevers, klanten, contactgegevens en cv.',
				'Bezoekers zonder account zien je profiel alleen als je dat zelf aanzet bij Mijn profiel. Standaard staat dat uit.',
				'Zeg je ja op een aanbod, dan krijgt alleen dat bedrijf je naam, je contactgegevens, je cv en de namen van je werkgevers en klanten.',
				'Bedrijven op je blokkeerlijst zien je profiel niet als ze zijn ingelogd, en kunnen je geen aanbod sturen.',
				'We vragen niet naar leeftijd, geslacht, afkomst of gezondheid, en bedrijven kunnen daar niet op filteren.',
				'We verkopen je gegevens niet en gebruiken geen cookies om je te volgen.',
			)
		),
		flipwork_h( 'Wie zijn wij' ),
		flipwork_p( 'Flipwork is verantwoordelijk voor de verwerking van je gegevens. Onze gegevens:' ),
		flipwork_blok_inhoud( 'flipwork/bedrijfsgegevens' ),
		flipwork_h( 'Welke gegevens we gebruiken' ),
		flipwork_p( '<strong>Als werkzoekende</strong>' ),
		flipwork_ul(
			array(
				'Je account: voornaam, e-mailadres en wachtwoord (versleuteld). Je voornaam is verplicht. Een bedrijf ziet hem pas na jouw ja.',
				'Je profiel: functie, vakgebied, ervaring, vaardigheden, opleiding, werkervaring, projecten, regio, uren, werkplek, beschikbaarheid en salariswens. Je salariswens tonen we als een bandbreedte, nooit als exact bedrag.',
				'Gegevens die een bedrijf pas ziet nadat jij ja zei op zijn aanbod: ' . esc_html( $na_ja_zin ) . '.',
				'Je huidige werkgever, als je die invult. Die ziet geen enkel bedrijf, ook niet na een ja. Hij helpt je eraan denken dat bedrijf te blokkeren.',
				'Je blokkeerlijst: bedrijven die je profiel niet mogen zien.',
				'Of je je profiel openbaar wilt tonen, en wanneer je dat aanzette.',
				'Je reacties op aanbiedingen (ja, nee of ja-maar, met je bericht).',
			)
		),
		flipwork_p( '<strong>Als werkgever</strong>' ),
		flipwork_ul(
			array(
				'Je account: bedrijfsnaam, KvK-nummer, de naam van de contactpersoon, e-mailadres en wachtwoord (versleuteld). Het KvK-nummer is verplicht: daarmee controleren we in het openbare Handelsregister van de KVK of je bedrijf bestaat. Kandidaten zien je KvK-nummer niet.',
				'Je bedrijfsprofiel: soort bedrijf, plaats, website, aantal medewerkers, telefoon, logo en wie je zoekt.',
				'Je aanbiedingen, bewaarde kandidaten, de profielen die je bekeek en de aannames die je meldt.',
			)
		),
		flipwork_p( '<strong>Als bezoeker</strong>' ),
		flipwork_ul(
			array(
				'Als je het contactformulier gebruikt: je naam, e-mailadres en bericht.',
				'Als je je aanmeldt voor de test: je naam, e-mailadres, of je werk of personeel zoekt en (als je die invult) je bedrijf, KvK-nummer of functie, en wanneer je toestemming gaf.',
				'Als je een openbaar profiel bekijkt: een versleutelde (gehashte) versie van je IP-adres, een kwartier lang, om te voorkomen dat iemand alle profielen achter elkaar ophaalt.',
			)
		),
		flipwork_h( 'Waarom we die gegevens gebruiken' ),
		flipwork_ul(
			array(
				'Om het platform te laten werken: je account, je profiel, zoeken, het matchpercentage en aanbiedingen. Dat is nodig om de dienst te leveren waarvoor je een account maakte' . ( $voorwaarden ? ' (zie de <a href="' . esc_url( $voorwaarden ) . '">algemene voorwaarden</a>)' : '' ) . '.',
				'Om je profiel openbaar te tonen, als je dat zelf aanzet. Dat doen we met jouw toestemming. Zet je het uit, dan is je profiel meteen weer alleen zichtbaar voor ingelogde bedrijven.',
				'Om je te mailen over je account en je aanbiedingen.',
				'Om misbruik te voorkomen: we controleren nieuwe werkgevers (onder meer hun KvK-nummer in het Handelsregister) en beperken het aantal pogingen om in te loggen, een account te maken of profielen op te halen.',
				'Om te kunnen factureren aan werkgevers, als er kosten gelden. Die gegevens bewaren we zo lang als de belastingwet vraagt.',
				'Om je vraag via het contactformulier te beantwoorden, en om je uit te nodigen voor de test als je je daarvoor aanmeldde (met jouw toestemming).',
			)
		),
		flipwork_h( 'Wie je gegevens ziet' ),
		flipwork_ul(
			array(
				'Bedrijven met een goedgekeurd account zien je anonieme profiel: je ervaring, vaardigheden, projecten, regio, beschikbaarheid en je salariswens als bandbreedte. Zonder naam, werkgevers, klanten, contactgegevens en cv.',
				'Bezoekers zonder account zien je profiel alleen als je dat zelf aanzet bij Mijn profiel (standaard uit). Ze zien dan minder dan een bedrijf met een account: geen profielcode en geen salaris, je ervaring als band en je regio als provincie. Zoekmachines nemen openbare profielen niet op.',
				'Bedrijven op je blokkeerlijst zien je profiel niet als ze zijn ingelogd, en kunnen je geen aanbod sturen. Staat je profiel openbaar, dan kan iemand van zo\'n bedrijf het wel zien als die niet is ingelogd, zonder naam.',
				'Stuurt een bedrijf je een aanbod, dan zie je welk bedrijf het is, met de functie, het salaris en het bericht. Zeg je ja, dan krijgt alleen dat bedrijf: ' . esc_html( $na_ja_zin ) . '. Jij krijgt dan de naam van de contactpersoon, het e-mailadres en het telefoonnummer van het bedrijf.',
				'Je ziet nooit welk bedrijf je profiel bekeek, behalve als het je een aanbod stuurt. Je ziet wel wat voor soort bedrijf het was.',
				'We verkopen je gegevens niet en delen ze niet met andere partijen, behalve met de partijen die de site voor ons draaien (zoals de hosting en de verzending van e-mail). Die mogen je gegevens alleen voor ons gebruiken.',
			)
		),
		flipwork_h( 'Hoe lang we je gegevens bewaren' ),
		flipwork_ul(
			array(
				'Je account en profiel: zolang je account bestaat. Vraag je ons je account te verwijderen, dan verwijderen we je profiel, je cv en de mails aan je account.',
				'Een kopie van verstuurde mails (de e-maillog): standaard 30 dagen, daarna wordt die automatisch verwijderd.',
				'Aanmeldingen voor de test: tot de test voorbij is, of eerder als je daarom vraagt.',
				'Facturen en de gegevens die daarvoor nodig zijn: zeven jaar, omdat de belastingwet dat vraagt.',
			)
		),
		flipwork_h( 'Cookies' ),
		flipwork_p( 'We gebruiken alleen cookies die nodig zijn om de site te laten werken, zoals het cookie dat je ingelogd houdt. We gebruiken geen cookies om je te volgen of voor advertenties.' ),
		flipwork_h( 'Je rechten' ),
		flipwork_p( 'Je mag je gegevens inzien, laten verbeteren, laten verwijderen of in een bestand ontvangen. Je kunt ook bezwaar maken of je toestemming intrekken. Je profiel pas je zelf aan bij Mijn profiel. Daar haal je het ook offline en zet je het openbare profiel aan of uit. Voor de rest stuur je ons een bericht via het <a href="' . esc_url( flipwork_page_url( 'contact' ) ) . '">contactformulier</a> of het e-mailadres hierboven. We reageren binnen een maand.' ),
		flipwork_p( 'Ben je het niet eens met hoe we met je gegevens omgaan? Dan kun je een klacht indienen bij de <a href="https://autoriteitpersoonsgegevens.nl" target="_blank" rel="noopener">Autoriteit Persoonsgegevens</a>.' ),
		flipwork_h( 'Wijzigingen' ),
		flipwork_p( 'Passen we deze verklaring aan, dan zie je dat aan de datum bovenaan. Bij grote wijzigingen krijg je vooraf een e-mail.' ),
	);
	return implode( "\n\n", $delen );
}

/**
 * De algemene voorwaarden voor werkzoekenden en werkgevers (versie 4.14), met de prijzen uit Instellingen >
 * Flipwork > Kosten. Geen juridisch advies: laat de tekst nakijken. De punten voor een jurist staan in
 * wordpress/INSTALLATIE.md bij 4.14.0.
 */
function flipwork_voorwaarden_inhoud() {
	$g       = flipwork_bedrijfsgegevens();
	$wie     = $g['naam'] ? esc_html( $g['naam'] ) : 'de onderneming hieronder';
	$kvk     = $g['kvk'] ? ', ingeschreven bij de KVK onder nummer ' . esc_html( $g['kvk'] ) : '';
	$euro    = esc_html( flipwork_bedrag( flipwork_tarief_contact() ) );
	$pct     = esc_html( flipwork_procent( flipwork_tarief_aanname() ) );
	$privacy = flipwork_privacy_url();
	$contact = '<a href="' . esc_url( flipwork_page_url( 'contact' ) ) . '">contactformulier</a>';
	return implode(
		"\n\n",
		array(
			flipwork_p( '<em>Laatst bijgewerkt: ' . esc_html( date_i18n( 'j F Y' ) ) . '.</em>' ),
			flipwork_p( 'Deze voorwaarden gelden voor iedereen die een account heeft op Flipwork: werkzoekenden en werkgevers. Je gaat ermee akkoord als je een account maakt. Hoe we met je gegevens omgaan, lees je in onze ' . ( $privacy ? '<a href="' . esc_url( $privacy ) . '">privacyverklaring</a>' : 'privacyverklaring' ) . '.' ),
			flipwork_h( '1. Wie we zijn' ),
			flipwork_p( 'Flipwork wordt aangeboden door ' . $wie . ', een eenmanszaak' . $kvk . '. In deze voorwaarden heet dat "Flipwork", "we" of "ons".' ),
			flipwork_blok_inhoud( 'flipwork/bedrijfsgegevens' ),
			flipwork_h( '2. Begrippen' ),
			flipwork_ul(
				array(
					'<strong>Werkzoekende of kandidaat</strong>: iemand met een account die een profiel maakt om gevonden te worden.',
					'<strong>Werkgever</strong>: een bedrijf of organisatie met een werkgeversaccount, dat kandidaten zoekt en een aanbod stuurt.',
					'<strong>Aanbod</strong>: een voorstel van een werkgever aan een kandidaat, met functie, salaris en een persoonlijk bericht.',
					'<strong>Ja</strong>: de kandidaat accepteert een aanbod (ook na een ja-maar). Vanaf dat moment ziet de werkgever de naam en contactgegevens van de kandidaat.',
					'<strong>Aanname</strong>: de werkgever en de kandidaat sluiten een arbeidsovereenkomst of een andere overeenkomst om voor de werkgever te werken.',
				)
			),
			flipwork_h( '3. Wat Flipwork doet' ),
			flipwork_p( 'Werkzoekenden maken een anoniem profiel. Werkgevers zoeken in die profielen en sturen een aanbod met functie en salaris. De kandidaat ziet bij het aanbod meteen welk bedrijf het is, en zegt ja, nee of ja-maar. Pas na een ja krijgen de werkgever en de kandidaat elkaars naam en contactgegevens.' ),
			flipwork_p( 'Flipwork brengt werkgevers en werkzoekenden met elkaar in contact. We zijn geen partij bij een arbeidsovereenkomst, we zijn geen uitzendbureau en we geven geen garantie dat er een aanbod, gesprek of baan volgt. We controleren werkgevers bij het aanmelden, maar we controleren niet of alles wat in profielen en aanbiedingen staat klopt.' ),
			flipwork_h( '4. Je account' ),
			flipwork_ul(
				array(
					'Je geeft bij het aanmelden juiste gegevens op. Werkzoekenden vullen hun voornaam in; die ziet een werkgever pas na een ja. Werkgevers vullen de bedrijfsnaam, een geldig KvK-nummer en de naam van een contactpersoon in.',
					'Je account is persoonlijk. Houd je wachtwoord geheim. Vermoed je dat iemand anders in je account kan, laat het ons dan meteen weten.',
					'Je mag één account per persoon of per bedrijf hebben.',
				)
			),
			flipwork_h( '5. Wat we van werkzoekenden vragen' ),
			flipwork_ul(
				array(
					'Vul je profiel eerlijk en naar waarheid in.',
					'Zet geen naam, telefoonnummer, e-mailadres of andere contactgegevens in de delen van je profiel die bedrijven vóór een ja zien. Daar zijn aparte velden voor die pas na jouw ja zichtbaar worden. Contactgegevens in je teksten halen we automatisch weg.',
					'Je kiest zelf of bezoekers zonder account je profiel mogen zien. Standaard staat dat uit. Je kunt het op elk moment aan- of uitzetten bij Mijn profiel.',
					'Je kunt je profiel op elk moment offline halen. Voor werkzoekenden is Flipwork altijd gratis.',
				)
			),
			flipwork_h( '6. Wat we van werkgevers vragen' ),
			flipwork_ul(
				array(
					'Je maakt een account namens een echt bedrijf, met een geldig KvK-nummer. We controleren nieuwe werkgevers voordat ze kunnen zoeken, en kunnen een account weigeren.',
					'Je stuurt alleen serieuze aanbiedingen, met een echte functie en een eerlijk salaris. Een aanbod zonder salaris kan niet worden verstuurd.',
					'Je gebruikt de gegevens van een kandidaat alleen voor het aanbod waarop de kandidaat ja zei. Je deelt ze niet met anderen en bewaart ze niet langer dan nodig.',
					'Je probeert niet om te achterhalen wie een kandidaat is voordat die ja zegt, en je benadert kandidaten die je via Flipwork vond niet buiten Flipwork om voordat ze ja hebben gezegd.',
					'Je maakt geen onderscheid op leeftijd, geslacht, afkomst, geloof, seksuele voorkeur, handicap of gezondheid.',
					'Neem je een kandidaat aan die je via Flipwork vond, dan meld je dat in je overzicht met <em>Kandidaat aangenomen melden</em>.',
				)
			),
			flipwork_h( '7. Kosten voor werkgevers' ),
			flipwork_p( 'Voor werkgevers zijn een account, zoeken, profielen bekijken en een aanbod sturen gratis. Je betaalt alleen bij resultaat, volgens de tarieven die in het aanbodformulier staan op het moment dat je het aanbod verstuurt:' ),
			flipwork_ul(
				array(
					'<strong>Bij een ja</strong>: ' . $euro . ' per kandidaat die ja zegt op je aanbod, ook als je die kandidaat daarna niet aanneemt. Zegt de kandidaat nee of reageert die niet, dan betaal je niets.',
					'<strong>Bij een aanname</strong>: ' . $pct . ' van het bruto jaarsalaris van de kandidaat die je aanneemt, min de ' . $euro . ' die je voor de ja van die kandidaat al betaalde. Het jaarsalaris is twaalf keer het bruto maandsalaris uit de overeenkomst die je met de kandidaat sluit, zonder vakantiegeld, bonussen en vergoedingen.',
				)
			),
			flipwork_ul(
				array(
					'Alle bedragen zijn exclusief btw.',
					'Neem je binnen twaalf maanden na een ja de kandidaat aan, dan geldt dat als aanname via Flipwork, ook als je de aanname niet meldt of als de overeenkomst via een ander bedrijf loopt.',
					'Na elke ja ontvang je een factuur voor het bedrag per ja. Na een aanname ontvang je een factuur voor het percentage van het jaarsalaris, met het bedrag voor die ja ervan af. Is dat percentage lager dan het bedrag per ja, dan betaal je bij de aanname niets meer en krijg je niets terug.',
					'Je ontvangt de facturen per e-mail. Je betaalt binnen 14 dagen na de factuurdatum.',
					'Veranderen we de tarieven, dan laten we je dat minstens 30 dagen vooraf weten. Nieuwe tarieven gelden alleen voor aanbiedingen die je daarna verstuurt.',
					'Zolang Flipwork in de testfase is, betaal je niets: niet voor aanbiedingen, niet voor een ja en niet voor een aanname. Dat geldt ook later voor aanbiedingen die je tijdens de testfase verstuurde. Voordat we kosten gaan rekenen, krijg je een e-mail.',
				)
			),
			flipwork_h( '8. Wat niet mag' ),
			flipwork_p( 'Nepprofielen of nepaanbiedingen, spam, het kopiëren of verzamelen van profielen (ook met software), proberen de beveiliging te omzeilen, en alles wat in strijd is met de wet of met deze voorwaarden. Houd je je daar niet aan, dan kunnen we je profiel, aanbiedingen of account tijdelijk verbergen, offline halen of verwijderen. Bij een werkgever blijven kosten die al verschuldigd waren dan gewoon staan.' ),
			flipwork_h( '9. Jouw teksten' ),
			flipwork_p( 'Wat je op Flipwork zet, blijft van jou. Je geeft ons toestemming om het op Flipwork te tonen aan de mensen die het volgens deze voorwaarden en de privacyverklaring mogen zien, zolang je account bestaat. Je zorgt dat je het recht hebt om te plaatsen wat je plaatst.' ),
			flipwork_h( '10. Aansprakelijkheid' ),
			flipwork_p( 'We doen ons best om Flipwork goed en veilig te laten werken, maar we kunnen niet garanderen dat de site altijd werkt of foutloos is. We zijn niet aansprakelijk voor schade door storingen, fouten, de inhoud van profielen en aanbiedingen of afspraken tussen werkgever en werkzoekende, tenzij de schade komt door opzet of grove nalatigheid van onze kant. Voor een werkgever is onze aansprakelijkheid in elk geval beperkt tot het bedrag dat die in de twaalf maanden voor de schade aan Flipwork betaalde. Voor werkzoekenden gelden de rechten die de wet aan consumenten geeft.' ),
			flipwork_h( '11. Stoppen' ),
			flipwork_p( 'Je kunt altijd stoppen. Haal je profiel offline bij Mijn profiel, of vraag via het ' . $contact . ' om je account te verwijderen. Dan verwijderen we je profiel en je cv, zoals beschreven in de privacyverklaring. Kosten voor een ja of een aanname van vóór het verwijderen blijven verschuldigd. Ook wij kunnen een account beëindigen, bijvoorbeeld als je je niet aan deze voorwaarden houdt of als we met Flipwork stoppen. Dat laten we je per e-mail weten.' ),
			flipwork_h( '12. Wijzigingen' ),
			flipwork_p( 'We kunnen deze voorwaarden aanpassen. Dat zie je aan de datum bovenaan. Bij wijzigingen die voor jou nadelig zijn, krijg je minstens 30 dagen vooraf een e-mail. Ga je niet akkoord, dan kun je je account laten verwijderen voordat de wijziging ingaat.' ),
			flipwork_h( '13. Recht en vragen' ),
			flipwork_p( 'Op deze voorwaarden en het gebruik van Flipwork is Nederlands recht van toepassing. Komen we er samen niet uit, dan legt een van ons het voor aan de bevoegde rechter in Nederland. Heb je een vraag of een klacht? Gebruik het ' . $contact . ', dan reageren we binnen twee weken.' ),
		)
	);
}

/** Het adres van de gepubliceerde algemene voorwaarden, of leeg. */
function flipwork_voorwaarden_url() {
	$id = flipwork_page_id( 'voorwaarden' );
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		$p  = get_page_by_path( 'algemene-voorwaarden' );
		$id = $p && 'publish' === $p->post_status ? (int) $p->ID : 0;
	}
	return $id ? (string) get_permalink( $id ) : '';
}

/** De tekst bij het vinkje bij account maken: akkoord met de voorwaarden en de privacyverklaring, met links. */
function flipwork_akkoord_tekst() {
	$link = function ( $url, $tekst ) {
		return $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . $tekst . '</a>' : $tekst;
	};
	$privacy     = $link( flipwork_privacy_url(), 'privacyverklaring' );
	$voorwaarden = flipwork_voorwaarden_url();
	if ( ! $voorwaarden ) {
		return 'Ik ga akkoord met de ' . $privacy . '.';
	}
	return 'Ik ga akkoord met de ' . $link( $voorwaarden, 'algemene voorwaarden' ) . ' en de ' . $privacy . '.';
}

/** Welke versie van een pagina iemand zag: de datum van de laatste wijziging (GMT), of leeg. */
function flipwork_pagina_versie( $id ) {
	$id = (int) $id;
	return $id && 'publish' === get_post_status( $id ) ? (string) get_post_field( 'post_modified_gmt', $id ) : '';
}

/**
 * Update 3.5: privacyverklaring, bedrijfsgegevens en algemene voorwaarden. Eén keer per site.
 * - Is er al een gepubliceerde privacyverklaring (Instellingen > Privacy), dan blijft die staan.
 * - Anders maken we de pagina Privacyverklaring en kiezen die bij Instellingen > Privacy.
 */
function flipwork_installeer_juridisch_35() {
	if ( get_option( 'flipwork_juridisch_35' ) ) {
		return;
	}
	update_option( 'flipwork_juridisch_35', 1, false );
	$pages = (array) get_option( 'flipwork_pages', array() );

	$maak = function ( $key, $titel, $slug, $inhoud, $status ) use ( &$pages ) {
		if ( ! empty( $pages[ $key ] ) && get_post_status( (int) $pages[ $key ] ) && 'trash' !== get_post_status( (int) $pages[ $key ] ) ) {
			return (int) $pages[ $key ];
		}
		$bestaand = get_page_by_path( $slug );
		if ( $bestaand && 'trash' !== $bestaand->post_status ) {
			$pages[ $key ] = (int) $bestaand->ID;
			return (int) $bestaand->ID;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => $status,
				'post_title'   => $titel,
				'post_name'    => $slug,
				'post_content' => $inhoud,
			)
		);
		if ( ! $id || is_wp_error( $id ) ) {
			return 0;
		}
		$pages[ $key ] = (int) $id;
		return (int) $id;
	};

	$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( ! $privacy || 'publish' !== get_post_status( $privacy ) ) {
		$bestaand = get_page_by_path( 'privacyverklaring' );
		if ( $bestaand && 'publish' === $bestaand->post_status ) {
			$id = (int) $bestaand->ID;
		} else {
			$id = $maak( 'privacy', 'Privacyverklaring', 'privacyverklaring', flipwork_privacy_inhoud(), 'publish' );
			if ( $id && 'publish' !== get_post_status( $id ) ) {
				// Een oude conceptpagina van WordPress zelf: vullen en publiceren.
				wp_update_post( array( 'ID' => $id, 'post_status' => 'publish', 'post_content' => flipwork_privacy_inhoud() ) );
			}
		}
		if ( $id ) {
			update_option( 'wp_page_for_privacy_policy', $id );
			$pages['privacy'] = $id;
		}
	} else {
		$pages['privacy'] = $privacy;
	}

	$maak( 'bedrijfsgegevens', 'Bedrijfsgegevens', 'bedrijfsgegevens', flipwork_p( 'Flipwork is het platform waar bedrijven zelf hun nieuwe medewerkers kiezen.' ) . "\n\n" . flipwork_blok_inhoud( 'flipwork/bedrijfsgegevens' ) . "\n\n" . flipwork_p( 'Lees ook onze <a href="' . esc_url( flipwork_privacy_url() ) . '">privacyverklaring</a>.' ), 'publish' );
	// Sinds 4.14 een volledige tekst, dus meteen gepubliceerd (laat hem wel nakijken).
	$maak( 'voorwaarden', 'Algemene voorwaarden', 'algemene-voorwaarden', flipwork_voorwaarden_inhoud(), 'publish' );
	update_option( 'flipwork_pages', $pages );
}

/** De privacylink die bij elk formulier en in de footer hoort. */
function flipwork_privacy_url() {
	$url = get_privacy_policy_url();
	if ( ! $url ) {
		$id  = flipwork_page_id( 'privacy' );
		$url = $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : '';
	}
	return $url;
}
