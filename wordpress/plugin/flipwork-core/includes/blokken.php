<?php
/**
 * De Flipwork-blokken: elke sectie van het ontwerp is een blok met velden in de zijbalk van de editor.
 * Je klikt op een sectie en past rechts de teksten, afbeeldingen, links en kleuren aan.
 *
 * Een blok maak je met flipwork_blok( 'naam', array(
 *     'titel'   => 'Naam in de editor',
 *     'velden'  => array( 'kop' => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => '...' ), ... ),
 *     'render'  => function ( $a, $blok ) { return '<section>...</section>'; },
 * ) );
 *
 * Veldtypes: text, textarea, number, toggle, keuze (met 'opties'), link, image, lijst (met 'velden').
 * Elk veld kan een 'groep' hebben: dat wordt een paneel in de zijbalk.
 */

defined( 'ABSPATH' ) || exit;

function flipwork_blok( $naam, $def ) {
	$GLOBALS['flipwork_blokken'][ $naam ] = $def;
}

function flipwork_blok_defs() {
	return isset( $GLOBALS['flipwork_blokken'] ) ? $GLOBALS['flipwork_blokken'] : array();
}

foreach ( glob( FLIPWORK_DIR . 'includes/blokken/*.php' ) as $flipwork_blok_bestand ) {
	require_once $flipwork_blok_bestand;
}
unset( $flipwork_blok_bestand );

/** Een plaatje uit de plugin als standaardwaarde voor een afbeeldingsveld. */
function flipwork_img( $file, $alt = '' ) {
	return array(
		'id'  => 0,
		'url' => FLIPWORK_URL . 'assets/img/' . $file,
		'alt' => $alt,
	);
}

/**
 * Kleinere versie van een plaatje uit de plugin (naam-800.webp naast naam.webp), voor srcset.
 * Geeft '' terug voor plaatjes uit de mediabibliotheek of als er geen kleinere versie is.
 */
function flipwork_img_srcset( $url ) {
	$url = (string) $url;
	$map = FLIPWORK_URL . 'assets/img/';
	if ( 0 !== strpos( $url, $map ) || ! preg_match( '/^([a-z0-9-]+)\.webp$/', substr( $url, strlen( $map ) ), $m ) ) {
		return '';
	}
	if ( ! file_exists( FLIPWORK_DIR . 'assets/img/' . $m[1] . '-800.webp' ) ) {
		return '';
	}
	return $map . $m[1] . '-800.webp 800w, ' . $url . ' 1400w';
}

/** De velden die elk sectieblok krijgt (achtergrond, tonen aan, anker). */
function flipwork_algemene_velden( $def ) {
	$velden = array();
	if ( ! empty( $def['achtergrond'] ) ) {
		$velden['achtergrond'] = array(
			'type'      => 'keuze',
			'label'     => 'Achtergrond',
			'groep'     => 'Opmaak',
			'opties'    => array(
				'standaard' => 'Standaard (lichte achtergrond)',
				'zacht'     => 'Zacht blok (lichte accentkleur)',
				'accent'    => 'Accentkleur',
				'donker'    => 'Donker blok met gloed',
				'geel'      => 'Geel blok (markeerkleur)',
				'licht'     => 'Licht blok met gloed',
			),
			'standaard' => $def['achtergrond'],
		);
	}
	$velden['tonen'] = array(
		'type'      => 'keuze',
		'label'     => 'Wie ziet deze sectie?',
		'groep'     => 'Opmaak',
		'opties'    => array(
			'iedereen'  => 'Iedereen',
			'bezoeker'  => 'Alleen bezoekers (niet ingelogd)',
			'ingelogd'  => 'Alleen ingelogde gebruikers',
			'kandidaat' => 'Alleen kandidaten',
			'werkgever' => 'Alleen werkgevers',
		),
		'standaard' => isset( $def['tonen'] ) ? $def['tonen'] : 'iedereen',
		'help'      => 'Handig als een sectie alleen voor een bepaalde rol bedoeld is.',
	);
	if ( ! empty( $def['anker'] ) ) {
		$velden['anker'] = array(
			'type'      => 'text',
			'label'     => 'Anker (voor links in het menu)',
			'groep'     => 'Opmaak',
			'standaard' => $def['anker'],
			'help'      => 'Een menu-link naar #' . $def['anker'] . ' springt naar deze sectie. Alleen kleine letters en streepjes.',
		);
	}
	$ruimte = array(
		''     => 'Standaard',
		'geen' => 'Geen',
		's'    => 'Klein',
		'm'    => 'Middel',
		'l'    => 'Groot',
		'xl'   => 'Extra groot',
	);
	$velden['ruimte_boven'] = array(
		'type'      => 'keuze',
		'label'     => 'Ruimte boven dit blok',
		'groep'     => 'Opmaak',
		'opties'    => $ruimte,
		'standaard' => '',
		'help'      => 'Extra witruimte tussen dit blok en wat erboven staat (bijvoorbeeld de kop van de site).',
	);
	$velden['ruimte_onder'] = array(
		'type'      => 'keuze',
		'label'     => 'Ruimte onder dit blok',
		'groep'     => 'Opmaak',
		'opties'    => $ruimte,
		'standaard' => '',
		'help'      => 'Extra witruimte tussen dit blok en het volgende blok.',
	);
	$velden['voorbeeld_rol'] = array(
		'type'      => 'keuze',
		'label'     => 'Voorbeeld in de editor bekijken als',
		'groep'     => 'Opmaak',
		'opties'    => array(
			''          => 'Mijzelf',
			'bezoeker'  => 'Bezoeker',
			'kandidaat' => 'Werkzoekende',
			'werkgever' => 'Werkgever',
		),
		'standaard' => '',
		'help'      => 'Alleen voor het voorbeeld hier in de editor. Bezoekers zien altijd hun eigen versie.',
	);
	return $velden;
}

/** Attribuuttype voor een veldtype. */
function flipwork_attribuut( $veld ) {
	$types = array(
		'number' => 'number',
		'toggle' => 'boolean',
		'image'  => 'object',
		'lijst'  => 'array',
	);
	$attr = array( 'type' => isset( $types[ $veld['type'] ] ) ? $types[ $veld['type'] ] : 'string' );
	if ( array_key_exists( 'standaard', $veld ) ) {
		$attr['default'] = $veld['standaard'];
	} else {
		$defaults        = array( 'number' => 0, 'boolean' => false, 'object' => array(), 'array' => array(), 'string' => '' );
		$attr['default'] = $defaults[ $attr['type'] ];
	}
	return $attr;
}

/** Leeg item voor een lijst (bij "Toevoegen" in de editor). */
function flipwork_leeg_item( $velden ) {
	$item = array();
	foreach ( $velden as $key => $v ) {
		$a            = flipwork_attribuut( array( 'type' => $v['type'] ) );
		$item[ $key ] = isset( $v['nieuw'] ) ? $v['nieuw'] : $a['default'];
	}
	return $item;
}

/** De rol die de editor-preview gebruikt (zie flipwork_rol). */
function flipwork_rol_override( $rol = null ) {
	static $override = '';
	if ( null !== $rol ) {
		$override = $rol;
	}
	return $override;
}

/**
 * Wordt dit blok getoond als voorbeeld in de editor? Alleen voor beheerders: de REST API rendert blokken
 * ook voor bezoekers (bijvoorbeeld /wp-json/wp/v2/pages/123), en in de editor-weergave vallen de
 * toegangscontroles weg.
 */
function flipwork_in_editor() {
	return defined( 'REST_REQUEST' ) && REST_REQUEST && is_user_logged_in() && flipwork_is_beheerder();
}

/** Mag de huidige bezoeker een blok met deze instelling 'tonen' zien? */
function flipwork_mag_zien( $tonen ) {
	$rol = flipwork_rol();
	switch ( $tonen ) {
		case 'bezoeker':
			return 'bezoeker' === $rol;
		case 'ingelogd':
			return 'bezoeker' !== $rol;
		case 'kandidaat':
		case 'werkgever':
			return $tonen === $rol;
	}
	return true;
}

add_filter( 'block_categories_all', function ( $cats ) {
	array_unshift( $cats, array( 'slug' => 'flipwork', 'title' => 'Flipwork', 'icon' => null ) );
	return $cats;
} );

add_action( 'init', 'flipwork_registreer_blokken', 20 );

function flipwork_registreer_blokken() {
	$v = FLIPWORK_VERSION;
	wp_register_style( 'flipwork', FLIPWORK_URL . 'assets/css/flipwork.css', array(), $v );
	wp_register_style( 'flipwork-home', FLIPWORK_URL . 'assets/css/home.css', array( 'flipwork' ), $v );
	wp_register_style( 'flipwork-app', FLIPWORK_URL . 'assets/css/app.css', array( 'flipwork' ), $v );
	wp_register_style( 'flipwork-paginas', FLIPWORK_URL . 'assets/css/paginas.css', array( 'flipwork' ), $v );
	wp_register_script( 'flipwork', FLIPWORK_URL . 'assets/js/flipwork.js', array(), $v, array( 'in_footer' => true ) );
	wp_register_script( 'flipwork-home', FLIPWORK_URL . 'assets/js/home.js', array( 'flipwork' ), $v, array( 'in_footer' => true ) );
	wp_register_script( 'flipwork-app', FLIPWORK_URL . 'assets/js/app.js', array( 'flipwork' ), $v, array( 'in_footer' => true ) );
	wp_register_script(
		'flipwork-editor',
		FLIPWORK_URL . 'assets/js/editor.js',
		array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-data' ),
		$v,
		array( 'in_footer' => true )
	);

	$voor_js = array();
	foreach ( flipwork_blok_defs() as $naam => $def ) {
		$def = array_merge( flipwork_blok_voorbeeld( $naam ), $def );
		$velden = array_merge( isset( $def['velden'] ) ? $def['velden'] : array(), flipwork_algemene_velden( $def ) );
		$attrs  = array();
		foreach ( $velden as $key => $veld ) {
			$attrs[ $key ] = flipwork_attribuut( $veld );
			if ( 'lijst' === $veld['type'] ) {
				$velden[ $key ]['nieuw'] = flipwork_leeg_item( $veld['velden'] );
			}
		}
		// Alleen gezet in het voorbeeld van de blokkenkiezer (zie 'example' in editor.js), nooit opgeslagen.
		$attrs['fw_voorbeeld'] = array(
			'type'    => 'boolean',
			'default' => false,
		);
		$stijl  = isset( $def['stijl'] ) ? $def['stijl'] : 'flipwork';
		$script = isset( $def['script'] ) ? $def['script'] : 'flipwork';
		register_block_type(
			'flipwork/' . $naam,
			array(
				'api_version'           => 3,
				'title'                 => $def['titel'],
				'description'           => isset( $def['beschrijving'] ) ? $def['beschrijving'] : '',
				'category'              => 'flipwork',
				'icon'                  => isset( $def['icoon'] ) ? $def['icoon'] : 'layout',
				'attributes'            => $attrs,
				'supports'              => array( 'html' => false, 'customClassName' => true, 'multiple' => ! isset( $def['multiple'] ) || $def['multiple'] ),
				'editor_script_handles' => array( 'flipwork-editor' ),
				'style_handles'         => array_values( array_unique( array_merge( array( 'flipwork' ), (array) $stijl ) ) ),
				'view_script_handles'   => array_unique( array( 'flipwork', $script ) ),
				'render_callback'       => function ( $a, $content, $block ) use ( $naam, $def ) {
					return flipwork_render_blok( $naam, $def, $a, $block );
				},
			)
		);
		$voor_js[] = array(
			'naam'         => $naam,
			'titel'        => $def['titel'],
			'beschrijving' => isset( $def['beschrijving'] ) ? $def['beschrijving'] : '',
			'icoon'        => isset( $def['icoon'] ) ? $def['icoon'] : 'layout',
			'velden'       => $velden,
			'uitleg'       => isset( $def['uitleg'] ) ? $def['uitleg'] : '',
			'varianten'    => isset( $def['varianten'] ) ? $def['varianten'] : array(),
			// Voorbeeld bij het zweven in de blokkenkiezer: extra waarden bovenop de standaardteksten.
			'voorbeeld'    => (object) ( isset( $def['voorbeeld'] ) ? $def['voorbeeld'] : array() ),
			'breedte'      => isset( $def['voorbeeld_breedte'] ) ? (int) $def['voorbeeld_breedte'] : 1200,
		);
	}

	wp_add_inline_script(
		'flipwork-editor',
		'window.flipworkBlokken = ' . wp_json_encode(
			array(
				'blokken' => $voor_js,
				'links'   => flipwork_link_opties(),
			)
		) . ';',
		'before'
	);
}

/** Keuzes voor een linkveld in de editor. */
function flipwork_link_opties() {
	$opties = array(
		array( 'label' => 'Homepage', 'value' => 'pagina:home' ),
	);
	foreach ( flipwork_pagina_lijst() as $key => $p ) {
		$opties[] = array( 'label' => 'Pagina: ' . $p[0], 'value' => 'pagina:' . $key );
	}
	$opties[] = array( 'label' => 'Pagina: Privacyverklaring', 'value' => 'pagina:privacy' );
	$opties[] = array( 'label' => 'Pagina: Algemene voorwaarden', 'value' => 'pagina:voorwaarden' );
	foreach ( array( 'zo-werkt-het' => 'Zo werkt het', 'privacy' => 'Privacy', 'vragen' => 'Vragen' ) as $anker => $label ) {
		$opties[] = array( 'label' => 'Sectie op de homepage: ' . $label, 'value' => '#' . $anker );
	}
	$opties[] = array( 'label' => 'Voor bedrijven: de prijzen', 'value' => 'pagina:bedrijven#prijzen' );
	return $opties;
}

/**
 * Wordt het blok nu getekend als voorbeeld in de blokkenkiezer (zweven over een blok)?
 * Blokken die normaal echte gegevens nodig hebben (een bericht, een profiel) tonen dan voorbeeldinhoud.
 */
function flipwork_is_voorbeeld( $zet = null ) {
	static $voorbeeld = false;
	if ( null !== $zet ) {
		$voorbeeld = (bool) $zet;
	}
	return $voorbeeld;
}

function flipwork_render_blok( $naam, $def, $a, $block ) {
	if ( empty( $a['fw_voorbeeld'] ) || ! flipwork_in_editor() ) {
		return flipwork_render_blok_echt( $naam, $def, $a, $block );
	}
	flipwork_is_voorbeeld( true );
	$html = ! empty( $def['voorbeeld_render'] )
		? call_user_func( $def['voorbeeld_render'], $a, $block )
		: flipwork_render_blok_echt( $naam, $def, $a, $block );
	flipwork_is_voorbeeld( false );
	return $html;
}

function flipwork_render_blok_echt( $naam, $def, $a, $block ) {
	$in_editor = flipwork_in_editor();
	if ( $in_editor && ! empty( $a['voorbeeld_rol'] ) ) {
		flipwork_rol_override( $a['voorbeeld_rol'] );
	}
	if ( ! $in_editor && ! flipwork_mag_zien( isset( $a['tonen'] ) ? $a['tonen'] : 'iedereen' ) ) {
		return '';
	}
	if ( $in_editor && isset( $a['tonen'] ) && 'iedereen' !== $a['tonen'] && ! flipwork_mag_zien( $a['tonen'] ) ) {
		$html = '<div class="flipwork-editor-leeg">' . esc_html( $def['titel'] ) . ': deze sectie is verborgen voor de rol in het voorbeeld. Kies rechts onder Opmaak een andere rol.</div>';
		flipwork_rol_override( '' );
		return $html;
	}
	$html = call_user_func( $def['render'], $a, $block );
	flipwork_rol_override( '' );
	if ( '' === trim( (string) $html ) && $in_editor ) {
		return '<div class="flipwork-editor-leeg">' . esc_html( $def['titel'] ) . ': op dit moment is hier niets te tonen' . ( ! empty( $def['leeg'] ) ? ' (' . esc_html( $def['leeg'] ) . ')' : '' ) . '.</div>';
	}
	if ( $html ) {
		// alignfull: ook in een smalle paginalay-out gebruikt het blok de hele breedte (het heeft zelf een .wrap).
		$extra = trim( ( $in_editor ? '' : 'alignfull ' ) . flipwork_ruimte_klassen( $a ) . ' ' . ( ! empty( $a['className'] ) ? $a['className'] : '' ) );
		if ( '' !== $extra ) {
			$html = preg_replace( '/class="/', 'class="' . esc_attr( $extra ) . ' ', $html, 1 );
		}
	}
	return $html;
}

/** Klassen voor de ruimte boven en onder een blok (veld "Ruimte boven/onder dit blok"). */
function flipwork_ruimte_klassen( $a ) {
	$klassen = array();
	foreach ( array( 'boven', 'onder' ) as $kant ) {
		$waarde = isset( $a[ 'ruimte_' . $kant ] ) ? $a[ 'ruimte_' . $kant ] : '';
		if ( in_array( $waarde, array( 'geen', 's', 'm', 'l', 'xl' ), true ) ) {
			$klassen[] = 'ruimte-' . $kant . '-' . $waarde;
		}
	}
	return implode( ' ', $klassen );
}

/** Klassen voor de achtergrond van een sectie. */
function flipwork_achtergrond_klasse( $a ) {
	$map = array(
		'zacht'  => ' blk blk--soft',
		'accent' => ' blk blk--accent',
		'donker' => ' blk blk--ink',
		'geel'   => ' blk blk--geel',
		'licht'  => ' blk blk--licht',
	);
	return isset( $a['achtergrond'], $map[ $a['achtergrond'] ] ) ? $map[ $a['achtergrond'] ] : '';
}

function flipwork_anker_attr( $a ) {
	return ! empty( $a['anker'] ) ? ' id="' . esc_attr( sanitize_title( $a['anker'] ) ) . '"' : '';
}

/** Een afbeelding uit een afbeeldingsveld. */
function flipwork_beeld( $img, $attrs = array() ) {
	if ( empty( $img['url'] ) ) {
		return '';
	}
	if ( ! empty( $img['id'] ) && wp_attachment_is_image( $img['id'] ) ) {
		$attrs = array_merge( array( 'alt' => isset( $img['alt'] ) ? $img['alt'] : '' ), $attrs );
		$html  = wp_get_attachment_image( $img['id'], 'large', false, $attrs );
		if ( $html ) {
			return $html;
		}
	}
	$srcset = flipwork_img_srcset( $img['url'] );
	if ( $srcset && ! isset( $attrs['srcset'] ) ) {
		$attrs = array_merge(
			array(
				'srcset'   => $srcset,
				'sizes'    => '(min-width: 900px) 50vw, 100vw',
				'decoding' => 'async',
			),
			$attrs
		);
	}
	// Breedte en hoogte erbij, zodat de pagina niet verspringt als het plaatje binnenkomt.
	$attrs = array_merge( flipwork_img_maten( $img['url'] ), $attrs );
	$extra = '';
	foreach ( $attrs as $k => $v ) {
		$extra .= ' ' . $k . '="' . esc_attr( $v ) . '"';
	}
	return '<img src="' . esc_url( $img['url'] ) . '" alt="' . esc_attr( isset( $img['alt'] ) ? $img['alt'] : '' ) . '"' . $extra . '>';
}

/** Kop van een sectie: grote titel met *zachte* woorden en een inleiding. */
function flipwork_sec_head( $id, $kop, $lead = '', $tag = 'h2', $reveal = true ) {
	$h = '<div class="sec-head' . ( $reveal ? ' reveal' : '' ) . '">';
	$h .= '<' . $tag . ' id="' . esc_attr( $id ) . '" class="big-h">' . flipwork_tekst( $kop ) . '</' . $tag . '>';
	if ( '' !== trim( (string) $lead ) ) {
		$h .= '<p class="lead">' . flipwork_tekst( $lead ) . '</p>';
	}
	return $h . '</div>';
}

/** Uniek id voor koppen binnen een pagina. */
function flipwork_uid( $prefix ) {
	static $n = array();
	$n[ $prefix ] = isset( $n[ $prefix ] ) ? $n[ $prefix ] + 1 : 1;
	return $prefix . ( $n[ $prefix ] > 1 ? '-' . $n[ $prefix ] : '' );
}

/* ---------- Pop-ups die meerdere blokken gebruiken ---------- */

/** Pop-ups die op deze pagina nodig zijn, onderaan de pagina geplaatst. */
function flipwork_popup_nodig( $naam ) {
	$GLOBALS['flipwork_popups'][ $naam ] = true;
}

add_action(
	'wp_footer',
	function () {
		if ( empty( $GLOBALS['flipwork_popups'] ) ) {
			return;
		}
		foreach ( array_keys( $GLOBALS['flipwork_popups'] ) as $naam ) {
			$fn = 'flipwork_popup_' . str_replace( '-', '_', $naam );
			if ( function_exists( $fn ) ) {
				echo call_user_func( $fn ); // phpcs:ignore WordPress.Security.EscapeOutput
			}
		}
	},
	5
);

/** Klasse .js op <html> zo vroeg mogelijk: animaties starten pas als JavaScript werkt. */
add_action(
	'wp_head',
	function () {
		echo "<script>document.documentElement.classList.add('js')</script>\n";
	},
	1
);

/** Basisstijl en script ook laden op pagina's zonder Flipwork-blok (de kop staat er altijd). */
add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'flipwork' );
		wp_enqueue_script( 'flipwork' );
		wp_localize_script(
			'flipwork',
			'flipworkData',
			array(
				'rol' => flipwork_rol(),
			)
		);
	}
);

/** In de editor: de stijl van de site, zodat het voorbeeld klopt. */
add_action(
	'enqueue_block_assets',
	function () {
		if ( is_admin() ) {
			wp_enqueue_style( 'flipwork' );
			wp_enqueue_style( 'flipwork-home' );
			wp_enqueue_style( 'flipwork-app' );
			wp_enqueue_style( 'flipwork-paginas' );
			wp_enqueue_style( 'flipwork-editor', FLIPWORK_URL . 'assets/css/editor.css', array( 'flipwork' ), FLIPWORK_VERSION );
		}
	}
);
