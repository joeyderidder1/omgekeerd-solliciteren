<?php
/**
 * Bedrijfsgegevens, privacyverklaring, testfase en kosten.
 *
 * - Bedrijfsgegevens (naam, KvK, adres, e-mail, telefoon) vul je in onder Instellingen > Flipwork. Ze staan
 *   op de pagina Bedrijfsgegevens, in de privacyverklaring en onderaan elke pagina. Lege velden worden
 *   niet getoond; een beheerder ziet wel wat er nog ontbreekt.
 * - De pagina's Privacyverklaring en Bedrijfsgegevens maakt de plugin één keer aan. Algemene voorwaarden
 *   komt als concept: die tekst moet van jou komen.
 * - Testfase: een melding bovenaan de homepage en bij het aanmelden.
 * - Kosten: welk tarief nu geldt. Dat staat in het aanbodformulier en bij "Kandidaat aangenomen melden".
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

/** Welk tarief geldt nu voor werkgevers: gratis, contact of aanname. */
function flipwork_tarief() {
	$t = (string) get_option( 'flipwork_tarief', 'gratis' );
	return in_array( $t, array( 'gratis', 'contact', 'aanname' ), true ) ? $t : 'gratis';
}

function flipwork_tarief_contact() {
	return (int) get_option( 'flipwork_tarief_contact', 195 );
}

function flipwork_tarief_aanname() {
	return (float) get_option( 'flipwork_tarief_aanname', 10 );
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
	$euro    = flipwork_euro( flipwork_tarief_contact() );
	$pct     = flipwork_procent( flipwork_tarief_aanname() );
	$betalen = flipwork_tarief_betaling();
	$teksten = array(
		'gratis'  => array(
			'aanbod'  => 'Tijdens de testfase betaal je niets: niet voor een aanbod, niet als de kandidaat ja zegt en niet als je iemand aanneemt.',
			'aanname' => 'Tijdens de testfase kost een aanname niets.',
			'gemeld'  => 'Gemeld. Tijdens de testfase betaal je hier niets voor.',
		),
		'contact' => array(
			'aanbod'  => 'Je betaalt ' . $euro . ' als de kandidaat ja zegt. Zegt de kandidaat nee of reageert die niet, dan betaal je niets. ' . $betalen,
			'aanname' => 'Je betaalde dit contact al (' . $euro . ' na de ja). Voor de aanname komt er niets bij.',
			'gemeld'  => 'Gemeld. Voor de aanname komt er niets bij.',
		),
		'aanname' => array(
			'aanbod'  => 'Je betaalt ' . $pct . ' van het jaarsalaris als je de kandidaat aanneemt. Zegt de kandidaat nee, of neem je niemand aan, dan betaal je niets. ' . $betalen,
			'aanname' => 'Voor deze aanname betaal je ' . $pct . ' van het jaarsalaris. ' . $betalen,
			'gemeld'  => 'Gemeld. ' . $betalen,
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
		register_setting( 'flipwork', 'flipwork_tarief', array( 'type' => 'string', 'default' => 'gratis', 'sanitize_callback' => function ( $v ) { return in_array( $v, array( 'gratis', 'contact', 'aanname' ), true ) ? $v : 'gratis'; } ) );
		register_setting( 'flipwork', 'flipwork_tarief_contact', array( 'type' => 'integer', 'default' => 195, 'sanitize_callback' => 'absint' ) );
		register_setting( 'flipwork', 'flipwork_tarief_aanname', array( 'type' => 'number', 'default' => 10, 'sanitize_callback' => function ( $v ) { return max( 0, min( 100, (float) str_replace( ',', '.', (string) $v ) ) ); } ) );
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
	<p>Dit staat in het aanbodformulier en bij <em>Kandidaat aangenomen melden</em>. Houd de bedragen gelijk aan het blok <em>Prijzen</em> op de homepage.</p>
	<table class="form-table" role="presentation">
		<tr>
			<th scope="row">Tarief dat nu geldt</th>
			<td><fieldset>
				<?php
				foreach ( array(
					'gratis'  => 'Gratis (testfase)',
					'contact' => 'Per contact: een vast bedrag als de kandidaat ja zegt',
					'aanname' => 'Per aanname: een percentage van het jaarsalaris als je iemand aanneemt',
				) as $v => $l ) :
					?>
					<label style="display:block;margin-bottom:4px"><input type="radio" name="flipwork_tarief" value="<?php echo esc_attr( $v ); ?>" <?php checked( flipwork_tarief(), $v ); ?>> <?php echo esc_html( $l ); ?></label>
				<?php endforeach; ?>
			</fieldset></td>
		</tr>
		<tr>
			<th scope="row"><label for="flipwork-tarief-contact">Bedrag per contact</label></th>
			<td>€ <input id="flipwork-tarief-contact" type="number" min="0" step="1" name="flipwork_tarief_contact" value="<?php echo (int) flipwork_tarief_contact(); ?>" class="small-text"></td>
		</tr>
		<tr>
			<th scope="row"><label for="flipwork-tarief-aanname">Percentage per aanname</label></th>
			<td><input id="flipwork-tarief-aanname" type="text" inputmode="decimal" name="flipwork_tarief_aanname" value="<?php echo esc_attr( str_replace( '.', ',', (string) flipwork_tarief_aanname() ) ); ?>" class="small-text"> % van het jaarsalaris</td>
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
 * Een eerste versie van de privacyverklaring, op basis van wat Flipwork echt doet. Laat hem nakijken
 * voordat de testfase begint. De bedrijfsgegevens komen uit Instellingen > Flipwork.
 */
function flipwork_privacy_inhoud() {
	$delen = array(
		flipwork_p( '<em>Laatst bijgewerkt: ' . esc_html( date_i18n( 'j F Y' ) ) . '.</em>' ),
		flipwork_p( 'Flipwork is een platform waar bedrijven zelf hun nieuwe medewerkers kiezen. Werkzoekenden maken een anoniem profiel, bedrijven zoeken daarin en sturen een aanbod. In deze verklaring lees je welke gegevens we daarvoor gebruiken, waarom, hoe lang we ze bewaren en wat je rechten zijn.' ),
		flipwork_h( 'Wie zijn wij' ),
		flipwork_p( 'Flipwork is verantwoordelijk voor de verwerking van je gegevens. Onze gegevens:' ),
		flipwork_blok_inhoud( 'flipwork/bedrijfsgegevens' ),
		flipwork_h( 'Welke gegevens we gebruiken' ),
		flipwork_p( '<strong>Als werkzoekende</strong>' ),
		flipwork_ul(
			array(
				'Je account: voornaam, e-mailadres en wachtwoord (versleuteld).',
				'Je profiel: functie, vakgebied, ervaring, vaardigheden, opleiding, werkervaring, projecten, regio, uren, beschikbaarheid en salariswens.',
				'Gegevens die bedrijven pas zien na jouw ja: je naam, telefoonnummer, LinkedIn, je huidige werkgever, de namen van je werkgevers en je cv (als je dat uploadt).',
				'Je blokkeerlijst: bedrijven die je profiel nooit te zien krijgen.',
				'Je reacties op aanbiedingen (ja, nee of ja-maar, met je bericht).',
			)
		),
		flipwork_p( '<strong>Als werkgever</strong>' ),
		flipwork_ul(
			array(
				'Je account: bedrijfsnaam, KvK-nummer, e-mailadres en wachtwoord (versleuteld). Het KvK-nummer is verplicht: daarmee controleren we in het openbare Handelsregister van de KVK of je bedrijf bestaat. Kandidaten zien je KvK-nummer niet.',
				'Je bedrijfsprofiel: soort bedrijf, plaats, website, aantal medewerkers, contactpersoon, telefoon, logo en wie je zoekt.',
				'Je aanbiedingen, bewaarde kandidaten en de profielen die je bekeek.',
			)
		),
		flipwork_p( '<strong>Als bezoeker</strong>' ),
		flipwork_ul(
			array(
				'Als je het contactformulier gebruikt: je naam, e-mailadres en bericht.',
				'Als je je aanmeldt voor de test: je naam, e-mailadres, of je werk of personeel zoekt en (als je die invult) je bedrijf, KvK-nummer of functie, en wanneer je toestemming gaf.',
			)
		),
		flipwork_h( 'Waarom we die gegevens gebruiken' ),
		flipwork_ul(
			array(
				'Om het platform te laten werken: je account, je profiel, zoeken, het matchpercentage en aanbiedingen. Dat is nodig om de dienst te leveren waarvoor je een account maakte.',
				'Om je te mailen over je account en je aanbiedingen.',
				'Om misbruik te voorkomen: we controleren nieuwe werkgevers (onder meer hun KvK-nummer in het Handelsregister) en beperken het aantal pogingen om in te loggen of een account te maken.',
				'Om je vraag via het contactformulier te beantwoorden, en om je uit te nodigen voor de test als je je daarvoor aanmeldde (met jouw toestemming).',
			)
		),
		flipwork_h( 'Wie je gegevens ziet' ),
		flipwork_ul(
			array(
				'Bedrijven met een account op Flipwork zien je anonieme profiel: zonder naam, contactgegevens, werkgevers en cv. Bedrijven op je blokkeerlijst zien je profiel niet.',
				'Pas als jij ja zegt op een aanbod, ziet alleen dat bedrijf je naam, contactgegevens en cv.',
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
			)
		),
		flipwork_h( 'Cookies' ),
		flipwork_p( 'We gebruiken alleen cookies die nodig zijn om de site te laten werken, zoals het cookie dat je ingelogd houdt. We gebruiken geen cookies om je te volgen of voor advertenties.' ),
		flipwork_h( 'Je rechten' ),
		flipwork_p( 'Je mag je gegevens inzien, laten verbeteren, laten verwijderen of in een bestand ontvangen. Je kunt ook bezwaar maken of je toestemming intrekken. Je profiel pas je zelf aan bij Mijn profiel, en je haalt het daar ook offline. Voor de rest stuur je ons een bericht via het <a href="' . esc_url( flipwork_page_url( 'contact' ) ) . '">contactformulier</a> of het e-mailadres hierboven. We reageren binnen een maand.' ),
		flipwork_p( 'Ben je het niet eens met hoe we met je gegevens omgaan? Dan kun je een klacht indienen bij de <a href="https://autoriteitpersoonsgegevens.nl" target="_blank" rel="noopener">Autoriteit Persoonsgegevens</a>.' ),
		flipwork_h( 'Wijzigingen' ),
		flipwork_p( 'Passen we deze verklaring aan, dan zie je dat aan de datum bovenaan.' ),
	);
	return implode( "\n\n", $delen );
}

/** De pagina Algemene voorwaarden, als concept met de kopjes die je zelf invult. */
function flipwork_voorwaarden_inhoud() {
	return implode(
		"\n\n",
		array(
			flipwork_p( '<strong>Concept: vul deze pagina zelf in (of laat hem opstellen) en publiceer hem daarna. Zolang hij een concept is, staat hij niet op de site.</strong>' ),
			flipwork_h( 'Wie we zijn' ),
			flipwork_blok_inhoud( 'flipwork/bedrijfsgegevens' ),
			flipwork_h( 'Voor wie deze voorwaarden gelden' ),
			flipwork_p( '…' ),
			flipwork_h( 'Wat Flipwork doet' ),
			flipwork_p( '…' ),
			flipwork_h( 'Kosten voor werkgevers en betalen' ),
			flipwork_p( 'Hier: het tarief (per contact of per aanname), wanneer een bedrag verschuldigd is, de betaaltermijn en of bedragen inclusief of exclusief btw zijn.' ),
			flipwork_h( 'Regels voor profielen en aanbiedingen' ),
			flipwork_p( '…' ),
			flipwork_h( 'Aansprakelijkheid' ),
			flipwork_p( '…' ),
			flipwork_h( 'Opzeggen en account verwijderen' ),
			flipwork_p( '…' ),
		)
	);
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
	$maak( 'voorwaarden', 'Algemene voorwaarden', 'algemene-voorwaarden', flipwork_voorwaarden_inhoud(), 'draft' );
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
