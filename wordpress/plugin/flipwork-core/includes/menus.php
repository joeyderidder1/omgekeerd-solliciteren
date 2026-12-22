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
		'flipwork-bezoeker'          => array(
			array( 'Kandidaten', 'pagina:zoeken' ),
			array( 'Zo werkt het', 'pagina:werkwijze' ),
			array( 'Privacy', 'pagina:privacy-uitleg' ),
			array( 'Prijzen', 'pagina:prijzen' ),
			array( 'Vragen', 'pagina:vragen' ),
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
			foreach ( $items as $i => $item ) {
				flipwork_menu_item_toevoegen( $id, $item[0], $item[1], $i + 1 );
			}
		}
		$locaties[ $loc ] = $id;
		$changed          = true;
	}
	if ( $changed ) {
		set_theme_mod( 'nav_menu_locations', $locaties );
	}
}

function flipwork_menu_item_toevoegen( $menu_id, $tekst, $link, $positie ) {
	$args = array(
		'menu-item-title'    => $tekst,
		'menu-item-status'   => 'publish',
		'menu-item-position' => $positie,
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
	wp_update_nav_menu_item( $menu_id, 0, $args );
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
			$items[] = array( 'tekst' => $item[0], 'url' => flipwork_link( $item[1] ), 'object' => 0, 'kinderen' => array() );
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
