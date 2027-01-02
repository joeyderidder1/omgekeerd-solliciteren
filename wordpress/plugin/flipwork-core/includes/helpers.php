<?php
/**
 * Kleine hulpfuncties die door de rest van de plugin en door het thema worden gebruikt.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Pagina's ---------- */

/** De pagina's die de plugin gebruikt. Sleutel => array( titel, adres, blok ). */
function flipwork_pagina_lijst() {
	return array(
		'inloggen'    => array( 'Inloggen', 'inloggen', 'flipwork/inloggen' ),
		'registreren' => array( 'Account maken', 'aanmelden', 'flipwork/inloggen' ),
		'dashboard'   => array( 'Overzicht', 'overzicht', 'flipwork/overzicht' ),
		'profiel'     => array( 'Mijn profiel', 'mijn-profiel', 'flipwork/mijn-profiel' ),
		'zoeken'      => array( 'Kandidaten zoeken', 'kandidaten', 'flipwork/zoeken' ),
		'vooraanmelden' => array( 'Doe mee met de test', 'vooraanmelden', 'flipwork/vooraanmelding' ),
		// Sinds 3.1: inhoud uit flipwork_pagina_inhoud(). De landingspagina komt als concept.
		'contact'     => array( 'Contact', 'contact', 'inhoud' ),
		'over-ons'    => array( 'Over ons', 'over-ons', 'inhoud' ),
		'blog'        => array( 'Blog', 'blog', 'inhoud' ),
		'nieuws'      => array( 'Nieuws', 'nieuws', 'inhoud' ),
		'landing'     => array( 'Vacatures waarbij het salaris al vaststaat', 'vacatures', 'inhoud', 'draft' ),
		// Sinds 4.2: de uitgebreide uitleg van beide routes. De homepage toont de korte versie.
		'werkwijze'   => array( 'Zo werkt het', 'werkwijze', 'inhoud' ),
		// Sinds 4.3: gewone pagina's voor het menu, in plaats van links naar secties op de homepage.
		// Jouw privacy (privacy-uitleg) is sinds 4.14 geen aparte pagina meer: alles staat in de privacyverklaring.
		'prijzen'        => array( 'Prijzen', 'prijzen', 'inhoud' ),
		'vragen'         => array( 'Veelgestelde vragen', 'vragen', 'inhoud' ),
		// Sinds 4.13: alles voor werkgevers op één pagina, met de prijzen. Vervangt Prijzen in het menu.
		'bedrijven'      => array( 'Voor bedrijven', 'voor-bedrijven', 'inhoud' ),
	);
}

/** De naam van de site. Is die leeg (Instellingen > Algemeen), dan "Flipwork", zodat het logo nooit leeg is. */
function flipwork_site_naam() {
	$naam = trim( wp_strip_all_tags( (string) get_bloginfo( 'name' ) ) );
	return '' !== $naam ? $naam : 'Flipwork';
}

/** Ook de titel in het browsertabblad: nooit leeg. */
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( isset( $parts['site'] ) && '' === trim( (string) $parts['site'] ) ) {
			$parts['site'] = flipwork_site_naam();
		}
		if ( empty( $parts['title'] ) || '' === trim( (string) $parts['title'] ) ) {
			$parts['title'] = flipwork_site_naam();
			unset( $parts['site'] );
		}
		if ( isset( $parts['tagline'] ) && '' === trim( (string) $parts['tagline'] ) ) {
			unset( $parts['tagline'] );
		}
		return $parts;
	}
);

function flipwork_page_id( $key ) {
	$pages = get_option( 'flipwork_pages', array() );
	return isset( $pages[ $key ] ) ? (int) $pages[ $key ] : 0;
}

function flipwork_page_url( $key, $args = array() ) {
	$id  = flipwork_page_id( $key );
	$url = $id && get_post_status( $id ) ? get_permalink( $id ) : home_url( '/' );
	if ( 'registreren' === $key && ! $id ) {
		$url = flipwork_page_url( 'inloggen' ) . '#aanmelden';
	}
	return $args ? add_query_arg( $args, $url ) : $url;
}

function flipwork_is_page( $key ) {
	$id = flipwork_page_id( $key );
	return $id && is_page( $id );
}

/**
 * Een link uit een blokveld omzetten naar een echt adres.
 * "pagina:inloggen" wordt het adres van die pagina, "#vragen" blijft een anker, de rest blijft zoals het is.
 */
function flipwork_link( $value ) {
	$value = trim( (string) $value );
	if ( '' === $value ) {
		return '';
	}
	if ( 0 === strpos( $value, 'pagina:' ) ) {
		$parts = explode( '#', substr( $value, 7 ), 2 );
		// "pagina:registreren?rol=werkgever": de vraag achter het vraagteken gaat mee.
		$vraag = explode( '?', $parts[0], 2 );
		$key   = $vraag[0];
		$url   = 'home' === $key ? home_url( '/' ) : flipwork_page_url( $key );
		if ( isset( $vraag[1] ) ) {
			parse_str( $vraag[1], $args );
			$url = add_query_arg( array_map( 'rawurlencode', array_filter( $args, 'is_string' ) ), $url );
		}
		return isset( $parts[1] ) ? strtok( $url, '#' ) . '#' . $parts[1] : $url;
	}
	if ( 0 === strpos( $value, '#' ) ) {
		return is_front_page() ? $value : home_url( '/' ) . $value;
	}
	return $value;
}

/* ---------- Rollen ---------- */

function flipwork_user( $user = null ) {
	if ( null === $user ) {
		return wp_get_current_user();
	}
	return $user instanceof WP_User ? $user : get_userdata( (int) $user );
}

function flipwork_is_kandidaat( $user = null ) {
	$user = flipwork_user( $user );
	return $user && in_array( 'flipwork_kandidaat', (array) $user->roles, true );
}

function flipwork_is_werkgever( $user = null ) {
	$user = flipwork_user( $user );
	return $user && in_array( 'flipwork_werkgever', (array) $user->roles, true );
}

/** Beheerders en redacteuren mogen alles inzien. */
function flipwork_is_beheerder( $user = null ) {
	$user = flipwork_user( $user );
	return $user && $user->exists() && user_can( $user, 'edit_others_posts' );
}

/**
 * De rol waarvoor we de site tonen: 'bezoeker', 'kandidaat' of 'werkgever'.
 * Een beheerder kan met ?bekijk_als=kandidaat of ?bekijk_als=werkgever een rol bekijken.
 */
function flipwork_rol() {
	$override = function_exists( 'flipwork_rol_override' ) ? flipwork_rol_override() : '';
	if ( $override ) {
		return $override;
	}
	if ( ! is_user_logged_in() ) {
		return 'bezoeker';
	}
	if ( flipwork_is_beheerder() && isset( $_GET['bekijk_als'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		$als = sanitize_key( wp_unslash( $_GET['bekijk_als'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $als, array( 'bezoeker', 'kandidaat', 'werkgever' ), true ) ) {
			return $als;
		}
	}
	if ( flipwork_is_kandidaat() ) {
		return 'kandidaat';
	}
	if ( flipwork_is_werkgever() || flipwork_is_beheerder() ) {
		return 'werkgever';
	}
	return 'bezoeker';
}

/** Een werkgever kan pas zoeken nadat de beheerder het account heeft goedgekeurd (als die instelling aan staat). */
function flipwork_werkgever_goedgekeurd( $user = null ) {
	$user = flipwork_user( $user );
	if ( ! $user || ! $user->exists() ) {
		return false;
	}
	if ( flipwork_is_beheerder( $user ) ) {
		return true;
	}
	if ( ! flipwork_is_werkgever( $user ) ) {
		return false;
	}
	if ( ! get_option( 'flipwork_werkgever_goedkeuring', 1 ) ) {
		return true;
	}
	return (bool) get_user_meta( $user->ID, 'flipwork_goedgekeurd', true );
}

/** Mag deze gebruiker kandidaten zoeken en aanbiedingen sturen? */
function flipwork_can_search( $user = null ) {
	return flipwork_is_beheerder( $user ) || flipwork_werkgever_goedgekeurd( $user );
}

/* ---------- Profielen ---------- */

/** Het kandidaat- of bedrijfsprofiel (post-ID) dat bij een gebruiker hoort. */
function flipwork_profile_id( $user_id = 0, $type = '' ) {
	$user_id = $user_id ? (int) $user_id : get_current_user_id();
	if ( ! $user_id ) {
		return 0;
	}
	if ( ! $type ) {
		$type = flipwork_is_werkgever( $user_id ) || ( flipwork_is_beheerder( $user_id ) && ! flipwork_is_kandidaat( $user_id ) ) ? 'bedrijf' : 'kandidaat';
	}
	$id = (int) get_user_meta( $user_id, 'flipwork_profiel_id', true );
	if ( $id && get_post_type( $id ) === $type && (int) get_post_field( 'post_author', $id ) === $user_id ) {
		return $id;
	}
	// Terugvallen op het eerste profiel van deze gebruiker.
	$found = get_posts(
		array(
			'post_type'      => $type,
			'post_status'    => array( 'publish', 'private', 'draft' ),
			'author'         => $user_id,
			'posts_per_page' => 1,
			'fields'         => 'ids',
		)
	);
	return $found ? (int) $found[0] : 0;
}

/** Maakt het profiel aan als het nog niet bestaat. */
function flipwork_ensure_profile( $user_id, $type ) {
	$id = flipwork_profile_id( $user_id, $type );
	if ( $id ) {
		return $id;
	}
	$user = get_userdata( $user_id );
	$id   = wp_insert_post(
		array(
			'post_type'   => $type,
			'post_status' => 'publish',
			'post_title'  => 'bedrijf' === $type ? ( $user ? $user->display_name : 'Bedrijf' ) : 'Nieuw profiel',
			'post_author' => $user_id,
		)
	);
	if ( 'kandidaat' === $type ) {
		wp_update_post( array( 'ID' => $id, 'post_title' => flipwork_code( $id ), 'post_name' => strtolower( flipwork_code( $id ) ) ) );
	}
	update_user_meta( $user_id, 'flipwork_profiel_id', $id );
	return $id;
}

/** Anonieme code die bedrijven te zien krijgen, bijvoorbeeld K-2041. */
function flipwork_code( $kandidaat_id ) {
	return 'K-' . ( 1000 + (int) $kandidaat_id );
}

function flipwork_field( $post_id, $name ) {
	return get_post_meta( $post_id, $name, true );
}

function flipwork_set_field( $post_id, $name, $value ) {
	if ( is_array( $value ) && ! $value ) {
		delete_post_meta( $post_id, $name );
		return;
	}
	update_post_meta( $post_id, $name, $value );
}

/** Een veld dat een lijst is (werkervaring, projecten): altijd een array. */
function flipwork_list( $post_id, $name ) {
	$value = get_post_meta( $post_id, $name, true );
	return is_array( $value ) ? array_values( $value ) : array();
}

function flipwork_term_names( $post_id, $taxonomy ) {
	$terms = get_the_terms( $post_id, $taxonomy );
	return ( $terms && ! is_wp_error( $terms ) ) ? wp_list_pluck( $terms, 'name' ) : array();
}

function flipwork_term_ids( $post_id, $taxonomy ) {
	$terms = get_the_terms( $post_id, $taxonomy );
	return ( $terms && ! is_wp_error( $terms ) ) ? array_map( 'intval', wp_list_pluck( $terms, 'term_id' ) ) : array();
}

/** Keuzelijsten die in formulieren, filters en weergave terugkomen. */
function flipwork_choices( $list ) {
	$choices = array(
		'werkvorm'        => array(
			'op_locatie' => 'Op locatie',
			'hybride'    => 'Hybride',
			'remote'     => 'Remote',
		),
		'beschikbaarheid' => array(
			'direct'      => 'Direct',
			'1_maand'     => 'Binnen 1 maand',
			'2_3_maanden' => 'Binnen 3 maanden',
			'in_overleg'  => 'Alleen voor een heel goed aanbod',
		),
		'zoekstatus'      => array(
			'actief' => 'Actief op zoek',
			'open'   => 'Open voor aanbod',
		),
		'contract'        => array(
			'vast'      => 'Vast, na proeftijd',
			'jaar'      => 'Jaarcontract',
			'freelance' => 'Freelance',
		),
		'voorwaarden'     => array(
			'salaris'    => 'Salaris te laag',
			'auto'       => 'Auto van de zaak',
			'vakantie'   => 'Meer vakantiedagen',
			'thuiswerken' => 'Thuiswerken',
			'opleiding'  => 'Opleidingsbudget',
			'uren'       => 'Andere uren',
			'pensioen'   => 'Pensioen of bonus',
			'anders'     => 'Iets anders',
		),
		'aanbod_status'   => array(
			'verstuurd'     => 'Wacht op antwoord',
			'tegenvoorstel' => 'Tegenvoorstel',
			'geaccepteerd'  => 'Ja, naam zichtbaar',
			'afgewezen'     => 'Afgewezen',
			'gestopt'       => 'Gestopt',
			'aangenomen'    => 'Aangenomen',
		),
	);
	return isset( $choices[ $list ] ) ? $choices[ $list ] : array();
}

function flipwork_label( $list, $value ) {
	$choices = flipwork_choices( $list );
	return isset( $choices[ $value ] ) ? $choices[ $value ] : '';
}

/** Oude urenwaarden ("32-40") netjes tonen, nieuwe zijn vrije tekst ("32 tot 40"). */
function flipwork_uren( $value ) {
	$value = trim( (string) $value );
	if ( preg_match( '/^(\d+)-(\d+)$/', $value, $m ) ) {
		return $m[1] . ' tot ' . $m[2];
	}
	return $value;
}

/** Bedragen altijd in Nederlandse notatie: 4.200 */
function flipwork_number( $amount ) {
	return number_format( (float) $amount, 0, ',', '.' );
}

function flipwork_euro( $amount ) {
	return '€' . flipwork_number( $amount );
}

/** Een bedrag met centen als die er zijn: 24,95 of 2.375,05. Hele bedragen zonder centen: 195. */
function flipwork_bedrag_getal( $amount ) {
	$amount = round( (float) $amount, 2 );
	return number_format( $amount, floor( $amount ) == $amount ? 0 : 2, ',', '.' );
}

/** €24,95 of €195 */
function flipwork_bedrag( $amount ) {
	return '€' . flipwork_bedrag_getal( $amount );
}

/** €4.200–4.800 */
function flipwork_range( $min, $max ) {
	$min = (int) $min;
	$max = (int) $max;
	if ( $min && $max && $max !== $min ) {
		return flipwork_euro( $min ) . '–' . flipwork_number( $max );
	}
	if ( $min ) {
		return flipwork_euro( $min );
	}
	return $max ? flipwork_euro( $max ) : '';
}

/** Getal uit invoer zoals "4.200" of "€ 4200". */
function flipwork_parse_int( $value ) {
	return absint( preg_replace( '/[^\d]/', '', (string) $value ) );
}

/* ---------- KvK-nummer ---------- */

/** KvK-nummer zonder spaties, punten of streepjes ("1234 5678" wordt "12345678"). */
function flipwork_kvk_schoon( $value ) {
	return preg_replace( '/[\s.\-]+/u', '', trim( (string) $value ) );
}

/** Een KvK-nummer bestaat uit precies 8 cijfers. */
function flipwork_kvk_geldig( $value ) {
	return (bool) preg_match( '/^\d{8}$/', flipwork_kvk_schoon( $value ) );
}

/** Foutmelding bij een leeg of verkeerd KvK-nummer, of '' als het klopt. */
function flipwork_kvk_fout( $value ) {
	$schoon = flipwork_kvk_schoon( $value );
	if ( '' === $schoon ) {
		return 'Vul het KvK-nummer van je bedrijf in.';
	}
	return flipwork_kvk_geldig( $schoon ) ? '' : 'Een KvK-nummer bestaat uit 8 cijfers, bijvoorbeeld 12345678.';
}

/** Link naar het KvK-register (zoeken op KVK.nl), om een nummer na te kijken. */
function flipwork_kvk_url( $value ) {
	$schoon = flipwork_kvk_schoon( $value );
	return '' === $schoon ? '' : apply_filters( 'flipwork_kvk_url', 'https://www.kvk.nl/zoeken/?source=all&q=' . rawurlencode( $schoon ), $schoon );
}

/** Afgerond salaris dat bedrijven zien (op 100 euro naar beneden). */
function flipwork_salaris_afgerond( $amount ) {
	return (int) ( floor( (int) $amount / 100 ) * 100 );
}

/**
 * De salariswens zoals bedrijven hem zien: een band van €750 waar de wens in valt, nooit op de rand.
 * €3.500 wordt €3.250–4.000, €3.480 wordt €3.000–3.750. Geeft array( laag, hoog ) of array( 0, 0 ).
 */
function flipwork_salaris_band( $amount ) {
	$amount = (int) $amount;
	if ( $amount <= 0 ) {
		return array( 0, 0 );
	}
	$laag = max( 0, (int) ( floor( $amount / 250 ) * 250 ) - 250 );
	return array( $laag, $laag + 750 );
}

/** "€3.250–4.000" */
function flipwork_salaris_band_tekst( $amount ) {
	list( $laag, $hoog ) = flipwork_salaris_band( $amount );
	return $hoog ? flipwork_range( $laag, $hoog ) : '';
}

/** "2 dagen geleden" */
function flipwork_geleden( $time ) {
	$time = is_numeric( $time ) ? (int) $time : strtotime( (string) $time );
	if ( ! $time ) {
		return '';
	}
	$diff = time() - $time;
	if ( $diff < 3600 ) {
		return 'net binnen';
	}
	if ( $diff < DAY_IN_SECONDS ) {
		return 'vandaag';
	}
	$days = (int) floor( $diff / DAY_IN_SECONDS );
	if ( 1 === $days ) {
		return 'gisteren';
	}
	if ( $days < 30 ) {
		return $days . ' dagen geleden';
	}
	return date_i18n( 'j F Y', $time );
}

/** Initialen voor het rondje in het menu: "Studio Noord" wordt "SN". */
function flipwork_initialen( $name ) {
	$words = preg_split( '/\s+/', trim( (string) $name ) );
	$out   = '';
	foreach ( $words as $w ) {
		if ( '' !== $w && preg_match( '/^\p{L}/u', $w ) ) {
			$out .= mb_strtoupper( mb_substr( $w, 0, 1 ) );
		}
		if ( mb_strlen( $out ) >= 2 ) {
			break;
		}
	}
	return $out ? $out : '?';
}

/* ---------- Weergave ---------- */

/** Tekst met *accent* en **vet**: veilig omzetten naar HTML. */
function flipwork_tekst( $text ) {
	$html = esc_html( (string) $text );
	$html = preg_replace( '/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $html );
	$html = preg_replace( '/\*(.+?)\*/u', '<span class="soft">$1</span>', $html );
	return $html;
}

/** Tekst met alinea's (lege regel = nieuwe alinea). */
function flipwork_alineas( $text, $class = '' ) {
	$parts = preg_split( '/\n\s*\n/', trim( (string) $text ) );
	$out   = '';
	foreach ( $parts as $p ) {
		if ( '' !== trim( $p ) ) {
			$out .= '<p' . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . '>' . nl2br( flipwork_tekst( trim( $p ) ) ) . '</p>';
		}
	}
	return $out;
}

/** Laadt een template uit de plugin. Een thema kan het overschrijven met een bestand in /flipwork/ in het thema. */
function flipwork_template( $name, $vars = array() ) {
	$file = locate_template( 'flipwork/' . $name . '.php' );
	if ( ! $file ) {
		$file = FLIPWORK_DIR . 'templates/' . $name . '.php';
	}
	ob_start();
	extract( $vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract
	include $file;
	return ob_get_clean();
}

function flipwork_notice( $text, $type = 'info' ) {
	return '<div class="fw-notice fw-notice--' . esc_attr( $type ) . '" role="' . ( 'error' === $type ? 'alert' : 'status' ) . '">' . wp_kses_post( $text ) . '</div>';
}

/** Meldingen die een formulier in deze request heeft opgeleverd. */
function flipwork_flash( $key = null, $value = null ) {
	static $flash = array();
	if ( null !== $value ) {
		$flash[ $key ] = $value;
	}
	if ( null === $key ) {
		return $flash;
	}
	return isset( $flash[ $key ] ) ? $flash[ $key ] : null;
}

function flipwork_icon( $name, $size = 22 ) {
	$paths = array(
		'check'  => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
		'user'   => '<circle cx="12" cy="8.5" r="3.6"/><path d="M5 20c.8-3.6 3.6-5.6 7-5.6s6.2 2 7 5.6"/>',
		'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
		'plus'   => '<path d="M12 5v14M5 12h14"/>',
		'arrow'  => '<path d="M10 6l6 6-6 6"/>',
		'mail'   => '<rect x="3.5" y="5.5" width="17" height="13" rx="2"/><path d="M4 7l8 6 8-6"/>',
		'chev'   => '<path d="M6 9l6 6 6-6"/>',
		'let-op' => '<path d="M12 4l9 16H3z"/><path d="M12 10v4M12 17.2v.1"/>',
		'koffer' => '<rect x="3.5" y="7.5" width="17" height="12" rx="2"/><path d="M9 7.5V6a1.5 1.5 0 011.5-1.5h3A1.5 1.5 0 0115 6v1.5M3.5 12.5h17"/>',
		'map'    => '<path d="M3.5 7.5a2 2 0 012-2h4l2 2h7a2 2 0 012 2v8a2 2 0 01-2 2h-13a2 2 0 01-2-2z"/>',
		'diploma' => '<path d="M2.5 9.5L12 5l9.5 4.5L12 14z"/><path d="M6.5 11.5v4c1.5 1.5 3.4 2.2 5.5 2.2s4-.7 5.5-2.2v-4M21.5 9.5v5"/>',
		'slot'   => '<rect x="5" y="10.5" width="14" height="9.5" rx="2"/><path d="M8.5 10.5V8a3.5 3.5 0 017 0v2.5"/>',
		'oog'    => '<path d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12z"/><circle cx="12" cy="12" r="2.8"/>',
	);
	$path = isset( $paths[ $name ] ) ? $paths[ $name ] : $paths['arrow'];
	return '<svg width="' . (int) $size . '" height="' . (int) $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

/** De gooey CTA-knop uit het ontwerp. */
function flipwork_cta( $text, $url, $icon = 'user', $variant = 'accent', $extra = '' ) {
	if ( '' === trim( (string) $text ) ) {
		return '';
	}
	$class = 'cta-pill' . ( $variant ? ' cta-pill--' . $variant : '' );
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( $url ) . '"' . $extra . '><span class="cta-ico" aria-hidden="true">' . flipwork_icon( $icon, 26 ) . '</span><span class="cta-txt">' . esc_html( $text ) . '</span></a>';
}

/** Klein pill-label boven een kop (zoals 'Over Flipwork'). */
function flipwork_eyebrow( $tekst, $extra = '' ) {
	if ( '' === trim( (string) $tekst ) ) {
		return '';
	}
	return '<p class="eyebrow' . ( $extra ? ' ' . esc_attr( $extra ) : '' ) . '"><span class="eyebrow-dot" aria-hidden="true"></span>' . esc_html( $tekst ) . '</p>';
}

/** Losse labels met een vinkje uit een tekst met punten ertussen: 'Gratis · anoniem'. */
function flipwork_chips_html( $tekst ) {
	$h = '';
	foreach ( preg_split( '/\s*[·|]\s*/u', (string) $tekst ) as $deel ) {
		if ( '' !== trim( $deel ) ) {
			$h .= '<li>' . flipwork_icon( 'check', 16 ) . '<span>' . esc_html( trim( $deel ) ) . '</span></li>';
		}
	}
	return $h;
}

function flipwork_redact( $size = '', $label = 'verborgen' ) {
	return '<span class="redact' . ( $size ? ' redact--' . esc_attr( $size ) : '' ) . '" role="img" aria-label="' . esc_attr( $label ) . '"></span>';
}

/** Lijst met tools als labels. */
function flipwork_tools_html( $tools ) {
	if ( is_string( $tools ) ) {
		$tools = array_filter( array_map( 'trim', explode( ',', $tools ) ) );
	}
	if ( ! $tools ) {
		return '';
	}
	$out = '<div class="tools">';
	foreach ( $tools as $t ) {
		$out .= '<span class="tool">' . esc_html( $t ) . '</span>';
	}
	return $out . '</div>';
}

/**
 * Klein rond knopje om een animatie te pauzeren: een pauze-icoon, en een play-icoon zodra de animatie stilstaat.
 * De naam voor schermlezers wisselt mee (home.js zet de tekst bij elke klik).
 *
 * @param string $extra  Extra klassen.
 * @param string $attr   Data-attribuut waar home.js op let, zoals data-band-pauze.
 * @param string $wat    Wat er beweegt, voor de naam: 'de animatie' of 'de lopende band'.
 */
function flipwork_pauzeknop( $extra, $attr, $wat = 'de animatie' ) {
	$pauze = 'Pauzeer ' . $wat;
	$speel = 'Speel ' . $wat . ' af';
	return '<button type="button" class="rond-pauze' . ( $extra ? ' ' . esc_attr( $extra ) : '' ) . '" ' . esc_attr( $attr ) . ' data-staat="speelt" aria-label="' . esc_attr( $pauze ) . '" title="' . esc_attr( $pauze ) . '" data-label-pauze="' . esc_attr( $pauze ) . '" data-label-speel="' . esc_attr( $speel ) . '">'
		. '<svg class="i-pauze" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><rect x="3.5" y="2.5" width="3" height="11" rx="1"/><rect x="9.5" y="2.5" width="3" height="11" rx="1"/></svg>'
		. '<svg class="i-speel" width="16" height="16" viewBox="0 0 16 16" aria-hidden="true" focusable="false"><path d="M5 2.8v10.4a.8.8 0 0 0 1.2.7l8.3-5.2a.8.8 0 0 0 0-1.4L6.2 2.1A.8.8 0 0 0 5 2.8z"/></svg>'
		. '</button>';
}
