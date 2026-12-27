<?php
/**
 * Contact Form 7 voor het contactformulier en de vooraanmelding.
 *
 * Is Contact Form 7 actief, dan:
 *  - maakt de plugin (één keer, bij het eerste bezoek aan wp-admin) twee formulieren aan in Contact > Contactformulieren:
 *    "Flipwork: contact" en "Flipwork: vooraanmelding". Velden, teksten, meldingen en de mail pas je daar aan.
 *  - tonen de blokken Contactformulier en Vooraanmelding dat CF7-formulier in plaats van het eigen formulier.
 *    De kop, de foto, de adressen en de tekst na het versturen komen nog uit het blok.
 *  - blijven de extra's van Flipwork werken: de verborgen spamval (honeypot), de limiet per IP-adres, de controle
 *    van het KvK-nummer en het bewaren van aanmeldingen in Aanmeldingen (met de toestemmingstekst).
 *
 * Welk formulier van Flipwork is, staat in de extra instellingen van het CF7-formulier: "flipwork: contact" of
 * "flipwork: vooraanmelding". Kopieer je zo'n formulier, dan neemt de kopie dat gedrag mee.
 *
 * Staat Contact Form 7 uit, of is het formulier verwijderd, dan valt het blok terug op het eigen formulier.
 * Zo werkt de site altijd.
 */

defined( 'ABSPATH' ) || exit;

/** Is Contact Form 7 geladen? */
function flipwork_cf7_actief() {
	return class_exists( 'WPCF7_ContactForm' ) && function_exists( 'wpcf7_add_form_tag' );
}

/** De soorten formulieren die Flipwork via CF7 laat lopen. */
function flipwork_cf7_soorten() {
	return array(
		'contact'        => 'Flipwork: contact',
		'vooraanmelding' => 'Flipwork: vooraanmelding',
	);
}

/**
 * Het CF7-formulier voor een soort, of null.
 *
 * @param string $soort contact of vooraanmelding.
 * @return WPCF7_ContactForm|null
 */
function flipwork_cf7_formulier( $soort ) {
	if ( ! flipwork_cf7_actief() ) {
		return null;
	}
	$ids = (array) get_option( 'flipwork_cf7_formulieren', array() );
	$id  = isset( $ids[ $soort ] ) ? (int) $ids[ $soort ] : 0;
	if ( ! $id || 'publish' !== get_post_status( $id ) ) {
		return null;
	}
	$huidig = WPCF7_ContactForm::get_current();
	$cf     = WPCF7_ContactForm::get_instance( $id );
	// get_instance() zet het "huidige" formulier; zet dat terug zodat we CF7 niet in de war brengen.
	if ( $huidig ) {
		WPCF7_ContactForm::get_instance( $huidig );
	}
	return $cf;
}

/**
 * Bij welke soort hoort dit CF7-formulier? '' als het geen Flipwork-formulier is.
 *
 * @param WPCF7_ContactForm|null $cf Formulier.
 */
function flipwork_cf7_soort( $cf ) {
	if ( ! $cf || ! is_object( $cf ) || ! method_exists( $cf, 'pref' ) ) {
		return '';
	}
	$soort = sanitize_key( (string) $cf->pref( 'flipwork' ) );
	return isset( flipwork_cf7_soorten()[ $soort ] ) ? $soort : '';
}

/* =========================================================================
 * Formulieren aanmaken
 * ========================================================================= */

/** De attributen van het blok zoals het op de site staat (de eerste pagina met dat blok), met de standaardwaarden. */
function flipwork_cf7_blok_attrs( $blok ) {
	$defs = flipwork_blok_defs();
	$a    = array();
	if ( isset( $defs[ $blok ]['velden'] ) ) {
		foreach ( $defs[ $blok ]['velden'] as $k => $v ) {
			$a[ $k ] = isset( $v['standaard'] ) ? $v['standaard'] : '';
		}
	}
	$paginas = get_posts(
		array(
			'post_type'      => array( 'page', 'post' ),
			'post_status'    => array( 'publish', 'draft', 'private' ),
			'posts_per_page' => 20,
			's'              => '<!-- wp:flipwork/' . $blok,
			'search_columns' => array( 'post_content' ),
			'fields'         => 'ids',
		)
	);
	foreach ( $paginas as $pid ) {
		foreach ( parse_blocks( (string) get_post_field( 'post_content', $pid ) ) as $b ) {
			if ( 'flipwork/' . $blok === $b['blockName'] ) {
				return array_merge( $a, array_filter( (array) $b['attrs'], 'is_scalar' ) );
			}
		}
	}
	return $a;
}

/** Een tekst veilig in een CF7-waarde tussen aanhalingstekens zetten, eventueel met een waarde na een | (pipe). */
function flipwork_cf7_waarde( $tekst, $waarde = '' ) {
	$tekst = str_replace( array( '"', '[', ']', '|' ), array( '\'', '(', ')', '/' ), trim( (string) $tekst ) );
	return '"' . $tekst . ( '' !== $waarde ? '|' . $waarde : '' ) . '"';
}

/** De toestemmingstekst als HTML met een link naar de privacyverklaring. */
function flipwork_cf7_toestemming( $tekst ) {
	$url  = function_exists( 'flipwork_privacy_url' ) ? flipwork_privacy_url() : '';
	$link = $url ? '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">privacyverklaring</a>' : 'privacyverklaring';
	$html = esc_html( str_replace( array( '[', ']' ), array( '{', '}' ), (string) $tekst ) );
	return str_replace( array( '{privacyverklaring}' ), $link, $html );
}

/** De eigenschappen (formulier, mail, meldingen, extra instellingen) van een nieuw Flipwork-formulier. */
function flipwork_cf7_sjabloon( $soort ) {
	$naar = get_option( 'flipwork_contact_email', '' );
	$naar = is_email( $naar ) ? $naar : get_option( 'admin_email' );
	$mail = WPCF7_ContactFormTemplate::get_default( 'mail' );
	$msgs = WPCF7_ContactFormTemplate::get_default( 'messages' );
	$msgs = array_merge(
		(array) $msgs,
		array(
			'validation_error' => 'Er ontbreekt nog iets. Kijk de velden met een rode tekst na.',
			'invalid_required' => 'Vul dit veld in.',
			'invalid_email'    => 'Dit e-mailadres klopt niet. Bijvoorbeeld: naam@voorbeeld.nl',
			'invalid_too_long' => 'Dit is te lang.',
			'mail_sent_ng'     => 'Het versturen is niet gelukt. Probeer het later nog eens.',
		)
	);

	if ( 'contact' === $soort ) {
		$a      = flipwork_cf7_blok_attrs( 'contact' );
		$rollen = array_values( array_filter( array_map( 'trim', explode( ',', (string) $a['rollen'] ) ) ) );
		$form   = '';
		if ( $rollen ) {
			$form .= "<fieldset class=\"stack-s\"><legend>Ik ben</legend>\n[radio rol use_label_element default:1 " . implode( ' ', array_map( 'flipwork_cf7_waarde', $rollen ) ) . "]\n</fieldset>\n\n";
		}
		$form .= "<div class=\"fields\">\n"
			. "<div class=\"field\"><label for=\"ct-naam\">Naam</label>\n[text* naam id:ct-naam autocomplete:name maxlength:190]</div>\n"
			. "<div class=\"field\"><label for=\"ct-mail\">E-mailadres</label>\n[email* email id:ct-mail autocomplete:email maxlength:190]</div>\n"
			. "</div>\n\n"
			. "<div class=\"field\"><label for=\"ct-onderwerp\">Onderwerp <span class=\"va-opt\">(optioneel)</span></label>\n[text onderwerp id:ct-onderwerp maxlength:190]</div>\n\n"
			. "<div class=\"field\"><label for=\"ct-bericht\">Bericht</label>\n[textarea* bericht id:ct-bericht x6 maxlength:5000]</div>\n\n"
			. "<div class=\"check\">[acceptance akkoord]" . flipwork_cf7_toestemming( str_replace( '[privacyverklaring]', '{privacyverklaring}', (string) $a['toestemming'] ) ) . "[/acceptance]</div>\n\n"
			. "[flipwork_spamval]\n\n"
			. '<div>[submit class:btn class:btn--primary ' . flipwork_cf7_waarde( $a['knop'] ) . ']</div>';

		$mail = array_merge(
			(array) $mail,
			array(
				'recipient'          => $naar,
				'subject'            => '[_site_title]: bericht van [naam]',
				'additional_headers' => 'Reply-To: [naam] <[email]>',
				'body'               => "Er is een bericht gestuurd via het contactformulier.\n\nNaam: [naam]\nE-mailadres: [email]\nIk ben: [rol]\nOnderwerp: [onderwerp]\n\n[bericht]\n\n-- \nBeantwoord deze mail gewoon: je antwoord gaat naar [email].\nVerstuurd vanaf [_url]",
				'use_html'           => false,
				'exclude_blank'      => true,
			)
		);
		$msgs = array_merge(
			$msgs,
			array(
				'mail_sent_ok' => (string) $a['bedankt'],
				'accept_terms' => 'Zet een vinkje, anders kunnen we je niet antwoorden.',
				'spam'         => 'Er zijn te veel berichten vanaf dit adres verstuurd. Probeer het over een uur opnieuw.',
			)
		);
		$extra = "flipwork: contact\nacceptance_as_validation: on";
	} else {
		$a       = flipwork_cf7_blok_attrs( 'vooraanmelding' );
		$kvk_req = ! empty( $a['kvk_verplicht'] );
		$form    = "<fieldset class=\"stack-s\"><legend>Wat zoek je?</legend>\n<div class=\"rolkeuze\">[radio doelgroep use_label_element default:1 "
			. flipwork_cf7_waarde( $a['label_k'], 'kandidaat' ) . ' ' . flipwork_cf7_waarde( $a['label_w'], 'werkgever' ) . "]</div>\n</fieldset>\n\n"
			. "<div class=\"field\"><label for=\"va-naam\">Je naam</label>\n[text* naam id:va-naam autocomplete:name maxlength:190]</div>\n\n"
			. "<div class=\"field\"><label for=\"va-mail\">E-mailadres</label>\n[email* email id:va-mail autocomplete:email maxlength:190]</div>\n\n";
		if ( ! isset( $a['bedrijf_tonen'] ) || $a['bedrijf_tonen'] ) {
			$form .= "<div class=\"field\" data-va-voor=\"werkgever\"><label for=\"va-bedrijf\">Bedrijf <span class=\"va-opt\">(optioneel)</span></label>\n[text bedrijf id:va-bedrijf autocomplete:organization maxlength:190]</div>\n\n";
		}
		if ( ! isset( $a['kvk_tonen'] ) || $a['kvk_tonen'] ) {
			$form .= '<div class="field" data-va-voor="werkgever"><label for="va-kvk">KvK-nummer' . ( $kvk_req ? '' : ' <span class="va-opt">(optioneel)</span>' ) . "</label>\n[text kvk id:va-kvk maxlength:12]\n<span class=\"hint\">8 cijfers. Zo weten we dat je bedrijf bestaat.</span></div>\n"
				. '[hidden va_kvk "' . ( $kvk_req ? 'verplicht' : 'optioneel' ) . "\"]\n\n";
		}
		if ( ! isset( $a['functie_tonen'] ) || $a['functie_tonen'] ) {
			$form .= "<div class=\"field\"><label for=\"va-functie\"><span data-va-label=\"kandidaat\">Je vak</span><span data-va-label=\"werkgever\" hidden>Je functie</span> <span class=\"va-opt\">(optioneel)</span></label>\n[text functie id:va-functie maxlength:190]\n<span class=\"hint\"><span data-va-label=\"kandidaat\">Bijvoorbeeld hovenier, accountant of webdesigner.</span><span data-va-label=\"werkgever\" hidden>Bijvoorbeeld HR-manager of eigenaar.</span></span></div>\n\n";
		}
		$form .= "<div class=\"check\">[acceptance akkoord]" . flipwork_cf7_toestemming( $a['toestemming'] ) . "[/acceptance]</div>\n\n"
			. "[flipwork_spamval]\n\n"
			. '<div>[submit class:btn class:btn--primary ' . flipwork_cf7_waarde( $a['knop'] ) . ']</div>';

		$mail = array_merge(
			(array) $mail,
			array(
				'recipient'          => get_option( 'admin_email' ),
				'subject'            => '[_site_title]: nieuwe aanmelding van [naam]',
				'additional_headers' => '',
				'body'               => "Er is een nieuwe vooraanmelding.\n\nNaam: [naam]\nE-mailadres: [email]\nZoekt: [doelgroep]\nBedrijf: [bedrijf]\nKvK-nummer: [kvk]\nVak of functie: [functie]\n\nAlle aanmeldingen staan in wp-admin onder Aanmeldingen.\n\n-- \nDeze mail gaat alleen weg als \"Stuur mij een mail bij elke nieuwe aanmelding\" aanstaat (wp-admin > Aanmeldingen).",
				'use_html'           => false,
				'exclude_blank'      => true,
			)
		);
		$msgs = array_merge(
			$msgs,
			array(
				'mail_sent_ok' => (string) $a['bedankt_tekst'],
				'accept_terms' => 'Zet een vinkje als je toestemming geeft. Zonder toestemming kunnen we je niet uitnodigen.',
				'spam'         => 'Er zijn te veel aanmeldingen vanaf dit adres. Probeer het over een uur opnieuw.',
			)
		);
		$extra = "flipwork: vooraanmelding\nacceptance_as_validation: on";
	}

	return array(
		'form'                => $form,
		'mail'                => $mail,
		'mail_2'              => array_merge( (array) WPCF7_ContactFormTemplate::get_default( 'mail_2' ), array( 'active' => false ) ),
		'messages'            => $msgs,
		'additional_settings' => $extra,
	);
}

/** Maakt de ontbrekende Flipwork-formulieren aan. Een formulier dat je zelf verwijderde, maken we niet opnieuw. */
function flipwork_cf7_installeer( $opnieuw = false ) {
	if ( ! flipwork_cf7_actief() ) {
		return;
	}
	$ids = (array) get_option( 'flipwork_cf7_formulieren', array() );
	$nieuw = false;
	foreach ( flipwork_cf7_soorten() as $soort => $titel ) {
		$bestaat = ! empty( $ids[ $soort ] ) && 'publish' === get_post_status( (int) $ids[ $soort ] );
		if ( $bestaat || ( isset( $ids[ $soort ] ) && ! $opnieuw ) ) {
			continue;
		}
		$cf = WPCF7_ContactForm::get_template( array( 'title' => $titel, 'locale' => get_locale() ) );
		$cf->set_properties( flipwork_cf7_sjabloon( $soort ) );
		$id = (int) $cf->save();
		if ( $id ) {
			$ids[ $soort ] = $id;
			$nieuw         = true;
		}
	}
	if ( $nieuw ) {
		update_option( 'flipwork_cf7_formulieren', $ids, false );
	}
}

add_action(
	'admin_init',
	function () {
		if ( current_user_can( 'manage_options' ) && ! wp_doing_ajax() ) {
			flipwork_cf7_installeer();
		}
	}
);

/** Een verwijderd Flipwork-formulier opnieuw aanmaken (knop in Instellingen > Flipwork). */
add_action(
	'admin_post_flipwork_cf7_opnieuw',
	function () {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Geen toegang.' );
		}
		check_admin_referer( 'flipwork_cf7_opnieuw' );
		flipwork_cf7_installeer( true );
		wp_safe_redirect( admin_url( 'admin.php?page=wpcf7' ) );
		exit;
	}
);

/** Verandert het contactadres in Instellingen > Flipwork, dan ook de ontvanger van het CF7-contactformulier. */
add_action(
	'update_option_flipwork_contact_email',
	function ( $oud, $nieuw ) {
		$cf = flipwork_cf7_formulier( 'contact' );
		if ( ! $cf ) {
			return;
		}
		$oud_adres   = is_email( $oud ) ? $oud : get_option( 'admin_email' );
		$nieuw_adres = is_email( $nieuw ) ? $nieuw : get_option( 'admin_email' );
		$mail        = $cf->prop( 'mail' );
		// Alleen als de ontvanger nog het oude adres was: een andere ontvanger heb je in CF7 bewust gekozen.
		if ( is_array( $mail ) && isset( $mail['recipient'] ) && trim( $mail['recipient'] ) === $oud_adres ) {
			$mail['recipient'] = $nieuw_adres;
			$cf->set_properties( array( 'mail' => $mail ) );
			$cf->save();
		}
	},
	10,
	2
);

/* =========================================================================
 * Tonen in de blokken
 * ========================================================================= */

/**
 * De HTML van het CF7-formulier voor een blok, of '' (dan toont het blok het eigen formulier).
 *
 * @param string $soort contact of vooraanmelding.
 * @param string $klasse Extra klassen voor het form-element.
 */
function flipwork_cf7_html( $soort, $klasse = '' ) {
	$cf = flipwork_cf7_formulier( $soort );
	if ( ! $cf ) {
		return '';
	}
	$html = do_shortcode( '[contact-form-7 id="' . (int) $cf->id() . '" html_class="' . esc_attr( trim( 'flipwork-cf7-form ' . $klasse ) ) . '"]' );
	return false === strpos( $html, 'wpcf7' ) ? '' : $html;
}

/** Geen automatische <p> en <br> in onze formulieren: de opmaak komt uit de HTML van het sjabloon. */
add_filter(
	'wpcf7_autop_or_not',
	function ( $autop ) {
		return flipwork_cf7_soort( class_exists( 'WPCF7_ContactForm' ) ? WPCF7_ContactForm::get_current() : null ) ? false : $autop;
	}
);

/**
 * De eigen formuliercontrole van Flipwork (assets/js/flipwork.js) slaat CF7-formulieren over: CF7 controleert zelf
 * en toont de fouten, anders zou je twee keer een foutmelding zien.
 */
add_filter(
	'wpcf7_form_additional_atts',
	function ( $atts ) {
		if ( flipwork_cf7_soort( WPCF7_ContactForm::get_current() ) ) {
			$atts['data-geen-controle'] = '1';
			$atts['data-geen-vinkjes']  = '1';
		}
		return $atts;
	}
);

/**
 * Het script bij een CF7-formulier: na versturen de bedankkaart tonen, en (vooraanmelding) de velden per keuze.
 * Zonder JavaScript post CF7 het formulier gewoon en toont het de melding.
 */
function flipwork_cf7_script() {
	return '<script>(function(){var w=document.currentScript.parentNode,f=w.querySelector("form.wpcf7-form"),k=w.querySelector("[data-fw-klaar]");if(!f)return;'
		. 'var m={};try{m=JSON.parse(w.getAttribute("data-va-map")||"{}");}catch(e){}'
		. 'function v(){var c=f.querySelector(\'input[name="doelgroep"]:checked\');if(!c)return"kandidaat";var x=m[c.value]||c.value;return x==="werkgever"?"werkgever":"kandidaat";}'
		. 'function s(){var g=v();f.querySelectorAll("[data-va-voor]").forEach(function(e){e.hidden=e.getAttribute("data-va-voor")!==g;});f.querySelectorAll("[data-va-label]").forEach(function(e){e.hidden=e.getAttribute("data-va-label")!==g;});}'
		. 'var st=w.getAttribute("data-va-start");if(st){f.querySelectorAll(\'input[name="doelgroep"]\').forEach(function(r){if((m[r.value]||r.value)===st)r.checked=true;});}'
		. 'f.addEventListener("change",s);s();'
		. 'f.addEventListener("wpcf7invalid",function(){setTimeout(function(){var e=f.querySelector(".wpcf7-not-valid");if(e&&e.focus)e.focus();},30);});'
		. 'if(k){var c=w.querySelector("[data-fw-formdeel]")||w.querySelector(".wpcf7");f.addEventListener("wpcf7mailsent",function(){c.hidden=true;k.hidden=false;k.focus({preventScroll:true});k.scrollIntoView({block:"center"});});'
		. 'var n=k.querySelector("[data-fw-opnieuw]");if(n)n.addEventListener("click",function(){k.hidden=true;c.hidden=false;s();var i=f.querySelector("input:not([type=hidden]):not([type=radio])");if(i)i.focus();});}'
		. '})();</script>';
}

/** Voor de vooraanmelding: welke keuze (tekst op de site) hoort bij kandidaat of werkgever. */
function flipwork_cf7_doelgroep_map() {
	$cf = flipwork_cf7_formulier( 'vooraanmelding' );
	$map = array();
	if ( ! $cf ) {
		return $map;
	}
	foreach ( $cf->scan_form_tags( array( 'name' => 'doelgroep' ) ) as $tag ) {
		if ( $tag->pipes instanceof WPCF7_Pipes ) {
			$voor = $tag->pipes->collect_befores();
			$na   = $tag->pipes->collect_afters();
			foreach ( $voor as $i => $b ) {
				$map[ $b ] = isset( $na[ $i ] ) ? $na[ $i ] : $b;
			}
		}
	}
	return $map;
}

/* =========================================================================
 * Spamval (honeypot)
 * ========================================================================= */

add_action(
	'wpcf7_init',
	function () {
		wpcf7_add_form_tag(
			'flipwork_spamval',
			function () {
				return '<p class="hp" aria-hidden="true"><label>Website <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off"></label></p>';
			},
			array( 'name-attr' => false )
		);
	}
);

/** Spam: de spamval is ingevuld, of er komt te veel vanaf één IP-adres. */
add_filter(
	'wpcf7_spam',
	function ( $spam, $submission = null ) {
		if ( $spam || ! $submission ) {
			return $spam;
		}
		$soort = flipwork_cf7_soort( $submission->get_contact_form() );
		if ( ! $soort ) {
			return $spam;
		}
		if ( ! empty( $_POST['website_url'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$submission->add_spam_log( array( 'agent' => 'flipwork', 'reason' => 'Spamval (honeypot) ingevuld.' ) );
			return true;
		}
		if ( 'contact' === $soort && flipwork_grens_bereikt( 'contact', flipwork_ip() ) ) {
			$submission->add_spam_log( array( 'agent' => 'flipwork', 'reason' => 'Te veel berichten vanaf dit IP-adres.' ) );
			return true;
		}
		if ( 'vooraanmelding' === $soort && (int) get_transient( flipwork_cf7_va_sleutel() ) >= 10 ) {
			$submission->add_spam_log( array( 'agent' => 'flipwork', 'reason' => 'Te veel aanmeldingen vanaf dit IP-adres.' ) );
			return true;
		}
		return $spam;
	},
	20,
	2
);

/** Dezelfde sleutel als het eigen formulier, zodat de limiet van 10 per uur voor beide samen geldt. */
function flipwork_cf7_va_sleutel() {
	return 'flipwork_va_' . md5( wp_salt() . flipwork_ip() );
}

/* =========================================================================
 * Controle op de server
 * ========================================================================= */

add_filter(
	'wpcf7_validate',
	function ( $result, $tags ) {
		$submission = WPCF7_Submission::get_instance();
		$soort      = $submission ? flipwork_cf7_soort( $submission->get_contact_form() ) : '';
		if ( ! $soort ) {
			return $result;
		}
		$data = $submission->get_posted_data();
		$heeft = function ( $naam ) use ( $tags ) {
			foreach ( (array) $tags as $t ) {
				if ( $t->name === $naam ) {
					return $t;
				}
			}
			return null;
		};

		if ( 'contact' === $soort && ( $tag = $heeft( 'bericht' ) ) && $result->is_valid( 'bericht' ) ) {
			$bericht = isset( $data['bericht'] ) ? (string) $data['bericht'] : '';
			if ( '' !== trim( $bericht ) && mb_strlen( trim( $bericht ) ) < 5 ) {
				$result->invalidate( $tag, 'Schrijf je vraag of bericht.' );
			}
		}

		if ( 'vooraanmelding' === $soort && ( $tag = $heeft( 'kvk' ) ) && $result->is_valid( 'kvk' ) ) {
			$doelgroep = flipwork_cf7_doelgroep( $data );
			$kvk       = flipwork_kvk_schoon( isset( $data['kvk'] ) ? (string) $data['kvk'] : '' );
			$va_kvk    = isset( $data['va_kvk'] ) ? (string) $data['va_kvk'] : 'verplicht';
			if ( 'werkgever' === $doelgroep && ( '' !== $kvk || 'optioneel' !== $va_kvk ) ) {
				$fout = flipwork_kvk_fout( $kvk );
				if ( $fout ) {
					$result->invalidate( $tag, $fout );
				}
			}
		}
		return $result;
	},
	20,
	2
);

/** De gekozen doelgroep uit de verstuurde gegevens: kandidaat of werkgever. */
function flipwork_cf7_doelgroep( $data ) {
	$v = isset( $data['doelgroep'] ) ? $data['doelgroep'] : '';
	$v = is_array( $v ) ? (string) reset( $v ) : (string) $v;
	return 'werkgever' === $v ? 'werkgever' : 'kandidaat';
}

/** Een veld uit de verstuurde gegevens als korte tekst. */
function flipwork_cf7_veld( $data, $naam, $max = 190 ) {
	$v = isset( $data[ $naam ] ) ? $data[ $naam ] : '';
	$v = is_array( $v ) ? implode( ', ', array_map( 'strval', $v ) ) : (string) $v;
	return mb_substr( sanitize_text_field( $v ), 0, $max );
}

/* =========================================================================
 * Na het versturen
 * ========================================================================= */

/**
 * Vóór de mail: tellen voor de limiet, en bij de vooraanmelding de aanmelding bewaren. Dat gebeurt vóór de mail,
 * zodat een aanmelding ook bewaard blijft als de mailserver even niet werkt.
 */
add_action(
	'wpcf7_before_send_mail',
	function ( $cf, &$abort = false, $submission = null ) {
		$soort = flipwork_cf7_soort( $cf );
		if ( ! $soort ) {
			return;
		}
		$submission = $submission ? $submission : WPCF7_Submission::get_instance();
		if ( ! $submission ) {
			return;
		}
		if ( 'contact' === $soort ) {
			flipwork_tel( 'contact', flipwork_ip(), flipwork_grens( 'contact' )[1] );
			return;
		}
		$sleutel = flipwork_cf7_va_sleutel();
		set_transient( $sleutel, (int) get_transient( $sleutel ) + 1, HOUR_IN_SECONDS );
		flipwork_cf7_bewaar_aanmelding( $cf, $submission );
	},
	10,
	3
);

/** Een vooraanmelding uit CF7 opslaan in de tabel van Aanmeldingen (zelfde regels als het eigen formulier). */
function flipwork_cf7_bewaar_aanmelding( $cf, $submission ) {
	global $wpdb;
	$d    = $submission->get_posted_data();
	$data = array(
		'doelgroep' => flipwork_cf7_doelgroep( $d ),
		'naam'      => flipwork_cf7_veld( $d, 'naam' ),
		'email'     => mb_substr( sanitize_email( flipwork_cf7_veld( $d, 'email' ) ), 0, 190 ),
		'bedrijf'   => flipwork_cf7_veld( $d, 'bedrijf' ),
		'kvk'       => mb_substr( flipwork_kvk_schoon( flipwork_cf7_veld( $d, 'kvk' ) ), 0, 20 ),
		'functie'   => flipwork_cf7_veld( $d, 'functie' ),
		'akkoord'   => true,
	);
	if ( 'kandidaat' === $data['doelgroep'] ) {
		$data['bedrijf'] = '';
		$data['kvk']     = '';
	}
	if ( ! is_email( $data['email'] ) ) {
		return;
	}

	// De toestemmingstekst zoals de bezoeker die zag (de tekst bij het vinkje in het CF7-formulier).
	$toestemming = '';
	foreach ( $cf->scan_form_tags( array( 'type' => array( 'acceptance' ) ) ) as $tag ) {
		$toestemming = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( (string) $tag->content ) ) );
		break;
	}
	if ( '' === $toestemming ) {
		$toestemming = flipwork_vooraanmelding_toestemming_tekst();
	}

	$url   = (string) $submission->get_meta( 'url' );
	$tabel = flipwork_aanmeldingen_tabel();
	$nu    = current_time( 'mysql', true );
	$velden = array(
		'doelgroep'         => $data['doelgroep'],
		'naam'              => $data['naam'],
		'bedrijf'           => $data['bedrijf'],
		'kvk'               => $data['kvk'],
		'functie'           => $data['functie'],
		'toestemming'       => $nu,
		'toestemming_tekst' => $toestemming,
		'pagina'            => mb_substr( wp_make_link_relative( $url ? $url : home_url( '/' ) ), 0, 255 ),
	);
	$bestaand = $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$tabel} WHERE email = %s LIMIT 1", $data['email'] ) ); // phpcs:ignore WordPress.DB
	if ( $bestaand ) {
		// Dubbele aanmelding: gegevens bijwerken, zonder te verraden dat het adres al bekend was.
		$wpdb->update( $tabel, $velden, array( 'id' => (int) $bestaand ) ); // phpcs:ignore WordPress.DB
		$GLOBALS['flipwork_cf7_al_bekend'] = true;
	} else {
		$wpdb->insert( $tabel, array_merge( $velden, array( 'aangemeld' => $nu, 'email' => $data['email'] ) ) ); // phpcs:ignore WordPress.DB
	}
	do_action( 'flipwork_vooraanmelding', $data );
}

/**
 * De mail bij een vooraanmelding gaat alleen weg als "Stuur mij een mail bij elke nieuwe aanmelding" aanstaat
 * (wp-admin > Aanmeldingen), en niet bij een adres dat al op de lijst stond. Zo werkt het ook bij het eigen formulier.
 */
add_filter(
	'wpcf7_skip_mail',
	function ( $skip, $cf ) {
		if ( 'vooraanmelding' !== flipwork_cf7_soort( $cf ) ) {
			return $skip;
		}
		return $skip || ! get_option( 'flipwork_aanmelding_mail', 0 ) || ! empty( $GLOBALS['flipwork_cf7_al_bekend'] );
	},
	10,
	2
);

/* =========================================================================
 * wp-admin
 * ========================================================================= */

/** Bij Formulieren & mail: contact en vooraanmelding lopen nu via CF7, dus daar niets meer in te stellen. */
add_filter(
	'flipwork_formulieren_defs',
	function ( $defs ) {
		if ( ! is_admin() ) {
			return $defs;
		}
		foreach ( array_keys( flipwork_cf7_soorten() ) as $soort ) {
			if ( isset( $defs[ $soort ] ) && flipwork_cf7_formulier( $soort ) ) {
				unset( $defs[ $soort ] );
			}
		}
		return $defs;
	},
	99
);

/** Een korte uitleg bovenaan Formulieren & mail > Formulieren en bij de CF7-lijst. */
add_action(
	'admin_notices',
	function () {
		if ( ! flipwork_cf7_actief() || ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$scherm = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		$id     = $scherm ? (string) $scherm->id : '';
		if ( false === strpos( $id, 'flipwork-formulieren' ) && false === strpos( $id, 'wpcf7' ) ) {
			return;
		}
		$ids      = (array) get_option( 'flipwork_cf7_formulieren', array() );
		$links    = array();
		$ontbreekt = false;
		foreach ( flipwork_cf7_soorten() as $soort => $titel ) {
			$cf = flipwork_cf7_formulier( $soort );
			if ( $cf ) {
				$links[] = '<a href="' . esc_url( admin_url( 'admin.php?page=wpcf7&post=' . (int) $cf->id() . '&action=edit' ) ) . '">' . esc_html( $titel ) . '</a>';
			} elseif ( isset( $ids[ $soort ] ) ) {
				$ontbreekt = true;
			}
		}
		echo '<div class="notice notice-info"><p><strong>Contact Form 7 en Flipwork.</strong> Het contactformulier en de vooraanmelding lopen via Contact Form 7';
		if ( $links ) {
			echo ': ' . wp_kses_post( implode( ' en ', $links ) );
		}
		echo '. Daar pas je de velden, de meldingen en de mail aan. Laat de regel <code>flipwork: …</code> bij Extra instellingen staan: daarmee blijven de spamval, de limiet, de KvK-controle en het bewaren van aanmeldingen werken.</p>';
		if ( $ontbreekt ) {
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="flipwork_cf7_opnieuw">';
			wp_nonce_field( 'flipwork_cf7_opnieuw' );
			echo '<p>Een Flipwork-formulier is verwijderd. Op de site staat daar nu het eigen formulier van Flipwork. <button type="submit" class="button">Opnieuw aanmaken in Contact Form 7</button></p></form>';
		}
		echo '</div>';
	}
);
