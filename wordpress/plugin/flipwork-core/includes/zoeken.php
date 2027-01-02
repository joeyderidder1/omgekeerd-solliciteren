<?php
/**
 * Zoeken en filteren voor werkgevers, gesorteerd op matchpercentage.
 */

defined( 'ABSPATH' ) || exit;

/** De filters uit de URL, opgeschoond. */
function flipwork_search_filters() {
	$get  = wp_unslash( $_GET ); // phpcs:ignore WordPress.Security.NonceVerification
	$str  = function ( $key ) use ( $get ) {
		return isset( $get[ $key ] ) && is_string( $get[ $key ] ) ? sanitize_text_field( $get[ $key ] ) : '';
	};
	$list = function ( $key ) use ( $get ) {
		return isset( $get[ $key ] ) ? array_values( array_filter( array_map( 'sanitize_title', (array) $get[ $key ] ) ) ) : array();
	};
	$erv   = $str( 'erv' );
	$besch = $str( 'besch' );
	return array(
		'q'      => $str( 'q' ),
		'vak'    => $list( 'vak' ),
		'spec'   => $list( 'spec' ),
		'tool'   => $list( 'tool' ),
		'regio'  => $list( 'regio' ),
		'plek'   => array_values( array_intersect( $list( 'plek' ), array( 'op_locatie', 'hybride', 'remote' ) ) ),
		'erv'    => in_array( $erv, array( '2', '5' ), true ) ? $erv : '0',
		'besch'  => in_array( $besch, array( '1', '3' ), true ) ? $besch : '0',
		'actief' => '1' === $str( 'actief' ),
		'pagina' => max( 1, absint( $str( 'pagina' ) ) ),
	);
}

/** Alle profielen die werkgevers mogen vinden (zonder filters). */
function flipwork_zichtbare_ids() {
	static $ids = null;
	if ( null !== $ids ) {
		return $ids;
	}
	$meta = array(
		'relation' => 'AND',
		array( 'key' => 'profiel_zichtbaar', 'value' => '1' ),
		array( 'key' => 'functietitel', 'value' => '', 'compare' => '!=' ),
		array( 'key' => 'beheer_verborgen', 'compare' => 'NOT EXISTS' ),
	);
	$dagen = (int) get_option( 'flipwork_actueel_dagen', 0 );
	if ( $dagen > 0 ) {
		$meta[] = array( 'key' => 'bevestigd_op', 'value' => time() - $dagen * DAY_IN_SECONDS, 'compare' => '>=', 'type' => 'NUMERIC' );
	}
	$ids = array_map(
		'intval',
		get_posts(
			array(
				'post_type'      => 'kandidaat',
				'post_status'    => 'publish',
				'posts_per_page' => -1,
				'fields'         => 'ids',
				'meta_query'     => $meta,
				'post__not_in'   => flipwork_blocked_kandidaat_ids(),
				'no_found_rows'  => true,
			)
		)
	);
	return $ids;
}

/** Voldoet dit profiel aan de filters? */
function flipwork_past_filter( $k, $f ) {
	if ( $f['vak'] && ! array_intersect( $f['vak'], flipwork_vakgebied_slugs( $k['specialisme_ids'] ) ) ) {
		return false;
	}
	if ( $f['spec'] && ! array_intersect( $f['spec'], flipwork_term_slugs( $k['id'], 'specialisme' ) ) ) {
		return false;
	}
	if ( $f['tool'] && ! array_intersect( $f['tool'], flipwork_term_slugs( $k['id'], 'vaardigheid' ) ) ) {
		return false;
	}
	if ( $f['regio'] ) {
		$prov   = flipwork_term_slugs( $k['id'], 'provincie' );
		$remote = in_array( 'remote', $f['regio'], true ) && in_array( 'remote', $k['werkplekken'], true );
		if ( ! $remote && ! array_intersect( $f['regio'], $prov ) ) {
			return false;
		}
	}
	if ( $f['plek'] && ! array_intersect( $f['plek'], $k['werkplekken'] ) ) {
		return false;
	}
	if ( '5' === $f['erv'] && $k['ervaring_jaren'] < 5 ) {
		return false;
	}
	if ( '2' === $f['erv'] && ( $k['ervaring_jaren'] < 2 || $k['ervaring_jaren'] >= 5 ) ) {
		return false;
	}
	if ( '1' === $f['besch'] && ! in_array( $k['beschikbaarheid'], array( 'direct', '1_maand' ), true ) ) {
		return false;
	}
	if ( '3' === $f['besch'] && ! in_array( $k['beschikbaarheid'], array( 'direct', '1_maand', '2_3_maanden' ), true ) ) {
		return false;
	}
	if ( $f['actief'] && 'actief' !== $k['zoekstatus'] ) {
		return false;
	}
	if ( $f['q'] ) {
		$hooi = mb_strtolower( implode( ' ', array_merge( array( $k['functietitel'], $k['samenvatting'], $k['regio'], $k['code'] ), $k['tools'], $k['specialisme'], flipwork_term_lijst( flipwork_vakgebieden_van( $k['specialisme_ids'] ), 'specialisme' ), $k['provincie'], wp_list_pluck( $k['werkervaring'], 'functie' ), wp_list_pluck( $k['werkervaring'], 'soort' ), wp_list_pluck( $k['projecten'], 'titel' ), wp_list_pluck( $k['projecten'], 'branche' ) ) ) );
		$zin = trim( preg_replace( '/\s+/', ' ', mb_strtolower( $f['q'] ) ) );
		// Een functienaam van meer woorden ("grafisch ontwerper") vindt ook een andere naam voor hetzelfde vak.
		if ( false !== strpos( $zin, ' ' ) && false === mb_strpos( $hooi, $zin ) ) {
			foreach ( flipwork_verwante_woorden( $zin ) as $ander ) {
				if ( flipwork_bevat_term( $hooi, $ander ) ) {
					return true;
				}
			}
		}
		foreach ( explode( ' ', $zin ) as $woord ) {
			if ( '' === $woord || false !== mb_strpos( $hooi, $woord ) ) {
				continue;
			}
			// Andere namen voor hetzelfde vak: "hovenier" vindt ook "tuinman".
			$gevonden = false;
			foreach ( flipwork_verwante_woorden( $woord ) as $ander ) {
				if ( flipwork_bevat_term( $hooi, $ander ) ) {
					$gevonden = true;
					break;
				}
			}
			if ( ! $gevonden ) {
				return false;
			}
		}
	}
	return true;
}

/** Slugs van de vakgebieden bij een lijst functies. */
function flipwork_vakgebied_slugs( $term_ids ) {
	$slugs = array();
	foreach ( flipwork_vakgebieden_van( $term_ids ) as $id ) {
		$t = get_term( $id, 'specialisme' );
		if ( $t && ! is_wp_error( $t ) ) {
			$slugs[] = $t->slug;
		}
	}
	return $slugs;
}

function flipwork_term_slugs( $post_id, $taxonomy ) {
	$terms = get_the_terms( $post_id, $taxonomy );
	return ( $terms && ! is_wp_error( $terms ) ) ? wp_list_pluck( $terms, 'slug' ) : array();
}

/**
 * Zoekt en sorteert. Geeft array( 'items' => kandidaten met 'match', 'totaal', 'alle', 'paginas', 'telling' ).
 */
function flipwork_zoek( $f, $per_pagina = 10 ) {
	$alle  = flipwork_zichtbare_ids();
	$items = array();
	$tel   = array( 'vak' => array(), 'spec' => array(), 'tool' => array(), 'regio' => array(), 'plek' => array(), 'erv' => array( '0' => 0, '2' => 0, '5' => 0 ), 'besch' => array( '0' => 0, '1' => 0, '3' => 0 ) );
	foreach ( $alle as $id ) {
		$k = flipwork_kandidaat( $id );
		// Aantallen bij de filters: over alle zichtbare profielen.
		foreach ( flipwork_vakgebied_slugs( $k['specialisme_ids'] ) as $s ) {
			$tel['vak'][ $s ] = ( isset( $tel['vak'][ $s ] ) ? $tel['vak'][ $s ] : 0 ) + 1;
		}
		foreach ( flipwork_term_slugs( $id, 'specialisme' ) as $s ) {
			$tel['spec'][ $s ] = ( isset( $tel['spec'][ $s ] ) ? $tel['spec'][ $s ] : 0 ) + 1;
		}
		foreach ( flipwork_term_slugs( $id, 'vaardigheid' ) as $s ) {
			$tel['tool'][ $s ] = ( isset( $tel['tool'][ $s ] ) ? $tel['tool'][ $s ] : 0 ) + 1;
		}
		foreach ( flipwork_term_slugs( $id, 'provincie' ) as $s ) {
			$tel['regio'][ $s ] = ( isset( $tel['regio'][ $s ] ) ? $tel['regio'][ $s ] : 0 ) + 1;
		}
		foreach ( $k['werkplekken'] as $s ) {
			$tel['plek'][ $s ] = ( isset( $tel['plek'][ $s ] ) ? $tel['plek'][ $s ] : 0 ) + 1;
		}
		if ( in_array( 'remote', $k['werkplekken'], true ) ) {
			$tel['regio']['remote'] = ( isset( $tel['regio']['remote'] ) ? $tel['regio']['remote'] : 0 ) + 1;
		}
		++$tel['erv']['0'];
		if ( $k['ervaring_jaren'] >= 5 ) {
			++$tel['erv']['5'];
		} elseif ( $k['ervaring_jaren'] >= 2 ) {
			++$tel['erv']['2'];
		}
		++$tel['besch']['0'];
		if ( in_array( $k['beschikbaarheid'], array( 'direct', '1_maand' ), true ) ) {
			++$tel['besch']['1'];
		}
		if ( in_array( $k['beschikbaarheid'], array( 'direct', '1_maand', '2_3_maanden' ), true ) ) {
			++$tel['besch']['3'];
		}
		if ( flipwork_past_filter( $k, $f ) ) {
			$k['match'] = flipwork_match_huidig( $id );
			$items[]    = $k;
		}
	}
	usort(
		$items,
		function ( $a, $b ) {
			if ( $a['match']['procent'] !== $b['match']['procent'] ) {
				return $b['match']['procent'] - $a['match']['procent'];
			}
			return $b['gewijzigd'] - $a['gewijzigd'];
		}
	);
	$totaal  = count( $items );
	$paginas = max( 1, (int) ceil( $totaal / $per_pagina ) );
	$pagina  = min( $f['pagina'], $paginas );
	return array(
		'items'   => array_slice( $items, ( $pagina - 1 ) * $per_pagina, $per_pagina ),
		'totaal'  => $totaal,
		'alle'    => count( $alle ),
		'pagina'  => $pagina,
		'paginas' => $paginas,
		'telling' => $tel,
	);
}

/** Alle termen van een taxonomie, voor de filterlijsten. */
function flipwork_filter_terms( $taxonomy ) {
	$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => false, 'orderby' => 'name' ) );
	return is_wp_error( $terms ) ? array() : $terms;
}

/** Beste matches voor de homepage van een werkgever (zonder bewaarde en "niet nu"). */
function flipwork_beste_matches( $aantal = 12 ) {
	$weg   = array_merge( flipwork_bewaard(), flipwork_niet_nu() );
	$items = array();
	foreach ( flipwork_zichtbare_ids() as $id ) {
		if ( in_array( $id, $weg, true ) || flipwork_offers_between( $id, get_current_user_id() ) ) {
			continue;
		}
		$k          = flipwork_kandidaat( $id );
		$k['match'] = flipwork_match_huidig( $id );
		$items[]    = $k;
	}
	usort(
		$items,
		function ( $a, $b ) {
			return $b['match']['procent'] - $a['match']['procent'];
		}
	);
	return array(
		'items'  => array_slice( $items, 0, $aantal ),
		'totaal' => count( array_filter( $items, function ( $k ) {
			return $k['match']['procent'] >= 60 || empty( $k['match']['ingevuld'] );
		} ) ),
	);
}

/**
 * Groepen functies die hetzelfde vak zijn, alleen anders genoemd. Aanvullen kan met het filter flipwork_zoek_synoniemen.
 *
 * Zet alleen namen bij elkaar die je zonder twijfel voor elkaar zou inruilen. Elke groep werkt twee kanten op:
 * zoekt iemand op het ene woord, dan vindt hij ook alle andere. Een smallere functie hoeft er niet in
 * ("chauffeur" vindt "vrachtwagenchauffeur" al vanzelf), een naburig vak hoort er niet in: een
 * websitespecialist is geen webdesigner, een accountant geen boekhouder en een keukenmedewerker geen kok.
 * Geen losse onderwerpen of tools ("marketing", "wordpress"): die staan in veel profielen die niet over het vak gaan.
 * Elke term in kleine letters; een term van meer woorden telt als hij zo in het profiel staat.
 */
function flipwork_zoek_synoniemen() {
	$groepen = array(
		// Web en ICT: vormgeven, bouwen en beheren zijn drie verschillende vakken.
		array( 'webdesigner', 'web designer', 'websiteontwerper', 'website-ontwerper' ),
		array( 'webdeveloper', 'web developer', 'webontwikkelaar', 'front-end developer', 'frontend developer', 'front-end ontwikkelaar', 'frontend ontwikkelaar' ),
		array( 'websitespecialist', 'website specialist', 'websitebeheerder', 'website beheerder', 'wordpress-specialist', 'wordpress specialist', 'websitebouwer' ),
		array( 'softwareontwikkelaar', 'software developer', 'softwaredeveloper', 'software-engineer', 'software engineer', 'programmeur' ),
		array( 'servicedeskmedewerker', 'servicedesk medewerker', 'helpdeskmedewerker', 'helpdesk medewerker' ),
		// Vormgeving.
		array( 'grafisch ontwerper', 'grafisch vormgever', 'grafisch designer', 'graphic designer', 'vormgever' ),
		// Marketing.
		array( 'marketeer', 'marketingmedewerker', 'marketing medewerker', 'online marketeer', 'marketingspecialist' ),
		array( 'seo-specialist', 'seo specialist', 'seo-consultant', 'seo consultant' ),
		// Financiën en administratie.
		array( 'boekhouder', 'financieel administrateur', 'financieel administratief medewerker', 'financieel medewerker' ),
		array( 'accountant', 'registeraccountant', 'accountant-administratieconsulent' ),
		// Zorg: een verzorgende ig is iets anders dan een verpleegkundige.
		array( 'verpleegkundige', 'verpleger', 'verpleegster' ),
		array( 'verzorgende', 'verzorgende ig', 'verzorgende-ig' ),
		// Vervoer: een bezorger rijdt niet met een vrachtwagen.
		array( 'vrachtwagenchauffeur', 'truckchauffeur', 'chauffeur ce', 'chauffeur c' ),
		array( 'bezorger', 'koerier', 'pakketbezorger' ),
		// Techniek en bouw.
		array( 'elektricien', 'elektromonteur', 'monteur elektrotechniek' ),
		array( 'loodgieter', 'sanitairmonteur', 'sanitair monteur' ),
		array( 'timmerman', 'allround timmerman', 'bouwtimmerman' ),
		// Groen.
		array( 'hovenier', 'tuinman', 'tuinier', 'hoveniersmedewerker', 'groenmedewerker' ),
		// Horeca: een keukenmedewerker is geen kok.
		array( 'kok', 'chef-kok', 'chefkok', 'zelfstandig werkend kok', 'kok zelfstandig werkend' ),
		// Verkoop en klantcontact.
		array( 'verkoper', 'verkoopmedewerker', 'verkoop medewerker', 'salesmedewerker', 'sales medewerker' ),
		array( 'accountmanager', 'account manager', 'vertegenwoordiger' ),
		array( 'klantenservicemedewerker', 'klantenservice medewerker', 'medewerker klantenservice', 'klantcontactmedewerker', 'customer service medewerker' ),
		// Personeel: werven is iets anders dan HR-advies.
		array( 'recruiter', 'intercedent', 'recruitmentconsultant', 'recruitment consultant' ),
		array( 'hr-adviseur', 'hr adviseur', 'personeelsadviseur', 'p&o-adviseur', 'p&o adviseur' ),
		array( 'hr-medewerker', 'hr medewerker', 'medewerker personeelszaken', 'p&o-medewerker', 'p&o medewerker' ),
		// Onderwijs en logistiek.
		array( 'docent', 'leraar', 'leerkracht', 'onderwijzer' ),
		array( 'magazijnmedewerker', 'orderpicker', 'logistiek medewerker' ),
	);
	return (array) apply_filters( 'flipwork_zoek_synoniemen', $groepen );
}

/**
 * Hoort dit zoekwoord bij deze term? Alleen als het de term zelf is, of een meervoud of andere vorm ervan
 * ("tuinmannen", "koks", "leraren"). Een langer woord dat de term toevallig bevat, telt niet:
 * "projectontwikkelaar" is geen "ontwikkelaar" en "websitespecialist" geen "website".
 */
function flipwork_is_vorm_van( $woord, $term ) {
	if ( $woord === $term ) {
		return true;
	}
	foreach ( array( 's', "'s", 'en', 'n', 'e' ) as $v ) {
		if ( $woord === $term . $v ) {
			return true;
		}
	}
	// tuinman > tuinmannen of tuinlieden.
	if ( 'man' === mb_substr( $term, -3 ) && in_array( $woord, array( $term . 'nen', mb_substr( $term, 0, -3 ) . 'lieden' ), true ) ) {
		return true;
	}
	// leraar > leraren: de dubbele klinker wordt enkel.
	if ( preg_match( '/^(.*)([aeou])\2([^aeiou])$/u', $term, $m ) && $woord === $m[1] . $m[2] . $m[3] . 'en' ) {
		return true;
	}
	return false;
}

/** Staat deze term als los woord (of in meervoud) in de tekst? "kok" vindt "kok" en "koks", maar niet "kokosnoot". */
function flipwork_bevat_term( $hooi, $term ) {
	$patroon = '/(?<![\p{L}\p{N}])' . preg_quote( $term, '/' ) . "(?:s|'s|en|n|e)?(?![\p{L}\p{N}])/u";
	return 1 === preg_match( $patroon, $hooi );
}

/** Andere namen voor hetzelfde vak als dit zoekwoord (zonder het woord zelf). */
function flipwork_verwante_woorden( $woord ) {
	$woord = mb_strtolower( trim( (string) $woord ) );
	if ( mb_strlen( $woord ) < 3 ) {
		return array();
	}
	$uit = array();
	foreach ( flipwork_zoek_synoniemen() as $groep ) {
		foreach ( $groep as $lid ) {
			if ( flipwork_is_vorm_van( $woord, mb_strtolower( (string) $lid ) ) ) {
				foreach ( $groep as $ander ) {
					$ander = mb_strtolower( (string) $ander );
					if ( $ander !== $woord && mb_strlen( $ander ) >= 3 ) {
						$uit[] = $ander;
					}
				}
				break;
			}
		}
	}
	return array_values( array_unique( $uit ) );
}
