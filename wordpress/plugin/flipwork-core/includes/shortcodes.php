<?php
/**
 * Oude shortcodes uit versie 1 blijven werken. Ze tonen nu het blok van versie 2.
 * Nieuwe pagina's gebruiken gewoon de blokken.
 */

defined( 'ABSPATH' ) || exit;

foreach (
	array(
		'flipwork_inloggen'    => 'flipwork/inloggen',
		'flipwork_registreren' => 'flipwork/inloggen',
		'flipwork_dashboard'   => 'flipwork/overzicht',
		'flipwork_profiel'     => 'flipwork/mijn-profiel',
		'flipwork_zoeken'      => 'flipwork/zoeken',
	) as $flipwork_sc => $flipwork_sc_blok
) {
	add_shortcode(
		$flipwork_sc,
		function () use ( $flipwork_sc_blok ) {
			return do_blocks( flipwork_blok_inhoud( $flipwork_sc_blok ) );
		}
	);
}
unset( $flipwork_sc, $flipwork_sc_blok );
