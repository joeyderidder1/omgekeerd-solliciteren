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
			'tekst'     => "Je maakt één keer een anoniem profiel en reageert op wat binnenkomt: ja, nee of ja-maar. Een aanbod staat op je telefoon, met functie en salaris.\n\nZet je huidige werkgever op je blokkeerlijst. Ingelogd ziet die je profiel dan niet.",
			'knop'      => 'Maak je profiel',
			'knop_link' => 'pagina:registreren',
		),
		'werkgever' => array(
			'foto'        => flipwork_img( 'werkgever-handdruk.webp', 'Een werkgever en een nieuwe collega geven elkaar een hand in een licht kantoor' ),
			'foto_rechts' => true,
			'achtergrond' => 'zacht',
			'label'       => 'Voor werkgevers',
			'kop'         => 'Kies zelf je *nieuwe collega*',
			'tekst'       => "Zoek op ervaring, vaardigheden en regio en stuur een aanbod naar wie past. Zegt de kandidaat ja, dan krijg je naam, contactgegevens en cv en plan je het eerste gesprek.\n\nGeen stapels brieven en geen bureau ertussen. Je betaalt per contact, of pas als je iemand aanneemt.",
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

/**
 * 4.14.0: testfeedback op privacy en voorwaarden. Eén keer per site, op pagina's, herbruikbare blokken en sjablonen.
 * Alleen letterlijke oude standaardteksten in Flipwork-blokken worden vervangen; een eigen tekst blijft staan:
 * - de blokkeerlijst belooft niet meer "nooit": een geblokkeerd bedrijf ziet je profiel niet als het is ingelogd;
 * - wat een bedrijf na een ja krijgt, is overal dezelfde lijst (naam, contactgegevens, cv, werkgevers en klanten);
 * - "Pas als de kandidaat ja zegt, zien ze elkaar" zegt nu wat er echt gebeurt;
 * - de voornaam is verplicht, maar een bedrijf ziet hem pas na een ja;
 * - de tijdlijn heet geen "eerste week" meer (hij loopt tot dag 9).
 */
function flipwork_tekst_vervangingen_414() {
	return array(
		'Zet je huidige werkgever op je blokkeerlijst. Dan ziet dat bedrijf je profiel nooit. We vragen' => 'Zet je huidige werkgever op je blokkeerlijst. Dan ziet dat bedrijf je profiel niet als het is ingelogd en kan het je geen aanbod sturen. We vragen',
		'Niet als je het bedrijf op je blokkeerlijst zet. Dan komt je profiel nooit in hun zoekresultaten.' => 'Niet als je het bedrijf op je blokkeerlijst zet. Dan ziet het je profiel niet als het is ingelogd en kan het je geen aanbod sturen. Zet je je profiel zelf openbaar, dan kan iedereen het zonder account zien, ook je werkgever, maar nooit met je naam.',
		'Zet je huidige werkgever op je **blokkeerlijst**. Dan komt dat bedrijf je profiel nooit tegen, ook niet in de zoekresultaten.' => 'Zet je huidige werkgever op je **blokkeerlijst**. Dan ziet dat bedrijf je profiel niet als het is ingelogd en kan het je geen aanbod sturen.',
		'Zet je huidige werkgever, of elk ander bedrijf, op je blokkeerlijst. Je profiel komt dan nooit in hun zoekresultaten.' => 'Zet je huidige werkgever, of elk ander bedrijf, op je blokkeerlijst. Ingelogd ziet dat bedrijf je profiel dan niet, en het kan je geen aanbod sturen.',
		'Blokkeer je werkgever, dan ziet die je profiel niet' => 'Blokkeer je huidige werkgever',
		'Blokkeer je huidige werkgever, dan ziet die je profiel niet.' => 'Zet je huidige werkgever op je blokkeerlijst. Ingelogd ziet die je profiel dan niet.',
		'Pas als jij ja zegt, delen we je naam, cv en contactgegevens.' => 'Pas als jij ja zegt, delen we je naam, contactgegevens en cv, en de namen van je werkgevers en klanten.',
		'Pas als de kandidaat ja zegt, zien ze elkaar.' => 'De kandidaat ziet bij een aanbod meteen welk bedrijf het is. Zegt de kandidaat ja, dan krijgen ze elkaars naam en contactgegevens.',
		'Zegt de kandidaat ja, dan zien jullie elkaar en plan je het eerste gesprek.' => 'Zegt de kandidaat ja, dan krijg je naam, contactgegevens en cv en plan je het eerste gesprek.',
		'Je vak, vaardigheden, ervaring en wat je zoekt. Naam en foto zijn niet nodig.' => 'Je vak, vaardigheden, ervaring en wat je zoekt. Je voornaam is verplicht, maar bedrijven zien je naam pas na jouw ja. Een foto is niet nodig.',
		'Na jouw ja krijgt het bedrijf je naam, cv en contactgegevens.' => 'Na jouw ja krijgt het bedrijf je naam, contactgegevens en cv, en de namen van je werkgevers en klanten. Jij krijgt de contactgegevens van het bedrijf.',
		'Na een ja zie je naam, cv en contactgegevens.' => 'Na een ja zie je naam, contactgegevens en cv, en de namen van werkgevers en klanten.',
		'Ongeveer tien minuten. Zonder naam of foto.' => 'Ongeveer tien minuten. Je naam blijft verborgen, een foto is niet nodig.',
		'Na jouw ja delen we je naam, cv en contact.' => 'Na jouw ja delen we je naam, contactgegevens, cv en werkgevers.',
		'Zo kan een eerste week eruitzien. Jij bepaalt het tempo.' => 'Zo kunnen de eerste dagen eruitzien, van profiel tot kennismaking. Jij bepaalt het tempo.',
		'Zo kan een eerste week eruitzien voor een werkzoekende. Jij bepaalt het tempo.' => 'Zo kunnen de eerste dagen eruitzien voor een werkzoekende, van profiel tot kennismaking. Jij bepaalt het tempo.',
		'Je vak, vaardigheden, ervaring en wat je wilt verdienen. Zonder naam of foto, in ongeveer tien minuten.' => 'Je vak, vaardigheden, ervaring en wat je wilt verdienen, in ongeveer tien minuten. Je naam zien bedrijven pas na je ja, een foto is niet nodig.',
		'Pas na jouw ja ziet het bedrijf je naam, cv en contact. Bij nee blijf je anoniem.' => 'Pas na jouw ja ziet het bedrijf je naam, contactgegevens en cv. Bij nee blijf je anoniem.',
		'Je naam, foto, werkgevers en klanten zien bedrijven niet.' => 'Je naam, werkgevers en klanten zien bedrijven pas na jouw ja. Je voornaam is verplicht bij het aanmelden; een foto vragen we niet.',
		'**Ja:** we delen je naam, cv en contactgegevens met dit ene bedrijf.' => '**Ja:** we delen je naam, contactgegevens en cv, en de namen van je werkgevers en klanten met dit ene bedrijf. Jij krijgt de contactgegevens van het bedrijf.',
		'De naam, de huidige werkgever en contactgegevens blijven verborgen.' => 'De naam, de namen van werkgevers en klanten en de contactgegevens blijven verborgen tot de kandidaat ja zegt.',
		'**Ja:** je ziet naam, cv en contactgegevens.' => '**Ja:** je ziet naam, contactgegevens en cv, en de namen van werkgevers en klanten.',
		'Pas als jij een aanbod van dat bedrijf accepteert. Andere bedrijven blijven alleen je anonieme profiel zien.' => 'Pas als jij een aanbod van dat bedrijf accepteert. Je voornaam is verplicht bij het aanmelden, maar die zien bedrijven pas na jouw ja. Andere bedrijven blijven alleen je anonieme profiel zien.',
		'Bedrijven zien je naam pas als jij ja zegt.' => 'Verplicht. Bedrijven zien je naam pas als jij ja zegt op hun aanbod.',
		'Naam, foto, huidige werkgever, klanten en contactgegevens blijven verborgen.' => 'Naam, werkgevers, klanten en contactgegevens blijven verborgen. Een foto vragen we niet.',
		'Zegt de kandidaat ja op je aanbod, dan zie je naam, cv en contactgegevens.' => 'Zegt de kandidaat ja op je aanbod, dan zie je naam, contactgegevens en cv, en de namen van werkgevers en klanten.',
		'Een geblokkeerd bedrijf ziet hun profiel niet.' => 'Een geblokkeerd bedrijf ziet hun profiel niet als het is ingelogd, en kan geen aanbod sturen.',
	);
}

/** Vervangt de oude standaardteksten in alle instellingen van Flipwork-blokken (ook lijsten). */
function flipwork_blokken_vervang( $blokken, $map ) {
	foreach ( $blokken as $i => $blok ) {
		if ( ! empty( $blok['blockName'] ) && 0 === strpos( $blok['blockName'], 'flipwork/' ) && ! empty( $blok['attrs'] ) ) {
			array_walk_recursive(
				$blokken[ $i ]['attrs'],
				function ( &$w ) use ( $map ) {
					if ( is_string( $w ) ) {
						$w = strtr( $w, $map );
					}
				}
			);
		}
		if ( ! empty( $blok['innerBlocks'] ) ) {
			$blokken[ $i ]['innerBlocks'] = flipwork_blokken_vervang( $blok['innerBlocks'], $map );
		}
	}
	return $blokken;
}

function flipwork_installeer_tekst_414() {
	if ( get_option( 'flipwork_tekst_414' ) ) {
		return;
	}
	update_option( 'flipwork_tekst_414', 1, false );
	$map = flipwork_tekst_vervangingen_414();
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
		$oud   = parse_blocks( $inhoud );
		$nieuw = flipwork_blokken_vervang( $oud, $map );
		if ( $nieuw !== $oud ) {
			wp_update_post( array( 'ID' => (int) $id, 'post_content' => wp_slash( serialize_blocks( $nieuw ) ) ) );
		}
	}
}

/**
 * 4.14.0: één privacypagina en echte algemene voorwaarden. Eén keer per site.
 * - De privacyverklaring krijgt de nieuwe tekst (openbaar profiel, één lijst voor wat een bedrijf na een ja ziet,
 *   blokkeerlijst, contactpersoon), als het nog de tekst van de plugin is. Een eigen tekst blijft staan.
 * - De pagina Algemene voorwaarden krijgt de volledige voorwaarden en wordt gepubliceerd.
 * - Menulinks naar de pagina Jouw privacy gaan naar de privacyverklaring en heten Privacy. De pagina Jouw privacy
 *   stuurt voortaan door (zie hieronder), zodat oude links blijven werken.
 * De oude versies blijven als revisie bewaard.
 */
function flipwork_installeer_juridisch_414() {
	if ( get_option( 'flipwork_juridisch_414' ) ) {
		return;
	}
	update_option( 'flipwork_juridisch_414', 1, false );
	$pages = (array) get_option( 'flipwork_pages', array() );

	// Voorwaarden eerst: de privacyverklaring linkt ernaar.
	$vw = flipwork_page_id( 'voorwaarden' );
	if ( ! $vw || ! get_post_status( $vw ) || 'trash' === get_post_status( $vw ) ) {
		$p  = get_page_by_path( 'algemene-voorwaarden' );
		$vw = $p && 'trash' !== $p->post_status ? (int) $p->ID : 0;
	}
	$vw_data = array(
		'post_title'   => 'Algemene voorwaarden',
		'post_status'  => 'publish',
		'post_content' => flipwork_voorwaarden_inhoud(),
	);
	if ( $vw ) {
		wp_update_post( wp_slash( array( 'ID' => $vw ) + $vw_data ) );
	} else {
		$vw = (int) wp_insert_post( wp_slash( $vw_data + array( 'post_type' => 'page', 'post_name' => 'algemene-voorwaarden' ) ) );
	}
	if ( $vw ) {
		$pages['voorwaarden'] = $vw;
		update_option( 'flipwork_pages', $pages );
	}

	$privacy = (int) get_option( 'wp_page_for_privacy_policy' );
	if ( $privacy && 'publish' === get_post_status( $privacy ) ) {
		$inhoud = (string) get_post_field( 'post_content', $privacy );
		// Alleen de tekst die de plugin zelf schreef (3.5 en later). Een eigen privacyverklaring blijft staan.
		if ( false !== strpos( $inhoud, 'Werkzoekenden maken een anoniem profiel, bedrijven zoeken daarin en sturen een aanbod.' ) ) {
			wp_update_post( array( 'ID' => $privacy, 'post_content' => wp_slash( flipwork_privacy_inhoud() ) ) );
		}
	}

	// Menulinks naar Jouw privacy: naar de privacyverklaring, met de naam Privacy.
	$uitleg = flipwork_page_id( 'privacy-uitleg' );
	if ( ! $uitleg || ! $privacy || $uitleg === $privacy ) {
		return;
	}
	$uitleg_url = untrailingslashit( (string) get_permalink( $uitleg ) );
	foreach ( (array) wp_get_nav_menus() as $menu ) {
		foreach ( (array) wp_get_nav_menu_items( $menu->term_id ) as $mi ) {
			$naar_uitleg = ( 'post_type' === $mi->type && (int) $mi->object_id === $uitleg ) || ( 'custom' === $mi->type && $uitleg_url && untrailingslashit( strtok( (string) $mi->url, '?#' ) ) === $uitleg_url );
			if ( ! $naar_uitleg ) {
				continue;
			}
			$titel = in_array( trim( (string) $mi->title ), array( 'Jouw privacy', 'Privacy', '' ), true ) ? 'Privacy' : $mi->title;
			wp_update_nav_menu_item(
				$menu->term_id,
				$mi->ID,
				array(
					'menu-item-title'     => $titel,
					'menu-item-status'    => 'publish',
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $privacy,
					'menu-item-position'  => (int) $mi->menu_order,
					'menu-item-parent-id' => (int) $mi->menu_item_parent,
					'menu-item-classes'   => implode( ' ', array_filter( (array) $mi->classes ) ),
					'menu-item-target'    => $mi->target,
				)
			);
		}
	}
}

/**
 * De oude pagina Jouw privacy stuurt door naar de privacyverklaring: één pagina onder één naam. Zet je de
 * privacyverklaring offline, dan toont Jouw privacy weer zichzelf.
 */
add_action(
	'template_redirect',
	function () {
		$uitleg = flipwork_page_id( 'privacy-uitleg' );
		if ( ! $uitleg || ! is_page( $uitleg ) ) {
			return;
		}
		$url = flipwork_privacy_url();
		if ( ! $url || untrailingslashit( $url ) === untrailingslashit( (string) get_permalink( $uitleg ) ) ) {
			return;
		}
		wp_safe_redirect( $url, 301 );
		exit;
	}
);

/**
 * 4.15.0: één prijsmodel voor alle werkgevers. Eén keer per site.
 * - Instellingen: het tarief wordt Betaald (of blijft Gratis). Stond het bedrag per ja nog op 195 en het
 *   percentage op 10, dan worden dat 49,95 en 7,5. Een eigen bedrag blijft staan.
 * - Algemene voorwaarden, artikel 7: de twee losse tarieven worden één model (bedrag per ja, percentage bij
 *   aanname min dat bedrag). Alleen als de tekst nog die van de plugin is; een eigen tekst blijft staan.
 * - In Flipwork-blokken op pagina's, herbruikbare blokken en sjablonen worden de oude standaardteksten over
 *   "per contact of per aanname" vervangen. De prijzen krijgen {ja} en {pct}, zodat ze de instellingen volgen.
 *   De vraag "Wanneer betaal ik?" op Voor bedrijven wordt drie vragen, met een rekenvoorbeeld. Eigen teksten
 *   blijven staan.
 */
function flipwork_tekst_vervangingen_415() {
	return array(
		'10% bij aanname, *of €195 per kandidaat die ja zegt*' => '{ja} per ja, *{pct} bij aanname*',
		'Zoeken en aanbiedingen sturen kost niets. Je betaalt bij een aanname, of per kandidaat die ja zegt. Voor werkzoekenden is Flipwork altijd gratis.' => 'Zoeken en aanbiedingen sturen kost niets. Zegt een kandidaat ja, dan betaal je {ja}. Neem je die kandidaat aan, dan betaal je {pct} van het jaarsalaris en halen we de {ja} daarvan af. Bedragen exclusief btw. Voor werkzoekenden is Flipwork altijd gratis.',
		'Dan krijgt het bedrijf een nette afwijzing en blijft de kandidaat anoniem. Met Per contact betaal je dan niets.' => 'Dan krijgt het bedrijf een nette afwijzing en blijft de kandidaat anoniem. Het bedrijf betaalt dan niets.',
		'**Liever per contact?** Je betaalt €{contact} per kandidaat die ja zegt. Zegt iemand nee, dan betaal je niets.' => '**Bij een ja:** {ja} per kandidaat die ja zegt, ook als je daarna niemand aanneemt. Neem je de kandidaat aan, dan gaat die {ja} af van de {pct}. Zegt iemand nee, dan betaal je niets.',
		'Van het jaarsalaris, als je iemand aanneemt. Geen kosten vooraf.' => 'Van het jaarsalaris, als je iemand aanneemt, min de {ja} die je bij de ja al betaalde.',
		'Betaal per contact, of alleen als je iemand aanneemt.' => 'Een klein bedrag per ja, de rest pas als je iemand aanneemt.',
		'Bedrijven betalen pas bij resultaat: per contact of per aanname.' => 'Bedrijven betalen pas bij resultaat: een klein bedrag per ja, de rest bij een aanname.',
		'Bedrijven zoeken gratis en betalen pas bij resultaat: per contact of per aanname.' => 'Bedrijven zoeken gratis en betalen pas bij resultaat: een klein bedrag per ja, de rest bij een aanname.',
		'Je betaalt pas bij resultaat: per contact of per aanname.' => 'Je betaalt pas bij resultaat: een klein bedrag per ja, de rest bij een aanname.',
		'In het formulier staat welk tarief geldt en wanneer je betaalt, zodat je vooraf weet waar je aan toe bent.' => 'In het formulier staan de kosten en wanneer je betaalt, zodat je vooraf weet waar je aan toe bent.',
	);
}

/** De oude vraag "Wanneer betaal ik?" van Voor bedrijven (4.13), letterlijk. */
function flipwork_oude_vraag_betalen_413() {
	return "Bij Per contact betaal je €195 zodra een kandidaat ja zegt op je aanbod. Bij Per aanname betaal je 10% van het jaarsalaris als je de kandidaat aanneemt.\n\nWelk tarief geldt, staat in het aanbodformulier voordat je verstuurt. Meld je een aanname, dan zie je eerst de kosten en bevestig je met een vinkje.";
}

/** De oude prijsrijen (tot 4.14), letterlijk, op naam. */
function flipwork_oude_prijzen_414() {
	return array(
		'Per aanname' => array( 'sub' => 'Je neemt iemand aan', 'bedrag' => '10%', 'tekst' => 'van het jaarsalaris. Geen kosten vooraf, geen bijkomende kosten.' ),
		'Per contact' => array( 'sub' => 'De kandidaat zegt ja', 'bedrag' => '€195', 'tekst' => 'per kandidaat die ja zegt. Je betaalt niets bij nee, zonder aannamecontract.' ),
	);
}

/** Vragen, prijsrijen en liniaalbalken met de oude standaardtekst krijgen de nieuwe. */
function flipwork_blokken_prijzen_415( $blokken ) {
	$oud_prijs = flipwork_oude_prijzen_414();
	$nieuw_ja  = array( 'naam' => 'Bij een ja', 'sub' => 'De kandidaat zegt ja', 'bedrag' => '{ja}', 'tekst' => 'per kandidaat die ja zegt, ook als je daarna niemand aanneemt. Je krijgt naam, contactgegevens en cv. Bij nee betaal je niets.', 'ref' => false );
	$nieuw_aan = array( 'naam' => 'Bij aanname', 'sub' => 'Je neemt iemand aan', 'bedrag' => '{pct}', 'tekst' => 'van het bruto jaarsalaris, min de {ja} die je voor de ja al betaalde. Voor een aanname betaal je nooit meer dan {pct}.', 'ref' => false );
	foreach ( $blokken as $i => $blok ) {
		$naam  = $blok['blockName'] ?? '';
		$attrs = $blok['attrs'] ?? array();
		if ( 'flipwork/vragen' === $naam && ! empty( $attrs['items'] ) && is_array( $attrs['items'] ) ) {
			$lijst = array();
			foreach ( $attrs['items'] as $v ) {
				$oud   = is_array( $v ) && 'Wanneer betaal ik?' === ( $v['vraag'] ?? '' ) && flipwork_oude_vraag_betalen_413() === ( $v['antwoord'] ?? '' );
				$lijst = array_merge( $lijst, $oud ? flipwork_bedrijven_vragen_kosten() : array( $v ) );
			}
			$blokken[ $i ]['attrs']['items'] = $lijst;
		}
		if ( 'flipwork/prijzen' === $naam && ! empty( $attrs['items'] ) && is_array( $attrs['items'] ) ) {
			$lijst = array();
			foreach ( $attrs['items'] as $p ) {
				$n    = is_array( $p ) ? (string) ( $p['naam'] ?? '' ) : '';
				$gelijk = isset( $oud_prijs[ $n ] ) && $oud_prijs[ $n ]['bedrag'] === ( $p['bedrag'] ?? '' ) && $oud_prijs[ $n ]['tekst'] === ( $p['tekst'] ?? '' );
				$lijst[] = $gelijk ? ( 'Per contact' === $n ? $nieuw_ja : $nieuw_aan ) : $p;
			}
			// Stonden beide oude rijen er in de oude volgorde (aanname, dan contact), dan eerst de ja: die komt ook eerst.
			if ( isset( $lijst[0], $lijst[1] ) && $lijst[0] === $nieuw_aan && $lijst[1] === $nieuw_ja ) {
				$lijst[0] = $nieuw_ja;
				$lijst[1] = $nieuw_aan;
			}
			$blokken[ $i ]['attrs']['items'] = $lijst;
		}
		if ( 'flipwork/prijzen-liniaal' === $naam && ! empty( $attrs['balken'] ) && is_array( $attrs['balken'] ) ) {
			foreach ( $attrs['balken'] as $j => $b ) {
				if ( is_array( $b ) && 'Flipwork, per aanname' === ( $b['naam'] ?? '' ) && 10 == ( $b['tot'] ?? 0 ) ) {
					$blokken[ $i ]['attrs']['balken'][ $j ]['naam'] = 'Flipwork, bij aanname';
					$blokken[ $i ]['attrs']['balken'][ $j ]['tot']  = flipwork_tarief_aanname();
				}
			}
		}
		if ( ! empty( $blok['innerBlocks'] ) ) {
			$blokken[ $i ]['innerBlocks'] = flipwork_blokken_prijzen_415( $blok['innerBlocks'] );
		}
	}
	return $blokken;
}

/** Artikel 7 van de algemene voorwaarden: de twee losse tarieven worden één model. Alleen de letterlijke tekst van de plugin. */
function flipwork_voorwaarden_kosten_415( $oud_euro, $oud_pct ) {
	$vw = flipwork_page_id( 'voorwaarden' );
	if ( ! $vw || ! get_post_status( $vw ) || 'trash' === get_post_status( $vw ) ) {
		return;
	}
	$inhoud = (string) get_post_field( 'post_content', $vw );
	$t      = flipwork_voorwaarden_tarieven_416( flipwork_tarief_contact(), flipwork_tarief_aanname() );
	$li     = function ( $t ) {
		return "<li>" . $t . "</li>";
	};
	$map    = array(
		flipwork_p( 'Voor werkgevers zijn een account, zoeken, profielen bekijken en een aanbod sturen gratis. Je betaalt alleen bij resultaat, volgens het tarief dat in het aanbodformulier staat op het moment dat je het aanbod verstuurt. Er zijn twee tarieven:' )
			=> flipwork_p( 'Voor werkgevers zijn een account, zoeken, profielen bekijken en een aanbod sturen gratis. Je betaalt alleen bij resultaat, volgens de tarieven die in het aanbodformulier staan op het moment dat je het aanbod verstuurt:' ),
		$li( '<strong>Per contact</strong>: ' . esc_html( $oud_euro ) . ' per kandidaat die ja zegt op je aanbod. Zegt de kandidaat nee of reageert die niet, dan betaal je niets. Neem je de kandidaat daarna aan, dan komt er niets bij.' )
			=> $t['ja'],
		'<li><strong>Per aanname</strong>: ' . esc_html( $oud_pct ) . ' van het bruto jaarsalaris van de kandidaat die je aanneemt. Neem je niemand aan, dan betaal je niets. Het jaarsalaris'
			=> $t['aanname'],
		$li( 'Je ontvangt de factuur per e-mail. Je betaalt binnen 14 dagen na de factuurdatum.' )
			=> $li( 'Na elke ja ontvang je een factuur voor het bedrag per ja. Na een aanname ontvang je een factuur voor het percentage van het jaarsalaris, met het bedrag voor die ja ervan af. Is dat percentage lager dan het bedrag per ja, dan betaal je bij de aanname niets meer en krijg je niets terug.' ) . "\n<!-- /wp:list-item -->\n\n<!-- wp:list-item -->\n" . $li( 'Je ontvangt de facturen per e-mail. Je betaalt binnen 14 dagen na de factuurdatum.' ),
	);
	$nieuw = $inhoud;
	foreach ( $map as $van => $naar ) {
		if ( false === strpos( $nieuw, $van ) ) {
			return; // Niet meer de tekst van de plugin: laten staan.
		}
		$nieuw = str_replace( $van, $naar, $nieuw );
	}
	$nieuw = preg_replace( '#<em>Laatst bijgewerkt: [^<]*\.</em>#u', '<em>Laatst bijgewerkt: ' . esc_html( date_i18n( 'j F Y' ) ) . '.</em>', $nieuw, 1 );
	wp_update_post( array( 'ID' => $vw, 'post_content' => wp_slash( $nieuw ) ) );
}

function flipwork_installeer_tekst_415() {
	if ( get_option( 'flipwork_tekst_415' ) ) {
		return;
	}
	update_option( 'flipwork_tekst_415', 1, false );

	// Instellingen. De oude bedragen eerst bewaren: die staan nog in de voorwaarden.
	$oud_ja  = get_option( 'flipwork_tarief_contact', 195 );
	$oud_pct = get_option( 'flipwork_tarief_aanname', 10 );
	if ( in_array( get_option( 'flipwork_tarief' ), array( 'contact', 'aanname' ), true ) ) {
		update_option( 'flipwork_tarief', 'betaald' );
	}
	if ( 195 == $oud_ja ) {
		update_option( 'flipwork_tarief_contact', 49.95 );
	}
	if ( 10 == $oud_pct ) {
		update_option( 'flipwork_tarief_aanname', 7.5 );
	}
	flipwork_voorwaarden_kosten_415( '€' . number_format( (int) $oud_ja, 0, ',', '.' ), flipwork_procent( (float) $oud_pct ) );

	$map = flipwork_tekst_vervangingen_415();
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
		$oud   = parse_blocks( $inhoud );
		$nieuw = flipwork_blokken_prijzen_415( flipwork_blokken_vervang( $oud, $map ) );
		if ( $nieuw !== $oud ) {
			wp_update_post( array( 'ID' => (int) $id, 'post_content' => wp_slash( serialize_blocks( $nieuw ) ) ) );
		}
	}
}

/**
 * De teksten in artikel 7 van de voorwaarden waar de bedragen in staan (sinds 4.15), voor een bedrag per ja en
 * een percentage. 'aanname' is het begin van het punt, tot "Het jaarsalaris".
 */
function flipwork_voorwaarden_tarieven_416( $ja, $procent ) {
	$euro = esc_html( flipwork_bedrag( $ja ) );
	$pct  = esc_html( flipwork_procent( $procent ) );
	return array(
		'ja'      => '<li><strong>Bij een ja</strong>: ' . $euro . ' per kandidaat die ja zegt op je aanbod, ook als je die kandidaat daarna niet aanneemt. Zegt de kandidaat nee of reageert die niet, dan betaal je niets.</li>',
		'aanname' => '<li><strong>Bij een aanname</strong>: ' . $pct . ' van het bruto jaarsalaris van de kandidaat die je aanneemt, min de ' . $euro . ' die je voor de ja van die kandidaat al betaalde. Het jaarsalaris',
	);
}

/**
 * 4.16.0: lagere tarieven, €24,95 per ja en 5% bij aanname (min de €24,95). Eén keer per site.
 * - Instellingen: stond het bedrag per ja op 49,95 (of nog op 195) en het percentage op 7,5 (of nog op 10),
 *   dan worden dat 24,95 en 5. Een eigen bedrag blijft staan.
 * - Algemene voorwaarden, artikel 7: de oude bedragen worden de nieuwe, als de tekst nog die van de plugin is.
 * - De vragen over kosten op Voor bedrijven (met de bedragen erin) krijgen de nieuwe bedragen, als ze nog
 *   letterlijk de tekst van 4.15 zijn. Liniaal: de balk "Flipwork, bij aanname" loopt tot het nieuwe percentage.
 * Het prijzenblok en de calculator volgen de instellingen vanzelf ({ja} en {pct}).
 * Draait na de update naar 4.15, dus ook een site die van 4.14 komt, komt hier goed uit.
 */
function flipwork_installeer_tarieven_416() {
	if ( get_option( 'flipwork_tarieven_416' ) ) {
		return;
	}
	update_option( 'flipwork_tarieven_416', 1, false );
	$oud_ja  = (float) get_option( 'flipwork_tarief_contact', 49.95 );
	$oud_pct = (float) get_option( 'flipwork_tarief_aanname', 7.5 );
	$nieuw_ja  = in_array( round( $oud_ja, 2 ), array( 49.95, 195.0 ), true ) ? 24.95 : $oud_ja;
	$nieuw_pct = in_array( round( $oud_pct, 2 ), array( 7.5, 10.0 ), true ) ? 5.0 : $oud_pct;
	if ( $nieuw_ja === $oud_ja && $nieuw_pct === $oud_pct ) {
		return; // Eigen bedragen: niets aan te passen.
	}
	update_option( 'flipwork_tarief_contact', $nieuw_ja );
	update_option( 'flipwork_tarief_aanname', $nieuw_pct );

	// Artikel 7 van de voorwaarden.
	$vw = flipwork_page_id( 'voorwaarden' );
	if ( $vw && get_post_status( $vw ) && 'trash' !== get_post_status( $vw ) ) {
		$inhoud = (string) get_post_field( 'post_content', $vw );
		$oud    = flipwork_voorwaarden_tarieven_416( $oud_ja, $oud_pct );
		$nieuw  = flipwork_voorwaarden_tarieven_416( $nieuw_ja, $nieuw_pct );
		if ( false !== strpos( $inhoud, $oud['ja'] ) && false !== strpos( $inhoud, $oud['aanname'] ) ) {
			$inhoud = strtr( $inhoud, array( $oud['ja'] => $nieuw['ja'], $oud['aanname'] => $nieuw['aanname'] ) );
			$inhoud = preg_replace( '#<em>Laatst bijgewerkt: [^<]*\.</em>#u', '<em>Laatst bijgewerkt: ' . esc_html( date_i18n( 'j F Y' ) ) . '.</em>', $inhoud, 1 );
			wp_update_post( array( 'ID' => $vw, 'post_content' => wp_slash( $inhoud ) ) );
		}
	}

	// Vragen met de oude bedragen, en de liniaal.
	$oude_vragen  = flipwork_bedrijven_vragen_kosten( $oud_ja, $oud_pct );
	$nieuwe_vragen = flipwork_bedrijven_vragen_kosten( $nieuw_ja, $nieuw_pct );
	$map = array();
	foreach ( $oude_vragen as $i => $v ) {
		$map[ $v['antwoord'] ] = $nieuwe_vragen[ $i ]['antwoord'];
	}
	$loop = function ( $blokken ) use ( &$loop, $map, $oud_pct, $nieuw_pct ) {
		foreach ( $blokken as $i => $blok ) {
			$naam = $blok['blockName'] ?? '';
			if ( 'flipwork/vragen' === $naam && ! empty( $blok['attrs']['items'] ) && is_array( $blok['attrs']['items'] ) ) {
				foreach ( $blok['attrs']['items'] as $j => $v ) {
					if ( is_array( $v ) && isset( $v['antwoord'], $map[ $v['antwoord'] ] ) ) {
						$blokken[ $i ]['attrs']['items'][ $j ]['antwoord'] = $map[ $v['antwoord'] ];
					}
				}
			}
			if ( 'flipwork/prijzen-liniaal' === $naam && ! empty( $blok['attrs']['balken'] ) && is_array( $blok['attrs']['balken'] ) ) {
				foreach ( $blok['attrs']['balken'] as $j => $b ) {
					if ( is_array( $b ) && 'Flipwork, bij aanname' === ( $b['naam'] ?? '' ) && (float) ( $b['tot'] ?? 0 ) === $oud_pct ) {
						$blokken[ $i ]['attrs']['balken'][ $j ]['tot'] = $nieuw_pct;
					}
				}
			}
			if ( ! empty( $blok['innerBlocks'] ) ) {
				$blokken[ $i ]['innerBlocks'] = $loop( $blok['innerBlocks'] );
			}
		}
		return $blokken;
	};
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
		$oud   = parse_blocks( $inhoud );
		$nieuw = $loop( $oud );
		if ( $nieuw !== $oud ) {
			wp_update_post( array( 'ID' => (int) $id, 'post_content' => wp_slash( serialize_blocks( $nieuw ) ) ) );
		}
	}
}
