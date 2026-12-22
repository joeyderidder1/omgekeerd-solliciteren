<?php
/**
 * Uitgelichte profielen (homepage), een compactere homepage en "Kandidaten" in het menu voor bezoekers.
 *
 * Uitgelicht worden alleen kandidaten die toestemming gaven voor een openbaar profiel (zie publiek.php).
 * De kaart toont alleen gegevens uit vaste lijsten: functie, vakgebied, provincie, ervaring als band,
 * hooguit drie vaardigheden en beschikbaarheid, en linkt naar het openbare profiel.
 * Zijn er te weinig, dan vullen we aan met anonieme kaarten uit het openbare overzicht (zonder link),
 * en als er helemaal niets is met voorbeeldkaarten (als dat aanstaat in het blok).
 */

defined( 'ABSPATH' ) || exit;

/** Kandidaat-ID's met een openbaar profiel. Vastgezette codes eerst, daarna een volgorde die per dag wisselt. */
function flipwork_uitgelicht_ids( $aantal, $codes = '' ) {
	$ids = array_values( array_filter( flipwork_publiek_ids(), 'flipwork_publiek_profiel_mag' ) );
	if ( ! $ids ) {
		return array();
	}
	$vast = array();
	foreach ( preg_split( '/[\s,;]+/', strtoupper( (string) $codes ) ) as $code ) {
		if ( preg_match( '/^K-(\d+)$/', $code, $m ) ) {
			$id = (int) $m[1] - 1000;
			if ( in_array( $id, $ids, true ) && ! in_array( $id, $vast, true ) ) {
				$vast[] = $id;
			}
		}
	}
	$rest = array_diff( $ids, $vast );
	$zout = gmdate( 'Y-m-d' ) . wp_salt( 'nonce' ) . 'uitgelicht';
	usort(
		$rest,
		function ( $a, $b ) use ( $zout ) {
			return strcmp( hash_hmac( 'sha256', (string) $a, $zout ), hash_hmac( 'sha256', (string) $b, $zout ) );
		}
	);
	return array_slice( array_merge( $vast, $rest ), 0, max( 1, (int) $aantal ) );
}

/** Kaartgegevens van een kandidaat met een openbaar profiel (zelfde velden als de kaarten van het overzicht). */
function flipwork_uitgelicht_kaart( $id ) {
	$r = flipwork_publiek_kenmerken( $id );
	if ( ! $r ) {
		return null;
	}
	return array(
		'id'    => $r['id'],
		'titel' => $r['functie'],
		'vak'   => $r['vak'],
		'regio' => $r['prov'] ? $r['prov'] : 'Nederland',
		'band'  => $r['band'],
		'besch' => $r['besch'],
		'tools' => array_slice( array_values( array_unique( $r['tools'] ) ), 0, 3 ),
	);
}

/** De kaarten voor het blok: openbare profielen, aangevuld met anonieme kaarten. */
function flipwork_uitgelicht_kaarten( $aantal, $codes = '' ) {
	$kaarten = array_values( array_filter( array_map( 'flipwork_uitgelicht_kaart', flipwork_uitgelicht_ids( $aantal, $codes ) ) ) );
	if ( count( $kaarten ) < $aantal ) {
		$al = wp_list_pluck( $kaarten, 'id' );
		foreach ( flipwork_publiek_voor_bezoeker()['kaarten'] as $c ) {
			if ( count( $kaarten ) >= $aantal ) {
				break;
			}
			if ( ! in_array( (int) $c['id'], $al, true ) ) {
				$kaarten[] = $c;
			}
		}
	}
	return $kaarten;
}

function flipwork_uitgelicht_voorbeelden() {
	return array(
		array( 'titel' => 'Allround hovenier', 'vak' => 'Groen en buitenruimte', 'regio' => 'Utrecht', 'band' => '5 tot 10 jaar ervaring', 'besch' => 'Binnen een maand beschikbaar', 'tools' => array( 'Bestrating', 'Snoeien' ) ),
		array( 'titel' => 'Webdesigner', 'vak' => 'ICT en webdesign', 'regio' => 'Gelderland', 'band' => '2 tot 5 jaar ervaring', 'besch' => 'Open voor een goed aanbod', 'tools' => array( 'Figma', 'WordPress' ) ),
		array( 'titel' => 'Accountant', 'vak' => 'Financiën en administratie', 'regio' => 'Noord-Holland', 'band' => '5 tot 10 jaar ervaring', 'besch' => 'Binnen drie maanden beschikbaar', 'tools' => array( 'Exact Online' ) ),
	);
}

flipwork_blok(
	'uitgelicht',
	array(
		'titel'        => 'Homepage: uitgelichte profielen',
		'beschrijving' => 'Een paar echte profielen op de homepage, met een link naar hun openbare profiel. Alleen kandidaten die daar zelf toestemming voor gaven.',
		'icoon'        => 'star-filled',
		'stijl'        => 'flipwork-paginas',
		'achtergrond'  => 'zacht',
		'uitleg'       => 'Zet bij Instellingen > Flipwork "Profielen openen" aan. Daarna verschijnen kandidaten die een openbaar profiel toestaan hier vanzelf, elke dag in een andere volgorde.',
		'velden'       => array(
			'kop'        => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => 'Uitgelichte *profielen.*', 'help' => 'Woorden tussen *sterretjes* worden grijs.' ),
			'lead'       => array( 'type' => 'textarea', 'label' => 'Tekst', 'standaard' => 'Vakmensen die openstaan voor een aanbod. Zonder naam: die zie je pas als de kandidaat ja zegt.' ),
			'aantal'     => array( 'type' => 'number', 'label' => 'Aantal profielen', 'standaard' => 3 ),
			'codes'      => array( 'type' => 'text', 'label' => 'Altijd tonen (profielcodes, optioneel)', 'standaard' => '', 'help' => 'Bijvoorbeeld K-1040, K-1052. Alleen kandidaten met een openbaar profiel. De rest vult zich vanzelf aan.' ),
			'knop'       => array( 'type' => 'text', 'label' => 'Knop', 'standaard' => 'Bekijk alle kandidaten' ),
			'knop_link'  => array( 'type' => 'link', 'label' => 'Link van de knop', 'standaard' => 'pagina:zoeken' ),
			'voorbeelden' => array( 'type' => 'toggle', 'label' => 'Voorbeeldkaarten tonen zolang er nog geen profielen zijn', 'standaard' => true ),
		),
		'render'       => function ( $a ) {
			if ( ! flipwork_publiek_aan() || ! flipwork_publiek_mag_renderen() ) {
				return '';
			}
			$aantal    = max( 1, min( 12, (int) $a['aantal'] ) );
			$kaarten   = flipwork_uitgelicht_kaarten( $aantal, $a['codes'] );
			$voorbeeld = false;
			if ( ! $kaarten ) {
				if ( empty( $a['voorbeelden'] ) ) {
					return '';
				}
				$kaarten   = array_slice( flipwork_uitgelicht_voorbeelden(), 0, $aantal );
				$voorbeeld = true;
			}
			wp_enqueue_style( 'flipwork-paginas' );
			$id = flipwork_uid( 'h-uitgelicht' );
			$h  = '<section class="sec pg-sec uitgelicht' . flipwork_achtergrond_klasse( $a ) . '"' . flipwork_anker_attr( $a ) . ' aria-labelledby="' . esc_attr( $id ) . '"><div class="wrap">';
			$h .= flipwork_sec_head( $id, $a['kop'], $a['lead'], 'h2', false );
			$h .= '<ul class="pub-grid">';
			foreach ( $kaarten as $c ) {
				if ( $voorbeeld ) {
					$h .= '<li>' . flipwork_publiek_kaart_html( $c, false ) . '</li>';
				} else {
					if ( ! flipwork_publiek_profiel_mag( $c['id'] ) ) {
						flipwork_popup_nodig( 'publiek-aanmelden' );
					}
					$h .= '<li>' . flipwork_publiek_kaart_html( $c ) . '</li>';
				}
			}
			$h .= '</ul>';
			$voet = $voorbeeld ? '<p class="fine">Voorbeelden met fictieve gegevens. Zodra kandidaten een openbaar profiel toestaan, staan zij hier.</p>' : '';
			$url  = flipwork_link( $a['knop_link'] );
			if ( $a['knop'] && $url ) {
				$voet .= '<div class="row"><a class="btn btn--ghost" href="' . esc_url( $url ) . '">' . esc_html( $a['knop'] ) . ' ' . flipwork_icon( 'arrow', 16 ) . '</a></div>';
			}
			if ( $voet ) {
				$h .= '<div class="uitgelicht-voet stack-s">' . $voet . '</div>';
			}
			return $h . '</div></section>';
		},
	)
);

/* ---------- Compacte homepage ---------- */

/** Blokken die op de compacte homepage niet meer staan. Het blok Voorbeeldprofielen wordt Uitgelichte profielen. */
function flipwork_home_weg_bij_inkorten() {
	return array( 'flipwork/grote-foto', 'flipwork/kandidaten-boog', 'flipwork/tekst-beeld', 'flipwork/tijdlijn', 'flipwork/cijfers', 'flipwork/verschil', 'flipwork/quotes' );
}

/**
 * Haalt de lange blokken van de huidige homepage weg en zet Uitgelichte profielen op de plek van
 * Voorbeeldprofielen (of na de hero). Jouw teksten in de blokken die blijven, blijven staan.
 * De oude versie blijft als revisie bewaard (Pagina's > Home > Revisies).
 */
function flipwork_homepage_inkorten() {
	$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	if ( ! $front || ! get_post_status( $front ) ) {
		return false;
	}
	$inhoud = (string) get_post_field( 'post_content', $front );
	if ( ! has_blocks( $inhoud ) ) {
		return false;
	}
	$heeft_uitgelicht = has_block( 'flipwork/uitgelicht', $inhoud );
	$nieuw            = array();
	$geplaatst        = $heeft_uitgelicht;
	foreach ( parse_blocks( $inhoud ) as $blok ) {
		$naam = (string) $blok['blockName'];
		if ( 'flipwork/profielen' === $naam ) {
			if ( ! $geplaatst ) {
				$nieuw[]   = parse_blocks( flipwork_blok_inhoud( 'flipwork/uitgelicht' ) )[0];
				$geplaatst = true;
			}
			continue;
		}
		if ( in_array( $naam, flipwork_home_weg_bij_inkorten(), true ) ) {
			continue;
		}
		if ( '' === $naam && '' === trim( $blok['innerHTML'] ) ) {
			continue;
		}
		$nieuw[] = $blok;
	}
	// Geen Voorbeeldprofielen op de homepage: dan na de hero (en de lopende band).
	if ( ! $geplaatst ) {
		$plek = 0;
		foreach ( $nieuw as $i => $blok ) {
			if ( in_array( (string) $blok['blockName'], array( 'flipwork/welkom', 'flipwork/hero', 'flipwork/band' ), true ) ) {
				$plek = $i + 1;
			}
		}
		array_splice( $nieuw, $plek, 0, array( parse_blocks( flipwork_blok_inhoud( 'flipwork/uitgelicht' ) )[0] ) );
	}
	$nieuw = array_values( $nieuw );
	$tekst = implode( "\n\n", array_map( 'serialize_block', $nieuw ) );
	wp_update_post( array( 'ID' => $front, 'post_content' => $tekst ) );
	return true;
}

/* ---------- Menu voor bezoekers ---------- */

/**
 * Update 4.1: "Kandidaten" vooraan in het menu voor bezoekers, naar de pagina Kandidaten zoeken.
 * Eén keer per site; staat de link er al, dan gebeurt er niets.
 */
function flipwork_installeer_menus_41() {
	if ( get_option( 'flipwork_menus_41' ) ) {
		return;
	}
	update_option( 'flipwork_menus_41', 1, false );
	$locaties = get_nav_menu_locations();
	$pid      = flipwork_page_id( 'zoeken' );
	if ( empty( $locaties['flipwork-bezoeker'] ) || ! $pid ) {
		return;
	}
	$menu  = (int) $locaties['flipwork-bezoeker'];
	$items = (array) wp_get_nav_menu_items( $menu );
	foreach ( $items as $mi ) {
		if ( (int) $mi->object_id === $pid || untrailingslashit( (string) $mi->url ) === untrailingslashit( (string) get_permalink( $pid ) ) ) {
			return;
		}
	}
	$nieuw = wp_update_nav_menu_item(
		$menu,
		0,
		array(
			'menu-item-title'     => 'Kandidaten',
			'menu-item-status'    => 'publish',
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $pid,
		)
	);
	if ( ! is_int( $nieuw ) ) {
		return;
	}
	$volgorde = array( $nieuw );
	foreach ( $items as $mi ) {
		if ( ! (int) $mi->menu_item_parent ) {
			$volgorde[] = (int) $mi->ID;
		}
	}
	foreach ( $volgorde as $i => $mid ) {
		wp_update_post( array( 'ID' => $mid, 'menu_order' => $i + 1 ) );
	}
}
