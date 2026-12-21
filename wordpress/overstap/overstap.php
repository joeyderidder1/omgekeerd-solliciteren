<?php
/**
 * Plugin Name:       Flipwork Core (overstap)
 * Description:       Zet deze site eenmalig over naar Flipwork Core en het Flipwork-thema. Daarna ruimt deze overstap zichzelf op.
 * Version:           0.0.0
 * Requires at least: 6.6
 * Requires PHP:      8.0
 * Author:            Flipwork
 * License:           GPL-2.0-or-later
 *
 * Waarom dit bestaat: sites met plugin 3.5 of ouder zoeken bij een update naar een zip met de oude pluginnaam en
 * hebben de plugin onder de oude mapnaam actief staan. De release bevat daarom één keer een zip met die oude naam
 * (zie .github/workflows/wordpress-release.yml), met daarin dit bestand, Flipwork Core en het Flipwork-thema.
 * Na de gewone update via Dashboard > Updates doet dit bestand bij het eerstvolgende bezoek:
 *
 * 1. Flipwork Core naar wp-content/plugins/flipwork-core kopiëren en het Flipwork-thema naar wp-content/themes/flipwork.
 * 2. In de lijst met actieve plugins deze overstap vervangen door Flipwork Core en die meteen laden.
 *    Flipwork Core zet daarna alle gegevens om, activeert het Flipwork-thema en ruimt deze map en het oude thema op.
 *
 * Lukt kopiëren niet (geen schrijfrechten), dan draait Flipwork Core gewoon vanuit deze map en staat er in wp-admin
 * een melding met wat je zelf moet doen. De site blijft dus altijd werken.
 *
 * Versie 0.0.0 hierboven vult de release zelf in met de versie van Flipwork Core.
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'flipwork_overstap_kopieer' ) ) {
	/**
	 * Kopieert een map naar een nieuwe plek: eerst naar een tijdelijke naam, dan in één keer hernoemen.
	 * Zo ziet een ander verzoek nooit een halve map.
	 */
	function flipwork_overstap_kopieer( $bron, $doel ) {
		if ( ! is_dir( $bron ) ) {
			return false;
		}
		$tijdelijk = $doel . '.overstap-' . bin2hex( random_bytes( 4 ) );
		$ok        = flipwork_overstap_kopieer_map( $bron, $tijdelijk );
		if ( $ok && ! file_exists( $doel ) ) {
			$ok = @rename( $tijdelijk, $doel ); // phpcs:ignore
		}
		if ( is_dir( $tijdelijk ) ) {
			flipwork_overstap_weg( $tijdelijk );
		}
		return $ok && is_dir( $doel );
	}

	function flipwork_overstap_kopieer_map( $bron, $doel ) {
		if ( ! @mkdir( $doel, 0755, true ) && ! is_dir( $doel ) ) { // phpcs:ignore
			return false;
		}
		foreach ( (array) scandir( $bron ) as $naam ) {
			if ( '.' === $naam || '..' === $naam ) {
				continue;
			}
			$van  = $bron . '/' . $naam;
			$naar = $doel . '/' . $naam;
			if ( is_dir( $van ) ) {
				if ( ! flipwork_overstap_kopieer_map( $van, $naar ) ) {
					return false;
				}
			} elseif ( ! @copy( $van, $naar ) ) { // phpcs:ignore
				return false;
			}
		}
		return true;
	}

	function flipwork_overstap_weg( $map ) {
		foreach ( (array) scandir( $map ) as $naam ) {
			if ( '.' === $naam || '..' === $naam ) {
				continue;
			}
			$pad = $map . '/' . $naam;
			is_dir( $pad ) ? flipwork_overstap_weg( $pad ) : @unlink( $pad ); // phpcs:ignore
		}
		@rmdir( $map ); // phpcs:ignore
	}

	/** De versie uit de kop van een plugin- of themabestand. */
	function flipwork_overstap_versie( $bestand ) {
		if ( ! is_readable( $bestand ) ) {
			return '';
		}
		$kop = (string) file_get_contents( $bestand, false, null, 0, 4096 ); // phpcs:ignore
		return preg_match( '/^[ \t\/*#@]*Version:\s*([0-9.]+)/mi', $kop, $m ) ? $m[1] : '';
	}
}

( function () {
	$hier    = __DIR__;
	$plugin  = WP_PLUGIN_DIR . '/flipwork-core';
	$thema   = get_theme_root() . '/flipwork';
	$gelukt  = true;

	// 1. Kopiëren, of bijwerken als er al een oudere versie staat.
	foreach ( array( array( $hier . '/flipwork-core', $plugin, 'flipwork-core.php' ), array( $hier . '/flipwork', $thema, 'style.css' ) ) as $stap ) {
		list( $bron, $doel, $bestand ) = $stap;
		$nieuw = flipwork_overstap_versie( $bron . '/' . $bestand );
		$staat = flipwork_overstap_versie( $doel . '/' . $bestand );
		if ( $staat && version_compare( $staat, $nieuw, '>=' ) ) {
			continue;
		}
		if ( $staat ) {
			flipwork_overstap_weg( $doel );
		}
		if ( ! flipwork_overstap_kopieer( $bron, $doel ) ) {
			$gelukt = false;
		}
	}

	// 2. Flipwork Core laden: van de echte plek als het kopiëren lukte, anders vanuit deze map.
	if ( $gelukt && file_exists( $plugin . '/flipwork-core.php' ) ) {
		$actief = (array) get_option( 'active_plugins', array() );
		$lijst  = array();
		foreach ( $actief as $p ) {
			$lijst[] = plugin_basename( __FILE__ ) === $p ? 'flipwork-core/flipwork-core.php' : $p;
		}
		$lijst = array_values( array_unique( $lijst ) );
		sort( $lijst );
		update_option( 'active_plugins', $lijst );
		include_once $plugin . '/flipwork-core.php';
		return;
	}

	// Het thema kan dan ook vanuit deze map draaien.
	if ( ! wp_get_theme( 'flipwork' )->exists() ) {
		register_theme_directory( $hier );
	}
	include_once $hier . '/flipwork-core/flipwork-core.php';
	add_action(
		'admin_notices',
		function () {
			if ( ! current_user_can( 'install_plugins' ) ) {
				return;
			}
			echo '<div class="notice notice-warning"><p><strong>Flipwork:</strong> WordPress kon Flipwork Core en het Flipwork-thema niet zelf op hun nieuwe plek zetten (geen schrijfrechten). De site werkt gewoon door. Upload <code>flipwork-thema.zip</code> bij Weergave &gt; Thema\'s en <code>flipwork-core.zip</code> bij Plugins (beide uit de nieuwste release), activeer Flipwork Core en verwijder daarna deze overstap-plugin.</p></div>';
		}
	);
} )();
