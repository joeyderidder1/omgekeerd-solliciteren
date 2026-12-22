<?php
/**
 * Contactgegevens in vrije tekst tegenhouden.
 *
 * Bedrijven mogen een e-mailadres, telefoonnummer, website of social-medianaam pas zien na het ja van de kandidaat.
 * Typt iemand die toch in een tekstveld dat iedereen ziet ("Over mij", werkervaring, projecten, een
 * "Ja, maar..."-bericht), dan:
 *  - halen we ze weg bij het opslaan en vervangen ze door "[contactgegevens verwijderd]", met een melding;
 *  - tonen we ze nooit aan anderen, ook niet bij profielen die al eerder zo zijn opgeslagen;
 *  - ziet een beheerder onder Kandidaten > Contactgegevens-check welke bestaande profielen het betreft,
 *    en kan die ze in één keer opschonen.
 */

defined( 'ABSPATH' ) || exit;

define( 'FLIPWORK_CONTACT_WEG', '[contactgegevens verwijderd]' );

/**
 * De patronen. Ze draaien op een "genormaliseerde" kopie van de tekst (zie flipwork_contact_normaal):
 * cijfers in woorden ("nul zes een twee") zijn daar al cijfers en een letter O naast een cijfer is een nul.
 *  - email:    naam@domein.nl, ook "naam at domein punt nl", "[at]" en "(dot)";
 *  - email_los: e-mail met losse letters, "j a n @ g m a i l . c o m";
 *  - email_dienst: "jan at gmail", "gmail: jandevries";
 *  - handle:   @jandevries (Instagram, TikTok, X enzovoort);
 *  - social:   "insta: jandevries", "tiktok = jan.devries";
 *  - link:     http(s)://..., www...., en kale domeinen als jandevries.nl of linkedin.com/in/jan.
 * Telefoonnummers zoeken we apart (flipwork_contact_telefoon_spans), omdat daar geteld moet worden.
 */
function flipwork_contact_patronen() {
	$tld = 'nl|com|be|eu|net|org|io|dev|me|info|online|site|app|nu|de|co|uk|biz|tv|link|page|xyz|shop|design|studio|agency|email|website';
	return array(
		'email'        => '/[a-z0-9._%+\-]+\s*(?:@|\(at\)|\[at\]|\{at\}|\s(?:at|apenstaartje)\s)\s*[a-z0-9\-]+(?:\s*(?:\.|\(dot\)|\[dot\]|\s(?:dot|punt)\s)\s*[a-z0-9\-]+)*\s*(?:\.|\(dot\)|\[dot\]|\s(?:dot|punt)\s)\s*[a-z]{2,}\b/iu',
		'email_los'    => '/(?<![a-z0-9])(?:[a-z0-9._\-]\s){2,}[a-z0-9]?\s*(?:@|\(at\)|\[at\])\s*(?:[a-z0-9\-]\s?){2,40}?\s*(?:\.|\s(?:punt|dot)\s)\s*(?:[a-z]\s?){2,4}(?![a-z])/iu',
		'email_dienst' => '/(?:[a-z0-9._%+\-]+\s*(?:@|\(at\)|\[at\]|\s(?:at|apenstaartje)\s)\s*(?:gmail|g-mail|hotmail|outlook|icloud|yahoo|ziggo|kpnmail|kpnplanet|live|msn|proton(?:mail)?)\b|\b(?:gmail|g-mail|hotmail|outlook|icloud|yahoo|proton(?:mail)?)\s*[:=]\s*[a-z0-9._%+\-]{3,})/iu',
		'handle'       => '/(?<![\w.@])@[a-z0-9_](?:[a-z0-9_.]{1,29})/iu',
		'social'       => '/\b(?:instagram|insta|ig|tiktok|snapchat|snap|facebook|fb|twitter|x|telegram|signal|whatsapp|threads|bluesky|discord|github|youtube|linkedin|skype)\s*[:=]\s*@?[a-z0-9_.\-\/]{2,60}(?:\s+(?-i:[A-Z][\p{L}\-]*|van|de|der|den|ter|ten|het)){0,4}/iu',
		'link'         => '#(?:\bhttps?://|\bwww\.)[^\s,;)<>"]+|(?<![\w.@/\-])(?!(?:asp|vb|ado)\.net\b)[a-z0-9][a-z0-9\-]{0,62}(?:\.[a-z0-9\-]{1,63})*\.(?:' . $tld . ')(?![\w\-])(?:/[^\s,;)<>"]*)?#iu',
	);
}

/** Getallen in woorden die we in een telefoonnummer tegenkomen. */
function flipwork_contact_getalwoorden() {
	return array(
		'nul'   => '0', 'één' => '1', 'een' => '1', 'twee' => '2', 'drie' => '3', 'vier' => '4', 'vijf' => '5',
		'zes'   => '6', 'zeven' => '7', 'acht' => '8', 'negen' => '9',
		'zero'  => '0', 'one' => '1', 'two' => '2', 'three' => '3', 'four' => '4', 'five' => '5',
		'six'   => '6', 'seven' => '7', 'eight' => '8', 'nine' => '9',
	);
}

/**
 * Een kopie van de tekst om in te zoeken, plus per teken van die kopie waar het in de echte tekst staat.
 * Getalwoorden worden één cijfer, een O of o naast een cijfer wordt een 0, een l of I naast een cijfer een 1.
 * Geeft array( kopie, lijst van array( begin, eind ) in tekens van de echte tekst ).
 */
function flipwork_contact_normaal( $tekst ) {
	$tekens = preg_split( '//u', $tekst, -1, PREG_SPLIT_NO_EMPTY );
	if ( ! is_array( $tekens ) ) {
		return array( $tekst, array() );
	}
	$n      = count( $tekens );
	$laag   = array_map( 'mb_strtolower', $tekens );
	$woorden = flipwork_contact_getalwoorden();
	$is_letter = function ( $i ) use ( $tekens, $n ) {
		return $i >= 0 && $i < $n && preg_match( '/\p{L}/u', $tekens[ $i ] );
	};
	$is_cijfer = function ( $i ) use ( $tekens, $n ) {
		return $i >= 0 && $i < $n && ctype_digit( $tekens[ $i ] );
	};
	$uit  = array();
	$map  = array();
	$i    = 0;
	while ( $i < $n ) {
		$gevonden = false;
		if ( ! $is_letter( $i - 1 ) && $is_letter( $i ) ) {
			foreach ( $woorden as $woord => $cijfer ) {
				$len = mb_strlen( $woord );
				if ( implode( '', array_slice( $laag, $i, $len ) ) === $woord && ! $is_letter( $i + $len ) ) {
					$uit[]    = $cijfer;
					$map[]    = array( $i, $i + $len );
					$i       += $len;
					$gevonden = true;
					break;
				}
			}
		}
		if ( $gevonden ) {
			continue;
		}
		$t = $tekens[ $i ];
		if ( ( $is_cijfer( $i - 1 ) || $is_cijfer( $i + 1 ) ) && in_array( $t, array( 'O', 'o' ), true ) ) {
			$t = '0';
		} elseif ( ( $is_cijfer( $i - 1 ) || $is_cijfer( $i + 1 ) ) && in_array( $t, array( 'l', 'I' ), true ) ) {
			$t = '1';
		}
		$uit[] = $t;
		$map[] = array( $i, $i + 1 );
		++$i;
	}
	return array( implode( '', $uit ), $map );
}

/**
 * Telefoonnummers in de genormaliseerde tekst. Geeft een lijst van array( begin, eind ) in bytes.
 * We pakken elke reeks cijfers (met spaties, punten, streepjes, schuine strepen of haakjes ertussen) en tellen:
 *  - begint met + of 00 en minstens 10 cijfers: internationaal nummer;
 *  - begint met 0 en minstens 9 cijfers: Nederlands nummer (ook als er een cijfer ontbreekt, zoals "06 1876045");
 *  - begint met 316 of 3197 en minstens 11 cijfers: nummer zonder + (zoals in WhatsApp-links).
 * Datums ("01-02-2023") tellen niet mee, zodat "01-02-2023 - 01-03-2024" geen telefoonnummer wordt.
 */
function flipwork_contact_telefoon_spans( $kopie ) {
	// Datums onschadelijk maken, met precies evenveel tekens zodat de posities kloppen.
	$kopie = (string) preg_replace_callback(
		'/(?<!\d)\d{1,2}\s?[\-\/.]\s?\d{1,2}\s?[\-\/.]\s?(?:19|20)\d{2}(?!\d)/u',
		function ( $m ) {
			return str_repeat( 'D', strlen( $m[0] ) );
		},
		$kopie
	);
	$spans = array();
	if ( ! preg_match_all( '/(?<![\w+])(?:\+\s?)?\d(?:[\s.\-\/()\x{2013}]{0,3}\d)*/u', $kopie, $m, PREG_OFFSET_CAPTURE ) ) {
		return $spans;
	}
	foreach ( $m[0] as $hit ) {
		$cijfers = preg_replace( '/\D/', '', $hit[0] );
		$aantal  = strlen( $cijfers );
		$plus    = '+' === $hit[0][0];
		$telefoon = ( $plus && $aantal >= 10 )
			|| ( ! $plus && '0' === $cijfers[0] && $aantal >= 9 )
			|| ( ! $plus && ( 0 === strpos( $cijfers, '316' ) || 0 === strpos( $cijfers, '3197' ) ) && $aantal >= 11 );
		if ( $telefoon ) {
			$spans[] = array( $hit[1], $hit[1] + strlen( $hit[0] ) );
		}
	}
	return $spans;
}

/**
 * Alle stukken met contactgegevens, als lijst van array( begin, eind ) in tekens van de echte tekst,
 * gesorteerd en samengevoegd waar ze elkaar raken.
 */
function flipwork_contact_stukken( $tekst ) {
	list( $kopie, $map ) = flipwork_contact_normaal( $tekst );
	if ( ! $map ) {
		return array();
	}
	$bytes = flipwork_contact_telefoon_spans( $kopie );
	foreach ( flipwork_contact_patronen() as $p ) {
		if ( preg_match_all( $p, $kopie, $m, PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m[0] as $hit ) {
				$bytes[] = array( $hit[1], $hit[1] + strlen( $hit[0] ) );
			}
		}
	}
	$stukken = array();
	foreach ( $bytes as $b ) {
		$van = mb_strlen( substr( $kopie, 0, $b[0] ) );
		$tot = mb_strlen( substr( $kopie, 0, $b[1] ) );
		if ( $tot <= $van ) {
			continue;
		}
		$stukken[] = array( $map[ $van ][0], $map[ $tot - 1 ][1] );
	}
	usort(
		$stukken,
		function ( $a, $b ) {
			return $a[0] - $b[0];
		}
	);
	$samen = array();
	foreach ( $stukken as $s ) {
		$laatste = count( $samen ) - 1;
		if ( $laatste >= 0 && $s[0] <= $samen[ $laatste ][1] ) {
			$samen[ $laatste ][1] = max( $samen[ $laatste ][1], $s[1] );
		} else {
			$samen[] = $s;
		}
	}
	return $samen;
}

/** Staan er contactgegevens in deze tekst? */
function flipwork_heeft_contact( $tekst ) {
	$tekst = (string) $tekst;
	if ( '' === trim( $tekst ) ) {
		return false;
	}
	return (bool) flipwork_contact_stukken( $tekst );
}

/** Contactgegevens vervangen door "[contactgegevens verwijderd]". */
function flipwork_zonder_contact( $tekst ) {
	if ( ! is_string( $tekst ) || '' === trim( $tekst ) ) {
		return $tekst;
	}
	$stukken = flipwork_contact_stukken( $tekst );
	if ( ! $stukken ) {
		return $tekst;
	}
	$tekens = preg_split( '//u', $tekst, -1, PREG_SPLIT_NO_EMPTY );
	foreach ( array_reverse( $stukken ) as $s ) {
		array_splice( $tekens, $s[0], $s[1] - $s[0], array( FLIPWORK_CONTACT_WEG ) );
	}
	return implode( '', $tekens );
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
	echo '<p>Profielen waarin een e-mailadres, telefoonnummer, website of social-medianaam staat (ook in woorden, zoals "nul zes een twee") in een veld dat bedrijven zien vóór het ja van de kandidaat. Bedrijven zien die gegevens al niet meer: de plugin verbergt ze bij het tonen. Met opschonen haal je ze ook uit de database. Nieuwe profielen worden bij het opslaan vanzelf opgeschoond.</p>';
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
