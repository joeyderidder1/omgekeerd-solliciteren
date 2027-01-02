<?php
/**
 * Plugin Name:       Flipwork Core
 * Description:       Het platform achter Flipwork: rollen (kandidaat en werkgever), inloggen, anonieme profielen, zoeken met matchpercentage, aanbiedingen met "Ja, maar..." en alle Flipwork-blokken voor de pagina's.
 * Version:           4.16.0
 * Requires at least: 6.6
 * Requires PHP:      8.0
 * Author:            Flipwork
 * License:           GPL-2.0-or-later
 * Text Domain:       flipwork
 */

defined( 'ABSPATH' ) || exit;

define( 'FLIPWORK_VERSION', '4.16.0' );
define( 'FLIPWORK_FILE', __FILE__ );
define( 'FLIPWORK_DIR', plugin_dir_path( __FILE__ ) );
define( 'FLIPWORK_URL', plugin_dir_url( __FILE__ ) );

// Eenmalige overstap van gegevens van vóór de naam Flipwork (zie includes/overstap.php). Wordt hieronder,
// na het laden van alle onderdelen, uitgevoerd: nog vóór 'init' en vóór het thema.
require_once FLIPWORK_DIR . 'includes/overstap.php';

require_once FLIPWORK_DIR . 'includes/helpers.php';
require_once FLIPWORK_DIR . 'includes/beveiliging.php';
require_once FLIPWORK_DIR . 'includes/roles.php';
require_once FLIPWORK_DIR . 'includes/post-types.php';
require_once FLIPWORK_DIR . 'includes/contactcheck.php';
require_once FLIPWORK_DIR . 'includes/profiel.php';
require_once FLIPWORK_DIR . 'includes/aanbod.php';
require_once FLIPWORK_DIR . 'includes/match.php';
require_once FLIPWORK_DIR . 'includes/access.php';
require_once FLIPWORK_DIR . 'includes/emails.php';
require_once FLIPWORK_DIR . 'includes/mail-sjablonen.php';
require_once FLIPWORK_DIR . 'includes/maillog.php';
require_once FLIPWORK_DIR . 'includes/formulieren.php';
require_once FLIPWORK_DIR . 'includes/idempotentie.php';
require_once FLIPWORK_DIR . 'includes/ui.php';
require_once FLIPWORK_DIR . 'includes/delen.php';
require_once FLIPWORK_DIR . 'includes/acties.php';
require_once FLIPWORK_DIR . 'includes/zoeken.php';
require_once FLIPWORK_DIR . 'includes/statistiek.php';
require_once FLIPWORK_DIR . 'includes/menus.php';
require_once FLIPWORK_DIR . 'includes/blokken.php';
require_once FLIPWORK_DIR . 'includes/juridisch.php';
require_once FLIPWORK_DIR . 'includes/publiek.php';
require_once FLIPWORK_DIR . 'includes/uitgelicht.php';
require_once FLIPWORK_DIR . 'includes/paginas.php';
require_once FLIPWORK_DIR . 'includes/vooraanmelding.php';
require_once FLIPWORK_DIR . 'includes/cf7.php';
require_once FLIPWORK_DIR . 'includes/voorbeelden.php';
require_once FLIPWORK_DIR . 'includes/installatie.php';
require_once FLIPWORK_DIR . 'includes/shortcodes.php';
require_once FLIPWORK_DIR . 'includes/admin.php';
require_once FLIPWORK_DIR . 'includes/beheer.php';
require_once FLIPWORK_DIR . 'includes/updater.php';

flipwork_overstap();

// Updates uit GitHub Releases, zichtbaar onder Dashboard > Updates (zie wordpress/UPDATES.md).
Flipwork_GitHub_Updater::plugin( FLIPWORK_FILE, FLIPWORK_VERSION );

register_activation_hook( __FILE__, 'flipwork_activate' );
register_deactivation_hook( __FILE__, 'flipwork_deactivate' );

/**
 * Bij activeren: rollen, standaardtermen, pagina's, menu's en (als het Flipwork-thema actief is) de homepage.
 */
function flipwork_activate() {
	// Eerst de oude gegevens omzetten (gebeurt bij het volgende verzoek); anders zouden pagina's en menu's dubbel ontstaan.
	if ( flipwork_overstap_bezig() ) {
		return;
	}
	flipwork_add_roles();
	flipwork_register_post_types();
	flipwork_register_taxonomies();
	flipwork_insert_default_terms();
	flipwork_create_pages();
	// Vóór de menu's, zodat de menulink Privacy meteen naar de privacyverklaring gaat (4.14). Daarna doet de aanroep verderop niets meer.
	flipwork_installeer_juridisch_35();
	flipwork_installeer_menus();
	flipwork_installeer_paginas_31();
	flipwork_installeer_homepage();
	flipwork_installeer_fotoblokken_33();
	flipwork_installeer_juridisch_35();
	flipwork_installeer_menus_35();
	flipwork_installeer_menus_41();
	flipwork_installeer_werkwijze_42();
	flipwork_installeer_menus_43();
	flipwork_installeer_menus_44();
	flipwork_installeer_tekst_4102();
	flipwork_installeer_tekst_4120();
	flipwork_installeer_menus_413();
	flipwork_installeer_bedrijven_413();
	flipwork_installeer_tekst_414();
	flipwork_installeer_juridisch_414();
	flipwork_installeer_tekst_415();
	flipwork_installeer_tarieven_416();
	flipwork_aanmeldingen_installeer();
	update_option( 'flipwork_db_version', FLIPWORK_VERSION );
	flush_rewrite_rules();
}

function flipwork_deactivate() {
	wp_clear_scheduled_hook( 'flipwork_opruimen' );
	flush_rewrite_rules();
}
