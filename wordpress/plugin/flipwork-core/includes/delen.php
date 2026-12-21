<?php
/**
 * Dingen in de <head> die niet in CSS of JavaScript kunnen (design-hacks, plugin 3.4):
 * - Geen flits bij het laden: de klasse .js staat op <html> voordat de pagina getekend wordt. flipwork.js staat
 *   onderaan de pagina; zonder dit script zag je heel even alle stappen van Mijn profiel onder elkaar (en
 *   tekst die daarna verdween om in beeld te schuiven) voordat de pagina zijn echte vorm kreeg.
 * - Open Graph: een gedeelde link (WhatsApp, LinkedIn, Slack, mail) toont een voorbeeld met titel, tekst en
 *   een afbeelding van 1200 bij 630 pixels.
 * - Breedte en hoogte op plaatjes uit de plugin, zodat de pagina niet verspringt als ze binnenkomen.
 */

defined( 'ABSPATH' ) || exit;

/** Blokkerend scriptje bovenin <head>: één regel, geen bestand, dus geen vertraging. */
add_action(
	'wp_head',
	function () {
		wp_print_inline_script_tag( "document.documentElement.classList.add('js');" );
	},
	0
);

/* ---------- Open Graph ---------- */

add_action(
	'after_setup_theme',
	function () {
		// Precies 1200 x 630, bijgesneden. Geldt voor nieuwe uploads; oudere foto's gebruiken de grootste versie.
		add_image_size( 'flipwork-deel', 1200, 630, true );
	}
);

/** Doet een SEO-plugin dit al? Dan laten we het aan die plugin over, anders staan de tags er dubbel. */
function flipwork_og_door_ander() {
	$ander = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' ) || defined( 'THE_SEO_FRAMEWORK_VERSION' ) || ( class_exists( 'Jetpack' ) && apply_filters( 'jetpack_enable_open_graph', false ) );
	return (bool) apply_filters( 'flipwork_og_door_ander', $ander );
}

/** De standaardafbeelding om te delen (uit de plugin), of een eigen afbeelding via het filter flipwork_og_afbeelding. */
function flipwork_og_standaard() {
	return array(
		'url'    => FLIPWORK_URL . 'assets/img/deel-flipwork.png',
		'width'  => 1200,
		'height' => 630,
		'alt'    => 'Flipwork: bedrijven komen naar jou',
	);
}

/** Titel, tekst, afbeelding en adres voor de huidige pagina. */
function flipwork_og_gegevens() {
	$site = flipwork_site_naam();
	$tekst_standaard = get_bloginfo( 'description' );
	if ( ! $tekst_standaard ) {
		$tekst_standaard = 'Maak een anoniem profiel en laat bedrijven naar jou komen, met het salaris er meteen bij.';
	}
	$og = array(
		'type'        => 'website',
		'titel'       => $site,
		'tekst'       => $tekst_standaard,
		'url'         => home_url( '/' ),
		'afbeelding'  => flipwork_og_standaard(),
	);
	if ( is_singular() && ! is_front_page() ) {
		$id          = get_queried_object_id();
		$og['titel'] = wp_strip_all_tags( get_the_title( $id ) );
		$og['url']   = get_permalink( $id );
		if ( is_singular( 'post' ) ) {
			$og['type'] = 'article';
		}
		// Kandidaatprofielen: alleen de code en een algemene tekst. Nooit iets uit het profiel zelf.
		if ( is_singular( 'kandidaat' ) ) {
			$og['tekst'] = 'Een anoniem profiel op ' . $site . '. Log in als werkgever om het hele profiel te zien.';
		} elseif ( has_excerpt( $id ) ) {
			$og['tekst'] = wp_strip_all_tags( get_the_excerpt( $id ) );
		} elseif ( is_singular( 'post' ) ) {
			$inhoud = wp_strip_all_tags( excerpt_remove_blocks( strip_shortcodes( (string) get_post_field( 'post_content', $id ) ) ) );
			if ( trim( $inhoud ) ) {
				$og['tekst'] = wp_trim_words( $inhoud, 30, '…' );
			}
		}
		if ( ! is_singular( 'kandidaat' ) && has_post_thumbnail( $id ) ) {
			$beeld = wp_get_attachment_image_src( get_post_thumbnail_id( $id ), 'flipwork-deel' );
			if ( $beeld ) {
				$og['afbeelding'] = array(
					'url'    => $beeld[0],
					'width'  => (int) $beeld[1],
					'height' => (int) $beeld[2],
					'alt'    => (string) get_post_meta( get_post_thumbnail_id( $id ), '_wp_attachment_image_alt', true ),
				);
			}
		}
	} elseif ( is_home() && ! is_front_page() ) {
		$og['titel'] = wp_strip_all_tags( get_the_title( get_option( 'page_for_posts' ) ) );
		$og['url']   = get_permalink( get_option( 'page_for_posts' ) );
	}
	$og['afbeelding'] = apply_filters( 'flipwork_og_afbeelding', $og['afbeelding'] );
	return apply_filters( 'flipwork_og', $og );
}

add_action(
	'wp_head',
	function () {
		if ( flipwork_og_door_ander() || is_404() || is_search() ) {
			return;
		}
		$og = flipwork_og_gegevens();
		$a  = $og['afbeelding'];
		$m  = array(
			'og:site_name'   => flipwork_site_naam(),
			'og:locale'      => str_replace( '-', '_', get_bloginfo( 'language' ) ),
			'og:type'        => $og['type'],
			'og:title'       => $og['titel'],
			'og:description' => $og['tekst'],
			'og:url'         => $og['url'],
		);
		foreach ( $m as $k => $v ) {
			if ( '' !== (string) $v ) {
				echo '<meta property="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . '">' . "\n";
			}
		}
		if ( ! empty( $a['url'] ) ) {
			echo '<meta property="og:image" content="' . esc_url( $a['url'] ) . '">' . "\n";
			if ( ! empty( $a['width'] ) && ! empty( $a['height'] ) ) {
				echo '<meta property="og:image:width" content="' . (int) $a['width'] . '">' . "\n";
				echo '<meta property="og:image:height" content="' . (int) $a['height'] . '">' . "\n";
			}
			if ( ! empty( $a['alt'] ) ) {
				echo '<meta property="og:image:alt" content="' . esc_attr( $a['alt'] ) . '">' . "\n";
			}
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
	},
	5
);

/* ---------- Image aspect ratios ---------- */

/**
 * Breedte en hoogte van een plaatje uit de plugin (assets/img), of een lege array voor andere adressen.
 * Met width en height op <img> reserveert de browser meteen de juiste ruimte.
 */
function flipwork_img_maten( $url ) {
	static $cache = array();
	$url = (string) $url;
	if ( 0 !== strpos( $url, FLIPWORK_URL . 'assets/img/' ) ) {
		return array();
	}
	if ( ! isset( $cache[ $url ] ) ) {
		$pad           = FLIPWORK_DIR . 'assets/img/' . basename( wp_parse_url( $url, PHP_URL_PATH ) );
		$maten         = is_readable( $pad ) ? @getimagesize( $pad ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		$cache[ $url ] = $maten ? array( 'width' => (int) $maten[0], 'height' => (int) $maten[1] ) : array();
	}
	return $cache[ $url ];
}
