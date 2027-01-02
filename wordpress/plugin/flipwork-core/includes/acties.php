<?php
/**
 * Verwerkt alle formulieren op de site. Elk formulier werkt zonder JavaScript (gewone POST en daarna
 * terug naar de pagina met een melding). Met JavaScript stuurt flipwork.js het formulier op de achtergrond
 * en krijgt het een JSON-antwoord, zodat pop-ups open kunnen blijven.
 */

defined( 'ABSPATH' ) || exit;

add_action( 'template_redirect', 'flipwork_handle_forms', 5 );

function flipwork_handle_forms() {
	if ( 'POST' !== ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) || empty( $_POST['flipwork_action'] ) ) {
		return;
	}
	$action   = sanitize_key( wp_unslash( $_POST['flipwork_action'] ) );
	$handlers = array(
		'registreren'     => 'flipwork_handle_register',
		'inloggen'        => 'flipwork_handle_login',
		'profiel'         => 'flipwork_handle_profiel',
		'bedrijf'         => 'flipwork_handle_bedrijf',
		'aanbod_sturen'   => 'flipwork_handle_send_offer',
		'aanbod_reageren' => 'flipwork_handle_offer_response',
		'aanbod_jamaar'   => 'flipwork_handle_ja_maar',
		'tegen_reactie'   => 'flipwork_handle_tegen_reactie',
		'aanbod_aangenomen' => 'flipwork_handle_hired',
		'na_aanname'      => 'flipwork_handle_na_aanname',
		'bewaren'         => 'flipwork_handle_bewaren',
		'vooraanmelden'   => 'flipwork_handle_vooraanmelden',
		'contact'         => 'flipwork_handle_contact',
	);
	if ( isset( $handlers[ $action ] ) && flipwork_sleutel_start( $action ) ) {
		call_user_func( $handlers[ $action ] );
	}
}

function flipwork_is_ajax() {
	return ! empty( $_SERVER['HTTP_X_FLIPWORK_AJAX'] );
}

/** Waarde uit $_POST, opgeschoond. */
function flipwork_post( $key, $type = 'text' ) {
	if ( ! isset( $_POST[ $key ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return in_array( $type, array( 'array', 'keys', 'ids' ), true ) ? array() : '';
	}
	$value = wp_unslash( $_POST[ $key ] ); // phpcs:ignore WordPress.Security.NonceVerification
	switch ( $type ) {
		case 'email':
			return sanitize_email( $value );
		case 'textarea':
			return sanitize_textarea_field( $value );
		case 'int':
			return flipwork_parse_int( $value );
		case 'url':
			return esc_url_raw( trim( (string) $value ) );
		case 'raw':
			return (string) $value;
		case 'array':
			return is_array( $value ) ? $value : array();
		case 'keys':
			return is_array( $value ) ? array_values( array_unique( array_map( 'sanitize_key', $value ) ) ) : array();
		case 'ids':
			return is_array( $value ) ? array_values( array_unique( array_filter( array_map( 'absint', $value ) ) ) ) : array();
		default:
			return is_string( $value ) ? sanitize_text_field( $value ) : '';
	}
}

function flipwork_nonce_ok( $action ) {
	return wp_verify_nonce( isset( $_POST['_flipwork_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_flipwork_nonce'] ) ) : '', $action );
}

function flipwork_nonce_field( $action ) {
	return wp_nonce_field( $action, '_flipwork_nonce', true, false );
}

/** Meldingen na een actie. Sleutel in de URL (?flipwork_melding=...), tekst hier. */
function flipwork_melding_tekst( $key ) {
	$teksten = array(
		'welkom'           => array( 'Welkom! Je account is klaar. Vul je profiel aan, dan kunnen bedrijven je vinden.', 'success' ),
		'welkom_werkgever' => array( 'Welkom! Vul je bedrijfsprofiel aan. Dan berekenen we welke kandidaten het best bij jullie passen.', 'success' ),
		'opgeslagen'       => array( 'Opgeslagen.', 'success' ),
		'gepubliceerd'     => array( 'Je profiel staat online. Bedrijven kunnen je nu vinden, zonder je naam.', 'success' ),
		'verborgen'        => array( 'Je profiel is offline. Bedrijven vinden je niet meer tot je het weer publiceert.', 'info' ),
		'aanbod_verstuurd' => array( 'Je aanbod is verstuurd. Je vindt het terug onder Verstuurd op je overzicht.', 'success' ),
		'aanbod_aangepast' => array( 'Je aangepaste aanbod is verstuurd. De kandidaat beslist nu.', 'success' ),
		'geaccepteerd'     => array( 'Je naam en contactgegevens zijn gedeeld. Het bedrijf neemt binnen een paar dagen contact op.', 'success' ),
		'afgewezen'        => array( 'Afgewezen. Het bedrijf krijgt een nette afwijzing en jij blijft anoniem.', 'info' ),
		'tegenvoorstel'    => array( 'Je voorwaarde is verstuurd. Het bedrijf past het aanbod aan, gaat akkoord of laat het vallen. Je naam blijft verborgen.', 'success' ),
		'akkoord'          => array( 'Je gaat akkoord met de voorwaarde. De kandidaat krijgt een melding en beslist nu.', 'success' ),
		'gestopt'          => array( 'Je laat dit aanbod vallen. De kandidaat blijft anoniem en jij betaalt niets.', 'info' ),
		'aangenomen'       => array( flipwork_kosten_tekst( 'gemeld' ), 'success' ),
		'blijft_online'    => array( 'Je profiel blijft online. Bedrijven zien je weer als beschikbaar.', 'success' ),
		'bewaard'          => array( 'Bewaard. Je vindt deze kandidaat terug op je overzicht.', 'success' ),
		'niet_bewaard'     => array( 'Niet meer bewaard.', 'info' ),
		'niet_nu'          => array( 'Staat onder Niet nu. Je vindt deze kandidaat terug op je overzicht.', 'info' ),
		'hersteld'         => array( 'Ongedaan gemaakt.', 'info' ),
		'geen_toegang'     => array( 'Je hebt geen toegang tot dat profiel.', 'error' ),
		'login_mislukt'    => array( 'Dat e-mailadres of wachtwoord klopt niet.', 'error' ),
		'check_mail'       => array( 'Bijna klaar. Kijk in je mail: we hebben een link gestuurd naar het adres dat je invulde. Geen mail gezien? Kijk ook bij je spam.', 'success' ),
		'bevestigd'        => array( 'Je e-mailadres is bevestigd. Log in om verder te gaan.', 'success' ),
		'link_verlopen'    => array( 'Deze link werkt niet meer. Log in met je e-mailadres en wachtwoord, dan sturen we een nieuwe link.', 'error' ),
		'uitgelogd'        => array( 'Je bent uitgelogd.', 'info' ),
		'contact_verwijderd' => array( 'Opgeslagen, maar zonder je contactgegevens: we haalden een e-mailadres, telefoonnummer, website of social-medianaam weg uit een tekst die bedrijven zien. Ze staan er nu als "[contactgegevens verwijderd]". Bedrijven krijgen je contactgegevens pas na jouw ja, uit de velden bij Persoonlijk.', 'warn' ),
	);
	return isset( $teksten[ $key ] ) ? $teksten[ $key ] : null;
}

/** Melding uit de URL als HTML. */
function flipwork_melding_html() {
	if ( empty( $_GET['flipwork_melding'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return '';
	}
	$m = flipwork_melding_tekst( sanitize_key( wp_unslash( $_GET['flipwork_melding'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification
	return $m ? flipwork_notice( $m[0], $m[1] ) : '';
}

/** Klaar: met JavaScript een JSON-antwoord, anders terug naar de pagina met een melding. */
function flipwork_klaar( $url, $melding, $extra = array() ) {
	flipwork_sleutel_klaar( $url, $melding, $extra );
	$m = flipwork_melding_tekst( $melding );
	if ( flipwork_is_ajax() ) {
		wp_send_json( array_merge( array( 'ok' => true, 'melding' => $m ? $m[0] : '', 'code' => $melding ), $extra ) );
	}
	$hash = '';
	if ( false !== strpos( $url, '#' ) ) {
		list( $url, $hash ) = explode( '#', $url, 2 );
		$hash               = '#' . $hash;
	}
	wp_safe_redirect( add_query_arg( 'flipwork_melding', $melding, $url ) . $hash );
	exit;
}

/** Fout: met JavaScript een JSON-antwoord, anders blijven de gegevens staan in dit verzoek. */
function flipwork_fout( $context, $errors, $data = array() ) {
	if ( flipwork_is_ajax() ) {
		wp_send_json( array( 'ok' => false, 'errors' => $errors ) );
	}
	flipwork_flash( $context, array( 'errors' => $errors, 'data' => $data ) );
}

function flipwork_terug_url( $fallback ) {
	$ref = isset( $_POST['_wp_http_referer'] ) ? esc_url_raw( wp_unslash( $_POST['_wp_http_referer'] ) ) : '';
	$ref = $ref ? remove_query_arg( array( 'flipwork_melding' ), home_url( $ref ) ) : '';
	return $ref ? wp_validate_redirect( $ref, $fallback ) : $fallback;
}

/* ---------- Account maken en inloggen ---------- */

function flipwork_handle_register() {
	if ( ! flipwork_nonce_ok( 'flipwork_registreren' ) ) {
		flipwork_fout( 'registreren', array( 'form' => 'Je sessie is verlopen. Probeer het opnieuw.' ) );
		return;
	}
	// Honeypot: dit veld is onzichtbaar voor mensen.
	if ( flipwork_post( 'website_url' ) ) {
		wp_safe_redirect( home_url( '/' ) );
		exit;
	}

	$data = array(
		'rol'        => 'werkgever' === flipwork_post( 'rol' ) ? 'werkgever' : 'kandidaat',
		'naam'       => flipwork_post( 'naam' ),
		'email'      => flipwork_post( 'email', 'email' ),
		'kvk_nummer' => flipwork_kvk_schoon( flipwork_post( 'kvk_nummer' ) ),
		'contactpersoon' => mb_substr( flipwork_post( 'contactpersoon' ), 0, 100 ),
		'wachtwoord' => flipwork_post( 'wachtwoord', 'raw' ),
		'akkoord'    => ! empty( $_POST['akkoord'] ),
	);
	if ( 'werkgever' !== $data['rol'] ) {
		$data['kvk_nummer']     = '';
		$data['contactpersoon'] = '';
	}

	$errors = array();
	if ( '' === $data['naam'] ) {
		$errors['naam'] = 'werkgever' === $data['rol'] ? 'Vul de naam van je bedrijf in.' : 'Vul je voornaam in.';
	}
	if ( 'werkgever' === $data['rol'] && flipwork_kvk_fout( $data['kvk_nummer'] ) ) {
		$errors['kvk_nummer'] = flipwork_kvk_fout( $data['kvk_nummer'] );
	}
	if ( 'werkgever' === $data['rol'] && '' === trim( $data['contactpersoon'] ) ) {
		$errors['contactpersoon'] = 'Vul de naam van de contactpersoon in.';
	}
	$bevestigen = flipwork_email_bevestigen_aan();
	if ( ! is_email( $data['email'] ) ) {
		$errors['email'] = 'Dit e-mailadres klopt niet. Bijvoorbeeld: naam@voorbeeld.nl';
	} elseif ( ! $bevestigen && email_exists( $data['email'] ) ) {
		// Alleen als e-mailbevestiging uit staat (Instellingen > Flipwork). Dan verraadt deze melding wel of een adres bekend is.
		$errors['email'] = 'Er is al een account met dit e-mailadres. Log links in.';
	}
	if ( strlen( $data['wachtwoord'] ) < 8 ) {
		$errors['wachtwoord'] = 'Kies een wachtwoord van minstens 8 tekens.';
	}
	if ( ! $data['akkoord'] ) {
		$errors['akkoord'] = flipwork_voorwaarden_url() ? 'Ga akkoord met de algemene voorwaarden en de privacyverklaring.' : 'Ga akkoord met de privacyverklaring.';
	}
	unset( $data['wachtwoord'] );
	if ( flipwork_grens_bereikt( 'registreren', flipwork_ip() ) ) {
		$errors = array( 'form' => 'Te veel pogingen vanaf dit adres. Probeer het over een uur opnieuw.' );
	}
	flipwork_grens_tel( 'registreren', flipwork_ip() );
	if ( $errors ) {
		flipwork_fout( 'registreren', $errors, $data );
		return;
	}

	// Met e-mailbevestiging: voor een bestaand en een nieuw adres precies dezelfde reactie.
	$check_url = flipwork_page_url( 'inloggen' );
	if ( $bevestigen && email_exists( $data['email'] ) ) {
		flipwork_mail_bestaand_account( $data['email'] );
		flipwork_klaar( $check_url, 'check_mail', array( 'url' => add_query_arg( 'flipwork_melding', 'check_mail', $check_url ) ) );
	}

	$login = sanitize_user( strstr( $data['email'], '@', true ), true );
	$login = $login ? $login : 'gebruiker';
	$base  = $login;
	for ( $i = 2; username_exists( $login ); $i++ ) {
		$login = $base . $i;
	}

	$user_id = wp_insert_user(
		array(
			'user_login'   => $login,
			'user_email'   => $data['email'],
			'user_pass'    => flipwork_post( 'wachtwoord', 'raw' ),
			'first_name'   => 'werkgever' === $data['rol'] ? '' : $data['naam'],
			'display_name' => $data['naam'],
			'role'         => 'flipwork_' . $data['rol'],
		)
	);
	if ( is_wp_error( $user_id ) ) {
		flipwork_fout( 'registreren', array( 'form' => $user_id->get_error_message() ), $data );
		return;
	}

	if ( 'werkgever' === $data['rol'] ) {
		$profile_id = flipwork_ensure_profile( $user_id, 'bedrijf' );
		wp_update_post( array( 'ID' => $profile_id, 'post_title' => $data['naam'] ) );
		update_post_meta( $profile_id, 'bedrijfsnaam', $data['naam'] );
		update_post_meta( $profile_id, 'kvk_nummer', $data['kvk_nummer'] );
		update_post_meta( $profile_id, 'contactpersoon', $data['contactpersoon'] );
		if ( ! get_option( 'flipwork_werkgever_goedkeuring', 1 ) ) {
			update_user_meta( $user_id, 'flipwork_goedgekeurd', 1 );
		} elseif ( ! $bevestigen ) {
			flipwork_mail_admin_new_werkgever( $user_id );
		}
	} else {
		$profile_id = flipwork_ensure_profile( $user_id, 'kandidaat' );
		update_post_meta( $profile_id, 'voornaam', $data['naam'] );
	}

	// Wanneer en met welke versie van de voorwaarden en de privacyverklaring iemand akkoord ging (bewijs van akkoord).
	update_user_meta( $user_id, 'flipwork_akkoord', array( 'op' => time(), 'voorwaarden' => flipwork_pagina_versie( flipwork_page_id( 'voorwaarden' ) ), 'privacy' => flipwork_pagina_versie( (int) get_option( 'wp_page_for_privacy_policy' ) ) ) );

	if ( $bevestigen ) {
		// Niet inloggen: eerst het adres bevestigen. De welkomstmail volgt na de bevestiging.
		update_user_meta( $user_id, 'flipwork_bevestig', array( 'hash' => '', 'tot' => 0, 'gemaakt' => time() ) );
		flipwork_stuur_bevestiging( $user_id );
		flipwork_klaar( $check_url, 'check_mail', array( 'url' => add_query_arg( 'flipwork_melding', 'check_mail', $check_url ) ) );
	}

	wp_set_current_user( $user_id );
	wp_set_auth_cookie( $user_id, true );
	flipwork_mail_welcome( $user_id );

	$url = flipwork_page_url( 'profiel' );
	flipwork_klaar( $url, 'werkgever' === $data['rol'] ? 'welkom_werkgever' : 'welkom', array( 'url' => add_query_arg( 'flipwork_melding', 'welkom', $url ) ) );
}

function flipwork_handle_login() {
	if ( ! flipwork_nonce_ok( 'flipwork_inloggen' ) ) {
		flipwork_fout( 'inloggen', array( 'form' => 'Je sessie is verlopen. Probeer het opnieuw.' ) );
		return;
	}
	$email = flipwork_post( 'email' );
	$user  = wp_signon(
		array(
			'user_login'    => $email,
			'user_password' => flipwork_post( 'wachtwoord', 'raw' ),
			'remember'      => ! empty( $_POST['onthouden'] ),
		),
		is_ssl()
	);
	if ( is_wp_error( $user ) ) {
		$eigen = array_intersect( $user->get_error_codes(), array( 'flipwork_te_vaak', 'flipwork_onbevestigd' ) );
		$tekst = $eigen ? $user->get_error_message( reset( $eigen ) ) : 'Dat e-mailadres of wachtwoord klopt niet. Probeer het opnieuw of vraag een nieuw wachtwoord aan.';
		flipwork_fout( 'inloggen', array( 'form' => $tekst ), array( 'email' => $email ) );
		return;
	}
	$to = isset( $_POST['redirect_to'] ) ? wp_validate_redirect( esc_url_raw( wp_unslash( $_POST['redirect_to'] ) ), '' ) : '';
	if ( ! $to ) {
		$to = ( flipwork_is_kandidaat( $user ) || flipwork_is_werkgever( $user ) ) ? home_url( '/' ) : admin_url();
	}
	wp_safe_redirect( $to );
	exit;
}

/** Een bestand (cv of logo) uploaden als bijlage van deze gebruiker. */
function flipwork_upload( $field, $types, $max_mb, $parent, $prive = false ) {
	if ( empty( $_FILES[ $field ]['name'] ) ) {
		return 0;
	}
	if ( ! empty( $_FILES[ $field ]['size'] ) && $_FILES[ $field ]['size'] > $max_mb * MB_IN_BYTES ) {
		return new WP_Error( 'te_groot', 'Dit bestand is te groot. Het mag maximaal ' . $max_mb . ' MB zijn.' );
	}
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	if ( $prive ) {
		add_filter( 'upload_dir', 'flipwork_cv_map' );
		add_filter( 'wp_handle_upload_prefilter', 'flipwork_cv_bestandsnaam' );
	}
	$post_data = $prive ? array( 'post_title' => 'cv-' . flipwork_code( $parent ) ) : array();
	$id        = media_handle_upload( $field, $parent, $post_data, array( 'test_form' => false, 'mimes' => $types ) );
	if ( $prive ) {
		remove_filter( 'upload_dir', 'flipwork_cv_map' );
		remove_filter( 'wp_handle_upload_prefilter', 'flipwork_cv_bestandsnaam' );
	}
	if ( is_wp_error( $id ) ) {
		return new WP_Error( 'upload', 'Uploaden lukte niet. Kies een ander bestand.' );
	}
	return (int) $id;
}

/* ---------- Profiel van een kandidaat ---------- */

function flipwork_handle_profiel() {
	if ( ! flipwork_nonce_ok( 'flipwork_profiel' ) || ! flipwork_is_kandidaat() ) {
		flipwork_fout( 'profiel', array( 'form' => 'Je sessie is verlopen. Probeer het opnieuw.' ) );
		return;
	}
	$id          = flipwork_ensure_profile( get_current_user_id(), 'kandidaat' );
	$contact_weg = false;

	// Stap 1: persoonlijk.
	foreach ( array( 'functietitel', 'voornaam', 'achternaam', 'telefoon', 'huidige_werkgever', 'regio', 'uren', 'opleiding' ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			flipwork_set_field( $id, $key, flipwork_post( $key ) );
		}
	}
	if ( isset( $_POST['linkedin'] ) ) {
		flipwork_set_field( $id, 'linkedin', flipwork_post( 'linkedin', 'url' ) );
	}
	if ( isset( $_POST['samenvatting'] ) ) {
		flipwork_set_field( $id, 'samenvatting', flipwork_post( 'samenvatting', 'textarea' ) );
	}
	if ( isset( $_POST['ervaring_jaren'] ) ) {
		flipwork_set_field( $id, 'ervaring_jaren', min( 50, flipwork_post( 'ervaring_jaren', 'int' ) ) );
	}
	if ( isset( $_POST['salaris_min'] ) ) {
		flipwork_set_field( $id, 'salaris_min', flipwork_post( 'salaris_min', 'int' ) );
	}
	if ( isset( $_POST['beschikbaarheid'] ) ) {
		$v = flipwork_post( 'beschikbaarheid' );
		flipwork_set_field( $id, 'beschikbaarheid', array_key_exists( $v, flipwork_choices( 'beschikbaarheid' ) ) ? $v : '' );
	}
	if ( isset( $_POST['zoekstatus'] ) ) {
		$v = flipwork_post( 'zoekstatus' );
		flipwork_set_field( $id, 'zoekstatus', array_key_exists( $v, flipwork_choices( 'zoekstatus' ) ) ? $v : 'open' );
	}
	if ( isset( $_POST['werkplekken_aanwezig'] ) ) {
		flipwork_set_field( $id, 'werkplekken', array_values( array_intersect( flipwork_post( 'werkplekken', 'keys' ), array_keys( flipwork_choices( 'werkvorm' ) ) ) ) );
		delete_post_meta( $id, 'werkvorm' );
	}
	if ( isset( $_POST['specialisme'] ) ) {
		wp_set_object_terms( $id, flipwork_post( 'specialisme', 'int' ) ? array( flipwork_post( 'specialisme', 'int' ) ) : array(), 'specialisme' );
	}
	if ( isset( $_POST['provincie'] ) ) {
		wp_set_object_terms( $id, flipwork_post( 'provincie', 'int' ) ? array( flipwork_post( 'provincie', 'int' ) ) : array(), 'provincie' );
	}
	if ( isset( $_POST['tools_aanwezig'] ) ) {
		$tools = flipwork_post( 'tools', 'ids' );
		foreach ( array_filter( array_map( 'trim', explode( ',', flipwork_post( 'tools_nieuw' ) ) ) ) as $nieuw ) {
			if ( flipwork_heeft_contact( $nieuw ) ) {
				$contact_weg = true; // Geen vaardigheid met een e-mailadres of telefoonnummer erin.
				continue;
			}
			$t = term_exists( $nieuw, 'vaardigheid' );
			if ( ! $t ) {
				$t = wp_insert_term( mb_substr( $nieuw, 0, 40 ), 'vaardigheid' );
			}
			if ( ! is_wp_error( $t ) && $t ) {
				$tools[] = (int) ( is_array( $t ) ? $t['term_id'] : $t );
			}
		}
		wp_set_object_terms( $id, array_values( array_unique( $tools ) ), 'vaardigheid' );
	}

	// Stap 2: werkervaring.
	if ( isset( $_POST['werkervaring_aanwezig'] ) ) {
		$rows = array();
		foreach ( flipwork_post( 'werkervaring', 'array' ) as $row ) {
			$row = array_map( 'sanitize_textarea_field', array_intersect_key( (array) $row, array_flip( array( 'functie', 'werkgever', 'soort', 'periode', 'tekst' ) ) ) );
			if ( ! empty( $row['functie'] ) ) {
				$rows[] = $row + array( 'functie' => '', 'werkgever' => '', 'soort' => '', 'periode' => '', 'tekst' => '' );
			}
		}
		flipwork_set_field( $id, 'werkervaring', $rows );
	}

	// Stap 3: projecten, met optionele resultaten.
	if ( isset( $_POST['projecten_aanwezig'] ) ) {
		$rows = array();
		foreach ( flipwork_post( 'projecten', 'array' ) as $row ) {
			$row = (array) $row;
			$p   = array();
			foreach ( array( 'titel', 'klant', 'rol', 'branche', 'tools' ) as $k ) {
				$p[ $k ] = isset( $row[ $k ] ) ? sanitize_text_field( $row[ $k ] ) : '';
			}
			$p['aanpak'] = isset( $row['aanpak'] ) ? sanitize_textarea_field( $row['aanpak'] ) : '';
			$p['link']   = isset( $row['link'] ) ? esc_url_raw( trim( $row['link'] ) ) : '';
			$p['resultaten'] = array();
			foreach ( isset( $row['resultaten'] ) ? (array) $row['resultaten'] : array() as $r ) {
				$r = array(
					'cijfer' => isset( $r['cijfer'] ) ? sanitize_text_field( $r['cijfer'] ) : '',
					'tekst'  => isset( $r['tekst'] ) ? sanitize_text_field( $r['tekst'] ) : '',
				);
				if ( $r['cijfer'] || $r['tekst'] ) {
					$p['resultaten'][] = $r;
				}
			}
			if ( $p['titel'] ) {
				$rows[] = $p;
			}
		}
		flipwork_set_field( $id, 'projecten', $rows );
	}

	// Contactgegevens in tekst die bedrijven vóór het ja zien: meteen weghalen, vóór alles wat nog met een
	// foutmelding kan stoppen (zoals een cv dat niet past). Anders blijft de tekst ongeschoond staan.
	if ( flipwork_contact_opschonen( $id ) ) {
		$contact_weg = true;
	}

	// Blokkeerlijst.
	if ( isset( $_POST['blokkeerlijst'] ) ) {
		flipwork_save_blokkeerlijst( $id, flipwork_post( 'blokkeerlijst', 'textarea' ) );
	}

	// Openbaar overzicht voor bezoekers: alleen met toestemming. We bewaren wanneer die is gegeven.
	if ( isset( $_POST['publiek_overzicht_veld'] ) ) {
		$publiek = ! empty( $_POST['publiek_overzicht'] );
		if ( $publiek && ! get_post_meta( $id, 'publiek_overzicht', true ) ) {
			update_post_meta( $id, 'publiek_toestemming_op', time() );
		}
		if ( $publiek ) {
			update_post_meta( $id, 'publiek_overzicht', 1 );
		} else {
			delete_post_meta( $id, 'publiek_overzicht' );
			delete_post_meta( $id, 'publiek_toestemming_op' );
		}
	}
	// Openbaar profiel: een aparte toestemming, en alleen samen met de kaart in het overzicht.
	if ( isset( $_POST['publiek_profiel_veld'] ) || isset( $_POST['publiek_overzicht_veld'] ) ) {
		$profiel = isset( $_POST['publiek_profiel_veld'] ) ? ! empty( $_POST['publiek_profiel'] ) : (bool) get_post_meta( $id, 'publiek_profiel', true );
		// Stand met één vinkje (Instellingen > Wie staat erin): kaart en profiel gaan samen aan of uit.
		if ( ! empty( $_POST['publiek_samen'] ) ) {
			$profiel = ! empty( $_POST['publiek_overzicht'] );
		}
		if ( $profiel && get_post_meta( $id, 'publiek_overzicht', true ) ) {
			if ( ! get_post_meta( $id, 'publiek_profiel', true ) ) {
				update_post_meta( $id, 'publiek_profiel_op', time() );
			}
			update_post_meta( $id, 'publiek_profiel', 1 );
		} else {
			delete_post_meta( $id, 'publiek_profiel' );
			delete_post_meta( $id, 'publiek_profiel_op' );
		}
	}

	// Cv.
	if ( ! empty( $_POST['cv_verwijderen'] ) ) {
		$oud_cv = (int) flipwork_field( $id, 'cv' );
		delete_post_meta( $id, 'cv' );
		// Het bestand zelf ook weg: een verwijderd cv mag niet ergens blijven staan.
		if ( $oud_cv && 'attachment' === get_post_type( $oud_cv ) && (int) get_post_field( 'post_author', $oud_cv ) === get_current_user_id() ) {
			wp_delete_attachment( $oud_cv, true );
		}
	}
	$cv = flipwork_upload(
		'cv',
		array(
			'pdf'  => 'application/pdf',
			'doc'  => 'application/msword',
			'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
		),
		5,
		$id,
		true
	);
	if ( is_wp_error( $cv ) ) {
		flipwork_fout( 'profiel', array( 'cv' => $cv->get_error_message() ) );
		return;
	}
	if ( $cv ) {
		$oud_cv = (int) flipwork_field( $id, 'cv' );
		update_post_meta( $id, 'cv', $cv );
		if ( $oud_cv && $oud_cv !== $cv && 'attachment' === get_post_type( $oud_cv ) && (int) get_post_field( 'post_author', $oud_cv ) === get_current_user_id() ) {
			wp_delete_attachment( $oud_cv, true );
		}
	}

	update_post_meta( $id, 'bevestigd_op', time() );
	wp_update_post( array( 'ID' => $id ) ); // wijzigingsdatum bijwerken

	$melding = 'opgeslagen';
	if ( isset( $_POST['publiceren'] ) ) {
		$aan = '1' === flipwork_post( 'publiceren' );
		if ( $aan && ! flipwork_profile_complete( $id ) ) {
			flipwork_fout( 'profiel', array( 'form' => 'Vul eerst je functietitel, vakgebied en regio in. Dan kunnen bedrijven je vinden.' ) );
			return;
		}
		update_post_meta( $id, 'profiel_zichtbaar', $aan ? 1 : 0 );
		if ( $aan && flipwork_kandidaat_aangenomen( $id ) ) {
			// Na een aanname zelf weer online gezet: dan ben je weer beschikbaar.
			update_post_meta( $id, 'beschikbaar_na_aanname', time() );
			update_post_meta( $id, 'na_aanname_gekozen', time() );
		}
		$melding = $aan ? 'gepubliceerd' : 'verborgen';
	}

	$naar = sanitize_key( flipwork_post( 'naar' ) );
	if ( ! $naar && 'gepubliceerd' === $melding ) {
		$naar = 'controleren'; // na publiceren eindig je bij de laatste stap, onder het blok "Je profiel staat online"
	}
	if ( $contact_weg ) {
		$melding = 'contact_verwijderd';
	}
	$url  = flipwork_page_url( 'profiel' ) . ( $naar ? '#' . $naar : '' );
	flipwork_klaar( $url, $melding );
}

/* ---------- Bedrijfsprofiel ---------- */

function flipwork_handle_bedrijf() {
	if ( ! flipwork_nonce_ok( 'flipwork_bedrijf' ) || ! ( flipwork_is_werkgever() || flipwork_is_beheerder() ) ) {
		flipwork_fout( 'bedrijf', array( 'form' => 'Je sessie is verlopen. Probeer het opnieuw.' ) );
		return;
	}
	$id   = flipwork_ensure_profile( get_current_user_id(), 'bedrijf' );
	$naam = flipwork_post( 'bedrijfsnaam' );
	if ( '' === $naam ) {
		flipwork_fout( 'bedrijf', array( 'bedrijfsnaam' => 'Vul de naam van je bedrijf in.' ) );
		return;
	}
	// KvK-nummer: verplicht en 8 cijfers. Klopt het niet, dan slaan we de rest wel op, zodat niemand werk kwijtraakt.
	$kvk_fout = isset( $_POST['kvk_nummer'] ) ? flipwork_kvk_fout( flipwork_post( 'kvk_nummer' ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	wp_update_post( array( 'ID' => $id, 'post_title' => $naam ) );
	update_post_meta( $id, 'bedrijfsnaam', $naam );
	foreach ( array( 'soort', 'plaats', 'medewerkers', 'contactpersoon', 'telefoon', 'zoek_uren' ) as $key ) {
		if ( isset( $_POST[ $key ] ) ) {
			flipwork_set_field( $id, $key, flipwork_post( $key ) );
		}
	}
	if ( isset( $_POST['kvk_nummer'] ) && ! $kvk_fout ) {
		flipwork_set_field( $id, 'kvk_nummer', flipwork_kvk_schoon( flipwork_post( 'kvk_nummer' ) ) );
	}
	if ( isset( $_POST['website'] ) ) {
		flipwork_set_field( $id, 'website', flipwork_post( 'website', 'url' ) );
	}
	if ( isset( $_POST['omschrijving'] ) ) {
		flipwork_set_field( $id, 'omschrijving', flipwork_post( 'omschrijving', 'textarea' ) );
	}
	if ( isset( $_POST['zoek_aanwezig'] ) ) {
		flipwork_set_field( $id, 'zoek_specialisme', flipwork_post( 'zoek_specialisme', 'ids' ) );
		flipwork_set_field( $id, 'zoek_tools', flipwork_post( 'zoek_tools', 'ids' ) );
		flipwork_set_field( $id, 'zoek_provincie', flipwork_post( 'zoek_provincie', 'ids' ) );
		flipwork_set_field( $id, 'zoek_werkplek', array_values( array_intersect( flipwork_post( 'zoek_werkplek', 'keys' ), array_keys( flipwork_choices( 'werkvorm' ) ) ) ) );
		flipwork_set_field( $id, 'zoek_salaris_min', flipwork_post( 'zoek_salaris_min', 'int' ) );
		flipwork_set_field( $id, 'zoek_salaris_max', flipwork_post( 'zoek_salaris_max', 'int' ) );
	}
	if ( ! empty( $_POST['logo_verwijderen'] ) ) {
		delete_post_meta( $id, 'logo' );
	}
	$logo = flipwork_upload(
		'logo',
		array(
			'jpg|jpeg' => 'image/jpeg',
			'png'      => 'image/png',
			'webp'     => 'image/webp',
		),
		2,
		$id
	);
	if ( is_wp_error( $logo ) ) {
		flipwork_fout( 'bedrijf', array( 'logo' => $logo->get_error_message() ) );
		return;
	}
	if ( $logo ) {
		update_post_meta( $id, 'logo', $logo );
	}
	if ( $kvk_fout ) {
		flipwork_fout( 'bedrijf', array( 'form' => 'De andere gegevens zijn opgeslagen, het KvK-nummer nog niet.', 'kvk_nummer' => $kvk_fout ), array( 'kvk_nummer' => flipwork_post( 'kvk_nummer' ) ) );
		return;
	}
	flipwork_klaar( flipwork_page_url( 'profiel' ), 'opgeslagen' );
}

/* ---------- Aanbod sturen of aanpassen (werkgever) ---------- */

function flipwork_handle_send_offer() {
	$kandidaat_id = flipwork_post( 'kandidaat_id', 'int' );
	$aanbod_id    = flipwork_post( 'aanbod_id', 'int' );
	if ( ! flipwork_nonce_ok( 'flipwork_aanbod' ) ) {
		flipwork_fout( 'aanbod', array( 'form' => 'Je sessie is verlopen. Probeer het opnieuw.' ) );
		return;
	}
	$user_id    = get_current_user_id();
	$bedrijf_id = flipwork_profile_id( $user_id, 'bedrijf' );

	// Alleen bewaren ("Bewaar voor later").
	if ( '1' === flipwork_post( 'alleen_bewaren' ) && flipwork_can_search() && 'kandidaat' === get_post_type( $kandidaat_id ) ) {
		flipwork_zet_bewaard( $kandidaat_id, true );
		flipwork_klaar( flipwork_terug_url( flipwork_page_url( 'dashboard' ) ), 'bewaard' );
	}

	if ( ! flipwork_can_search() || 'kandidaat' !== get_post_type( $kandidaat_id ) || in_array( $kandidaat_id, flipwork_blocked_kandidaat_ids(), true ) ) {
		flipwork_fout( 'aanbod', array( 'form' => 'Je kunt deze kandidaat geen aanbod sturen.' ) );
		return;
	}
	if ( ! $aanbod_id && ( ! flipwork_field( $kandidaat_id, 'profiel_zichtbaar' ) || flipwork_beheer_verborgen( $kandidaat_id ) ) ) {
		flipwork_fout( 'aanbod', array( 'form' => 'Dit profiel staat niet meer online.' ) );
		return;
	}
	if ( ! $bedrijf_id ) {
		flipwork_fout( 'aanbod', array( 'form' => 'Maak eerst je bedrijfsprofiel af.' ) );
		return;
	}
	if ( $aanbod_id ) {
		$oud = flipwork_aanbod( $aanbod_id );
		if ( 'aanbod' !== get_post_type( $aanbod_id ) || $oud['werkgever_id'] !== $user_id || 'tegenvoorstel' !== $oud['status'] || $oud['kandidaat_id'] !== $kandidaat_id ) {
			flipwork_fout( 'aanbod', array( 'form' => 'Dit aanbod kun je niet meer aanpassen.' ) );
			return;
		}
	} else {
		if ( flipwork_grens_bereikt( 'aanbod', $user_id ) && ! flipwork_is_beheerder() ) {
			flipwork_fout( 'aanbod', array( 'form' => 'Je hebt vandaag al veel aanbiedingen gestuurd. Morgen kun je weer verder.' ) );
			return;
		}
		// Twee keer snel op Versturen (of twee tabbladen): maar één aanbod.
		$slot = flipwork_slot( 'aanbod_' . $user_id . '_' . $kandidaat_id );
		if ( ! $slot || flipwork_offers_between( $kandidaat_id, $user_id, array( 'verstuurd', 'tegenvoorstel' ) ) ) {
			flipwork_fout( 'aanbod', array( 'form' => 'Je hebt deze kandidaat al een aanbod gestuurd. Wacht op een reactie.' ) );
			return;
		}
	}

	$data = array(
		'functie'     => flipwork_post( 'functie' ),
		'salaris_min' => flipwork_post( 'salaris_min', 'int' ),
		'salaris_max' => flipwork_post( 'salaris_max', 'int' ),
		'uren'        => flipwork_post( 'uren' ),
		'contract'    => array_key_exists( flipwork_post( 'contract' ), flipwork_choices( 'contract' ) ) ? flipwork_post( 'contract' ) : '',
		'werkplek'    => array_key_exists( flipwork_post( 'werkplek' ), flipwork_choices( 'werkvorm' ) ) ? flipwork_post( 'werkplek' ) : '',
		'standplaats' => flipwork_post( 'standplaats' ),
		'bericht'     => flipwork_post( 'bericht', 'textarea' ),
	);

	$errors = array();
	if ( '' === $data['functie'] ) {
		$errors['functie'] = 'Vul de functie in.';
	}
	if ( ! $data['salaris_min'] || ! $data['salaris_max'] ) {
		$errors['salaris'] = 'Vul een salaris van en tot in. Zonder salaris gaat een aanbod niet de deur uit.';
	} elseif ( $data['salaris_max'] < $data['salaris_min'] ) {
		$errors['salaris'] = 'Het salaris tot moet hoger zijn dan het salaris vanaf.';
	} elseif ( $data['salaris_min'] < 500 || $data['salaris_max'] > 50000 ) {
		$errors['salaris'] = 'Vul het bruto salaris per maand in, bijvoorbeeld 4.200.';
	}
	if ( mb_strlen( $data['bericht'] ) < 20 ) {
		$errors['bericht'] = 'Schrijf een persoonlijk bericht van een paar zinnen. Waarom past dit profiel bij jullie?';
	}
	if ( $errors ) {
		flipwork_fout( 'aanbod', $errors, $data );
		return;
	}

	if ( $aanbod_id ) {
		if ( ! flipwork_aanbod_wissel( $aanbod_id, 'tegenvoorstel', 'verstuurd' ) ) {
			flipwork_fout( 'aanbod', array( 'form' => 'Dit aanbod kun je niet meer aanpassen.' ) );
			return;
		}
		foreach ( $data as $name => $value ) {
			flipwork_set_field( $aanbod_id, $name, $value );
		}
		update_post_meta( $aanbod_id, 'ronde', $oud['ronde'] + 1 );
		update_post_meta( $aanbod_id, 'akkoord', 0 );
		wp_update_post( array( 'ID' => $aanbod_id ) );
		flipwork_aanbod_log( $aanbod_id, 'Aanbod aangepast: ' . flipwork_range( $data['salaris_min'], $data['salaris_max'] ) );
		flipwork_mail_offer_updated( $aanbod_id );
		do_action( 'flipwork_aanbod_aangepast', $aanbod_id );
		flipwork_klaar( flipwork_terug_url( flipwork_page_url( 'dashboard' ) ), 'aanbod_aangepast', array( 'aanbod_id' => $aanbod_id ) );
	}

	$aanbod_id = wp_insert_post(
		array(
			'post_type'   => 'aanbod',
			'post_status' => 'publish',
			'post_title'  => $data['functie'] . ' – ' . flipwork_code( $kandidaat_id ),
			'post_author' => $user_id,
		)
	);
	foreach ( $data as $name => $value ) {
		flipwork_set_field( $aanbod_id, $name, $value );
	}
	update_post_meta( $aanbod_id, 'kandidaat', $kandidaat_id );
	update_post_meta( $aanbod_id, 'bedrijf', $bedrijf_id );
	update_post_meta( $aanbod_id, 'status', 'verstuurd' );
	update_post_meta( $aanbod_id, 'ronde', 1 );
	flipwork_slot_vrij( $slot );
	flipwork_grens_tel( 'aanbod', $user_id );
	flipwork_aanbod_log( $aanbod_id, 'Aanbod verstuurd: ' . flipwork_range( $data['salaris_min'], $data['salaris_max'] ) );

	do_action( 'flipwork_aanbod_verstuurd', $aanbod_id );
	flipwork_mail_new_offer( $aanbod_id );

	flipwork_klaar( flipwork_terug_url( flipwork_page_url( 'dashboard' ) ), 'aanbod_verstuurd', array( 'aanbod_id' => $aanbod_id ) );
}

/* ---------- Reageren op een aanbod (kandidaat) ---------- */

/** Mag de ingelogde kandidaat op dit aanbod reageren? */
function flipwork_eigen_open_aanbod( $aanbod_id ) {
	$a = flipwork_aanbod( $aanbod_id );
	return 'aanbod' === get_post_type( $aanbod_id ) && $a['kandidaat_id'] && $a['kandidaat_id'] === flipwork_profile_id( 0, 'kandidaat' ) && 'verstuurd' === $a['status'];
}

function flipwork_handle_offer_response() {
	$aanbod_id = flipwork_post( 'aanbod_id', 'int' );
	if ( ! flipwork_nonce_ok( 'flipwork_reageren_' . $aanbod_id ) || ! flipwork_eigen_open_aanbod( $aanbod_id ) ) {
		flipwork_fout( 'reageren', array( 'form' => 'Je kunt op dit aanbod niet (meer) reageren.' ) );
		return;
	}
	$status = 'ja' === flipwork_post( 'keuze' ) ? 'geaccepteerd' : 'afgewezen';
	if ( ! flipwork_aanbod_wissel( $aanbod_id, 'verstuurd', $status ) ) {
		flipwork_fout( 'reageren', array( 'form' => 'Je hebt al op dit aanbod gereageerd.' ) );
		return;
	}
	update_post_meta( $aanbod_id, 'reactie_op', current_time( 'mysql' ) );
	wp_update_post( array( 'ID' => $aanbod_id ) );
	flipwork_aanbod_log( $aanbod_id, 'geaccepteerd' === $status ? 'Kandidaat zegt ja' : 'Kandidaat zegt nee' );

	do_action( 'flipwork_aanbod_' . $status, $aanbod_id );
	flipwork_mail_offer_response( $aanbod_id );

	flipwork_klaar( flipwork_page_url( 'dashboard' ) . '#aanbod-' . $aanbod_id, $status, array( 'status' => $status ) );
}

function flipwork_handle_ja_maar() {
	$aanbod_id = flipwork_post( 'aanbod_id', 'int' );
	if ( ! flipwork_nonce_ok( 'flipwork_jamaar' ) || ! flipwork_eigen_open_aanbod( $aanbod_id ) ) {
		flipwork_fout( 'jamaar', array( 'form' => 'Je kunt op dit aanbod niet (meer) reageren.' ) );
		return;
	}
	$voorwaarden = array_values( array_intersect( flipwork_post( 'voorwaarden', 'keys' ), array_keys( flipwork_choices( 'voorwaarden' ) ) ) );
	$bericht     = flipwork_post( 'bericht', 'textarea' );
	$min         = flipwork_post( 'tegen_min', 'int' );
	$max         = flipwork_post( 'tegen_max', 'int' );
	$errors      = array();
	if ( ! $voorwaarden ) {
		$errors['voorwaarden'] = 'Kies waar je voorwaarde over gaat.';
	}
	if ( mb_strlen( $bericht ) < 10 ) {
		$errors['bericht'] = 'Schrijf kort wat je anders wilt, en wat wel goed is.';
	}
	if ( $min && $max && $max < $min ) {
		$errors['tegen_salaris'] = 'Het salaris tot moet hoger zijn dan het salaris vanaf.';
	}
	if ( $errors ) {
		flipwork_fout( 'jamaar', $errors );
		return;
	}
	if ( ! flipwork_aanbod_wissel( $aanbod_id, 'verstuurd', 'tegenvoorstel' ) ) {
		flipwork_fout( 'jamaar', array( 'form' => 'Je hebt al op dit aanbod gereageerd.' ) );
		return;
	}
	update_post_meta( $aanbod_id, 'tegen_voorwaarden', $voorwaarden );
	update_post_meta( $aanbod_id, 'tegen_min', $min );
	update_post_meta( $aanbod_id, 'tegen_max', $max );
	update_post_meta( $aanbod_id, 'tegen_wens', flipwork_zonder_contact( flipwork_post( 'tegen_wens' ) ) );
	update_post_meta( $aanbod_id, 'tegen_anders', flipwork_zonder_contact( flipwork_post( 'tegen_anders' ) ) );
	update_post_meta( $aanbod_id, 'tegen_bericht', flipwork_zonder_contact( $bericht ) ); // Contactgegevens pas na het ja.
	update_post_meta( $aanbod_id, 'reactie_op', current_time( 'mysql' ) );
	wp_update_post( array( 'ID' => $aanbod_id ) );
	flipwork_aanbod_log( $aanbod_id, 'Kandidaat reageert met Ja, maar' );

	do_action( 'flipwork_aanbod_tegenvoorstel', $aanbod_id );
	flipwork_mail_offer_response( $aanbod_id );

	flipwork_klaar( flipwork_page_url( 'dashboard' ) . '#aanbod-' . $aanbod_id, 'tegenvoorstel', array( 'status' => 'tegenvoorstel' ) );
}

/* ---------- Werkgever reageert op een tegenvoorstel ---------- */

function flipwork_handle_tegen_reactie() {
	$aanbod_id = flipwork_post( 'aanbod_id', 'int' );
	$a         = flipwork_aanbod( $aanbod_id );
	if ( ! flipwork_nonce_ok( 'flipwork_tegen_' . $aanbod_id ) || 'aanbod' !== get_post_type( $aanbod_id ) || $a['werkgever_id'] !== get_current_user_id() || 'tegenvoorstel' !== $a['status'] ) {
		flipwork_fout( 'tegen', array( 'form' => 'Je kunt op dit tegenvoorstel niet (meer) reageren.' ) );
		return;
	}
	$akkoord = 'akkoord' === flipwork_post( 'keuze' );
	if ( ! flipwork_aanbod_wissel( $aanbod_id, 'tegenvoorstel', $akkoord ? 'verstuurd' : 'gestopt' ) ) {
		flipwork_fout( 'tegen', array( 'form' => 'Je hebt al op dit tegenvoorstel gereageerd.' ) );
		return;
	}
	if ( $akkoord ) {
		if ( $a['tegen']['min'] ) {
			update_post_meta( $aanbod_id, 'salaris_min', $a['tegen']['min'] );
			update_post_meta( $aanbod_id, 'salaris_max', max( $a['tegen']['min'], $a['tegen']['max'] ) );
		}
		update_post_meta( $aanbod_id, 'akkoord', 1 );
		update_post_meta( $aanbod_id, 'ronde', $a['ronde'] + 1 );
		wp_update_post( array( 'ID' => $aanbod_id ) );
		flipwork_aanbod_log( $aanbod_id, 'Werkgever gaat akkoord met het tegenvoorstel' );
		flipwork_mail_offer_updated( $aanbod_id );
		flipwork_klaar( flipwork_page_url( 'dashboard' ) . '#aanbod-' . $aanbod_id, 'akkoord', array( 'status' => 'verstuurd' ) );
	}
	wp_update_post( array( 'ID' => $aanbod_id ) );
	flipwork_aanbod_log( $aanbod_id, 'Werkgever laat het aanbod vallen' );
	flipwork_mail_offer_stopped( $aanbod_id );
	flipwork_klaar( flipwork_page_url( 'dashboard' ) . '#aanbod-' . $aanbod_id, 'gestopt', array( 'status' => 'gestopt' ) );
}

/* ---------- Aanname melden ---------- */

function flipwork_handle_hired() {
	$aanbod_id = flipwork_post( 'aanbod_id', 'int' );
	$a         = flipwork_aanbod( $aanbod_id );
	if ( ! flipwork_nonce_ok( 'flipwork_aangenomen_' . $aanbod_id ) || 'aanbod' !== get_post_type( $aanbod_id ) || $a['werkgever_id'] !== get_current_user_id() || 'geaccepteerd' !== $a['status'] ) {
		flipwork_fout( 'aangenomen', array( 'form' => 'Je kunt dit aanbod niet als aangenomen melden.' ) );
		return;
	}
	if ( empty( $_POST['bevestig'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		flipwork_fout( 'aangenomen', array( 'bevestig' => 'Zet een vinkje om te bevestigen dat je deze kandidaat hebt aangenomen.' ) );
		return;
	}
	if ( ! flipwork_aanbod_wissel( $aanbod_id, 'geaccepteerd', 'aangenomen' ) ) {
		flipwork_fout( 'aangenomen', array( 'form' => 'Deze aanname is al gemeld.' ) );
		return;
	}
	update_post_meta( $aanbod_id, 'aangenomen_op', time() );
	update_post_meta( $aanbod_id, 'aangenomen_tarief', flipwork_tarief() ); // Welk tarief gold op het moment van melden.
	wp_update_post( array( 'ID' => $aanbod_id ) );
	flipwork_aanbod_log( $aanbod_id, 'Werkgever meldt een aanname en bevestigt de kosten: ' . flipwork_kosten_tekst( 'aanname' ) );
	do_action( 'flipwork_aanbod_aangenomen', $aanbod_id );
	flipwork_mail_hired( $aanbod_id );
	flipwork_klaar( flipwork_page_url( 'dashboard' ), 'aangenomen', array( 'status' => 'aangenomen' ) );
}

/* ---------- Na een aanname: profiel offline of blijven zoeken (kandidaat) ---------- */

function flipwork_handle_na_aanname() {
	$kid = flipwork_profile_id( get_current_user_id(), 'kandidaat' );
	if ( ! flipwork_nonce_ok( 'flipwork_na_aanname' ) || ! flipwork_is_kandidaat() || ! $kid ) {
		flipwork_fout( 'na_aanname', array( 'form' => 'Je sessie is verlopen. Probeer het opnieuw.' ) );
		return;
	}
	if ( 'offline' === flipwork_post( 'keuze' ) ) {
		update_post_meta( $kid, 'profiel_zichtbaar', 0 );
		update_post_meta( $kid, 'na_aanname_gekozen', time() );
		flipwork_klaar( flipwork_page_url( 'dashboard' ), 'verborgen' );
	}
	update_post_meta( $kid, 'beschikbaar_na_aanname', time() );
	update_post_meta( $kid, 'na_aanname_gekozen', time() );
	flipwork_klaar( flipwork_page_url( 'dashboard' ), 'blijft_online' );
}

/* ---------- Bewaren en Niet nu ---------- */

function flipwork_handle_bewaren() {
	$kandidaat_id = flipwork_post( 'kandidaat_id', 'int' );
	if ( ! flipwork_nonce_ok( 'flipwork_bewaren' ) || ! flipwork_can_search() || 'kandidaat' !== get_post_type( $kandidaat_id ) ) {
		flipwork_fout( 'bewaren', array( 'form' => 'Dat lukte niet. Probeer het opnieuw.' ) );
		return;
	}
	$keuze = flipwork_post( 'keuze' );
	if ( 'herstel' === $keuze ) {
		// Ongedaan maken van "Niet nu" of "Bewaren": terug naar niet bekeken.
		update_user_meta( get_current_user_id(), 'flipwork_niet_nu', array_values( array_diff( flipwork_niet_nu(), array( $kandidaat_id ) ) ) );
		flipwork_zet_bewaard( $kandidaat_id, false );
		flipwork_klaar( flipwork_terug_url( home_url( '/' ) ), 'hersteld', array( 'bewaard' => false ) );
	}
	if ( 'niet_nu' === $keuze ) {
		$lijst = flipwork_niet_nu();
		if ( ! in_array( $kandidaat_id, $lijst, true ) ) {
			$lijst[] = $kandidaat_id;
		}
		update_user_meta( get_current_user_id(), 'flipwork_niet_nu', $lijst );
		flipwork_zet_bewaard( $kandidaat_id, false );
		flipwork_klaar( flipwork_terug_url( home_url( '/' ) ), 'niet_nu', array( 'bewaard' => false ) );
	}
	$aan = 'uit' !== $keuze;
	flipwork_zet_bewaard( $kandidaat_id, $aan );
	flipwork_klaar( flipwork_terug_url( home_url( '/' ) ), $aan ? 'bewaard' : 'niet_bewaard', array( 'bewaard' => $aan ) );
}

/** Na uitloggen terug naar de homepage. */
add_filter(
	'logout_redirect',
	function ( $redirect_to, $requested ) {
		return $requested ? $redirect_to : add_query_arg( 'flipwork_melding', 'uitgelogd', home_url( '/' ) );
	},
	10,
	2
);
