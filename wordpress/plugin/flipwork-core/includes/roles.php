<?php
/**
 * Gebruikersrollen. Kandidaten (kandidaten) en werkgevers krijgen alleen 'read': alles wat ze doen
 * loopt via de pagina's op de site, zodat ze nooit in wp-admin hoeven te komen.
 */

defined( 'ABSPATH' ) || exit;

function flipwork_add_roles() {
	add_role( 'flipwork_kandidaat', 'Kandidaat (werkzoekende)', array( 'read' => true, 'upload_files' => false ) );
	// Bestaande sites: de oude naam "Marketeer (kandidaat)" bijwerken.
	$roles = wp_roles();
	if ( isset( $roles->roles['flipwork_kandidaat'] ) && 'Kandidaat (werkzoekende)' !== $roles->roles['flipwork_kandidaat']['name'] ) {
		$roles->roles['flipwork_kandidaat']['name'] = 'Kandidaat (werkzoekende)';
		$roles->role_names['flipwork_kandidaat']    = 'Kandidaat (werkzoekende)';
		update_option( $roles->role_key, $roles->roles );
	}
	add_role( 'flipwork_werkgever', 'Werkgever', array( 'read' => true, 'upload_files' => false ) );
}

// Na een update van de plugin: rollen, termen, pagina's en oude inhoud bijwerken zonder opnieuw te activeren.
add_action(
	'init',
	function () {
		if ( get_option( 'flipwork_db_version' ) === FLIPWORK_VERSION || flipwork_overstap_bezig() ) {
			return;
		}
		flipwork_add_roles();
		flipwork_insert_default_terms();
		flipwork_create_pages();
		// Vóór de menu's, zodat de menulink Privacy meteen naar de privacyverklaring gaat (4.14). Daarna doet de aanroep verderop niets meer.
		flipwork_installeer_juridisch_35();
		flipwork_installeer_paginas_31();
		flipwork_migreer_v1();
		flipwork_installeer_menus();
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
		update_option( 'flipwork_db_version', FLIPWORK_VERSION );
		flush_rewrite_rules( false );
	},
	20
);
