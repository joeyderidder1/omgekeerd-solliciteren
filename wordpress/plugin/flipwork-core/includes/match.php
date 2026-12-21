<?php
/**
 * Matchpercentage: hoe goed past een kandidaat bij "Wie je zoekt" in het bedrijfsprofiel?
 *
 * Punten (samen 100):
 *   functie 30, vaardigheden en tools 25, salaris binnen budget 20, regio 15, werkplek 10.
 * Functie: dezelfde functie 30 punten. Een andere functie in hetzelfde vakgebied 15 punten.
 * Zoekt het bedrijf een heel vakgebied (bijvoorbeeld "Groen en buitenruimte"), dan telt elke functie daarin voor 30.
 * Onderdelen die het bedrijf niet heeft ingevuld tellen niet mee; het percentage is dan over de rest.
 * Filter 'flipwork_match' om de berekening aan te passen.
 */

defined( 'ABSPATH' ) || exit;

/**
 * @return array( 'procent' => int, 'redenen' => array( array( tekst, past ) ) )
 */
function flipwork_match( $k, $b ) {
	$score   = 0;
	$max     = 0;
	$redenen = array();

	// Functie en vakgebied.
	if ( $b['zoek_specialisme'] ) {
		$max      += 30;
		$gezocht   = array_map( 'intval', $b['zoek_specialisme'] );
		$eigen     = array_map( 'intval', $k['specialisme_ids'] );
		// Een gezocht vakgebied (bovenste term) dekt alle functies eronder.
		$raak = array();
		foreach ( $eigen as $t ) {
			if ( in_array( $t, $gezocht, true ) || in_array( flipwork_vakgebied_van( $t ), $gezocht, true ) ) {
				$raak[] = $t;
			}
		}
		$zelfde_vak = array_intersect( flipwork_vakgebieden_van( $eigen ), flipwork_vakgebieden_van( $gezocht ) );
		if ( $raak ) {
			$score    += 30;
			$redenen[] = array( implode( ', ', flipwork_term_lijst( $raak, 'specialisme' ) ) . ', wat je zoekt', true );
		} elseif ( $zelfde_vak ) {
			$score    += 15;
			$redenen[] = array( implode( ', ', $k['specialisme'] ) . ', in hetzelfde vakgebied (' . implode( ', ', flipwork_term_lijst( $zelfde_vak, 'specialisme' ) ) . ')', true );
		} elseif ( $k['specialisme'] ) {
			$redenen[] = array( 'Ander vakgebied: ' . implode( ', ', $k['specialisme'] ), false );
		}
	}

	// Tools.
	if ( $b['zoek_tools'] ) {
		$max  += 25;
		$common = array_intersect( $b['zoek_tools'], $k['tool_ids'] );
		$score += (int) round( 25 * count( $common ) / count( $b['zoek_tools'] ) );
		if ( $common ) {
			$names     = flipwork_term_lijst( $common, 'vaardigheid' );
			$redenen[] = array( flipwork_opsomming( $names ) . ', net als jullie', true );
		} else {
			$redenen[] = array( 'Heeft (nog) geen van de gevraagde vaardigheden', false );
		}
	}

	// Salaris.
	if ( $b['zoek_salaris_max'] ) {
		$max += 20;
		if ( ! $k['salaris_min'] || $k['salaris_min'] <= $b['zoek_salaris_max'] ) {
			$score    += 20;
			$redenen[] = array( $b['zoek_salaris_min'] && $k['salaris_min'] && $k['salaris_min'] < $b['zoek_salaris_min'] ? 'Onder je salarisbudget' : 'Salarisindicatie past binnen je budget', true );
		} else {
			$te_hoog = $k['salaris_min'] - $b['zoek_salaris_max'];
			$score  += $te_hoog <= 300 ? 10 : 0;
			$redenen[] = array( 'Salariswens ligt boven je budget', false );
		}
	}

	// Regio.
	if ( $b['zoek_provincie'] ) {
		$max += 15;
		if ( array_intersect( $b['zoek_provincie'], $k['provincie_ids'] ) ) {
			$score    += 15;
			$redenen[] = array( 'Woont in jullie regio (' . implode( ', ', array_intersect( $k['provincie'], flipwork_term_lijst( $b['zoek_provincie'], 'provincie' ) ) ) . ')', true );
		} elseif ( in_array( 'remote', $k['werkplekken'], true ) ) {
			$score    += 8;
			$redenen[] = array( 'Andere regio, maar wil remote werken', true );
		} else {
			$redenen[] = array( 'Andere regio', false );
		}
	}

	// Werkplek.
	if ( $b['zoek_werkplek'] ) {
		$max += 10;
		if ( ! $k['werkplekken'] || array_intersect( $b['zoek_werkplek'], $k['werkplekken'] ) ) {
			$score    += 10;
			$redenen[] = array( flipwork_werkplek_tekst( $k['werkplekken'] ? array_intersect( $k['werkplekken'], $b['zoek_werkplek'] ) : $b['zoek_werkplek'] ) . ', zoals jullie werken', true );
		} else {
			$redenen[] = array( 'Wil ' . strtolower( flipwork_werkplek_tekst( $k['werkplekken'] ) ) . ', jullie zoeken ' . strtolower( flipwork_werkplek_tekst( $b['zoek_werkplek'] ) ), false );
		}
	}

	$procent = $max ? (int) round( $score / $max * 100 ) : 0;

	// Volgorde: wat past eerst.
	usort(
		$redenen,
		function ( $a, $c ) {
			return (int) $c[1] - (int) $a[1];
		}
	);

	return apply_filters( 'flipwork_match', array( 'procent' => $procent, 'redenen' => $redenen, 'ingevuld' => $max > 0 ), $k, $b );
}

/** "Rijbewijs BE, VCA en Snoeien" */
function flipwork_opsomming( $items ) {
	$items = array_values( array_filter( (array) $items ) );
	if ( count( $items ) < 2 ) {
		return implode( '', $items );
	}
	$last = array_pop( $items );
	return implode( ', ', $items ) . ' en ' . $last;
}

/** Match voor de ingelogde werkgever, met cache per request. */
function flipwork_match_huidig( $kandidaat_id ) {
	static $cache = array();
	if ( isset( $cache[ $kandidaat_id ] ) ) {
		return $cache[ $kandidaat_id ];
	}
	$bedrijf_id = flipwork_profile_id( get_current_user_id(), 'bedrijf' );
	if ( ! $bedrijf_id ) {
		$cache[ $kandidaat_id ] = array( 'procent' => 0, 'redenen' => array(), 'ingevuld' => false );
		return $cache[ $kandidaat_id ];
	}
	$cache[ $kandidaat_id ] = flipwork_match( flipwork_kandidaat( $kandidaat_id ), flipwork_bedrijf( $bedrijf_id ) );
	return $cache[ $kandidaat_id ];
}

/** HTML-label "88% match". */
function flipwork_match_tag( $match, $suffix = 'match' ) {
	if ( empty( $match['ingevuld'] ) ) {
		return '';
	}
	return '<span class="match-tag" title="Hoe goed dit profiel past bij je bedrijfsprofiel">' . (int) $match['procent'] . '% ' . esc_html( $suffix ) . '</span>';
}
