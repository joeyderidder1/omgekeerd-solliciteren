<?php
/**
 * Installatie: pagina's met blokken aanmaken, de homepage vullen en gegevens van versie 1 omzetten.
 * Alles hier is veilig om vaker te draaien: bestaande pagina's en eigen teksten blijven staan.
 */

defined( 'ABSPATH' ) || exit;

/** Inhoud van een pagina met één blok. */
function flipwork_blok_inhoud( $blok, $attrs = array() ) {
	return '<!-- wp:' . $blok . ( $attrs ? ' ' . wp_json_encode( $attrs, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) : '' ) . ' /-->';
}

/** De vaste pagina's (inloggen, overzicht, profiel, zoeken). Bestaande pagina's worden niet overschreven. */
function flipwork_create_pages() {
	$pages = (array) get_option( 'flipwork_pages', array() );
	foreach ( flipwork_pagina_lijst() as $key => $p ) {
		$id = isset( $pages[ $key ] ) ? (int) $pages[ $key ] : 0;
		if ( $id && get_post_status( $id ) && 'trash' !== get_post_status( $id ) ) {
			continue;
		}
		$bestaand = get_page_by_path( $p[1] );
		if ( $bestaand && 'trash' !== $bestaand->post_status ) {
			$pages[ $key ] = (int) $bestaand->ID;
			continue;
		}
		$id = wp_insert_post(
			array(
				'post_type'    => 'page',
				'post_status'  => isset( $p[3] ) ? $p[3] : 'publish',
				'post_title'   => $p[0],
				'post_name'    => $p[1],
				// wp_insert_post haalt backslashes weg; zonder wp_slash breken \n en \" in de blokinstellingen.
				'post_content' => wp_slash( 'inhoud' === $p[2] ? flipwork_pagina_inhoud( $key ) : flipwork_blok_inhoud( $p[2] ) ),
			)
		);
		if ( $id && ! is_wp_error( $id ) ) {
			$pages[ $key ] = (int) $id;
			update_post_meta( $id, '_wp_page_template', 'volle-breedte' );
		}
	}
	update_option( 'flipwork_pages', $pages );
}

/** De blokken van de homepage, in de volgorde van het ontwerp. */
function flipwork_home_inhoud() {
	// Alle blokken, compact opgemaakt (4.2). Uitgelichte profielen staat op de plek van Voorbeeldprofielen.
	// Quotes staat er sinds 4.12 niet meer standaard in: tijdens de testfase zijn er nog geen echte ervaringen.
	// De prijzen staan sinds 4.13 op de pagina Voor bedrijven; de homepage is voor werkzoekenden.
	$blokken = array( 'welkom', 'hero', 'grote-foto', 'band', 'kandidaten-boog', 'uitgelicht', 'foto:kandidaat', 'zo-werkt-het', 'tijdlijn', 'snel-zoeken', 'foto:werkgever', 'cijfers', 'verschil', 'privacy', 'vragen', 'slot' );
	$fotos   = flipwork_home_fotoblokken();
	$out     = array();
	foreach ( $blokken as $b ) {
		if ( 0 === strpos( $b, 'foto:' ) ) {
			$out[] = flipwork_blok_inhoud( 'flipwork/tekst-beeld', $fotos[ substr( $b, 5 ) ] );
		} elseif ( isset( flipwork_blok_defs()[ $b ] ) ) {
			$out[] = flipwork_blok_inhoud( 'flipwork/' . $b );
		}
	}
	return implode( "\n\n", $out );
}

/** De twee blokken Tekst met foto op de homepage: één voor werkzoekenden, één voor werkgevers. */
function flipwork_home_fotoblokken() {
	return array(
		'kandidaat' => array(
			'foto'      => flipwork_img( 'kandidaat-telefoon.webp', 'Een jonge man in een geruit overhemd kijkt lachend naar zijn telefoon' ),
			'label'     => 'Voor werkzoekenden',
			'kop'       => 'Geen brieven, *geen vacaturelijsten*',
			'tekst'     => "Je maakt één keer een anoniem profiel en reageert op wat binnenkomt: ja, nee of ja-maar. Een aanbod staat op je telefoon, met functie en salaris.\n\nBlokkeer je huidige werkgever, dan ziet die je profiel niet.",
			'knop'      => 'Maak je profiel',
			'knop_link' => 'pagina:registreren',
		),
		'werkgever' => array(
			'foto'        => flipwork_img( 'werkgever-handdruk.webp', 'Een werkgever en een nieuwe collega geven elkaar een hand in een licht kantoor' ),
			'foto_rechts' => true,
			'achtergrond' => 'zacht',
			'label'       => 'Voor werkgevers',
			'kop'         => 'Kies zelf je *nieuwe collega*',
			'tekst'       => "Zoek op ervaring, vaardigheden en regio en stuur een aanbod naar wie past. Zegt de kandidaat ja, dan zien jullie elkaar en plan je het eerste gesprek.\n\nGeen stapels brieven en geen bureau ertussen. Je betaalt per contact, of pas als je iemand aanneemt.",
			'knop'        => 'Alles voor bedrijven',
			'knop_link'   => 'pagina:bedrijven',
		),
	);
}

/**
 * Update 3.3: de twee fotoblokken op een bestaande homepage zetten, één keer per site.
 * Na het blok Voorbeeldprofielen (werkzoekenden) en na Snel kandidaten zoeken (werkgevers).
 * Staat zo'n blok er niet, dan komt de foto vóór het blok Veelgestelde vragen, of anders onderaan.
 * Staat er al een blok Tekst met foto op de homepage, dan gebeurt er niets. De oude versie blijft als revisie bewaard.
 */
function flipwork_installeer_fotoblokken_33() {
	if ( get_option( 'flipwork_fotoblokken_33' ) ) {
		return;
	}
	update_option( 'flipwork_fotoblokken_33', 1, false );
	$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	if ( ! $front || ! get_post_status( $front ) ) {
		return;
	}
	$inhoud = (string) get_post_field( 'post_content', $front );
	// Alleen een homepage van Flipwork (met Flipwork-blokken), en niet als er al een fotoblok op staat.
	if ( false === strpos( $inhoud, '<!-- wp:flipwork/' ) || has_block( 'flipwork/tekst-beeld', $inhoud ) ) {
		return;
	}
	$blokken = parse_blocks( $inhoud );
	$fotos   = flipwork_home_fotoblokken();
	$plekken = array(
		'kandidaat' => 'flipwork/profielen',
		'werkgever' => 'flipwork/snel-zoeken',
	);
	foreach ( $plekken as $wie => $na ) {
		$nieuw = array(
			'blockName'    => 'flipwork/tekst-beeld',
			'attrs'        => $fotos[ $wie ],
			'innerBlocks'  => array(),
			'innerHTML'    => '',
			'innerContent' => array(),
		);
		$plek = null;
		foreach ( $blokken as $i => $blok ) {
			if ( $na === $blok['blockName'] ) {
				$plek = $i + 1;
				break;
			}
		}
		if ( null === $plek ) {
			foreach ( $blokken as $i => $blok ) {
				if ( 'flipwork/vragen' === $blok['blockName'] ) {
					$plek = $i;
					break;
				}
			}
		}
		if ( null === $plek ) {
			$plek = count( $blokken );
		}
		array_splice( $blokken, $plek, 0, array( $nieuw ) );
	}
	wp_update_post( array( 'ID' => $front, 'post_content' => wp_slash( serialize_blocks( $blokken ) ) ) );
}

/**
 * Homepage vullen. Alleen als er nog geen homepage is, of als de huidige homepage geen blokken heeft
 * (zoals bij versie 1, waar de homepage uit ACF-velden kwam). Eerdere inhoud blijft bewaard als revisie.
 */
function flipwork_installeer_homepage( $forceer = false ) {
	if ( ! $forceer && 'flipwork' !== get_stylesheet() && 'flipwork' !== get_template() ) {
		return;
	}
	$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	if ( $front && get_post_status( $front ) ) {
		$inhoud = (string) get_post_field( 'post_content', $front );
		if ( ! $forceer && has_blocks( $inhoud ) ) {
			return;
		}
		wp_update_post( array( 'ID' => $front, 'post_content' => wp_slash( flipwork_home_inhoud() ) ) );
		update_post_meta( $front, '_wp_page_template', 'volle-breedte' );
		return;
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Home',
			'post_name'    => 'home',
			'post_content' => wp_slash( flipwork_home_inhoud() ),
		)
	);
	if ( $id && ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_page_template', 'volle-breedte' );
		update_option( 'show_on_front', 'page' );
		update_option( 'page_on_front', $id );
	}
}

/** Na het activeren van het thema: menu's en homepage klaarzetten. */
add_action(
	'after_switch_theme',
	function () {
		if ( flipwork_overstap_bezig() ) {
			return;
		}
		flipwork_installeer_menus();
		flipwork_installeer_homepage();
	}
);

/**
 * Van versie 1 naar 2:
 * - pagina's die alleen een oude shortcode bevatten krijgen het nieuwe blok (andere pagina's blijven zoals ze zijn);
 * - "werkvorm" (één keuze) wordt "werkplekken" (meerdere keuzes).
 */
function flipwork_migreer_v1() {
	$map = array(
		'flipwork_inloggen'    => 'flipwork/inloggen',
		'flipwork_registreren' => 'flipwork/inloggen',
		'flipwork_dashboard'   => 'flipwork/overzicht',
		'flipwork_profiel'     => 'flipwork/mijn-profiel',
		'flipwork_zoeken'      => 'flipwork/zoeken',
	);
	foreach ( (array) get_option( 'flipwork_pages', array() ) as $id ) {
		$inhoud = trim( (string) get_post_field( 'post_content', (int) $id ) );
		$kaal   = trim( preg_replace( '#<!-- /?wp:(shortcode|paragraph)[^>]*-->|</?p>#', '', $inhoud ) );
		if ( preg_match( '/^\[(flipwork_[a-z]+)\]$/', $kaal, $m ) && isset( $map[ $m[1] ] ) ) {
			wp_update_post( array( 'ID' => (int) $id, 'post_content' => flipwork_blok_inhoud( $map[ $m[1] ] ) ) );
			update_post_meta( (int) $id, '_wp_page_template', 'volle-breedte' );
		}
	}

	$ids = get_posts(
		array(
			'post_type'   => 'kandidaat',
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
			'meta_query'  => array( array( 'key' => 'werkvorm', 'compare' => 'EXISTS' ) ), // phpcs:ignore WordPress.DB.SlowDBQuery
		)
	);
	foreach ( $ids as $id ) {
		$oud = (string) get_post_meta( $id, 'werkvorm', true );
		if ( ! get_post_meta( $id, 'werkplekken', true ) && $oud ) {
			update_post_meta( $id, 'werkplekken', array( $oud ) );
		}
	}
}

/**
 * Update 4.2: de menulink "Zo werkt het" (naar #zo-werkt-het op de homepage) gaat naar de nieuwe pagina
 * Zo werkt het (/werkwijze/), met de uitgebreide uitleg van beide routes. Eén keer per site.
 * Alleen in het bezoekersmenu en alleen als de link nog naar het anker op de homepage wijst.
 */
function flipwork_installeer_werkwijze_42() {
	if ( get_option( 'flipwork_werkwijze_42' ) ) {
		return;
	}
	$pid = flipwork_page_id( 'werkwijze' );
	if ( ! $pid || 'publish' !== get_post_status( $pid ) ) {
		return;
	}
	update_option( 'flipwork_werkwijze_42', 1, false );
	$locaties = get_nav_menu_locations();
	if ( empty( $locaties['flipwork-bezoeker'] ) ) {
		return;
	}
	$menu = (int) $locaties['flipwork-bezoeker'];
	foreach ( (array) wp_get_nav_menu_items( $menu ) as $mi ) {
		if ( (int) $mi->object_id === $pid ) {
			return;
		}
	}
	foreach ( (array) wp_get_nav_menu_items( $menu ) as $mi ) {
		if ( 'custom' !== $mi->type || ! preg_match( '~#zo-werkt-het$~', (string) $mi->url ) ) {
			continue;
		}
		wp_update_nav_menu_item(
			$menu,
			(int) $mi->ID,
			array(
				'menu-item-title'     => $mi->title,
				'menu-item-status'    => 'publish',
				'menu-item-position'  => (int) $mi->menu_order,
				'menu-item-parent-id' => (int) $mi->menu_item_parent,
				'menu-item-type'      => 'post_type',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $pid,
			)
		);
		return;
	}
}

/**
 * 4.10.2: de oude voorbeeldzin over verwante functies ("zoek je een webdesigner, dan vind je ook een websitespecialist")
 * klopte niet meer. Pagina's waarop die zin nog letterlijk staat, krijgen de nieuwe zin. Eén keer; een eigen tekst blijft staan.
 */
function flipwork_installeer_tekst_4102() {
	if ( get_option( 'flipwork_tekst_4102' ) ) {
		return;
	}
	update_option( 'flipwork_tekst_4102', 1, false );
	$oud   = 'Verwante functies tellen mee: zoek je een webdesigner, dan vind je ook een websitespecialist.';
	$nieuw = 'Andere namen voor hetzelfde vak tellen mee: zoek je een hovenier, dan vind je ook een tuinman.';
	$ids   = get_posts(
		array(
			'post_type'   => array( 'page', 'wp_block', 'wp_template', 'wp_template_part' ),
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
			's'           => 'websitespecialist',
		)
	);
	foreach ( $ids as $id ) {
		$inhoud = (string) get_post_field( 'post_content', $id );
		if ( false !== strpos( $inhoud, $oud ) ) {
			wp_update_post( array( 'ID' => (int) $id, 'post_content' => wp_slash( str_replace( $oud, $nieuw, $inhoud ) ) ) );
		}
	}
}

/**
 * 4.12.0: testfeedback op de teksten. Eén keer per site, op pagina's, herbruikbare blokken en sjablonen:
 * - kapotte regeleinden in blokinstellingen ("ja-maar.nnGeen brieven") worden weer een lege regel;
 * - de privacybelofte zegt wat echt klopt: je werkgever ziet je profiel niet als je die blokkeert;
 * - de oude standaardkoppen en -zinnen uit de testfeedback krijgen de nieuwe tekst.
 * Alleen letterlijke oude standaardteksten worden vervangen; een eigen tekst blijft staan.
 */
function flipwork_tekst_vervangingen_4120() {
	return array(
		'Het aanbod komt *naar jou toe.*'                          => 'Geen brieven, *geen vacaturelijsten*',
		"Je maakt één keer een anoniem profiel. Daarna sturen bedrijven je een aanbod met functie en salaris, gewoon op je telefoon. Jij zegt ja, nee of ja-maar.\n\nGeen brieven en geen eindeloze vacaturelijsten. Je huidige werkgever kijkt niet mee." => "Je maakt één keer een anoniem profiel en reageert op wat binnenkomt: ja, nee of ja-maar. Een aanbod staat op je telefoon, met functie en salaris.\n\nBlokkeer je huidige werkgever, dan ziet die je profiel niet.",
		'Je huidige werkgever kijkt niet mee.'                     => 'Blokkeer je huidige werkgever, dan ziet die je profiel niet.',
		'Je werkgever kijkt niet mee'                              => 'Blokkeer je werkgever, dan ziet die je profiel niet',
		'Blokkeer bedrijven die je profiel nooit mogen zien.'      => 'Zet je huidige werkgever, of elk ander bedrijf, op je blokkeerlijst. Je profiel komt dan nooit in hun zoekresultaten.',
		'Zo blijft je huidige werkgever buiten beeld en blijft het gesprek professioneel.' => 'Blokkeer je huidige werkgever, dan ziet die je profiel niet.',
		'Geen swipen en geen matches. Een serieus platform voor mensen die hun vak serieus nemen.' => 'Geen swipen en geen likes. Een bedrijf stuurt een echt aanbod, met functie en salaris.',
		'Betaal pas *bij resultaat.*'                              => '10% bij aanname, *of €195 per kandidaat die ja zegt*',
		'Anders dan een *vacaturesite.*'                           => 'Zonder salaris kan een bedrijf *geen aanbod sturen*',
		// Eén slogan: Bedrijven vinden jou (zoals in het logo en de sitetitel). "Laat je vinden" blijft de oproep.
		"Bedrijven\nkomen [foto1] naar\njou. [foto2]"              => "Bedrijven\nvinden [foto1]\njou [foto2]",
		"Bedrijven\nkomen [foto1] naar\njou [foto2]"               => "Bedrijven\nvinden [foto1]\njou [foto2]",
		'Bedrijven komen *naar jou.*'                              => 'Bedrijven *vinden jou*',
		'Laat je vinden door bedrijven die bij je passen.'         => 'Laat je vinden',
		'Bedrijven kiezen zelf hun nieuwe collega.'                => 'Bedrijven vinden jou',
	);
}

/** Past de vervangingen toe op één tekstwaarde. */
function flipwork_tekst_herstel_4120( $tekst ) {
	// Eerst de regeleinden: "zin.nnVolgende" was "zin.\n\nVolgende" voordat de backslashes wegvielen.
	$tekst = preg_replace( '/([.!?…])nn(?=\p{Lu})/u', "$1\n\n", $tekst );
	return strtr( $tekst, flipwork_tekst_vervangingen_4120() );
}

/**
 * Een kop eindigt niet meer met een punt (testfeedback: 12 van de 13 koppen eindigden zo).
 * "Zo werkt het, *stap voor stap.*" wordt "Zo werkt het, *stap voor stap*"; een foto achteraan blijft staan.
 * Een punt midden in de kop blijft staan, net als ... en ?!
 */
function flipwork_kop_zonder_punt( $kop ) {
	return preg_replace( '/(?<!\.)\.(\*?)(\s*\[foto\d?\])?\s*$/u', '$1$2', $kop );
}

/** Loopt door alle instellingen van een blok (ook lijsten) en herstelt elke tekst. */
function flipwork_blok_attrs_herstel_4120( $waarde, $sleutel = '' ) {
	if ( is_string( $waarde ) ) {
		$waarde = flipwork_tekst_herstel_4120( $waarde );
		return in_array( $sleutel, array( 'kop', 'cta_kop' ), true ) ? flipwork_kop_zonder_punt( $waarde ) : $waarde;
	}
	if ( is_array( $waarde ) ) {
		foreach ( $waarde as $k => $v ) {
			$waarde[ $k ] = flipwork_blok_attrs_herstel_4120( $v, (string) $k );
		}
	}
	return $waarde;
}

function flipwork_blokken_herstel_4120( $blokken ) {
	foreach ( $blokken as $i => $blok ) {
		if ( ! empty( $blok['blockName'] ) && 0 === strpos( $blok['blockName'], 'flipwork/' ) && ! empty( $blok['attrs'] ) ) {
			$blokken[ $i ]['attrs'] = flipwork_blok_attrs_herstel_4120( $blok['attrs'] );
		}
		if ( ! empty( $blok['innerBlocks'] ) ) {
			$blokken[ $i ]['innerBlocks'] = flipwork_blokken_herstel_4120( $blok['innerBlocks'] );
		}
	}
	return $blokken;
}

function flipwork_installeer_tekst_4120() {
	if ( get_option( 'flipwork_tekst_4120' ) ) {
		return;
	}
	update_option( 'flipwork_tekst_4120', 1, false );
	$ids = get_posts(
		array(
			'post_type'   => array( 'page', 'wp_block', 'wp_template', 'wp_template_part' ),
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
		)
	);
	foreach ( $ids as $id ) {
		$inhoud = (string) get_post_field( 'post_content', $id );
		if ( false === strpos( $inhoud, '<!-- wp:flipwork/' ) ) {
			continue;
		}
		$oud    = parse_blocks( $inhoud );
		$nieuw  = flipwork_blokken_herstel_4120( $oud );
		if ( $nieuw !== $oud ) {
			wp_update_post( array( 'ID' => (int) $id, 'post_content' => wp_slash( serialize_blocks( $nieuw ) ) ) );
		}
	}
}

/**
 * 4.13.0: de prijzen gaan van de homepage naar de pagina Voor bedrijven. Eén keer per site, alleen als die pagina
 * online staat. Op de homepage:
 * - de blokken Homepage: prijzen en Homepage: prijzen als liniaal gaan eraf;
 * - links naar #prijzen gaan naar de prijzen op Voor bedrijven;
 * - de knop van het fotoblok Voor werkgevers ("Bekijk kandidaten") wordt "Alles voor bedrijven", als die nog de standaardtekst heeft.
 * De oude versie blijft als revisie bewaard.
 */
function flipwork_installeer_bedrijven_413() {
	if ( get_option( 'flipwork_bedrijven_413' ) ) {
		return;
	}
	$pid = flipwork_page_id( 'bedrijven' );
	if ( ! $pid || 'publish' !== get_post_status( $pid ) ) {
		return;
	}
	update_option( 'flipwork_bedrijven_413', 1, false );
	$front = 'page' === get_option( 'show_on_front' ) ? (int) get_option( 'page_on_front' ) : 0;
	if ( ! $front || ! get_post_status( $front ) || $front === $pid ) {
		return;
	}
	$inhoud = (string) get_post_field( 'post_content', $front );
	if ( false === strpos( $inhoud, '<!-- wp:flipwork/' ) ) {
		return;
	}
	$oud   = parse_blocks( $inhoud );
	$nieuw = array();
	foreach ( $oud as $blok ) {
		if ( in_array( $blok['blockName'], array( 'flipwork/prijzen', 'flipwork/prijzen-liniaal' ), true ) ) {
			continue;
		}
		$nieuw[] = flipwork_blok_bedrijven_413( $blok );
	}
	// Alleen opslaan als er echt iets veranderde; anders geen lege revisie.
	if ( $nieuw !== $oud ) {
		wp_update_post( array( 'ID' => $front, 'post_content' => wp_slash( serialize_blocks( $nieuw ) ) ) );
	}
}

function flipwork_blok_bedrijven_413( $blok ) {
	if ( ! empty( $blok['blockName'] ) && 0 === strpos( $blok['blockName'], 'flipwork/' ) && ! empty( $blok['attrs'] ) ) {
		array_walk_recursive(
			$blok['attrs'],
			function ( &$w ) {
				if ( is_string( $w ) && in_array( trim( $w ), array( '#prijzen', 'pagina:home#prijzen', 'pagina:prijzen' ), true ) ) {
					$w = 'pagina:bedrijven#prijzen';
				}
			}
		);
		$a = $blok['attrs'];
		if ( 'flipwork/tekst-beeld' === $blok['blockName'] && isset( $a['knop'], $a['knop_link'] ) && 'Bekijk kandidaten' === $a['knop'] && 'pagina:zoeken' === $a['knop_link'] && isset( $a['label'] ) && 'Voor werkgevers' === $a['label'] ) {
			$blok['attrs']['knop']      = 'Alles voor bedrijven';
			$blok['attrs']['knop_link'] = 'pagina:bedrijven';
		}
	}
	if ( ! empty( $blok['innerBlocks'] ) ) {
		$blok['innerBlocks'] = array_map( 'flipwork_blok_bedrijven_413', $blok['innerBlocks'] );
	}
	return $blok;
}

/**
 * De oude pagina Prijzen stuurt door naar de prijzen op Voor bedrijven, zodat oude links blijven werken.
 * Zet je de pagina Voor bedrijven offline, dan toont Prijzen weer zichzelf.
 */
add_action(
	'template_redirect',
	function () {
		$prijzen = flipwork_page_id( 'prijzen' );
		$pid     = flipwork_page_id( 'bedrijven' );
		if ( ! $prijzen || ! $pid || $prijzen === $pid || ! is_page( $prijzen ) || 'publish' !== get_post_status( $pid ) ) {
			return;
		}
		wp_safe_redirect( strtok( (string) get_permalink( $pid ), '#' ) . '#prijzen', 301 );
		exit;
	}
);
