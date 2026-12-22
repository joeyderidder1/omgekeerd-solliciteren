<?php
/**
 * Toegang: wie ziet welk profiel, wp-admin afschermen, inlog-doorverwijzingen en het cv downloaden.
 */

defined( 'ABSPATH' ) || exit;

/** Doorsturen naar de inlogpagina en daarna terug naar waar iemand was. */
function flipwork_redirect_to_login() {
	$current = home_url( add_query_arg( array() ) );
	wp_safe_redirect( flipwork_page_url( 'inloggen', array( 'redirect_to' => rawurlencode( $current ) ) ) );
	exit;
}

add_action( 'template_redirect', 'flipwork_guard_pages', 1 );

function flipwork_guard_pages() {
	// Persoonlijke pagina's: alleen ingelogd.
	if ( ( flipwork_is_page( 'dashboard' ) || flipwork_is_page( 'profiel' ) ) && ! is_user_logged_in() ) {
		flipwork_redirect_to_login();
	}

	// Een kandidaatprofiel zien alleen: de kandidaat zelf, beheerders en goedgekeurde werkgevers
	// die niet op de blokkeerlijst staan. Is het profiel verborgen, dan ook geen werkgevers.
	// Daarnaast (als dat aanstaat) iedereen, ook zonder account, bij een kandidaat die toestemming gaf
	// voor een openbaar profiel. Die ziet een strengere weergave (zie templates/kandidaat.php).
	if ( is_singular( 'kandidaat' ) ) {
		$id      = get_queried_object_id();
		$publiek = flipwork_publiek_profiel_mag( $id );
		if ( ! is_user_logged_in() && ! $publiek ) {
			flipwork_redirect_to_login();
		}
		$own       = is_user_logged_in() && (int) get_post_field( 'post_author', $id ) === get_current_user_id();
		$contacted = flipwork_has_contact_access( $id );
		$visible   = flipwork_field( $id, 'profiel_zichtbaar' ) && ! flipwork_beheer_verborgen( $id ) && 'publish' === get_post_status( $id ) && ! in_array( $id, flipwork_blocked_kandidaat_ids(), true );
		$allowed   = $own || flipwork_is_beheerder() || ( $contacted && ! flipwork_beheer_verborgen( $id ) ) || ( flipwork_can_search() && $visible );
		$via_publiek = ! $allowed && $publiek;
		if ( $via_publiek ) {
			// Openbare weergave: tellen per IP-adres, net als het overzicht, zodat niemand alle profielen
			// achter elkaar kan ophalen. Geen cache, zodat een profiel dat offline gaat meteen weg is.
			if ( flipwork_grens_tel( 'publiek', flipwork_ip() ) > flipwork_grens( 'publiek' )[0] ) {
				wp_safe_redirect( flipwork_page_url( 'zoeken' ) );
				exit;
			}
			nocache_headers();
			$allowed = true;
		}
		if ( ! $allowed ) {
			if ( ! is_user_logged_in() ) {
				flipwork_redirect_to_login();
			}
			wp_safe_redirect( flipwork_page_url( flipwork_is_werkgever() ? 'zoeken' : 'dashboard', array( 'flipwork_melding' => 'geen_toegang' ) ) );
			exit;
		}
		// Een werkgever die het profiel opent: telt als bekeken (voor "Wie keek mee"). Niet via de openbare weergave.
		if ( ! $own && ! $via_publiek && flipwork_is_werkgever() && ! flipwork_is_voorladen() ) {
			flipwork_log_bekeken( $id, get_current_user_id() );
		}
	}

	// Auteurspagina's zouden namen van kandidaten en werkgevers kunnen tonen.
	if ( is_author() ) {
		$author = get_queried_object();
		if ( $author instanceof WP_User && ( flipwork_is_kandidaat( $author ) || flipwork_is_werkgever( $author ) ) ) {
			wp_safe_redirect( home_url( '/' ) );
			exit;
		}
	}
}

/** Kandidaten en werkgevers horen niet in wp-admin. */
add_action(
	'admin_init',
	function () {
		if ( wp_doing_ajax() || ! is_user_logged_in() ) {
			return;
		}
		if ( ( flipwork_is_kandidaat() || flipwork_is_werkgever() ) && ! flipwork_is_beheerder() ) {
			wp_safe_redirect( flipwork_page_url( 'dashboard' ) );
			exit;
		}
	}
);

add_filter(
	'show_admin_bar',
	function ( $show ) {
		return ( flipwork_is_kandidaat() || flipwork_is_werkgever() ) ? false : $show;
	}
);

/** Na inloggen naar het eigen dashboard, ook via wp-login.php. */
add_filter(
	'login_redirect',
	function ( $redirect_to, $requested, $user ) {
		if ( $user instanceof WP_User && ( flipwork_is_kandidaat( $user ) || flipwork_is_werkgever( $user ) ) ) {
			$admin = admin_url();
			if ( ! $requested || 0 === strpos( $requested, $admin ) ) {
				return home_url( '/' );
			}
		}
		return $redirect_to;
	},
	10,
	3
);

/** Verwijzingen naar wp-login.php laten landen op de eigen inlogpagina (wachtwoord vergeten blijft werken). */
add_filter(
	'login_url',
	function ( $url, $redirect ) {
		if ( ! flipwork_page_id( 'inloggen' ) || is_admin() ) {
			return $url;
		}
		return $redirect ? flipwork_page_url( 'inloggen', array( 'redirect_to' => rawurlencode( $redirect ) ) ) : flipwork_page_url( 'inloggen' );
	},
	10,
	2
);

/**
 * Cv downloaden: ?flipwork_cv={kandidaat-ID}&_wpnonce=...
 * Het bestand wordt doorgegeven na een toegangscontrole, zodat de link in de pagina nooit het echte pad toont.
 */
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['flipwork_cv'] ) ) {
			return;
		}
		$kandidaat_id = absint( $_GET['flipwork_cv'] );
		if ( ! is_user_logged_in() ) {
			flipwork_redirect_to_login();
		}
		check_admin_referer( 'flipwork_cv_' . $kandidaat_id );
		if ( 'kandidaat' !== get_post_type( $kandidaat_id ) || ! flipwork_has_contact_access( $kandidaat_id ) ) {
			wp_die( 'Je hebt geen toegang tot dit cv.', 'Geen toegang', array( 'response' => 403 ) );
		}
		$file = get_attached_file( (int) flipwork_field( $kandidaat_id, 'cv' ) );
		if ( (int) get_post_field( 'post_author', (int) flipwork_field( $kandidaat_id, 'cv' ) ) !== (int) get_post_field( 'post_author', $kandidaat_id ) && ! flipwork_is_beheerder() ) {
			$file = '';
		}
		if ( ! $file || ! is_readable( $file ) ) {
			wp_die( 'Dit cv is niet gevonden.', 'Niet gevonden', array( 'response' => 404 ) );
		}
		$type = wp_check_filetype( $file );
		nocache_headers();
		header( 'Content-Type: ' . ( $type['type'] ? $type['type'] : 'application/octet-stream' ) );
		header( 'X-Content-Type-Options: nosniff' );
		header( 'Content-Disposition: attachment; filename="cv-' . flipwork_code( $kandidaat_id ) . '.' . $type['ext'] . '"' );
		header( 'Content-Length: ' . filesize( $file ) );
		readfile( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	},
	0
);

function flipwork_cv_url( $kandidaat_id ) {
	if ( ! flipwork_field( $kandidaat_id, 'cv' ) ) {
		return '';
	}
	return wp_nonce_url( add_query_arg( 'flipwork_cv', (int) $kandidaat_id, home_url( '/' ) ), 'flipwork_cv_' . (int) $kandidaat_id );
}

/** Kandidaten en hun bijlagen niet in de mediabibliotheek van andere gebruikers laten zien. */
add_filter(
	'ajax_query_attachments_args',
	function ( $query ) {
		if ( ! flipwork_is_beheerder() ) {
			$query['author'] = get_current_user_id();
		}
		return $query;
	}
);

/** Kandidaatprofielen nooit in de standaard zoekresultaten, feeds of sitemaps. */
add_filter(
	'wp_sitemaps_post_types',
	function ( $types ) {
		unset( $types['kandidaat'], $types['bedrijf'], $types['aanbod'] );
		return $types;
	}
);

add_action(
	'wp_head',
	function () {
		if ( is_singular( 'kandidaat' ) || flipwork_is_page( 'zoeken' ) || flipwork_is_page( 'dashboard' ) || flipwork_is_page( 'profiel' ) ) {
			echo '<meta name="robots" content="noindex, nofollow">' . "\n";
		}
	},
	1
);
