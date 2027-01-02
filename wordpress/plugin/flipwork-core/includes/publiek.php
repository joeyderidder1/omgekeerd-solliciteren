<?php
/**
 * Openbaar kandidatenoverzicht: bezoekers zonder account zien een paar anonieme kaarten.
 *
 * Wat er WEL op een kaart staat: vakgebied, functie (uit de vaste lijst, nooit de vrije functietitel),
 * provincie of landsdeel, ervaring in een band (bijvoorbeeld "5 tot 10 jaar"), maximaal drie
 * vaardigheden die veel kandidaten delen, en beschikbaarheid.
 *
 * Wat er NOOIT op staat of in de HTML zit: naam, initialen, werkgevers, salaris, vrije tekst (samenvatting,
 * projecten, woonplaats) of exacte getallen. Geen REST- of AJAX-uitvoer, en de lijst staat niet in de REST API.
 *
 * Openbaar profiel (apart aan te zetten, Instellingen > Flipwork > Profielen openen, standaard uit): kandidaten
 * die daar ook zelf apart voor kozen, krijgen een kaart met een link naar hun profiel. Bezoekers zien daar de
 * publieke weergave zoals bedrijven die zien, maar strenger: geen naam, profielcode, werkgevers, klanten,
 * contactgegevens of cv, geen salaris, ervaring als band en regio alleen als provincie. Zonder die toestemming
 * blijft de kaart zonder link, ID of URL.
 *
 * Herleidbaarheid:
 * - Alleen kandidaten die er zelf voor kiezen (Mijn profiel > Openbaar overzicht). Standaard uit.
 * - k-anonimiteit: elke combinatie van (functie of vakgebied) + (provincie of landsdeel) + ervaringsband
 *   die op een kaart staat, geldt voor minstens k kandidaten in het overzicht (Instellingen > Flipwork,
 *   standaard 3). Is een combinatie zeldzamer, dan tonen we hem globaler; lukt dat niet, dan niet.
 * - Vaardigheden alleen als minstens k kandidaten in het overzicht ze hebben.
 *
 * Tegen scrapen: 12 per pagina, maximaal een paar pagina's, een volgorde die per dag wisselt (niet op
 * aanmelddatum), en een teller per IP-adres (als hash, zie beveiliging.php).
 */

defined( 'ABSPATH' ) || exit;

/** Staat het openbare overzicht aan? (Instellingen > Flipwork) */
function flipwork_publiek_aan() {
	return (bool) get_option( 'flipwork_publiek_aan', 1 );
}

/**
 * Mogen bezoekers ook het openbare profiel openen? (Instellingen > Flipwork, standaard uit.)
 * Alleen van kandidaten die daar zelf apart toestemming voor gaven, zie flipwork_publiek_profiel_mag().
 */
function flipwork_publiek_profielen_aan() {
	return flipwork_publiek_aan() && ( flipwork_publiek_alle() || (bool) get_option( 'flipwork_publiek_profielen', 0 ) );
}

/**
 * Eén vinkje voor een openbaar profiel? (Instellingen > Flipwork > Wie staat erin.) Dan kiest de kandidaat bij
 * Mijn profiel met één vinkje voor kaart én profiel samen (de strenge weergave zonder naam, code, werkgevers,
 * klanten, contact, cv en salaris). Omdat het profiel zelf dan toch openbaar is, worden de kaarten niet meer
 * veralgemeend (k = 1). Tot 4.14 stond hiermee iedereen die online stond openbaar, zonder eigen keuze; sinds
 * 4.14 is het altijd de keuze van de kandidaat, standaard uit (testfeedback: openbare profielen).
 */
function flipwork_publiek_alle() {
	return flipwork_publiek_aan() && (bool) get_option( 'flipwork_publiek_alle', 0 );
}

/**
 * Mag dit profiel zonder account bekeken worden? Alle voorwaarden van het overzicht (online, toestemming,
 * niet verborgen door beheer, actueel) plus een aparte toestemming voor het openbare profiel.
 * Op de blokkeerlijst van de kandidaat staan helpt niet: wie is ingelogd als zo'n bedrijf, ziet het niet.
 */
function flipwork_publiek_profiel_mag( $id ) {
	$id = (int) $id;
	if ( ! $id || ! flipwork_publiek_profielen_aan() || 'kandidaat' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		return false;
	}
	if ( ! get_post_meta( $id, 'profiel_zichtbaar', true ) || flipwork_beheer_verborgen( $id ) ) {
		return false;
	}
	// Altijd de eigen keuze van de kandidaat (sinds 4.14 ook als Instellingen > Wie staat erin aanstaat).
	if ( ! get_post_meta( $id, 'publiek_overzicht', true ) || ! get_post_meta( $id, 'publiek_profiel', true ) ) {
		return false;
	}
	$dagen = (int) get_option( 'flipwork_actueel_dagen', 0 );
	if ( $dagen > 0 && (int) get_post_meta( $id, 'bevestigd_op', true ) < time() - $dagen * DAY_IN_SECONDS ) {
		return false;
	}
	if ( is_user_logged_in() && in_array( $id, flipwork_blocked_kandidaat_ids(), true ) ) {
		return false;
	}
	return true;
}

/**
 * Bekijkt de huidige bezoeker dit profiel via de openbare weergave? Dus niet de kandidaat zelf, geen beheerder,
 * geen goedgekeurde werkgever en geen bedrijf waar de kandidaat ja op zei.
 */
function flipwork_publiek_profiel_weergave( $id ) {
	if ( flipwork_in_editor() || flipwork_is_beheerder() || flipwork_can_search() || flipwork_has_contact_access( $id ) ) {
		return false;
	}
	return ! ( is_user_logged_in() && (int) get_post_field( 'post_author', $id ) === get_current_user_id() );
}

/** Minimale groepsgrootte (k). */
function flipwork_publiek_k() {
	if ( flipwork_publiek_alle() ) {
		return 1;
	}
	return max( 2, min( 20, (int) get_option( 'flipwork_publiek_k', 3 ) ) );
}

function flipwork_publiek_per_pagina() {
	return 12;
}

/** Maximaal aantal pagina's dat een bezoeker kan doorbladeren. */
function flipwork_publiek_max_paginas() {
	return max( 1, min( 10, (int) get_option( 'flipwork_publiek_paginas', 3 ) ) );
}

/** Provincie => landsdeel. */
function flipwork_landsdeel( $provincie_slug ) {
	$map = array(
		'groningen'     => 'Noord-Nederland',
		'friesland'     => 'Noord-Nederland',
		'drenthe'       => 'Noord-Nederland',
		'overijssel'    => 'Oost-Nederland',
		'gelderland'    => 'Oost-Nederland',
		'flevoland'     => 'Oost-Nederland',
		'noord-holland' => 'West-Nederland',
		'zuid-holland'  => 'West-Nederland',
		'utrecht'       => 'West-Nederland',
		'noord-brabant' => 'Zuid-Nederland',
		'limburg'       => 'Zuid-Nederland',
		'zeeland'       => 'Zuid-Nederland',
	);
	return isset( $map[ $provincie_slug ] ) ? $map[ $provincie_slug ] : 'Nederland';
}

/** Ervaring als band, nooit het exacte aantal jaren. */
function flipwork_ervaring_band( $jaren ) {
	$jaren = (int) $jaren;
	if ( $jaren < 2 ) {
		return 'Tot 2 jaar ervaring';
	}
	if ( $jaren < 5 ) {
		return '2 tot 5 jaar ervaring';
	}
	if ( $jaren < 10 ) {
		return '5 tot 10 jaar ervaring';
	}
	return 'Meer dan 10 jaar ervaring';
}

function flipwork_publiek_beschikbaar( $waarde ) {
	$map = array(
		'direct'      => 'Binnen een maand beschikbaar',
		'1_maand'     => 'Binnen een maand beschikbaar',
		'2_3_maanden' => 'Binnen drie maanden beschikbaar',
		'in_overleg'  => 'Open voor een goed aanbod',
	);
	return isset( $map[ $waarde ] ) ? $map[ $waarde ] : '';
}

/** Kandidaten die meedoen: online, toestemming gegeven, niet verborgen door beheer, actueel. */
function flipwork_publiek_ids() {
	$meta = array(
		'relation' => 'AND',
		array( 'key' => 'profiel_zichtbaar', 'value' => '1' ),
		array( 'key' => 'beheer_verborgen', 'compare' => 'NOT EXISTS' ),
	);
	// Alleen wie er zelf voor koos (sinds 4.14 ook in de stand met één vinkje).
	$meta[] = array( 'key' => 'publiek_overzicht', 'value' => '1' );
	$dagen = (int) get_option( 'flipwork_actueel_dagen', 0 );
	if ( $dagen > 0 ) {
		$meta[] = array( 'key' => 'bevestigd_op', 'value' => time() - $dagen * DAY_IN_SECONDS, 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	return array_map(
		'intval',
		get_posts(
			array(
				'post_type'      => 'kandidaat',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => $meta, // phpcs:ignore WordPress.DB.SlowDBQuery
				'no_found_rows'  => true,
			)
		)
	);
}

/** De ruwe kenmerken van één kandidaat (alleen gegevens uit vaste lijsten). */
function flipwork_publiek_kenmerken( $id ) {
	$functie = 0;
	foreach ( flipwork_term_ids( $id, 'specialisme' ) as $tid ) {
		if ( flipwork_vakgebied_van( $tid ) !== (int) $tid ) {
			$functie = (int) $tid;
			break;
		}
	}
	if ( ! $functie ) {
		return null;
	}
	$vak  = flipwork_vakgebied_van( $functie );
	$fterm = get_term( $functie, 'specialisme' );
	$vterm = get_term( $vak, 'specialisme' );
	if ( ! $fterm || is_wp_error( $fterm ) || ! $vterm || is_wp_error( $vterm ) ) {
		return null;
	}
	$prov = get_the_terms( $id, 'provincie' );
	$prov = ( $prov && ! is_wp_error( $prov ) ) ? $prov[0] : null;
	$tools = get_the_terms( $id, 'vaardigheid' );
	return array(
		'id'       => (int) $id,
		'functie'  => $fterm->name,
		'vak'      => $vterm->name,
		'vak_slug' => $vterm->slug,
		'prov'     => $prov ? $prov->name : '',
		'deel'     => $prov ? flipwork_landsdeel( $prov->slug ) : '',
		'band'     => flipwork_ervaring_band( get_post_meta( $id, 'ervaring_jaren', true ) ),
		'besch'    => flipwork_publiek_beschikbaar( (string) get_post_meta( $id, 'beschikbaarheid', true ) ),
		'tools'    => ( $tools && ! is_wp_error( $tools ) ) ? wp_list_pluck( $tools, 'name' ) : array(),
	);
}

/**
 * Alle kaarten, al veralgemeend. Bewaard in een transient (5 minuten, en geleegd zodra een profiel
 * verandert). Bevat intern het ID (voor de blokkeerlijst), dat nooit in de HTML komt.
 */
function flipwork_publiek_kaarten() {
	$cache = get_transient( 'flipwork_publiek_kaarten' );
	if ( is_array( $cache ) ) {
		return $cache;
	}
	$k     = flipwork_publiek_k();
	$ruw   = array_values( array_filter( array_map( 'flipwork_publiek_kenmerken', flipwork_publiek_ids() ) ) );
	$tel   = array();
	$tools = array();
	$niveaus = flipwork_publiek_niveaus();
	foreach ( $ruw as $r ) {
		foreach ( $niveaus as $n => $fn ) {
			$sleutel = $n . '|' . implode( '|', $fn( $r ) );
			$tel[ $sleutel ] = ( isset( $tel[ $sleutel ] ) ? $tel[ $sleutel ] : 0 ) + 1;
		}
		foreach ( array_unique( $r['tools'] ) as $t ) {
			$tools[ $t ] = ( isset( $tools[ $t ] ) ? $tools[ $t ] : 0 ) + 1;
		}
	}
	// Eerste keuze: het preciezeste niveau waarop de groep groot genoeg is.
	$niveau = array();
	foreach ( $ruw as $i => $r ) {
		$niveau[ $i ] = 5; // 5 = niet tonen
		foreach ( $niveaus as $n => $fn ) {
			if ( $tel[ $n . '|' . implode( '|', $fn( $r ) ) ] >= $k ) {
				$niveau[ $i ] = $n;
				break;
			}
		}
	}
	// Daarna: elke kaart die je echt ziet, moet minstens k keer precies zo voorkomen. Anders kun je een
	// globale kaart "terugrekenen" door de preciezere kaarten ernaast af te trekken. Te kleine groepen gaan
	// een niveau omhoog, tot alles klopt (of de kaart verdwijnt).
	do {
		$gewijzigd = false;
		$label     = array();
		foreach ( $ruw as $i => $r ) {
			if ( $niveau[ $i ] <= 4 ) {
				$sleutel           = implode( '|', $niveaus[ $niveau[ $i ] ]( $r ) );
				$label[ $sleutel ] = ( isset( $label[ $sleutel ] ) ? $label[ $sleutel ] : 0 ) + 1;
			}
		}
		foreach ( $ruw as $i => $r ) {
			if ( $niveau[ $i ] <= 4 && $label[ implode( '|', $niveaus[ $niveau[ $i ] ]( $r ) ) ] < $k ) {
				++$niveau[ $i ];
				$gewijzigd = true;
			}
		}
	} while ( $gewijzigd );

	$kaarten = array();
	foreach ( $ruw as $i => $r ) {
		if ( $niveau[ $i ] > 4 ) {
			continue;
		}
		$waarden = $niveaus[ $niveau[ $i ] ]( $r );
		// Vaardigheden: alleen die veel voorkomen, de meest gedeelde eerst, maximaal drie.
		$mijn = array_values( array_filter( array_unique( $r['tools'] ), function ( $t ) use ( $tools, $k ) {
			return $tools[ $t ] >= $k;
		} ) );
		usort( $mijn, function ( $a, $b ) use ( $tools ) {
			return $tools[ $b ] - $tools[ $a ] ?: strcmp( $a, $b );
		} );
		$kaarten[] = array(
			'id'       => $r['id'],
			'titel'    => $waarden[0],
			'vak'      => $r['vak'],
			'vak_slug' => $r['vak_slug'],
			'regio'    => $waarden[1],
			'band'     => $waarden[2],
			'besch'    => $r['besch'],
			'tools'    => array_slice( $mijn, 0, 3 ),
			'niveau'   => $niveau[ $i ],
		);
	}
	set_transient( 'flipwork_publiek_kaarten', $kaarten, 5 * MINUTE_IN_SECONDS );
	return $kaarten;
}

/** Van precies naar globaal: functie + provincie, functie + landsdeel, vakgebied + landsdeel, vakgebied + Nederland. */
function flipwork_publiek_niveaus() {
	return array(
		1 => function ( $r ) {
			return array( $r['functie'], $r['prov'] ? $r['prov'] : 'Nederland', $r['band'] );
		},
		2 => function ( $r ) {
			return array( $r['functie'], $r['deel'] ? $r['deel'] : 'Nederland', $r['band'] );
		},
		3 => function ( $r ) {
			return array( $r['vak'], $r['deel'] ? $r['deel'] : 'Nederland', $r['band'] );
		},
		4 => function ( $r ) {
			return array( $r['vak'], 'Nederland', $r['band'] );
		},
	);
}

/** Cache legen zodra een kandidaatprofiel verandert. */
function flipwork_publiek_cache_weg( $object_id = 0 ) {
	if ( ! $object_id || 'kandidaat' === get_post_type( $object_id ) ) {
		delete_transient( 'flipwork_publiek_kaarten' );
	}
}
foreach ( array( 'added_post_meta', 'updated_post_meta', 'deleted_post_meta' ) as $flipwork_hook ) {
	add_action(
		$flipwork_hook,
		function ( $meta_id, $object_id ) {
			flipwork_publiek_cache_weg( $object_id );
		},
		10,
		2
	);
}
unset( $flipwork_hook );
add_action( 'set_object_terms', 'flipwork_publiek_cache_weg' );
add_action( 'deleted_post', 'flipwork_publiek_cache_weg' );
add_action(
	'transition_post_status',
	function ( $nieuw, $oud, $post ) {
		flipwork_publiek_cache_weg( $post->ID );
	},
	10,
	3
);
// Bij een instelling: altijd legen (de eerste parameter is dan de oude waarde, geen bericht-ID).
foreach ( array( 'flipwork_publiek_k', 'flipwork_publiek_alle', 'flipwork_publiek_aan', 'flipwork_actueel_dagen' ) as $flipwork_optie ) {
	add_action( 'update_option_' . $flipwork_optie, function () {
		delete_transient( 'flipwork_publiek_kaarten' );
	} );
	add_action( 'add_option_' . $flipwork_optie, function () {
		delete_transient( 'flipwork_publiek_kaarten' );
	} );
}
unset( $flipwork_optie );

/** Hoe staat deze kandidaat in het overzicht? Voor het voorbeeld in Mijn profiel. */
function flipwork_publiek_kaart_van( $kandidaat_id ) {
	foreach ( flipwork_publiek_kaarten() as $kaart ) {
		if ( (int) $kaart['id'] === (int) $kandidaat_id ) {
			return $kaart;
		}
	}
	return null;
}

/** Volgorde die per dag wisselt en niets verraadt over aanmelddatum of ID. */
function flipwork_publiek_volgorde( $kaarten ) {
	$zout = gmdate( 'Y-m-d' ) . wp_salt( 'nonce' );
	usort(
		$kaarten,
		function ( $a, $b ) use ( $zout ) {
			return strcmp( hash_hmac( 'sha256', (string) $a['id'], $zout ), hash_hmac( 'sha256', (string) $b['id'], $zout ) );
		}
	);
	return $kaarten;
}

/**
 * Mag het overzicht op dit verzoek getoond worden? Alleen bij een gewone paginaweergave: niet in de REST API
 * (daar zou /wp-json/wp/v2/pages/<id> de kaarten zonder teller tonen), niet in feeds, embeds of AJAX.
 */
function flipwork_publiek_mag_renderen() {
	if ( flipwork_in_editor() ) {
		return true;
	}
	if ( ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || wp_doing_ajax() || is_feed() || is_embed() || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
		return false;
	}
	return ! is_admin();
}

/** Teller per IP: hoe vaak zag dit adres het overzicht in de afgelopen 10 minuten? Eén keer per verzoek. */
function flipwork_publiek_te_vaak() {
	static $uitkomst = null;
	if ( null !== $uitkomst ) {
		return $uitkomst;
	}
	if ( flipwork_in_editor() ) {
		$uitkomst = false;
		return $uitkomst;
	}
	$grens    = flipwork_grens( 'publiek' );
	$uitkomst = flipwork_tel( 'publiek', flipwork_ip(), $grens[1] ) > $grens[0];
	return $uitkomst;
}

/** De gefilterde, geordende kaarten voor de huidige bezoeker. */
function flipwork_publiek_voor_bezoeker( $vak = '', $regio = '' ) {
	$weg     = is_user_logged_in() ? flipwork_blocked_kandidaat_ids() : array();
	$kaarten = array_values(
		array_filter(
			flipwork_publiek_kaarten(),
			function ( $c ) use ( $weg ) {
				return ! in_array( (int) $c['id'], $weg, true );
			}
		)
	);
	// Vakgebieden waarop je kunt filteren: alleen met minstens k kaarten.
	$vakken = array();
	foreach ( $kaarten as $c ) {
		$vakken[ $c['vak_slug'] ] = array( $c['vak'], ( isset( $vakken[ $c['vak_slug'] ] ) ? $vakken[ $c['vak_slug'] ][1] : 0 ) + 1 );
	}
	$k      = flipwork_publiek_k();
	$vakken = array_filter(
		$vakken,
		function ( $v ) use ( $k ) {
			return $v[1] >= $k;
		}
	);
	uasort(
		$vakken,
		function ( $a, $b ) {
			return strcmp( $a[0], $b[0] );
		}
	);
	if ( $vak && isset( $vakken[ $vak ] ) ) {
		$kaarten = array_values(
			array_filter(
				$kaarten,
				function ( $c ) use ( $vak ) {
					return $c['vak_slug'] === $vak;
				}
			)
		);
	} else {
		$vak = '';
	}
	// Regio's (provincie of landsdeel, zoals op de kaart) waarop je kunt filteren: ook alleen met minstens k kaarten.
	$regios = array();
	foreach ( $kaarten as $c ) {
		$slug = sanitize_title( $c['regio'] );
		$regios[ $slug ] = array( $c['regio'], ( isset( $regios[ $slug ] ) ? $regios[ $slug ][1] : 0 ) + 1 );
	}
	$regios = array_filter(
		$regios,
		function ( $v ) use ( $k ) {
			return $v[1] >= $k;
		}
	);
	uasort(
		$regios,
		function ( $a, $b ) {
			return strcmp( $a[0], $b[0] );
		}
	);
	if ( $regio && isset( $regios[ $regio ] ) ) {
		$kaarten = array_values(
			array_filter(
				$kaarten,
				function ( $c ) use ( $regio ) {
					return sanitize_title( $c['regio'] ) === $regio;
				}
			)
		);
	} else {
		$regio = '';
	}
	$kaarten = flipwork_publiek_volgorde( $kaarten );
	// Kaarten met een openbaar profiel (aan te klikken) eerst.
	if ( flipwork_publiek_profielen_aan() ) {
		$met     = array_filter( $kaarten, function ( $c ) {
			return flipwork_publiek_profiel_mag( $c['id'] );
		} );
		$kaarten = array_merge( array_values( $met ), array_values( array_diff_key( $kaarten, $met ) ) );
	}
	$kaarten = array_slice( $kaarten, 0, flipwork_publiek_per_pagina() * flipwork_publiek_max_paginas() );
	return array( 'kaarten' => $kaarten, 'vakken' => $vakken, 'vak' => $vak, 'regios' => $regios, 'regio' => $regio );
}

/** Voorbeeldkaarten met fictieve gegevens, voor als er nog niemand in het overzicht staat. */
function flipwork_publiek_voorbeelden() {
	$v = array(
		array( 'titel' => 'Allround hovenier', 'vak' => 'Groen en buitenruimte', 'regio' => 'Utrecht', 'band' => '5 tot 10 jaar ervaring', 'besch' => 'Binnen een maand beschikbaar', 'tools' => array( 'Bestrating', 'Snoeien' ) ),
		array( 'titel' => 'Webdesigner', 'vak' => 'ICT en webdesign', 'regio' => 'Gelderland', 'band' => '2 tot 5 jaar ervaring', 'besch' => 'Open voor een goed aanbod', 'tools' => array( 'Figma', 'WordPress' ) ),
		array( 'titel' => 'Accountant', 'vak' => 'Financiën en administratie', 'regio' => 'Noord-Holland', 'band' => '5 tot 10 jaar ervaring', 'besch' => 'Binnen drie maanden beschikbaar', 'tools' => array( 'Exact Online' ) ),
		array( 'titel' => 'Elektricien', 'vak' => 'Bouw en techniek', 'regio' => 'Noord-Brabant', 'band' => 'Meer dan 10 jaar ervaring', 'besch' => 'Binnen een maand beschikbaar', 'tools' => array( 'NEN 3140' ) ),
	);
	foreach ( $v as $i => $c ) {
		$v[ $i ]['voorbeeld'] = true;
	}
	return $v;
}

/** Eén kaart: alleen tekst uit vaste lijsten, geen ID, code of link naar een kandidaat. */
function flipwork_publiek_kaart_html( $c, $knop = true ) {
	$inner  = '<span class="pub-ico" aria-hidden="true">' . flipwork_icon( 'user', 24 ) . '</span>';
	if ( ! empty( $c['voorbeeld'] ) ) {
		$inner = '<span class="pub-kop-rij">' . $inner . '<span class="tag">Voorbeeld</span></span>';
	}
	if ( $c['vak'] !== $c['titel'] ) {
		$inner .= '<span class="pub-vak">' . esc_html( $c['vak'] ) . '</span>';
	}
	$inner .= '<span class="pub-titel">' . esc_html( $c['titel'] ) . '</span>';
	$inner .= '<span class="pub-meta">' . esc_html( $c['regio'] ) . '<span aria-hidden="true"> · </span><span class="visually-hidden">, </span>' . esc_html( $c['band'] ) . '</span>';
	if ( $c['tools'] ) {
		$inner .= '<span class="pub-tools">';
		foreach ( $c['tools'] as $t ) {
			$inner .= '<span class="tag">' . esc_html( $t ) . '</span>';
		}
		$inner .= '</span>';
	}
	if ( $c['besch'] ) {
		$inner .= '<span class="pub-besch">' . esc_html( $c['besch'] ) . '</span>';
	}
	if ( ! $knop ) {
		return '<div class="pub-kaart">' . $inner . '</div>';
	}
	$inner .= '<span class="pub-meer">Bekijk profiel ' . flipwork_icon( 'arrow', 16 ) . '</span>';
	// Gaf de kandidaat toestemming voor een openbaar profiel, dan gaat de kaart daarheen. Anders de pop-up.
	if ( ! empty( $c['id'] ) && flipwork_publiek_profiel_mag( $c['id'] ) ) {
		return '<a class="pub-kaart" href="' . esc_url( get_permalink( $c['id'] ) ) . '">' . $inner . '</a>';
	}
	return '<button type="button" class="pub-kaart" data-open="publiek-aanmelden">' . $inner . '</button>';
}

/** Het overzicht zelf. Gebruikt door het blok "Kandidaten voor bezoekers" en door de pagina Kandidaten zoeken. */
function flipwork_publiek_overzicht_html( $a = array() ) {
	$a = wp_parse_args(
		$a,
		array(
			'kop'   => 'Wie staat er *klaar?*',
			'lead'  => 'Een greep uit de vakmensen die openstaan voor een aanbod. Zonder naam en zonder details: die ziet alleen een werkgever met een account.',
			'tag'   => 'h2',
			'leeg'  => 'Er staan nu nog geen profielen in het openbare overzicht. Werkgevers met een account zien alle profielen.',
		)
	);
	if ( ! flipwork_publiek_aan() || ! flipwork_publiek_mag_renderen() ) {
		return '';
	}
	flipwork_popup_nodig( 'publiek-aanmelden' );
	wp_enqueue_style( 'flipwork-paginas' );

	$id   = flipwork_uid( 'h-pub' );
	$h    = '<div class="pub" data-publiek>';
	$h   .= '<div class="pub-head"><' . $a['tag'] . ' id="' . esc_attr( $id ) . '" class="pub-kop">' . flipwork_tekst( $a['kop'] ) . '</' . $a['tag'] . '>';
	if ( $a['lead'] ) {
		$h .= '<p class="lead">' . flipwork_tekst( $a['lead'] ) . '</p>';
	}
	$h .= '</div>';

	if ( flipwork_publiek_te_vaak() ) {
		return $h . '<div class="card stack-s pub-dicht" role="status"><p><strong>Je hebt in korte tijd veel profielen bekeken.</strong></p><p class="fine">Probeer het over een kwartier opnieuw, of maak een account als werkgever om alle profielen met filters te bekijken.</p>' . flipwork_publiek_knoppen() . '</div></div>';
	}

	$get    = wp_unslash( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification
	$vak    = isset( $get['vak'] ) && is_string( $get['vak'] ) ? sanitize_title( $get['vak'] ) : '';
	$regio  = isset( $get['regio'] ) && is_string( $get['regio'] ) ? sanitize_title( $get['regio'] ) : '';
	$pagina = isset( $get['pagina'] ) && is_string( $get['pagina'] ) ? max( 1, absint( $get['pagina'] ) ) : 1;
	$res    = flipwork_publiek_voor_bezoeker( $vak, $regio );
	$basis  = remove_query_arg( array( 'vak', 'regio', 'pagina' ) );
	$vbasis = $res['regio'] ? add_query_arg( 'regio', $res['regio'], $basis ) : $basis;
	$rbasis = $res['vak'] ? add_query_arg( 'vak', $res['vak'], $basis ) : $basis;

	if ( count( $res['vakken'] ) > 1 ) {
		$h .= '<nav class="pub-filter chips" aria-label="Filter op vakgebied">';
		$h .= '<a class="chip" href="' . esc_url( $vbasis ) . '"' . ( '' === $res['vak'] ? ' aria-current="true"' : '' ) . '>Alle vakgebieden</a>';
		foreach ( $res['vakken'] as $slug => $v ) {
			$h .= '<a class="chip" href="' . esc_url( add_query_arg( 'vak', $slug, $vbasis ) ) . '"' . ( $slug === $res['vak'] ? ' aria-current="true"' : '' ) . '>' . esc_html( $v[0] ) . '</a>';
		}
		$h .= '</nav>';
	}
	if ( count( $res['regios'] ) > 1 ) {
		$h .= '<nav class="pub-filter chips" aria-label="Filter op regio">';
		$h .= '<a class="chip" href="' . esc_url( $rbasis ) . '"' . ( '' === $res['regio'] ? ' aria-current="true"' : '' ) . '>Heel Nederland</a>';
		foreach ( $res['regios'] as $slug => $v ) {
			$h .= '<a class="chip" href="' . esc_url( add_query_arg( 'regio', $slug, $rbasis ) ) . '"' . ( $slug === $res['regio'] ? ' aria-current="true"' : '' ) . '>' . esc_html( $v[0] ) . '</a>';
		}
		$h .= '</nav>';
	}

	if ( ! $res['kaarten'] ) {
		if ( $res['vak'] || $res['regio'] ) {
			return $h . '<div class="card stack-s"><p class="fine">Geen kandidaten met deze filters. <a href="' . esc_url( $basis ) . '">Toon alles</a></p></div></div>';
		}
		// Nog niemand: voorbeeldkaarten (duidelijk zo genoemd) in plaats van een lege pagina.
		$h .= '<p class="fine pub-voorbeeld-uitleg" role="status">' . esc_html( $a['leeg'] ) . ' Zo gaan de kaarten eruitzien:</p>';
		$h .= '<ul class="pub-grid pub-grid--voorbeeld" aria-label="Voorbeelden">';
		foreach ( flipwork_publiek_voorbeelden() as $c ) {
			$h .= '<li>' . flipwork_publiek_kaart_html( $c, false ) . '</li>';
		}
		return $h . '</ul><div class="pub-slot">' . flipwork_publiek_knoppen() . '</div></div>';
	}

	$per     = flipwork_publiek_per_pagina();
	$paginas = (int) ceil( count( $res['kaarten'] ) / $per );
	$pagina  = min( $pagina, $paginas );
	$h      .= '<ul class="pub-grid" aria-labelledby="' . esc_attr( $id ) . '">';
	foreach ( array_slice( $res['kaarten'], ( $pagina - 1 ) * $per, $per ) as $c ) {
		$h .= '<li>' . flipwork_publiek_kaart_html( $c ) . '</li>';
	}
	$h .= '</ul>';

	if ( $paginas > 1 ) {
		$args = array_filter( array( 'vak' => $res['vak'], 'regio' => $res['regio'] ) );
		$h   .= '<nav class="pub-paginas" aria-label="Pagina\'s">';
		$h   .= $pagina > 1 ? '<a class="btn btn--ghost btn--small" rel="prev" href="' . esc_url( add_query_arg( $args + ( $pagina > 2 ? array( 'pagina' => $pagina - 1 ) : array() ), $basis ) ) . '">Vorige</a>' : '<span></span>';
		$h   .= '<span class="fine">Pagina ' . (int) $pagina . ' van ' . (int) $paginas . '</span>';
		$h   .= $pagina < $paginas ? '<a class="btn btn--ghost btn--small" rel="next" href="' . esc_url( add_query_arg( $args + array( 'pagina' => $pagina + 1 ), $basis ) ) . '">Volgende</a>' : '<span></span>';
		$h   .= '</nav>';
	}
	$h .= '<div class="pub-slot"><p class="fine">Je ziet hier een selectie van kandidaten die daar zelf voor kozen, zonder naam, werkgevers of salaris. Met een account als werkgever zie je alle profielen, met filters en matchpercentage.</p>' . flipwork_publiek_knoppen() . '</div>';
	return $h . '</div>';
}

function flipwork_publiek_knoppen() {
	if ( is_user_logged_in() ) {
		return '';
	}
	return '<div class="row">' . flipwork_cta( 'Account maken als werkgever', add_query_arg( 'rol', 'werkgever', flipwork_page_url( 'registreren' ) ), 'user' ) . '<a class="btn btn--ghost" href="' . esc_url( flipwork_page_url( 'inloggen' ) ) . '">Inloggen</a></div>';
}

/** De pop-up bij een klik op een kaart. */
function flipwork_popup_publiek_aanmelden() {
	$h  = '<dialog class="modal modal--smal" id="publiek-aanmelden" aria-labelledby="pa-kop">';
	$h .= '<div class="modal-head"><div class="stack-s"><h2 id="pa-kop">Bekijk het hele profiel</h2></div><button type="button" class="modal-close" data-close aria-label="Sluiten">×</button></div>';
	$h .= '<div class="modal-body"><p>Ervaring, projecten, resultaten en salarisindicatie ziet alleen een werkgever met een account. We controleren elk bedrijf voordat het kan zoeken, zodat kandidaten weten wie er meekijkt.</p>';
	if ( is_user_logged_in() ) {
		$h .= '<p class="fine">Je bent ingelogd zonder toegang tot zoeken. Werkgevers kunnen zoeken zodra hun bedrijf is goedgekeurd.</p></div>';
	} else {
		$h .= '<div class="row">' . flipwork_cta( 'Account maken als werkgever', add_query_arg( 'rol', 'werkgever', flipwork_page_url( 'registreren' ) ), 'user' ) . '<a class="btn btn--ghost" href="' . esc_url( flipwork_page_url( 'inloggen' ) ) . '">Inloggen</a></div>';
		$h .= '<p class="fine">Zoek je zelf werk? <a href="' . esc_url( flipwork_page_url( 'registreren' ) ) . '">Maak gratis je profiel</a> en laat bedrijven jou vinden.</p></div>';
	}
	return $h . '</dialog>';
}

/** Zoekmachines: de pagina's met het overzicht niet indexeren, en ook niet volgen (paginering, filters). */
add_action(
	'wp_head',
	function () {
		$id = get_queried_object_id();
		if ( $id && ! flipwork_is_page( 'zoeken' ) && has_block( 'flipwork/kandidaten-publiek', $id ) ) {
			echo '<meta name="robots" content="noindex, follow">' . "\n";
		}
	},
	1
);

/* ---------- Het blok ---------- */

flipwork_blok(
	'kandidaten-publiek',
	array(
		'titel'        => 'Kandidaten voor bezoekers',
		'beschrijving' => 'Een kort, anoniem overzicht van kandidaten voor bezoekers zonder account. Alleen kandidaten die daar toestemming voor gaven, zonder naam, code of detailpagina.',
		'icoon'        => 'groups',
		'stijl'        => 'flipwork-paginas',
		'achtergrond'  => 'standaard',
		'tonen'        => 'bezoeker',
		'uitleg'       => 'Het aantal per pagina (12), het aantal pagina\'s en de minimale groepsgrootte stel je in bij Instellingen > Flipwork.',
		'velden'       => array(
			'kop'  => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => 'Wie staat er *klaar?*' ),
			'lead' => array( 'type' => 'textarea', 'label' => 'Tekst', 'standaard' => 'Een greep uit de vakmensen die openstaan voor een aanbod. Zonder naam en zonder details: die ziet alleen een werkgever met een account.' ),
			'leeg' => array( 'type' => 'text', 'label' => 'Tekst als er nog niemand in staat', 'standaard' => 'Er staan nu nog geen profielen in het openbare overzicht. Werkgevers met een account zien alle profielen.' ),
		),
		'render'       => function ( $a ) {
			$html = flipwork_publiek_overzicht_html( $a );
			if ( '' === $html ) {
				return '';
			}
			return '<section class="sec pg-sec' . flipwork_achtergrond_klasse( $a ) . '"' . flipwork_anker_attr( $a ) . '><div class="wrap">' . $html . '</div></section>';
		},
	)
);
