<?php
/**
 * Menu's per rol. Je past ze aan onder Weergave > Menu's. Elke rol heeft een eigen menu, en ingelogde
 * rollen ook een accountmenu (onder de initialen rechtsboven).
 */

defined( 'ABSPATH' ) || exit;

function flipwork_menu_locaties() {
	return array(
		'flipwork-bezoeker'          => 'Menu bezoeker (niet ingelogd)',
		'flipwork-kandidaat'         => 'Menu kandidaat',
		'flipwork-werkgever'         => 'Menu werkgever',
		'flipwork-account-kandidaat' => 'Accountmenu kandidaat (onder de initialen)',
		'flipwork-account-werkgever' => 'Accountmenu werkgever (onder de initialen)',
		'flipwork-voet'              => 'Links onderaan (footer)',
	);
}

add_action(
	'after_setup_theme',
	function () {
		register_nav_menus( flipwork_menu_locaties() );
	},
	20
);

/** Standaardinhoud van elk menu: tekst => link (zie flipwork_link). */
function flipwork_standaard_menus() {
	return array(
		// Hooguit zes links. Wat minder vaak nodig is, staat in een uitklapmenu (derde waarde) en in de footer.
		'flipwork-bezoeker'          => array(
			array( 'Kandidaten', 'pagina:zoeken' ),
			array(
				'Zo werkt het',
				'pagina:werkwijze',
				array(
					array( 'Jouw privacy', 'pagina:privacy-uitleg' ),
					array( 'Vragen', 'pagina:vragen' ),
				),
			),
			array( 'Voor bedrijven', 'pagina:bedrijven' ),
			array(
				'Over ons',
				'pagina:over-ons',
				array(
					array( 'Blog', 'pagina:blog' ),
					array( 'Nieuws', 'pagina:nieuws' ),
					array( 'Contact', 'pagina:contact' ),
				),
			),
			array( 'Inloggen', 'pagina:inloggen' ),
		),
		'flipwork-kandidaat'         => array(
			array( 'Home', 'pagina:home' ),
			array( 'Aanbiedingen', 'pagina:dashboard' ),
			array( 'Mijn profiel', 'pagina:profiel' ),
			array( 'Vragen', 'pagina:vragen' ),
		),
		'flipwork-werkgever'         => array(
			array( 'Home', 'pagina:home' ),
			array( 'Overzicht', 'pagina:dashboard' ),
			array( 'Kandidaten zoeken', 'pagina:zoeken' ),
			array( 'Vragen', 'pagina:vragen' ),
		),
		'flipwork-account-kandidaat' => array(
			array( 'Mijn profiel', 'pagina:profiel' ),
			array( 'Blokkeerlijst', 'pagina:profiel#blokkeerlijst' ),
		),
		'flipwork-account-werkgever' => array(
			array( 'Bedrijfsprofiel', 'pagina:profiel' ),
			array( 'Bewaarde kandidaten', 'pagina:dashboard#bewaard' ),
		),
		'flipwork-voet'              => array(),
	);
}

/** Heeft de pagina Blog of Nieuws berichten? Andere pagina's: altijd ja. */
function flipwork_menu_item_heeft_inhoud( $item ) {
	static $leeg = null;
	if ( null === $leeg ) {
		$leeg = array();
		foreach ( array( 'blog', 'nieuws' ) as $bron ) {
			$pid = flipwork_page_id( $bron );
			if ( ! $pid || ! function_exists( 'flipwork_berichten_args' ) ) {
				continue;
			}
			$q = get_posts( flipwork_berichten_args( $bron, array( 'posts_per_page' => 1, 'fields' => 'ids', 'no_found_rows' => true ) ) );
			if ( ! $q ) {
				$leeg[] = $pid;
				$leeg[] = untrailingslashit( (string) get_permalink( $pid ) );
			}
		}
	}
	if ( ! $leeg ) {
		return true;
	}
	if ( ! empty( $item['object'] ) && in_array( (int) $item['object'], $leeg, true ) ) {
		return false;
	}
	return ! in_array( untrailingslashit( strtok( (string) $item['url'], '?#' ) ), $leeg, true );
}

/**
 * Update 3.5: "Mijn profiel" in het menu van kandidaten, na Aanbiedingen. Eén keer per site; staat de
 * link er al (of heb je hem weggehaald na deze update), dan gebeurt er niets.
 */
function flipwork_installeer_menus_35() {
	if ( get_option( 'flipwork_menus_35' ) ) {
		return;
	}
	update_option( 'flipwork_menus_35', 1, false );
	$locaties = get_nav_menu_locations();
	$pid      = flipwork_page_id( 'profiel' );
	if ( empty( $locaties['flipwork-kandidaat'] ) || ! $pid ) {
		return;
	}
	$menu  = (int) $locaties['flipwork-kandidaat'];
	$items = (array) wp_get_nav_menu_items( $menu );
	$na    = 0;
	foreach ( $items as $mi ) {
		if ( (int) $mi->object_id === $pid || untrailingslashit( (string) $mi->url ) === untrailingslashit( (string) get_permalink( $pid ) ) ) {
			return;
		}
		if ( (int) $mi->object_id === flipwork_page_id( 'dashboard' ) && ! (int) $mi->menu_item_parent ) {
			$na = (int) $mi->menu_order;
		}
	}
	$nieuw = wp_update_nav_menu_item(
		$menu,
		0,
		array(
			'menu-item-title'     => 'Mijn profiel',
			'menu-item-status'    => 'publish',
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $pid,
		)
	);
	if ( ! is_int( $nieuw ) ) {
		return;
	}
	// Volgorde: direct na Aanbiedingen (of achteraan).
	$volgorde = array();
	foreach ( $items as $mi ) {
		if ( (int) $mi->menu_item_parent ) {
			continue;
		}
		$volgorde[] = (int) $mi->ID;
		if ( $na && (int) $mi->menu_order === $na ) {
			$volgorde[] = $nieuw;
		}
	}
	if ( ! in_array( $nieuw, $volgorde, true ) ) {
		$volgorde[] = $nieuw;
	}
	foreach ( $volgorde as $i => $mid ) {
		wp_update_post( array( 'ID' => $mid, 'menu_order' => $i + 1 ) );
	}
}

/** Maakt de menu's aan en koppelt ze aan de locaties, alleen als die locatie nog leeg is. */
function flipwork_installeer_menus() {
	$locaties = get_theme_mod( 'nav_menu_locations', array() );
	$namen    = flipwork_menu_locaties();
	$changed  = false;
	foreach ( flipwork_standaard_menus() as $loc => $items ) {
		if ( ! empty( $locaties[ $loc ] ) && wp_get_nav_menu_object( $locaties[ $loc ] ) ) {
			continue;
		}
		$naam = 'Flipwork: ' . preg_replace( '/\s*\(.*\)$/', '', $namen[ $loc ] );
		$menu = wp_get_nav_menu_object( $naam );
		$id   = $menu ? $menu->term_id : wp_create_nav_menu( $naam );
		if ( is_wp_error( $id ) ) {
			continue;
		}
		if ( ! $menu ) {
			$positie = 0;
			foreach ( $items as $item ) {
				$ouder = flipwork_menu_item_toevoegen( $id, $item[0], $item[1], ++$positie );
				foreach ( ! empty( $item[2] ) && is_int( $ouder ) ? $item[2] : array() as $kind ) {
					flipwork_menu_item_toevoegen( $id, $kind[0], $kind[1], ++$positie, $ouder );
				}
			}
		}
		$locaties[ $loc ] = $id;
		$changed          = true;
	}
	if ( $changed ) {
		set_theme_mod( 'nav_menu_locations', $locaties );
	}
}

/** @return int|WP_Error id van het nieuwe menu-item */
function flipwork_menu_item_toevoegen( $menu_id, $tekst, $link, $positie, $ouder = 0 ) {
	$args = array(
		'menu-item-title'     => $tekst,
		'menu-item-status'    => 'publish',
		'menu-item-position'  => $positie,
		'menu-item-parent-id' => (int) $ouder,
	);
	$pagina = 0 === strpos( $link, 'pagina:' ) ? explode( '#', substr( $link, 7 ), 2 ) : null;
	if ( $pagina && 'home' !== $pagina[0] && ! isset( $pagina[1] ) && flipwork_page_id( $pagina[0] ) ) {
		$args['menu-item-type']      = 'post_type';
		$args['menu-item-object']    = 'page';
		$args['menu-item-object-id'] = flipwork_page_id( $pagina[0] );
	} else {
		$url = 0 === strpos( $link, '#' ) ? home_url( '/' ) . $link : flipwork_link( $link );
		$args['menu-item-type'] = 'custom';
		$args['menu-item-url']  = $url;
	}
	return wp_update_nav_menu_item( $menu_id, 0, $args );
}

/**
 * De links in een menu, klaar om te tonen.
 * @return array van array( 'tekst', 'url', 'huidig' (bool), 'teller' (int), 'kinderen' (submenu, zelfde velden) )
 */
function flipwork_menu_items( $locatie ) {
	$locaties = get_nav_menu_locations();
	$items    = array();
	if ( ! empty( $locaties[ $locatie ] ) ) {
		$menu_items = (array) wp_get_nav_menu_items( $locaties[ $locatie ] );
		// Eén laag submenu: sleep in Weergave > Menu's een link onder een andere, dan wordt dat een uitklapmenu.
		$kinderen = array();
		foreach ( $menu_items as $mi ) {
			if ( (int) $mi->menu_item_parent ) {
				$kinderen[ (int) $mi->menu_item_parent ][] = $mi;
			}
		}
		foreach ( $menu_items as $mi ) {
			if ( (int) $mi->menu_item_parent ) {
				continue;
			}
			$item = array(
				'tekst'    => $mi->title,
				'url'      => $mi->url,
				'object'   => 'post_type' === $mi->type ? (int) $mi->object_id : 0,
				'kinderen' => array(),
			);
			foreach ( isset( $kinderen[ (int) $mi->ID ] ) ? $kinderen[ (int) $mi->ID ] : array() as $kind ) {
				$item['kinderen'][] = array(
					'tekst'  => $kind->title,
					'url'    => $kind->url,
					'object' => 'post_type' === $kind->type ? (int) $kind->object_id : 0,
				);
			}
			$items[] = $item;
		}
	} else {
		$standaard = flipwork_standaard_menus();
		foreach ( isset( $standaard[ $locatie ] ) ? $standaard[ $locatie ] : array() as $item ) {
			$kinderen = array();
			foreach ( ! empty( $item[2] ) ? $item[2] : array() as $kind ) {
				$kinderen[] = array( 'tekst' => $kind[0], 'url' => flipwork_link( $kind[1] ), 'object' => 0 );
			}
			$items[] = array( 'tekst' => $item[0], 'url' => flipwork_link( $item[1] ), 'object' => 0, 'kinderen' => $kinderen );
		}
	}

	// Blog en Nieuws staan pas in het menu als er een bericht op staat.
	$items = array_values( array_filter( $items, 'flipwork_menu_item_heeft_inhoud' ) );
	foreach ( $items as &$met_kinderen ) {
		$met_kinderen['kinderen'] = array_values( array_filter( $met_kinderen['kinderen'], 'flipwork_menu_item_heeft_inhoud' ) );
	}
	unset( $met_kinderen );

	$huidig_id  = is_singular() ? get_queried_object_id() : 0;
	$huidig_url = untrailingslashit( strtok( home_url( add_query_arg( array() ) ), '?#' ) );
	$dashboard  = untrailingslashit( strtok( flipwork_page_url( 'dashboard' ), '?#' ) );
	$home       = untrailingslashit( home_url( '/' ) );
	$rol        = flipwork_rol();

	$is_huidig = function ( $item ) use ( $huidig_id, $huidig_url, $home ) {
		$pad = untrailingslashit( strtok( $item['url'], '?#' ) );
		return false === strpos( $item['url'], '#' ) && ( ( $item['object'] && $item['object'] === $huidig_id ) || ( $pad && $pad === $huidig_url && ( $pad !== $home || is_front_page() ) ) );
	};

	foreach ( $items as &$item ) {
		foreach ( $item['kinderen'] as &$kind ) {
			$kind['huidig'] = $is_huidig( $kind );
		}
		unset( $kind );
		$url            = $item['url'];
		$pad            = untrailingslashit( strtok( $url, '?#' ) );
		$heeft_anker    = false !== strpos( $url, '#' );
		$item['huidig'] = ! $heeft_anker && ( ( $item['object'] && $item['object'] === $huidig_id ) || ( $pad && $pad === $huidig_url && ( $pad !== $home || is_front_page() ) ) );
		// Kandidaatprofielen horen bij "Kandidaten zoeken".
		if ( is_singular( 'kandidaat' ) && ! $heeft_anker && $pad === untrailingslashit( strtok( flipwork_page_url( 'zoeken' ), '?#' ) ) ) {
			$item['huidig'] = true;
		}
		if ( array_filter( wp_list_pluck( $item['kinderen'], 'huidig' ) ) ) {
			$item['huidig'] = true;
		}
		$item['teller'] = 0;
		if ( $pad === $dashboard && ! $heeft_anker ) {
			$item['teller'] = 'kandidaat' === $rol ? flipwork_aantal_nieuw() : ( 'werkgever' === $rol ? flipwork_aantal_tegenvoorstellen() : 0 );
		}
	}
	return $items;
}

/**
 * Update 4.3: menu-links naar secties op de homepage (#zo-werkt-het, #privacy, #prijzen, #vragen) worden
 * links naar de gewone pagina's met die inhoud. Geldt voor alle Flipwork-menu's, één keer per site.
 * De tekst van de link blijft zoals je hem had. Andere links blijven staan.
 */
function flipwork_installeer_menus_43() {
	if ( get_option( 'flipwork_menus_43' ) ) {
		return;
	}
	update_option( 'flipwork_menus_43', 1, false );
	$map = array(
		'zo-werkt-het' => 'werkwijze',
		'privacy'      => 'privacy-uitleg',
		'prijzen'      => 'prijzen',
		'vragen'       => 'vragen',
	);
	$home = untrailingslashit( home_url( '/' ) );
	foreach ( array_unique( array_filter( array_map( 'intval', get_nav_menu_locations() ) ) ) as $menu ) {
		foreach ( (array) wp_get_nav_menu_items( $menu ) as $mi ) {
			if ( 'custom' !== $mi->type ) {
				continue;
			}
			$url = (string) $mi->url;
			$pos = strpos( $url, '#' );
			if ( false === $pos ) {
				continue;
			}
			$voor  = untrailingslashit( substr( $url, 0, $pos ) );
			$anker = substr( $url, $pos + 1 );
			if ( ( '' !== $voor && $voor !== $home ) || ! isset( $map[ $anker ] ) ) {
				continue;
			}
			$pid = flipwork_page_id( $map[ $anker ] );
			if ( ! $pid || 'publish' !== get_post_status( $pid ) ) {
				continue;
			}
			wp_update_nav_menu_item(
				$menu,
				$mi->ID,
				array(
					'menu-item-title'     => $mi->title,
					'menu-item-status'    => 'publish',
					'menu-item-type'      => 'post_type',
					'menu-item-object'    => 'page',
					'menu-item-object-id' => $pid,
					'menu-item-position'  => (int) $mi->menu_order,
					'menu-item-parent-id' => (int) $mi->menu_item_parent,
					'menu-item-classes'   => implode( ' ', array_filter( (array) $mi->classes ) ),
					'menu-item-target'    => $mi->target,
				)
			);
		}
	}
}

/* ---------- Hooguit zes links in het hoofdmenu (update 4.4) ---------- */

/** Hoeveel links er naast elkaar in het hoofdmenu staan (Instellingen > Flipwork). 0 = geen grens. */
function flipwork_menu_max() {
	return (int) get_option( 'flipwork_menu_max', 6 );
}

/**
 * Past het menu niet binnen de grens, dan gaan de laatste links onder "Meer". Inloggen blijft altijd zichtbaar.
 * Een link met een eigen uitklapmenu komt onder "Meer" samen met zijn links. Het menu in Weergave > Menu's
 * verandert hierdoor niet.
 */
function flipwork_menu_inkorten( $items, $max = null ) {
	$max = null === $max ? flipwork_menu_max() : (int) $max;
	if ( $max < 2 || count( $items ) <= $max ) {
		return $items;
	}
	$inloggen = untrailingslashit( strtok( (string) flipwork_page_url( 'inloggen' ), '?#' ) );
	$vast     = array();
	$rest     = array();
	foreach ( $items as $item ) {
		if ( $inloggen && untrailingslashit( strtok( (string) $item['url'], '?#' ) ) === $inloggen && empty( $item['kinderen'] ) ) {
			$vast[] = $item;
		} else {
			$rest[] = $item;
		}
	}
	$ruimte = max( 1, $max - 1 - count( $vast ) );
	$meer   = array();
	foreach ( array_slice( $rest, $ruimte ) as $item ) {
		$url = trim( (string) $item['url'] );
		if ( $url && '#' !== $url ) {
			$meer[] = array( 'tekst' => $item['tekst'], 'url' => $url, 'huidig' => ! empty( $item['huidig'] ) && ! array_filter( wp_list_pluck( $item['kinderen'], 'huidig' ) ) );
		}
		foreach ( $item['kinderen'] as $kind ) {
			$meer[] = $kind;
		}
	}
	$uit = array_slice( $rest, 0, $ruimte );
	if ( $meer ) {
		$uit[] = array(
			'tekst'    => 'Meer',
			'url'      => '',
			'object'   => 0,
			'huidig'   => (bool) array_filter( wp_list_pluck( $meer, 'huidig' ) ),
			'teller'   => 0,
			'kinderen' => $meer,
		);
	}
	return array_merge( $uit, $vast );
}

/**
 * Welke pagina's in het bezoekersmenu onder welke link komen bij update 4.4. Sleutels zijn pagina's uit
 * flipwork_page_id().
 */
function flipwork_menu_44_groepen() {
	return array(
		'werkwijze' => array( 'privacy-uitleg', 'vragen' ),
		'over-ons'  => array( 'blog', 'nieuws', 'contact' ),
	);
}

/**
 * Update 4.4: het bezoekersmenu terug naar zes links. Privacy en Vragen gaan in een uitklapmenu onder
 * Zo werkt het; Blog, Nieuws en Contact onder Over ons. Eén keer per site, en alleen als het menu meer dan
 * zes links naast elkaar heeft. Links die je zelf al onder een andere link hebt gezet, of die zelf links
 * eronder hebben, blijven waar ze staan. Wat er verschoof, wordt bewaard: onder Instellingen > Flipwork zet
 * je het met één klik terug.
 */
function flipwork_installeer_menus_44() {
	if ( get_option( 'flipwork_menus_44' ) ) {
		return;
	}
	update_option( 'flipwork_menus_44', 1, false );
	$locaties = get_nav_menu_locations();
	if ( empty( $locaties['flipwork-bezoeker'] ) ) {
		return;
	}
	$menu  = (int) $locaties['flipwork-bezoeker'];
	$items = (array) wp_get_nav_menu_items( $menu );
	$top   = array();
	$ouder = array();
	foreach ( $items as $mi ) {
		if ( (int) $mi->menu_item_parent ) {
			$ouder[ (int) $mi->menu_item_parent ] = true;
		} else {
			$top[] = $mi;
		}
	}
	if ( count( $top ) <= 6 ) {
		return;
	}
	$zoek = function ( $key ) use ( $top ) {
		$pid = flipwork_page_id( $key );
		if ( ! $pid ) {
			return null;
		}
		$url = untrailingslashit( (string) get_permalink( $pid ) );
		foreach ( $top as $mi ) {
			if ( ( 'post_type' === $mi->type && (int) $mi->object_id === $pid ) || ( 'custom' === $mi->type && untrailingslashit( strtok( (string) $mi->url, '?#' ) ) === $url && false === strpos( (string) $mi->url, '#' ) ) ) {
				return $mi;
			}
		}
		return null;
	};
	$terug = array();
	foreach ( flipwork_menu_44_groepen() as $hoofd => $kinderen ) {
		$h = $zoek( $hoofd );
		if ( ! $h ) {
			continue;
		}
		foreach ( $kinderen as $key ) {
			$k = $zoek( $key );
			if ( ! $k || (int) $k->ID === (int) $h->ID || isset( $ouder[ (int) $k->ID ] ) ) {
				continue;
			}
			$terug[ (int) $k->ID ] = 0;
			update_post_meta( (int) $k->ID, '_menu_item_menu_item_parent', (string) (int) $h->ID );
		}
	}
	if ( ! $terug ) {
		return;
	}
	// Volgorde opnieuw: elke link direct gevolgd door de links eronder, zoals in Weergave > Menu's.
	$volgorde = array();
	foreach ( $items as $mi ) {
		$volgorde[ (int) $mi->ID ] = (int) $mi->menu_order;
	}
	$kids = array();
	foreach ( $items as $mi ) {
		$p = isset( $terug[ (int) $mi->ID ] ) ? (int) get_post_meta( (int) $mi->ID, '_menu_item_menu_item_parent', true ) : (int) $mi->menu_item_parent;
		$kids[ $p ][] = (int) $mi->ID;
	}
	$n    = 0;
	$loop = function ( $p ) use ( &$loop, &$n, $kids ) {
		foreach ( isset( $kids[ $p ] ) ? $kids[ $p ] : array() as $id ) {
			wp_update_post( array( 'ID' => $id, 'menu_order' => ++$n ) );
			$loop( $id );
		}
	};
	$loop( 0 );
	update_option( 'flipwork_menus_44_terug', array( 'menu' => $menu, 'items' => $terug, 'volgorde' => $volgorde ), false );
}

/** Zet de links die update 4.4 in een uitklapmenu zette, weer naast elkaar. */
function flipwork_menus_44_terugzetten() {
	$terug = get_option( 'flipwork_menus_44_terug' );
	if ( ! is_array( $terug ) || empty( $terug['items'] ) ) {
		return false;
	}
	foreach ( $terug['items'] as $id => $parent ) {
		if ( is_nav_menu_item( (int) $id ) ) {
			update_post_meta( (int) $id, '_menu_item_menu_item_parent', (string) (int) $parent );
		}
	}
	foreach ( isset( $terug['volgorde'] ) ? (array) $terug['volgorde'] : array() as $id => $orde ) {
		if ( is_nav_menu_item( (int) $id ) ) {
			wp_update_post( array( 'ID' => (int) $id, 'menu_order' => (int) $orde ) );
		}
	}
	delete_option( 'flipwork_menus_44_terug' );
	// Met het oude menu ook geen grens, anders gaan de links alsnog onder "Meer".
	update_option( 'flipwork_menu_max', 0 );
	return true;
}

/**
 * Update 4.13: "Voor bedrijven" in het bezoekersmenu, op de plek van Prijzen (de prijzen staan nu op die pagina).
 * Eén keer per site. Staat er al een link "Voor werkgevers" of "Voor bedrijven", dan gaat die naar de nieuwe
 * pagina en verdwijnt de losse link Prijzen. Staat er geen van beide, dan komt Voor bedrijven vóór Inloggen,
 * maar alleen als er dan niet meer dan zes links naast elkaar staan.
 */
function flipwork_installeer_menus_413() {
	if ( get_option( 'flipwork_menus_413' ) ) {
		return;
	}
	$pid = flipwork_page_id( 'bedrijven' );
	if ( ! $pid || 'publish' !== get_post_status( $pid ) ) {
		return;
	}
	update_option( 'flipwork_menus_413', 1, false );
	$locaties = get_nav_menu_locations();
	if ( empty( $locaties['flipwork-bezoeker'] ) ) {
		return;
	}
	$menu    = (int) $locaties['flipwork-bezoeker'];
	$items   = (array) wp_get_nav_menu_items( $menu );
	$prijzen = flipwork_page_id( 'prijzen' );
	$p_url   = $prijzen ? untrailingslashit( (string) get_permalink( $prijzen ) ) : '';
	$home    = untrailingslashit( home_url( '/' ) );
	$b_url   = untrailingslashit( (string) get_permalink( $pid ) );
	$top     = array();
	$bedrijf = null;
	$prijs   = null;
	foreach ( $items as $mi ) {
		$url = untrailingslashit( (string) $mi->url );
		if ( ! (int) $mi->menu_item_parent ) {
			$top[] = $mi;
		}
		if ( ( 'post_type' === $mi->type && (int) $mi->object_id === $pid ) || $url === $b_url || in_array( sanitize_title( $mi->title ), array( 'voor-bedrijven', 'voor-werkgevers' ), true ) ) {
			$bedrijf = $bedrijf ? $bedrijf : $mi;
		} elseif ( ( $prijzen && 'post_type' === $mi->type && (int) $mi->object_id === $prijzen ) || ( $p_url && $url === $p_url ) || in_array( $url, array( '#prijzen', $home . '/#prijzen' ), true ) ) {
			$prijs = $prijs ? $prijs : $mi;
		}
	}
	$naar_bedrijven = function ( $mi, $titel ) use ( $menu, $pid ) {
		wp_update_nav_menu_item(
			$menu,
			(int) $mi->ID,
			array(
				'menu-item-title'     => $titel,
				'menu-item-status'    => 'publish',
				'menu-item-type'      => 'post_type',
				'menu-item-object'    => 'page',
				'menu-item-object-id' => $pid,
				'menu-item-position'  => (int) $mi->menu_order,
				'menu-item-parent-id' => (int) $mi->menu_item_parent,
				'menu-item-classes'   => implode( ' ', array_filter( (array) $mi->classes ) ),
				'menu-item-target'    => $mi->target,
			)
		);
	};
	if ( $bedrijf ) {
		$naar_bedrijven( $bedrijf, $bedrijf->title );
		if ( $prijs ) {
			wp_delete_post( (int) $prijs->ID, true );
		}
		return;
	}
	if ( $prijs ) {
		$naar_bedrijven( $prijs, 'Voor bedrijven' );
		return;
	}
	$max = flipwork_menu_max();
	if ( $max && count( $top ) >= $max ) {
		return;
	}
	$nieuw = wp_update_nav_menu_item(
		$menu,
		0,
		array(
			'menu-item-title'     => 'Voor bedrijven',
			'menu-item-status'    => 'publish',
			'menu-item-type'      => 'post_type',
			'menu-item-object'    => 'page',
			'menu-item-object-id' => $pid,
		)
	);
	if ( ! is_int( $nieuw ) ) {
		return;
	}
	// Volgorde: vóór Inloggen, of achteraan.
	$volgorde = array();
	foreach ( $top as $mi ) {
		if ( (int) $mi->object_id === flipwork_page_id( 'inloggen' ) || 'inloggen' === sanitize_title( $mi->title ) ) {
			$volgorde[] = $nieuw;
		}
		$volgorde[] = (int) $mi->ID;
	}
	if ( ! in_array( $nieuw, $volgorde, true ) ) {
		$volgorde[] = $nieuw;
	}
	$n = 0;
	foreach ( $volgorde as $mid ) {
		wp_update_post( array( 'ID' => $mid, 'menu_order' => ++$n ) );
	}
}
