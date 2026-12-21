<?php
/**
 * Contactgegevens in vrije tekst tegenhouden.
 *
 * Bedrijven mogen een e-mailadres, telefoonnummer of LinkedIn-link pas zien na het ja van de kandidaat.
 * Typt iemand die toch in een tekstveld dat iedereen ziet ("Over mij", werkervaring, projecten, een
 * "Ja, maar..."-bericht), dan:
 *  - halen we ze weg bij het opslaan en vervangen ze door "[contactgegevens verwijderd]", met een melding;
 *  - tonen we ze nooit aan anderen, ook niet bij profielen die al eerder zo zijn opgeslagen;
 *  - ziet een beheerder onder Kandidaten > Contactgegevens-check welke bestaande profielen het betreft,
 *    en kan die ze in één keer opschonen.
 */

defined( 'ABSPATH' ) || exit;

define( 'FLIPWORK_CONTACT_WEG', '[contactgegevens verwijderd]' );

/** De patronen: e-mail (ook "naam at domein punt nl"), Nederlandse en internationale telefoonnummers, LinkedIn en WhatsApp-links. */
function flipwork_contact_patronen() {
	return array(
		'email'    => '/[a-z0-9._%+\-]+\s*(?:@|\(at\)|\[at\]|\{at\}|\s(?:at|apenstaartje)\s)\s*[a-z0-9\-]+(?:\s*(?:\.|\(dot\)|\[dot\]|\s(?:dot|punt)\s)\s*[a-z0-9\-]+)*\s*(?:\.|\(dot\)|\[dot\]|\s(?:dot|punt)\s)\s*[a-z]{2,}\b/iu',
		'telefoon' => '/(?<![\d\w])(?:(?:\+|00)\s?\d{2}[\s.\-]?(?:\(0\)[\s.\-]?)?[1-9](?:[\s.\-]{0,3}\d){7,9}|0[1-9](?:[\s.\-\/]{0,3}\d){8})(?!\d)/u',
		'link'     => '#(?:https?://)?(?:[a-z]{2,3}\.)?(?:linkedin\.com/in|wa\.me|api\.whatsapp\.com|t\.me)/[^\s,;)]*#iu',
	);
}

/** Staan er contactgegevens in deze tekst? */
function flipwork_heeft_contact( $tekst ) {
	$tekst = (string) $tekst;
	if ( '' === trim( $tekst ) ) {
		return false;
	}
	foreach ( flipwork_contact_patronen() as $p ) {
		if ( preg_match( $p, $tekst ) ) {
			return true;
		}
	}
	return false;
}

/** Contactgegevens vervangen door "[contactgegevens verwijderd]". */
function flipwork_zonder_contact( $tekst ) {
	if ( ! is_string( $tekst ) || '' === $tekst ) {
		return $tekst;
	}
	foreach ( flipwork_contact_patronen() as $p ) {
		$tekst = (string) preg_replace( $p, FLIPWORK_CONTACT_WEG, $tekst );
	}
	return $tekst;
}

/** Hetzelfde voor een lijst (werkervaring, projecten), behalve de sleutels die pas na een ja zichtbaar zijn. */
function flipwork_zonder_contact_lijst( $lijst, $prive = array( 'werkgever', 'klant', 'link' ) ) {
	if ( ! is_array( $lijst ) ) {
		return flipwork_zonder_contact( $lijst );
	}
	foreach ( $lijst as $k => $v ) {
		if ( in_array( $k, $prive, true ) ) {
			continue;
		}
		$lijst[ $k ] = is_array( $v ) ? flipwork_zonder_contact_lijst( $v, $prive ) : flipwork_zonder_contact( $v );
	}
	return $lijst;
}

/** De velden van een kandidaat die iedereen ziet en waar vrije tekst in kan. */
function flipwork_contact_velden() {
	return array( 'functietitel', 'samenvatting', 'regio', 'opleiding', 'uren', 'werkervaring', 'projecten' );
}

/**
 * Een profiel nalopen. Geeft de labels terug van de velden waar contactgegevens in staan.
 * $k is het resultaat van flipwork_kandidaat() of een array met dezelfde sleutels.
 */
function flipwork_contact_in_profiel( $k ) {
	$labels = array(
		'functietitel' => 'Functietitel',
		'samenvatting' => 'Over mij',
		'regio'        => 'Woonplaats of regio',
		'opleiding'    => 'Opleiding',
		'uren'         => 'Uren',
		'werkervaring' => 'Werkervaring',
		'projecten'    => 'Projecten',
		'tools'        => 'Vaardigheden',
	);
	$gevonden = array();
	foreach ( $labels as $veld => $label ) {
		if ( ! isset( $k[ $veld ] ) ) {
			continue;
		}
		$waarde = $k[ $veld ];
		if ( is_array( $waarde ) ) {
			$waarde = wp_json_encode( 'tools' === $veld ? $waarde : flipwork_contact_openbaar_deel( $waarde ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		}
		if ( flipwork_heeft_contact( $waarde ) ) {
			$gevonden[] = $label;
		}
	}
	return $gevonden;
}

/** Alleen het openbare deel van een lijst (zonder werkgever, klant en link). */
function flipwork_contact_openbaar_deel( $lijst ) {
	$uit = array();
	foreach ( (array) $lijst as $k => $v ) {
		if ( in_array( $k, array( 'werkgever', 'klant', 'link' ), true ) ) {
			continue;
		}
		$uit[ $k ] = is_array( $v ) ? flipwork_contact_openbaar_deel( $v ) : $v;
	}
	return $uit;
}

/**
 * Een profiel opschonen in de database. Geeft de labels terug van de velden die zijn aangepast.
 */
function flipwork_contact_opschonen( $kandidaat_id ) {
	$kandidaat_id = (int) $kandidaat_id;
	$aangepast    = array();
	$labels       = array(
		'functietitel' => 'Functietitel',
		'samenvatting' => 'Over mij',
		'regio'        => 'Woonplaats of regio',
		'opleiding'    => 'Opleiding',
		'uren'         => 'Uren',
		'werkervaring' => 'Werkervaring',
		'projecten'    => 'Projecten',
	);
	foreach ( $labels as $veld => $label ) {
		$oud = get_post_meta( $kandidaat_id, $veld, true );
		if ( '' === $oud || null === $oud ) {
			continue;
		}
		$nieuw = is_array( $oud ) ? flipwork_zonder_contact_lijst( $oud ) : flipwork_zonder_contact( (string) $oud );
		if ( $nieuw !== $oud ) {
			update_post_meta( $kandidaat_id, $veld, $nieuw );
			$aangepast[] = $label;
		}
	}
	// Vaardigheden met contactgegevens in de naam: loskoppelen van dit profiel.
	$termen = wp_get_object_terms( $kandidaat_id, 'vaardigheid' );
	if ( ! is_wp_error( $termen ) ) {
		$houden = array();
		$weg    = false;
		foreach ( $termen as $t ) {
			if ( flipwork_heeft_contact( $t->name ) ) {
				$weg = true;
			} else {
				$houden[] = (int) $t->term_id;
			}
		}
		if ( $weg ) {
			wp_set_object_terms( $kandidaat_id, $houden, 'vaardigheid' );
			$aangepast[] = 'Vaardigheden';
		}
	}
	return $aangepast;
}

/** Bestaande profielen met contactgegevens in een openbaar veld. Geeft een lijst van ID => labels. */
function flipwork_contact_scan() {
	$ids = get_posts(
		array(
			'post_type'      => 'kandidaat',
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	$uit = array();
	foreach ( $ids as $id ) {
		$k = array();
		foreach ( flipwork_contact_velden() as $veld ) {
			$k[ $veld ] = get_post_meta( $id, $veld, true );
		}
		$k['tools'] = flipwork_term_names( $id, 'vaardigheid' );
		$labels     = flipwork_contact_in_profiel( $k );
		if ( $labels ) {
			$uit[ (int) $id ] = $labels;
		}
	}
	return $uit;
}

/* ---------- wp-admin: Kandidaten > Contactgegevens-check ---------- */

add_action(
	'admin_menu',
	function () {
		add_submenu_page( 'edit.php?post_type=kandidaat', 'Contactgegevens-check', 'Contactgegevens-check', 'manage_options', 'flipwork-contactcheck', 'flipwork_contactcheck_pagina' );
	},
	30
);

add_action(
	'admin_post_flipwork_contact_opschonen',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Geen toegang.' );
		}
		check_admin_referer( 'flipwork_contact_opschonen' );
		$n = 0;
		foreach ( array_keys( flipwork_contact_scan() ) as $id ) {
			if ( flipwork_contact_opschonen( $id ) ) {
				++$n;
			}
		}
		wp_safe_redirect( admin_url( 'edit.php?post_type=kandidaat&page=flipwork-contactcheck&opgeschoond=' . $n ) );
		exit;
	}
);

function flipwork_contactcheck_pagina() {
	$lijst = flipwork_contact_scan();
	echo '<div class="wrap"><h1>Contactgegevens-check</h1>';
	if ( isset( $_GET['opgeschoond'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success"><p>' . (int) $_GET['opgeschoond'] . ' profiel(en) opgeschoond.</p></div>'; // phpcs:ignore WordPress.Security.NonceVerification
	}
	echo '<p>Profielen waarin een e-mailadres, telefoonnummer of LinkedIn-link staat in een veld dat bedrijven zien vóór het ja van de kandidaat. Bedrijven zien die gegevens al niet meer: de plugin verbergt ze bij het tonen. Met opschonen haal je ze ook uit de database. Nieuwe profielen worden bij het opslaan vanzelf opgeschoond.</p>';
	if ( ! $lijst ) {
		echo '<p><strong>Geen profielen gevonden. Alles in orde.</strong></p></div>';
		return;
	}
	echo '<table class="widefat striped" style="max-width:800px"><thead><tr><th>Profiel</th><th>Velden</th></tr></thead><tbody>';
	foreach ( $lijst as $id => $labels ) {
		echo '<tr><td><a href="' . esc_url( get_edit_post_link( $id ) ) . '">' . esc_html( flipwork_code( $id ) . ' · ' . get_the_title( $id ) ) . '</a></td><td>' . esc_html( implode( ', ', $labels ) ) . '</td></tr>';
	}
	echo '</tbody></table>';
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" style="margin-top:16px"><input type="hidden" name="action" value="flipwork_contact_opschonen">';
	wp_nonce_field( 'flipwork_contact_opschonen' );
	echo '<button type="submit" class="button button-primary">Alle ' . count( $lijst ) . ' profielen opschonen</button> <span class="description">Vervangt de gegevens door "' . esc_html( FLIPWORK_CONTACT_WEG ) . '". Dit kan niet ongedaan worden.</span></form></div>';
}

/** Melding op het dashboard als er profielen zijn met contactgegevens. Eén keer per uur opnieuw geteld. */
add_action(
	'admin_notices',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$scherm = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $scherm || ! in_array( $scherm->id, array( 'dashboard', 'edit-kandidaat' ), true ) ) {
			return;
		}
		$n = get_transient( 'flipwork_contact_scan_n' );
		if ( false === $n ) {
			$n = count( flipwork_contact_scan() );
			set_transient( 'flipwork_contact_scan_n', $n, HOUR_IN_SECONDS );
		}
		if ( $n ) {
			echo '<div class="notice notice-warning"><p>' . (int) $n . ' kandidaatprofiel(en) bevatten contactgegevens in een openbaar veld. Bedrijven zien ze niet, maar <a href="' . esc_url( admin_url( 'edit.php?post_type=kandidaat&page=flipwork-contactcheck' ) ) . '">schoon ze op</a>.</p></div>';
		}
	}
);

add_action(
	'updated_post_meta',
	function ( $meta_id, $post_id ) {
		if ( 'kandidaat' === get_post_type( $post_id ) ) {
			delete_transient( 'flipwork_contact_scan_n' );
		}
	},
	10,
	2
);
