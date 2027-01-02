<?php
/**
 * Blokken voor ingelogde gebruikers: welkom op de homepage, inloggen, overzicht, mijn profiel,
 * kandidaten zoeken en het kandidaatprofiel. Plus de pop-ups "Aanbod sturen" en "Ja, maar...".
 */

defined( 'ABSPATH' ) || exit;

/* =========================================================================
 * Pop-ups
 * ========================================================================= */

function flipwork_ok_dot() {
	return '<span class="ok-dot" aria-hidden="true">' . flipwork_icon( 'check', 28 ) . '</span>';
}

/** Foutmeldingen in een formulier (gevuld door flipwork.js of na een gewone POST). */
function flipwork_fouten_html( $context ) {
	$flash = flipwork_flash( $context );
	$h     = '<div class="fw-fouten" data-fouten role="alert"' . ( $flash ? '' : ' hidden' ) . '>';
	if ( $flash && ! empty( $flash['errors'] ) ) {
		$h .= '<ul>';
		foreach ( $flash['errors'] as $e ) {
			$h .= '<li>' . wp_kses_post( $e ) . '</li>';
		}
		$h .= '</ul>';
	}
	return $h . '</div>';
}

function flipwork_popup_aanbod_sturen() {
	$werkplek = '';
	foreach ( flipwork_choices( 'werkvorm' ) as $key => $label ) {
		$werkplek .= '<label class="chip chip--radio"><input type="radio" name="werkplek" value="' . esc_attr( $key ) . '"' . checked( 'hybride', $key, false ) . '>' . esc_html( $label ) . '</label>';
	}
	$contract = '';
	foreach ( flipwork_choices( 'contract' ) as $key => $label ) {
		$contract .= '<option value="' . esc_attr( $key ) . '">' . esc_html( $label ) . '</option>';
	}
	$b       = flipwork_profile_id( get_current_user_id(), 'bedrijf' );
	$plaats  = $b ? (string) get_post_meta( $b, 'plaats', true ) : '';
	$h  = '<dialog class="modal" id="aanbod-sturen" aria-labelledby="as-kop">';
	$h .= '<form method="post" data-ajax novalidate>';
	$h .= '<input type="hidden" name="flipwork_action" value="aanbod_sturen">' . flipwork_nonce_field( 'flipwork_aanbod' );
	$h .= '<input type="hidden" name="kandidaat_id" value="">';
	$h .= '<input type="hidden" name="aanbod_id" value="">';
	$h .= '<div class="modal-head"><div class="stack-s"><h2 id="as-kop"><span data-tekst="kop">Aanbod sturen aan</span> <span data-tekst="code"></span></h2><p class="fine" data-tekst="sub"></p></div><button type="button" class="modal-close" data-close aria-label="Sluiten">×</button></div>';
	$h .= '<div class="modal-body">' . flipwork_fouten_html( 'aanbod' );
	$h .= '<p class="note note--waarschuwing" data-tekst="waarschuwing" data-tekst-verberg hidden></p>';
	$h .= '<div class="field"><label for="as-functie">Functie</label><input id="as-functie" name="functie" required></div>';
	$h .= '<fieldset><legend>Salaris per maand <span class="tag tag--ink who-sees">Verplicht</span></legend><div class="fields mt-s">';
	$h .= '<div class="field"><label for="as-van">Van</label><div class="euro"><input id="as-van" name="salaris_min" inputmode="numeric" required></div></div>';
	$h .= '<div class="field"><label for="as-tot">Tot</label><div class="euro"><input id="as-tot" name="salaris_max" inputmode="numeric" required></div></div>';
	$h .= '</div><p class="fine mt-xs">Bruto, bij 40 uur. Zonder salaris gaat een aanbod niet de deur uit.</p></fieldset>';
	$h .= '<div class="fields"><div class="field"><label for="as-uren">Uren per week</label><input id="as-uren" name="uren" value="36 tot 40"></div>';
	$h .= '<div class="field"><label for="as-contract">Contract</label><select id="as-contract" name="contract">' . $contract . '</select></div></div>';
	$h .= '<div class="fields"><div class="field"><label for="as-plaats">Standplaats</label><input id="as-plaats" name="standplaats" value="' . esc_attr( $plaats ) . '"></div></div>';
	$h .= '<fieldset class="stack-s"><legend>Werkplek</legend><div class="chips">' . $werkplek . '</div></fieldset>';
	$h .= '<div class="field"><label for="as-bericht">Persoonlijk bericht</label><textarea id="as-bericht" name="bericht" required aria-describedby="as-tip"></textarea><span class="hint" id="as-tip">Schrijf waarom dit profiel past. Dat wordt vaker beantwoord dan een standaardtekst.</span></div>';
	$h .= '<div class="note note--kosten"><strong>Kosten</strong> ' . esc_html( flipwork_kosten_tekst( 'aanbod' ) ) . '</div>';
	$h .= '<p class="note">De kandidaat ziet je bedrijfsnaam, het salaris en je bericht. Jij ziet de naam pas als de kandidaat ja zegt.</p></div>';
	$h .= '<div class="modal-foot"><button type="submit" class="link-btn" name="alleen_bewaren" value="1" data-bewaar-knop formnovalidate>Bewaar voor later</button><div class="push"><button type="button" class="btn btn--ghost" data-close>Annuleren</button><button type="submit" class="btn btn--primary">Verstuur aanbod</button></div></div>';
	$h .= '</form>';
	$h .= '<div class="modal-done" data-klaar hidden>' . flipwork_ok_dot() . '<h2 tabindex="-1">Aanbod verstuurd</h2><p data-klaar-tekst>De kandidaat ziet je aanbod nu. Je vindt het terug onder Verstuurd op je overzicht. Zodra er een antwoord is, krijg je een mail.</p>';
	$h .= '<div class="row"><a class="btn btn--primary" href="' . esc_url( flipwork_page_url( 'dashboard' ) ) . '">Naar overzicht</a><button type="button" class="btn btn--ghost" data-close>Sluiten</button></div></div>';
	return $h . '</dialog>';
}

function flipwork_popup_ja_maar() {
	$chips = '';
	foreach ( flipwork_choices( 'voorwaarden' ) as $key => $label ) {
		$chips .= '<label class="chip"><input type="checkbox" name="voorwaarden[]" value="' . esc_attr( $key ) . '"' . ( 'anders' === $key ? ' data-anders' : '' ) . '>' . esc_html( $label ) . '</label>';
	}
	$h  = '<dialog class="modal" id="ja-maar" aria-labelledby="jm-kop">';
	$h .= '<form method="post" data-ajax novalidate>';
	$h .= '<input type="hidden" name="flipwork_action" value="aanbod_jamaar">' . flipwork_nonce_field( 'flipwork_jamaar' ) . '<input type="hidden" name="aanbod_id" value="">';
	$h .= '<div class="modal-head"><div class="stack-s"><h2 id="jm-kop">Ja, maar...</h2><p class="fine">Reageer met een voorwaarde op het aanbod van <span data-tekst="bedrijf"></span>.</p></div><button type="button" class="modal-close" data-close aria-label="Sluiten">×</button></div>';
	$h .= '<div class="modal-body">' . flipwork_fouten_html( 'jamaar' );
	$h .= '<div class="summary"><span data-tekst="titel"></span><span class="salaris" data-tekst="salaris"></span></div>';
	$h .= '<fieldset class="stack-s"><legend>Waar gaat je voorwaarde over?</legend><div class="chips mt-s">' . $chips . '</div>';
	$h .= '<div class="field mt-m" data-anders-veld hidden><label for="jm-anders">Wat wil je anders?</label><input id="jm-anders" name="tegen_anders" placeholder="Bijvoorbeeld: een vierdaagse werkweek"></div></fieldset>';
	$h .= '<fieldset><legend>Salaris dat je wilt, per maand</legend><div class="fields mt-s">';
	$h .= '<div class="field"><label for="jm-van">Van</label><div class="euro"><input id="jm-van" name="tegen_min" inputmode="numeric"></div></div>';
	$h .= '<div class="field"><label for="jm-tot">Tot</label><div class="euro"><input id="jm-tot" name="tegen_max" inputmode="numeric"></div></div>';
	$h .= '</div><p class="fine mt-xs">Alleen invullen als het over salaris gaat.</p></fieldset>';
	$h .= '<div class="field"><label for="jm-wens">Extra wens</label><input id="jm-wens" name="tegen_wens" placeholder="Bijvoorbeeld: auto van de zaak"></div>';
	$h .= '<div class="field"><label for="jm-bericht">Bericht aan het bedrijf</label><textarea id="jm-bericht" name="bericht" required aria-describedby="jm-tip"></textarea><span class="hint" id="jm-tip">Schrijf er duidelijk bij wat wel goed is. Dat helpt het bedrijf je aanbod aan te passen.</span></div>';
	$h .= '<p class="note">Je naam blijft verborgen. Het bedrijf kan het aanbod aanpassen, akkoord gaan of het laten vallen. Pas als jij daarna ja zegt, deel je je naam.</p></div>';
	$h .= '<div class="modal-foot"><div class="push"><button type="button" class="btn btn--ghost" data-close>Annuleren</button><button type="submit" class="btn btn--primary">Verstuur reactie</button></div></div>';
	$h .= '</form>';
	$h .= '<div class="modal-done" data-klaar hidden>' . flipwork_ok_dot() . '<h2 tabindex="-1">Reactie verstuurd</h2><p><span data-tekst="bedrijf"></span> ziet je voorwaarde, zonder je naam. Je hoort het als ze het aanbod aanpassen. Je vindt het terug onder Beantwoord.</p><button type="button" class="btn btn--primary" data-close>Sluiten</button></div>';
	return $h . '</dialog>';
}

/** Knop die de pop-up "Aanbod sturen" opent voor een kandidaat (of een bestaand aanbod aanpast). */
function flipwork_aanbod_knop( $k, $tekst = 'Aanbod sturen', $class = 'btn btn--primary btn--small', $aanbod = null ) {
	if ( ! flipwork_can_search() ) {
		return '';
	}
	flipwork_popup_nodig( 'aanbod-sturen' );
	$vul = array(
		'kandidaat_id' => $k['id'],
		'aanbod_id'    => $aanbod ? $aanbod['id'] : '',
		'functie'      => $aanbod ? $aanbod['functie'] : $k['functietitel'],
		'salaris_min'  => $aanbod ? flipwork_number( $aanbod['tegen']['min'] ? $aanbod['tegen']['min'] : $aanbod['salaris_min'] ) : ( $k['salaris_min'] ? flipwork_number( flipwork_salaris_band( $k['salaris_min'] )[0] ) : '' ),
		'salaris_max'  => $aanbod ? flipwork_number( $aanbod['tegen']['max'] ? $aanbod['tegen']['max'] : $aanbod['salaris_max'] ) : ( $k['salaris_min'] ? flipwork_number( flipwork_salaris_band( $k['salaris_min'] )[1] ) : '' ),
	);
	if ( $aanbod ) {
		$vul['uren']        = $aanbod['uren'];
		$vul['contract']    = $aanbod['contract'];
		$vul['standplaats'] = $aanbod['standplaats'];
		$vul['bericht']     = $aanbod['bericht'];
		$vul['werkplek']    = $aanbod['werkplek'];
	}
	$sub   = implode( ' · ', array_filter( array( $k['functietitel'], $k['ervaring_jaren'] ? $k['ervaring_jaren'] . ' jaar' : '', flipwork_regio_tekst( $k ) ) ) );
	$tekst_data = array(
		'kop'          => $aanbod ? 'Aanbod aanpassen voor' : 'Aanbod sturen aan',
		'code'         => $k['code'],
		'sub'          => $sub,
		'waarschuwing' => flipwork_aangenomen_waarschuwing( $k['id'] ),
	);
	return '<button type="button" class="' . esc_attr( $class ) . '" data-open="aanbod-sturen" data-vul="' . esc_attr( wp_json_encode( $vul ) ) . '" data-tekst-vul="' . esc_attr( wp_json_encode( $tekst_data ) ) . '">' . esc_html( $tekst ) . '</button>';
}

/** Bewaarknop (bladwijzer of tekst). */
function flipwork_bewaar_knop( $kandidaat_id, $stijl = 'icoon' ) {
	if ( ! flipwork_can_search() ) {
		return '';
	}
	$aan = in_array( (int) $kandidaat_id, flipwork_bewaard(), true );
	$h   = '<form method="post" class="inline-form" data-ajax="toggle">';
	$h  .= '<input type="hidden" name="flipwork_action" value="bewaren">' . flipwork_nonce_field( 'flipwork_bewaren' );
	$h  .= '<input type="hidden" name="kandidaat_id" value="' . (int) $kandidaat_id . '"><input type="hidden" name="keuze" value="' . ( $aan ? 'uit' : 'aan' ) . '">';
	if ( 'icoon' === $stijl ) {
		$h .= '<button type="submit" class="save" aria-pressed="' . ( $aan ? 'true' : 'false' ) . '" aria-label="Bewaar ' . esc_attr( flipwork_code( $kandidaat_id ) ) . '"><svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 3.5h12v17l-6-4-6 4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></button>';
	} else {
		$h .= '<button type="submit" class="btn btn--ghost" aria-pressed="' . ( $aan ? 'true' : 'false' ) . '" data-aan="Bewaard" data-uit="Bewaren">' . ( $aan ? 'Bewaard' : 'Bewaren' ) . '</button>';
	}
	return $h . '</form>';
}

/* =========================================================================
 * Welkom op de homepage (ingelogd)
 * ========================================================================= */

flipwork_blok(
	'welkom',
	array(
		'titel'        => 'Welkom voor ingelogde gebruikers',
		'beschrijving' => 'Bovenaan de homepage: kandidaten zien hun nieuwste aanbod, werkgevers de beste matches als kaarten. Bezoekers zien dit blok niet.',
		'icoon'        => 'admin-users',
		'stijl'        => 'flipwork-home',
		'script'       => 'flipwork-app',
		'leeg'         => 'bezoekers zien dit blok niet; kies rechts een rol voor het voorbeeld',
		'velden'       => array(
			'k_kop'       => array( 'type' => 'text', 'label' => 'Kop (met nieuwe aanbiedingen)', 'groep' => 'Kandidaat', 'standaard' => 'Hoi {naam}, je hebt *{aantal} nieuwe aanbiedingen*.', 'help' => '{naam} en {aantal} worden ingevuld. Tussen *sterretjes* = accentkleur.' ),
			'k_kop_1'     => array( 'type' => 'text', 'label' => 'Kop (met één nieuw aanbod)', 'groep' => 'Kandidaat', 'standaard' => 'Hoi {naam}, je hebt *1 nieuw aanbod*.' ),
			'k_kop_leeg'  => array( 'type' => 'text', 'label' => 'Kop (zonder nieuwe aanbiedingen)', 'groep' => 'Kandidaat', 'standaard' => 'Hoi {naam}, *welkom terug*.' ),
			'k_leeg'      => array( 'type' => 'textarea', 'label' => 'Kaart als er geen nieuw aanbod is', 'groep' => 'Kandidaat', 'standaard' => 'Nog geen nieuw aanbod. Een compleet profiel met je ervaring en projecten wordt vaker gevonden.' ),
			'w_kop'       => array( 'type' => 'text', 'label' => 'Kop', 'groep' => 'Werkgever', 'standaard' => '*{aantal} kandidaten* passen bij {bedrijf}.' ),
			'w_tekst'     => array( 'type' => 'textarea', 'label' => 'Tekst', 'groep' => 'Werkgever', 'standaard' => 'Op basis van je bedrijfsprofiel: {voorkeuren}. Liever zelf zoeken?' ),
			'w_wacht'     => array( 'type' => 'textarea', 'label' => 'Tekst als het account nog niet is goedgekeurd', 'groep' => 'Werkgever', 'standaard' => 'We controleren je account, meestal binnen één werkdag. Vul intussen je bedrijfsprofiel aan, dan staan je matches meteen klaar.' ),
		),
		'render'       => 'flipwork_render_welkom',
	)
);

function flipwork_render_welkom( $a ) {
	$rol = flipwork_rol();
	if ( 'kandidaat' === $rol ) {
		return flipwork_render_welkom_kandidaat( $a );
	}
	if ( 'werkgever' === $rol ) {
		return flipwork_render_welkom_werkgever( $a );
	}
	return '';
}

function flipwork_render_welkom_kandidaat( $a ) {
	$kid   = flipwork_profile_id( 0, 'kandidaat' );
	$k     = $kid ? flipwork_kandidaat( $kid ) : null;
	$naam  = $k && $k['voornaam'] ? $k['voornaam'] : wp_get_current_user()->display_name;
	$nieuw = $kid ? flipwork_offers( array( 'kandidaat' => $kid, 'status' => 'verstuurd' ) ) : array();
	$n     = count( $nieuw );
	$kop   = 0 === $n ? $a['k_kop_leeg'] : ( 1 === $n ? $a['k_kop_1'] : $a['k_kop'] );
	$kop   = str_replace( array( '{naam}', '{aantal}' ), array( $naam, (string) $n ), $kop );
	$c     = $k ? flipwork_compleet( $k ) : array( 'procent' => 0 );

	$h  = '<section class="welkom" aria-labelledby="h-welkom"><div class="wrap welkom-grid"><div>';
	$h .= '<h1 id="h-welkom">' . str_replace( 'class="soft"', 'class="em"', flipwork_tekst( $kop ) ) . '</h1>';
	$h .= '<dl class="stats"><div><dt>keer bekeken deze week</dt><dd>' . (int) ( $kid ? flipwork_aantal_bekeken( $kid ) : 0 ) . '</dd></div><div><dt>keer bewaard</dt><dd>' . (int) ( $kid ? flipwork_aantal_bewaard_door( $kid ) : 0 ) . '</dd></div><div><dt>profiel compleet</dt><dd>' . (int) $c['procent'] . '%</dd></div></dl></div>';
	if ( $nieuw ) {
		$o  = $nieuw[0];
		$h .= '<article class="wcard" aria-label="Nieuwste aanbod"><div class="between fine"><strong class="ink">' . esc_html( get_the_title( $o['bedrijf_id'] ) ) . '</strong><span>' . esc_html( flipwork_geleden( $o['gewijzigd'] ) ) . '</span></div>';
		$h .= '<div class="t">' . esc_html( $o['functie'] ) . '</div>';
		$h .= '<p><span class="salaris salaris--l">' . esc_html( flipwork_range( $o['salaris_min'], $o['salaris_max'] ) ) . '</span> per maand</p>';
		$h .= '<p class="fine">Reageer binnen ' . (int) get_option( 'flipwork_reactietermijn', 5 ) . ' dagen. Je naam blijft verborgen tot jij ja zegt.</p>';
		$h .= '<div class="wacts"><a class="btn btn--primary" href="' . esc_url( flipwork_page_url( 'dashboard' ) . '#aanbod-' . $o['id'] ) . '">Bekijk aanbod</a>';
		if ( $n > 1 ) {
			$h .= '<a class="btn btn--ghost" href="' . esc_url( flipwork_page_url( 'dashboard' ) . '#aanbiedingen' ) . '">Alle aanbiedingen (' . $n . ')</a>';
		}
		$h .= '</div></article>';
	} else {
		$h .= '<article class="wcard" aria-label="Je profiel"><div class="t">Je profiel is ' . (int) $c['procent'] . '% compleet</div><p class="fine">' . esc_html( $a['k_leeg'] ) . '</p>';
		$h .= '<div class="wacts"><a class="btn btn--primary" href="' . esc_url( flipwork_page_url( 'profiel' ) ) . '">Profiel aanvullen</a><a class="btn btn--ghost" href="' . esc_url( flipwork_page_url( 'dashboard' ) ) . '">Naar je aanbiedingen</a></div></article>';
	}
	return $h . '</div></section>';
}

/** Een kandidaat als gegevens voor de matchkaart op de homepage (JSON). */
function flipwork_match_kaart_data( $k ) {
	$kpis = array();
	foreach ( $k['projecten'] as $p ) {
		foreach ( $p['resultaten'] as $r ) {
			if ( $r['cijfer'] && count( $kpis ) < 2 ) {
				$kpis[] = array( $r['cijfer'], wp_trim_words( $r['tekst'], 3, '' ) );
			}
		}
	}
	if ( $k['projecten'] ) {
		$kpis[] = array( (string) count( $k['projecten'] ), 1 === count( $k['projecten'] ) ? 'project' : 'projecten' );
	}
	if ( $k['ervaring_jaren'] ) {
		$kpis[] = array( $k['ervaring_jaren'] . ' jr', 'ervaring' );
	}
	$meta = array_filter(
		array(
			flipwork_kandidaat_aangenomen( $k['id'] ) ? 'Aangenomen via Flipwork' : '',
			flipwork_salaris_band_tekst( $k['salaris_min'] ),
			$k['uren'] ? $k['uren'] . ' uur' : '',
			flipwork_label( 'beschikbaarheid', $k['beschikbaarheid'] ),
			flipwork_regio_tekst( $k ),
		)
	);
	$sub = implode( ' · ', array_filter( array( $k['functietitel'], $k['ervaring_jaren'] ? $k['ervaring_jaren'] . ' jaar' : '', flipwork_regio_tekst( $k ) ) ) );
	return array(
		'id'    => $k['id'],
		'code'  => $k['code'],
		'p'     => (int) $k['match']['procent'],
		't'     => $k['functietitel'],
		'meta'  => implode( ' · ', $meta ),
		'k'     => array_slice( $kpis, 0, 3 ),
		'w'     => array_slice( wp_list_pluck( array_filter( $k['match']['redenen'], function ( $r ) {
			return $r[1];
		} ), 0 ), 0, 3 ),
		'n'     => array_slice( wp_list_pluck( array_filter( $k['match']['redenen'], function ( $r ) {
			return ! $r[1];
		} ), 0 ), 0, 2 ),
		'url'   => $k['url'],
		'vul'   => array(
			'kandidaat_id' => $k['id'],
			'aanbod_id'    => '',
			'functie'      => $k['functietitel'],
			'salaris_min'  => $k['salaris_min'] ? flipwork_number( flipwork_salaris_band( $k['salaris_min'] )[0] ) : '',
			'salaris_max'  => $k['salaris_min'] ? flipwork_number( flipwork_salaris_band( $k['salaris_min'] )[1] ) : '',
		),
		'tekst' => array( 'kop' => 'Aanbod sturen aan', 'code' => $k['code'], 'sub' => $sub, 'waarschuwing' => flipwork_aangenomen_waarschuwing( $k['id'] ) ),
	);
}

function flipwork_bedrijf_voorkeuren_tekst( $b ) {
	$delen = array_merge(
		flipwork_term_lijst( $b['zoek_specialisme'], 'specialisme' ),
		array_slice( flipwork_term_lijst( $b['zoek_tools'], 'vaardigheid' ), 0, 2 ),
		flipwork_term_lijst( $b['zoek_provincie'], 'provincie' )
	);
	if ( $b['zoek_salaris_max'] ) {
		$delen[] = flipwork_euro( $b['zoek_salaris_min'] ) . ' tot ' . flipwork_euro( $b['zoek_salaris_max'] );
	}
	return $delen ? implode( ', ', $delen ) : '';
}

function flipwork_render_welkom_werkgever( $a ) {
	$bid  = flipwork_profile_id( 0, 'bedrijf' );
	$b    = flipwork_bedrijf( $bid );
	$naam = $bid ? $b['naam'] : wp_get_current_user()->display_name;
	$h    = '<section class="welkom" aria-labelledby="h-welkom"><div class="wrap welkom-grid">';

	if ( ! flipwork_can_search() ) {
		$h .= '<div><h1 id="h-welkom">Welkom, <em>' . esc_html( $naam ) . '</em>.</h1><p class="lead welkom-lead">' . esc_html( $a['w_wacht'] ) . '</p></div>';
		$h .= '<article class="wcard"><div class="t">Je account wacht op goedkeuring</div><p class="fine">Je krijgt een mail zodra je kunt zoeken.</p><div class="wacts"><a class="btn btn--primary" href="' . esc_url( flipwork_page_url( 'profiel' ) ) . '">Bedrijfsprofiel aanvullen</a></div></article>';
		return $h . '</div></section>';
	}

	$best        = flipwork_beste_matches( 12 );
	$voorkeuren  = flipwork_bedrijf_voorkeuren_tekst( $b );
	$kop         = str_replace( array( '{aantal}', '{bedrijf}' ), array( (string) $best['totaal'], $naam ), $a['w_kop'] );
	if ( 1 === (int) $best['totaal'] ) {
		$kop = str_replace( array( '1 kandidaten', ' passen ' ), array( '1 kandidaat', ' past ' ), $kop );
	}
	$tekst       = $voorkeuren ? str_replace( '{voorkeuren}', $voorkeuren, $a['w_tekst'] ) : 'Vul bij je bedrijfsprofiel in wie je zoekt, dan berekenen we het matchpercentage. Liever zelf zoeken?';
	$h          .= '<div><h1 id="h-welkom">' . str_replace( 'class="soft"', 'class="em"', flipwork_tekst( $kop ) ) . '</h1>';
	$h          .= '<p class="lead welkom-lead">' . esc_html( $tekst ) . ' <a href="' . esc_url( flipwork_page_url( 'zoeken' ) ) . '">Naar alle filters</a>.</p></div>';

	if ( ! $best['items'] ) {
		$h .= '<article class="wcard"><div class="t">Nog geen nieuwe matches</div><p class="fine">Er staan op dit moment geen profielen online die je nog niet hebt bekeken of bewaard.</p><div class="wacts"><a class="btn btn--primary" href="' . esc_url( flipwork_page_url( 'zoeken' ) ) . '">Kandidaten zoeken</a></div></article>';
		return $h . '</div></section>';
	}
	flipwork_popup_nodig( 'aanbod-sturen' );
	$data = array_map( 'flipwork_match_kaart_data', $best['items'] );
	$m    = $data[0];

	$h .= '<div data-matches="' . esc_attr( wp_json_encode( $data ) ) . '" data-nonce="' . esc_attr( wp_create_nonce( 'flipwork_bewaren' ) ) . '">';
	$h .= '<div class="between welkom-teller"><span class="fine">Beste matches</span><span class="fine" aria-live="polite"><span data-m="nr">1</span> / ' . count( $data ) . '</span></div>';
	$h .= '<article class="wcard is-in" data-m-kaart aria-live="polite">';
	$h .= '<div class="between"><strong data-m="code">' . esc_html( $m['code'] ) . '</strong>';
	if ( ! empty( $best['items'][0]['match']['ingevuld'] ) ) {
		$h .= '<span class="match"><span class="ring" data-m="ring" style="--p:' . (int) $m['p'] . '"><span data-m="pct">' . (int) $m['p'] . '%</span></span>match</span>';
	}
	$h .= '</div><div class="t" data-m="titel">' . esc_html( $m['t'] ) . '</div><p class="fine" data-m="meta">' . esc_html( $m['meta'] ) . '</p>';
	$h .= '<div class="kpis" data-m="kpis"></div><div data-m="why-blok"><strong class="why-kop">Waarom deze match</strong><ul class="why" data-m="why"></ul></div>';
	$h .= '<div class="wacts"><button type="button" class="btn btn--ghost" data-m-actie="niet_nu">Niet nu</button><button type="button" class="btn btn--ghost" data-m-actie="aan">Bewaren</button><a class="btn btn--ghost" href="' . esc_url( $m['url'] ) . '" data-m="url">Bekijk profiel</a><button type="button" class="btn btn--primary" data-open="aanbod-sturen" data-m="aanbod">Stuur aanbod</button></div>';
	$h .= '</article><p class="fine welkom-melding" data-m="melding" role="status">Bewaard en Niet nu vind je terug op je overzicht.</p></div>';
	return $h . '</div></section>';
}

/* =========================================================================
 * Inloggen en account maken
 * ========================================================================= */

flipwork_blok(
	'inloggen',
	array(
		'titel'        => 'Inloggen en account maken',
		'beschrijving' => 'Links inloggen, rechts een account maken, als kandidaat of werkgever.',
		'icoon'        => 'lock',
		'stijl'        => 'flipwork-app',
		'script'       => 'flipwork-app',
		'velden'       => array(
			'kop_login'    => array( 'type' => 'text', 'label' => 'Kop inloggen', 'standaard' => 'Inloggen' ),
			'kop_account'  => array( 'type' => 'text', 'label' => 'Kop account maken', 'standaard' => 'Account maken' ),
			'hint_k'       => array( 'type' => 'text', 'label' => 'Uitleg bij kandidaat', 'standaard' => 'Verplicht. Bedrijven zien je naam pas als jij ja zegt op hun aanbod.' ),
			'hint_w'       => array( 'type' => 'text', 'label' => 'Uitleg bij werkgever', 'standaard' => 'Gebruik je zakelijke e-mailadres. We controleren elk bedrijf.' ),
			'onder'        => array( 'type' => 'text', 'label' => 'Tekst onder het formulier', 'standaard' => 'Gratis voor werkzoekenden. Bedrijven betalen pas bij resultaat: een klein bedrag per ja, de rest bij een aanname.' ),
			'label_k'      => array( 'type' => 'text', 'label' => 'Naam rol 1', 'standaard' => 'Werkzoekende' ),
			'label_w'      => array( 'type' => 'text', 'label' => 'Naam rol 2', 'standaard' => 'Werkgever' ),
		),
		'render'       => 'flipwork_render_inloggen',
	)
);

function flipwork_render_inloggen( $a ) {
	if ( is_user_logged_in() && ! flipwork_in_editor() ) {
		$u = wp_get_current_user();
		return '<div class="wrap page"><div class="card stack auth-ingelogd"><h1>Je bent ingelogd</h1><p class="lead">Ingelogd als ' . esc_html( $u->display_name ) . '.</p><div class="row"><a class="btn btn--primary" href="' . esc_url( flipwork_page_url( 'dashboard' ) ) . '">Naar je overzicht</a><a class="btn btn--ghost" href="' . esc_url( wp_logout_url() ) . '">Uitloggen</a></div></div></div>';
	}
	$reg      = flipwork_flash( 'registreren' );
	$login    = flipwork_flash( 'inloggen' );
	$data     = $reg && isset( $reg['data'] ) ? $reg['data'] : array( 'rol' => isset( $_GET['rol'] ) && 'werkgever' === $_GET['rol'] ? 'werkgever' : 'kandidaat', 'naam' => '', 'email' => '', 'kvk_nummer' => '', 'contactpersoon' => '' ); // phpcs:ignore WordPress.Security.NonceVerification
	$data    += array( 'kvk_nummer' => '', 'contactpersoon' => '' );
	$err      = $reg && isset( $reg['errors'] ) ? $reg['errors'] : array();
	$redirect = isset( $_GET['redirect_to'] ) ? esc_url_raw( wp_unslash( $_GET['redirect_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$wg       = 'werkgever' === $data['rol'];
	$fout     = function ( $key ) use ( $err ) {
		return isset( $err[ $key ] ) ? '<span class="field-error" id="fout-' . esc_attr( $key ) . '">' . wp_kses_post( $err[ $key ] ) . '</span>' : '';
	};
	$focus_reg   = $reg ? ' data-focus' : '';
	$focus_login = ( ! $reg && $login ) ? ' data-focus' : '';

	$h  = '<div class="wrap page flipwork-inloggen">' . flipwork_melding_html() . '<div class="auth">';
	// Inloggen.
	$h .= '<form class="card" id="login" method="post" novalidate data-geen-vinkjes' . $focus_login . '>';
	$h .= '<input type="hidden" name="flipwork_action" value="inloggen">' . flipwork_nonce_field( 'flipwork_inloggen' );
	if ( $redirect ) {
		$h .= '<input type="hidden" name="redirect_to" value="' . esc_attr( $redirect ) . '">';
	}
	$h .= '<h1>' . esc_html( $a['kop_login'] ) . '</h1>';
	if ( $login && ! empty( $login['errors']['form'] ) ) {
		$h .= flipwork_notice( esc_html( $login['errors']['form'] ), 'error' );
	}
	$h .= '<div class="field"><label for="l-mail">E-mailadres</label><input id="l-mail" name="email" type="email" autocomplete="email" required value="' . esc_attr( $login && isset( $login['data']['email'] ) ? $login['data']['email'] : '' ) . '"></div>';
	$h .= '<div class="field"><label for="l-ww">Wachtwoord</label><input id="l-ww" name="wachtwoord" type="password" autocomplete="current-password" required></div>';
	$h .= '<label class="check"><input type="checkbox" name="onthouden" value="1">Ingelogd blijven</label>';
	$h .= '<div class="row"><button class="btn btn--primary" type="submit">Inloggen</button><a href="' . esc_url( wp_lostpassword_url() ) . '">Wachtwoord vergeten?</a></div>';
	$h .= '</form>';

	// Account maken.
	$h .= '<form class="card" id="aanmelden" method="post" novalidate' . $focus_reg . ' data-hints="' . esc_attr( wp_json_encode( array( 'kandidaat' => array( 'Je voornaam', $a['hint_k'] ), 'werkgever' => array( 'Bedrijfsnaam', $a['hint_w'] ) ) ) ) . '">';
	$h .= '<input type="hidden" name="flipwork_action" value="registreren">' . flipwork_nonce_field( 'flipwork_registreren' );
	$h .= '<h2>' . esc_html( $a['kop_account'] ) . '</h2>';
	if ( flipwork_testfase() ) {
		$h .= flipwork_notice( '<strong>Testfase.</strong> ' . esc_html( flipwork_testfase_tekst() ), 'warn' );
	}
	if ( isset( $err['form'] ) ) {
		$h .= flipwork_notice( esc_html( $err['form'] ), 'error' );
	}
	$h .= '<fieldset class="stack-s"><legend>Ik ben</legend><div class="rolkeuze">';
	$h .= '<label><input type="radio" name="rol" value="kandidaat"' . checked( ! $wg, true, false ) . '>' . esc_html( $a['label_k'] ) . '</label>';
	$h .= '<label><input type="radio" name="rol" value="werkgever"' . checked( $wg, true, false ) . '>' . esc_html( $a['label_w'] ) . '</label></div></fieldset>';
	$h .= '<div class="field"><label for="a-naam" data-naam-label>' . ( $wg ? 'Bedrijfsnaam' : 'Je voornaam' ) . '</label><input id="a-naam" name="naam" autocomplete="' . ( $wg ? 'organization' : 'given-name' ) . '" required value="' . esc_attr( $data['naam'] ) . '"' . ( isset( $err['naam'] ) ? ' aria-invalid="true" aria-describedby="fout-naam"' : '' ) . '><span class="hint" data-naam-hint>' . esc_html( $wg ? $a['hint_w'] : $a['hint_k'] ) . '</span>' . $fout( 'naam' ) . '</div>';
	// KvK-nummer: alleen voor werkgevers (app.js toont en verbergt het veld bij de keuze "Ik ben").
	$kvk_desc = 'a-kvk-hint' . ( isset( $err['kvk_nummer'] ) ? ' fout-kvk_nummer' : '' );
	$h .= '<div class="field" data-fw-rol="werkgever"' . ( $wg ? '' : ' hidden' ) . '><label for="a-kvk">KvK-nummer</label><input id="a-kvk" name="kvk_nummer" inputmode="numeric" autocomplete="off" maxlength="12" required value="' . esc_attr( $data['kvk_nummer'] ) . '" aria-describedby="' . $kvk_desc . '"' . ( isset( $err['kvk_nummer'] ) ? ' aria-invalid="true"' : '' ) . ( $wg ? '' : ' disabled' ) . '><span class="hint" id="a-kvk-hint">8 cijfers. Hiermee controleren we je bedrijf.</span>' . $fout( 'kvk_nummer' ) . '</div>';
	// Contactpersoon: alleen voor werkgevers. De kandidaat ziet deze naam na een ja, bij de contactgegevens van het bedrijf.
	$cp_desc = 'a-cp-hint' . ( isset( $err['contactpersoon'] ) ? ' fout-contactpersoon' : '' );
	$h .= '<div class="field" data-fw-rol="werkgever"' . ( $wg ? '' : ' hidden' ) . '><label for="a-cp">Naam contactpersoon</label><input id="a-cp" name="contactpersoon" autocomplete="name" maxlength="100" required value="' . esc_attr( $data['contactpersoon'] ) . '" aria-describedby="' . $cp_desc . '"' . ( isset( $err['contactpersoon'] ) ? ' aria-invalid="true"' : '' ) . ( $wg ? '' : ' disabled' ) . '><span class="hint" id="a-cp-hint">Voor- en achternaam. Een kandidaat ziet deze naam na een ja, met je e-mailadres.</span>' . $fout( 'contactpersoon' ) . '</div>';
	$h .= '<div class="field"><label for="a-mail">E-mailadres</label><input id="a-mail" name="email" type="email" autocomplete="email" required value="' . esc_attr( $data['email'] ) . '"' . ( isset( $err['email'] ) ? ' aria-invalid="true" aria-describedby="fout-email"' : '' ) . '>' . $fout( 'email' ) . '</div>';
	$h .= '<div class="field"><label for="a-ww">Wachtwoord</label><input id="a-ww" name="wachtwoord" type="password" autocomplete="new-password" minlength="8" required' . ( isset( $err['wachtwoord'] ) ? ' aria-invalid="true" aria-describedby="fout-wachtwoord"' : '' ) . '><span class="hint">Minstens 8 tekens.</span>' . $fout( 'wachtwoord' ) . '</div>';
	$h .= '<label class="check"><input type="checkbox" name="akkoord" value="1" required' . ( isset( $err['akkoord'] ) ? ' aria-invalid="true" aria-describedby="fout-akkoord"' : '' ) . '>' . flipwork_akkoord_tekst() . '</label>' . $fout( 'akkoord' );
	$h .= '<p class="hp" aria-hidden="true"><label>Website <input type="text" name="website_url" tabindex="-1" autocomplete="off"></label></p>';
	$h .= '<div><button class="btn btn--primary" type="submit">' . esc_html( $a['kop_account'] ) . '</button></div>';
	if ( $a['onder'] ) {
		$h .= '<p class="fine">' . esc_html( $a['onder'] ) . '</p>';
	}
	$h .= '</form></div>';
	// Op mobiel staat "Account aanmaken" boven "Inloggen" (app.css). Ging er iets mis, dan schuift de pagina naar dat formulier.
	$h .= '<script>(function(){var d=document.currentScript.parentNode.querySelector("[data-focus]");if(d){setTimeout(function(){d.scrollIntoView({block:"start"});},50);}})();</script>';
	return $h . '</div>';
}

/* =========================================================================
 * Overzicht (kandidaat: aanbiedingen, werkgever: verstuurd, bewaard, bedrijfsprofiel)
 * ========================================================================= */

flipwork_blok(
	'overzicht',
	array(
		'titel'        => 'Overzicht (aanbiedingen)',
		'beschrijving' => 'Kandidaten zien hun aanbiedingen met Ja, Ja maar en Nee. Werkgevers zien hun verstuurde aanbiedingen, tegenvoorstellen, bewaarde kandidaten en bedrijfsprofiel.',
		'icoon'        => 'list-view',
		'stijl'        => 'flipwork-app',
		'script'       => 'flipwork-app',
		'velden'       => array(
			'k_kop'       => array( 'type' => 'text', 'label' => 'Kop', 'groep' => 'Kandidaat', 'standaard' => 'Hoi {naam}' ),
			'k_tekst'     => array( 'type' => 'text', 'label' => 'Tekst', 'groep' => 'Kandidaat', 'standaard' => 'Je hebt **{aantal} nieuwe aanbiedingen**. Bedrijven zien je naam pas als jij ja zegt.' ),
			'k_tekst_0'   => array( 'type' => 'text', 'label' => 'Tekst zonder nieuwe aanbiedingen', 'groep' => 'Kandidaat', 'standaard' => 'Je hebt geen nieuwe aanbiedingen. Bedrijven zien je naam pas als jij ja zegt.' ),
			'k_uitleg'    => array( 'type' => 'textarea', 'label' => 'Uitleg onder elk aanbod', 'groep' => 'Kandidaat', 'standaard' => 'Met “Ja, maar...” reageer je met een voorwaarde, bijvoorbeeld een hoger salaris. Je naam blijft verborgen tot je ja zegt.' ),
			'wie_keek'    => array( 'type' => 'toggle', 'label' => 'Toon "Wie keek mee"', 'groep' => 'Kandidaat', 'standaard' => true, 'help' => 'Laat zien wat voor bedrijven het profiel bekeken, zonder hun naam.' ),
			'w_kop'       => array( 'type' => 'text', 'label' => 'Kop', 'groep' => 'Werkgever', 'standaard' => 'Hoi {bedrijf}' ),
			'w_tekst'     => array( 'type' => 'text', 'label' => 'Tekst', 'groep' => 'Werkgever', 'standaard' => 'Zoek anonieme profielen en stuur een aanbod met salaris. Je betaalt pas bij resultaat.' ),
			'w_knop'      => array( 'type' => 'text', 'label' => 'Knop', 'groep' => 'Werkgever', 'standaard' => 'Kandidaten zoeken' ),
		),
		'render'       => 'flipwork_render_overzicht',
	)
);

function flipwork_render_overzicht( $a ) {
	$rol = flipwork_rol();
	if ( 'bezoeker' === $rol ) {
		return '<div class="wrap page"><div class="card stack"><h1>Log in om je overzicht te zien</h1><p class="lead">Hier staan je aanbiedingen als je bent ingelogd.</p><div>' . flipwork_cta( 'Inloggen', flipwork_page_url( 'inloggen' ), 'arrow' ) . '</div></div></div>';
	}
	return 'kandidaat' === $rol ? flipwork_render_overzicht_kandidaat( $a ) : flipwork_render_overzicht_werkgever( $a );
}

function flipwork_aanbod_kaart_kandidaat( $o, $a ) {
	$b      = flipwork_bedrijf( $o['bedrijf_id'] );
	$nieuw  = 'verstuurd' === $o['status'];
	$titel  = 'aanbod-' . $o['id'] . '-titel';
	$h      = '<article class="card offer' . ( $nieuw ? ' is-new' : '' ) . '" id="aanbod-' . $o['id'] . '" aria-labelledby="' . $titel . '" data-ajax-doel>';
	$h     .= '<div class="offer-top"><div class="offer-co">' . flipwork_logo_html( $b ) . esc_html( $b['naam'] );
	if ( $nieuw ) {
		$h .= ' <span class="tag tag--accent">' . ( $o['ronde'] > 1 ? ( $o['akkoord'] ? 'Akkoord met je voorwaarde' : 'Aangepast aanbod' ) : 'Nieuw' ) . '</span>';
	}
	$h .= '</div><span class="fine">' . esc_html( flipwork_geleden( $o['gewijzigd'] ) ) . '</span></div>';
	$h .= '<h3 id="' . $titel . '">' . esc_html( $o['functie'] ) . '</h3>';
	if ( flipwork_aanbod_meta( $o ) ) {
		$h .= '<p class="fine">' . esc_html( flipwork_aanbod_meta( $o ) ) . '</p>';
	}
	$h .= '<p><span class="salaris salaris--l">' . esc_html( flipwork_range( $o['salaris_min'], $o['salaris_max'] ) ) . '</span> per maand</p>';
	if ( $o['bericht'] ) {
		$h .= '<blockquote class="quote">' . nl2br( esc_html( flipwork_krul( $o['bericht'] ) ) ) . '</blockquote>';
	}
	if ( $b['soort'] || $b['plaats'] || $b['website'] ) {
		$h .= '<p class="fine">' . esc_html( implode( ' · ', array_filter( array( $b['soort'], $b['plaats'], $b['medewerkers'] ? $b['medewerkers'] . ' medewerkers' : '' ) ) ) ) . ( $b['website'] ? ' · <a href="' . esc_url( $b['website'] ) . '" target="_blank" rel="noopener">website</a>' : '' ) . '</p>';
	}
	$k = flipwork_kandidaat( $o['kandidaat_id'] );
	if ( 'geaccepteerd' === $o['status'] || 'aangenomen' === $o['status'] ) {
		$h .= '<div class="sees"><strong>' . esc_html( $b['naam'] ) . ' ziet nu:</strong> <span class="shown">' . esc_html( flipwork_naam( $k ) ) . '</span>, e-mail, telefoon en cv</div>';
	} else {
		$h .= '<div class="sees"><strong>' . esc_html( $b['naam'] ) . ' ziet nu:</strong> Naam ' . flipwork_redact() . '</div>';
	}
	if ( $nieuw ) {
		flipwork_popup_nodig( 'ja-maar' );
		$nonce = flipwork_nonce_field( 'flipwork_reageren_' . $o['id'] );
		$h    .= '<div class="answer">';
		$h    .= '<form method="post" data-ajax="vervang"><input type="hidden" name="flipwork_action" value="aanbod_reageren"><input type="hidden" name="aanbod_id" value="' . $o['id'] . '"><input type="hidden" name="keuze" value="ja">' . $nonce . '<button type="submit" class="btn btn--primary">Ja, deel mijn naam</button></form>';
		$h    .= '<button type="button" class="btn btn--ghost" data-open="ja-maar" data-vul="' . esc_attr( wp_json_encode( array( 'aanbod_id' => $o['id'] ) ) ) . '" data-tekst-vul="' . esc_attr( wp_json_encode( array( 'bedrijf' => $b['naam'], 'titel' => $o['functie'] . ( $o['standplaats'] ? ' · ' . $o['standplaats'] : '' ), 'salaris' => flipwork_range( $o['salaris_min'], $o['salaris_max'] ) ) ) ) . '">Ja, maar...</button>';
		$h    .= '<form method="post" data-ajax="vervang"><input type="hidden" name="flipwork_action" value="aanbod_reageren"><input type="hidden" name="aanbod_id" value="' . $o['id'] . '"><input type="hidden" name="keuze" value="nee">' . $nonce . '<button type="submit" class="btn btn--ghost">Nee, bedankt</button></form>';
		$h    .= '</div>';
		$h    .= '<p class="fine">' . esc_html( $a['k_uitleg'] ) . ' <span class="deadline">Reageer binnen ' . (int) get_option( 'flipwork_reactietermijn', 5 ) . ' dagen.</span></p>';
	} else {
		$teksten = array(
			'tegenvoorstel' => array( 'maar', 'Je voorwaarde is verstuurd. ' . $b['naam'] . ' past het aanbod aan, gaat akkoord of laat het vallen. Je naam blijft verborgen.' ),
			'geaccepteerd'  => array( 'ok', 'Je naam en contactgegevens zijn gedeeld met ' . $b['naam'] . '. Ze nemen binnen een paar dagen contact op.' ),
			'aangenomen'    => array( 'ok', 'Gefeliciteerd! ' . $b['naam'] . ' heeft gemeld dat je bent aangenomen.' ),
			'afgewezen'     => array( 'nee', 'Afgewezen. ' . $b['naam'] . ' kreeg een nette afwijzing en jij bleef anoniem.' ),
			'gestopt'       => array( 'nee', $b['naam'] . ' is gestopt met dit aanbod. Je bleef anoniem.' ),
		);
		if ( isset( $teksten[ $o['status'] ] ) ) {
			$h .= '<p class="offer-state ' . $teksten[ $o['status'] ][0] . '">' . esc_html( $teksten[ $o['status'] ][1] ) . '</p>';
		}
	}
	return $h . '</article>';
}

/** Een beantwoord aanbod, opengeklapt: bericht, data, contactpersoon (na een ja) en de volgende stap. */
function flipwork_aanbod_details_kandidaat( $o ) {
	$b  = flipwork_bedrijf( $o['bedrijf_id'] );
	$h  = '<div class="done-body stack-s">';
	$h .= '<dl class="kv"><dt>Functie</dt><dd>' . esc_html( $o['functie'] ) . '</dd><dt>Salaris</dt><dd>' . esc_html( flipwork_range( $o['salaris_min'], $o['salaris_max'] ) ) . ' per maand</dd>';
	if ( flipwork_aanbod_meta( $o ) ) {
		$h .= '<dt>Details</dt><dd>' . esc_html( flipwork_aanbod_meta( $o ) ) . '</dd>';
	}
	$h .= '<dt>Ontvangen</dt><dd>' . esc_html( date_i18n( 'j F Y', $o['datum'] ) ) . '</dd>';
	if ( $o['reactie_op'] ) {
		$h .= '<dt>Jij reageerde</dt><dd>' . esc_html( date_i18n( 'j F Y', strtotime( $o['reactie_op'] ) ) ) . '</dd>';
	}
	$h .= '</dl>';
	if ( $o['bericht'] ) {
		$h .= '<div><span class="lbl">Bericht van ' . esc_html( $b['naam'] ) . '</span><blockquote class="quote">' . nl2br( esc_html( flipwork_krul( $o['bericht'] ) ) ) . '</blockquote></div>';
	}
	if ( 'tegenvoorstel' === $o['status'] && $o['tegen']['bericht'] ) {
		$h .= '<div><span class="lbl">Jouw reactie</span><blockquote class="quote">' . nl2br( esc_html( flipwork_krul( $o['tegen']['bericht'] ) ) ) . '</blockquote></div>';
	}
	if ( in_array( $o['status'], array( 'geaccepteerd', 'aangenomen' ), true ) ) {
		$werkgever = get_userdata( $o['werkgever_id'] );
		$regels    = array_filter(
			array(
				$b['contactpersoon'] ? esc_html( $b['contactpersoon'] ) : '',
				$werkgever ? '<a href="mailto:' . esc_attr( $werkgever->user_email ) . '">' . esc_html( $werkgever->user_email ) . '</a>' : '',
				$b['telefoon'] ? '<a href="tel:' . esc_attr( preg_replace( '/[^\d+]/', '', $b['telefoon'] ) ) . '">' . esc_html( $b['telefoon'] ) . '</a>' : '',
				$b['website'] ? '<a href="' . esc_url( $b['website'] ) . '" target="_blank" rel="noopener">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $b['website'] ) ) ) . '</a>' : '',
			)
		);
		if ( $regels ) {
			$h .= '<div><span class="lbl">Contactpersoon bij ' . esc_html( $b['naam'] ) . '</span><p>' . implode( '<br>', $regels ) . '</p></div>';
		}
	}
	$stap = array(
		'tegenvoorstel' => $b['naam'] . ' kijkt naar je voorwaarde. Je krijgt een mail als ze het aanbod aanpassen, akkoord gaan of het laten vallen.',
		'geaccepteerd'  => $b['naam'] . ' heeft je naam en contactgegevens en neemt contact met je op om een eerste gesprek te plannen. Hoor je na een week niets, neem dan zelf contact op.',
		'aangenomen'    => 'Gefeliciteerd met je nieuwe baan. Wil je geen aanbiedingen meer, haal je profiel dan offline bij Mijn profiel.',
		'afgewezen'     => 'Je zei nee. ' . $b['naam'] . ' kreeg een nette afwijzing en weet niet wie je bent. Er is niets meer te doen.',
		'gestopt'       => $b['naam'] . ' is gestopt met dit aanbod. Je bleef anoniem. Er is niets meer te doen.',
	);
	if ( isset( $stap[ $o['status'] ] ) ) {
		$h .= '<div><span class="lbl">Volgende stap</span><p>' . esc_html( $stap[ $o['status'] ] ) . '</p></div>';
	}
	return $h . '</div>';
}

/** Na een aanname: vraag of het profiel offline mag (zolang de kandidaat nog niet koos). */
function flipwork_na_aanname_vraag( $kid, $k ) {
	$o = flipwork_kandidaat_aangenomen( $kid );
	if ( ! $o || ! $k['zichtbaar'] || (int) get_post_meta( $kid, 'na_aanname_gekozen', true ) >= (int) $o['aangenomen_op'] ) {
		return '';
	}
	$b     = flipwork_bedrijf( $o['bedrijf_id'] );
	$nonce = flipwork_nonce_field( 'flipwork_na_aanname' );
	$h     = '<div class="card stack-s na-aanname" role="status"><h2 class="h3">Gefeliciteerd met je nieuwe baan!</h2><p>' . esc_html( $b['naam'] ) . ' heeft gemeld dat je bent aangenomen als ' . esc_html( $o['functie'] ) . '. Je profiel staat nog online, dus bedrijven kunnen je nog een aanbod sturen. Zullen we het offline halen?</p><div class="row">';
	$h    .= '<form method="post"><input type="hidden" name="flipwork_action" value="na_aanname"><input type="hidden" name="keuze" value="offline">' . $nonce . '<button type="submit" class="btn btn--primary btn--small">Ja, haal mijn profiel offline</button></form>';
	$h    .= '<form method="post"><input type="hidden" name="flipwork_action" value="na_aanname"><input type="hidden" name="keuze" value="online">' . $nonce . '<button type="submit" class="btn btn--ghost btn--small">Nee, ik blijf open voor een aanbod</button></form>';
	return $h . '</div></div>';
}

function flipwork_render_overzicht_kandidaat( $a ) {
	$kid = flipwork_profile_id( 0, 'kandidaat' );
	if ( ! $kid && ! flipwork_in_editor() ) {
		$kid = flipwork_ensure_profile( get_current_user_id(), 'kandidaat' );
	}
	$k        = $kid ? flipwork_kandidaat( $kid ) : flipwork_kandidaat( 0 );
	$alle     = $kid ? flipwork_offers( array( 'kandidaat' => $kid ) ) : array();
	$nieuw    = array_values( array_filter( $alle, function ( $o ) {
		return 'verstuurd' === $o['status'];
	} ) );
	$klaar    = array_values( array_filter( $alle, function ( $o ) {
		return 'verstuurd' !== $o['status'];
	} ) );
	$naam     = $k['voornaam'] ? $k['voornaam'] : wp_get_current_user()->display_name;
	$c        = flipwork_compleet( $k );

	$h  = '<div class="wrap page flipwork-overzicht flipwork-overzicht-k">' . flipwork_melding_html();
	$h .= '<div class="hello"><h1>' . esc_html( str_replace( '{naam}', $naam, $a['k_kop'] ) ) . '</h1>';
	$h .= '<p class="lead">' . flipwork_tekst( str_replace( array( '{aantal}', '1 nieuwe aanbiedingen' ), array( (string) count( $nieuw ), '1 nieuw aanbod' ), $nieuw ? $a['k_tekst'] : $a['k_tekst_0'] ) ) . '</p>';
	if ( $k['beheer_verborgen'] ) {
		$h .= flipwork_notice( flipwork_beheer_melding_tekst( $k ), 'warn' );
	} elseif ( $kid && flipwork_na_aanname_vraag( $kid, $k ) ) {
		$h .= flipwork_na_aanname_vraag( $kid, $k );
	} elseif ( ! $k['zichtbaar'] ) {
		$h .= flipwork_notice( 'Je profiel staat nog niet online. <a href="' . esc_url( flipwork_page_url( 'profiel' ) . '#controleren' ) . '">Controleer en publiceer je profiel</a>, dan kunnen bedrijven je vinden.', 'info' );
	}
	$h .= '</div><div class="split">';

	$h .= '<section id="aanbiedingen" class="stack" aria-labelledby="aanbod-kop" data-tabs><div class="between"><h2 id="aanbod-kop">Aanbiedingen</h2>';
	$h .= '<div class="seg" role="tablist" aria-label="Aanbiedingen filteren"><button type="button" role="tab" id="tab-nieuw" aria-selected="true" aria-controls="paneel-nieuw">Nieuw (' . count( $nieuw ) . ')</button><button type="button" role="tab" id="tab-klaar" aria-selected="false" aria-controls="paneel-klaar" tabindex="-1">Beantwoord (' . count( $klaar ) . ')</button></div></div>';
	$h .= '<div id="paneel-nieuw" role="tabpanel" aria-labelledby="tab-nieuw" class="stack">';
	if ( $nieuw ) {
		foreach ( $nieuw as $o ) {
			$h .= flipwork_aanbod_kaart_kandidaat( $o, $a );
		}
	} else {
		$h .= '<div class="card empty"><h3>Nog geen nieuw aanbod</h3><p class="fine">Zodra een bedrijf je een aanbod stuurt, staat het hier en krijg je een mail.</p></div>';
	}
	$h .= '</div><div id="paneel-klaar" role="tabpanel" aria-labelledby="tab-klaar" class="stack" hidden>';
	if ( $klaar ) {
		$h .= '<ul class="card card--flush done-list">';
		foreach ( $klaar as $o ) {
			$tags = array(
				'tegenvoorstel' => '<span class="tag tag--accent">Tegenvoorstel gestuurd</span>',
				'geaccepteerd'  => '<span class="tag tag--ok">Ja, naam gedeeld</span>',
				'aangenomen'    => '<span class="tag tag--ok">Aangenomen</span>',
				'afgewezen'     => '<span class="tag">Afgewezen</span>',
				'gestopt'       => '<span class="tag">Gestopt door bedrijf</span>',
			);
			$h .= '<li id="aanbod-' . $o['id'] . '"><details class="done-item"><summary><span><strong>' . esc_html( get_the_title( $o['bedrijf_id'] ) ) . '</strong><br><span class="fine">' . esc_html( $o['functie'] . ( $o['standplaats'] ? ', ' . $o['standplaats'] : '' ) . ' · ' . flipwork_range( $o['salaris_min'], $o['salaris_max'] ) ) . '</span></span><span class="done-rechts">' . ( isset( $tags[ $o['status'] ] ) ? $tags[ $o['status'] ] : '' ) . '<span class="done-open" aria-hidden="true">' . flipwork_icon( 'chev', 16 ) . '</span></span></summary>' . flipwork_aanbod_details_kandidaat( $o ) . '</details></li>';
		}
		$h .= '</ul>';
	} else {
		$h .= '<div class="card empty"><p class="fine">Hier komen de aanbiedingen waarop je hebt gereageerd.</p></div>';
	}
	$h .= '</div></section>';

	// Zijkolom.
	$h .= '<aside class="side" aria-label="Je profiel in cijfers"><dl class="stats"><div><dt>keer bekeken deze week</dt><dd>' . (int) flipwork_aantal_bekeken( $kid ) . '</dd></div><div><dt>keer bewaard door bedrijven</dt><dd>' . (int) flipwork_aantal_bewaard_door( $kid ) . '</dd></div><div><dt>van je profiel ingevuld</dt><dd>' . (int) $c['procent'] . '%</dd></div></dl>';
	$h .= '<section class="card stack" aria-labelledby="profiel-kop"><div class="between"><h3 id="profiel-kop">Je profiel</h3><span class="fine">' . (int) $c['procent'] . '% compleet</span></div>';
	$h .= '<div class="bar" role="img" aria-label="' . (int) $c['procent'] . ' procent compleet"><i style="width:' . (int) $c['procent'] . '%"></i></div>';
	if ( $c['todo'] ) {
		$h .= '<ul class="todo">';
		foreach ( array_slice( $c['todo'], 0, 3 ) as $t ) {
			$h .= '<li><span>' . esc_html( $t[0] ) . '</span><a href="' . esc_url( flipwork_page_url( 'profiel' ) . '#' . $t[1] ) . '">Invullen</a></li>';
		}
		$h .= '</ul>';
	}
	$h .= '<a class="btn btn--ghost btn--small" href="' . esc_url( flipwork_page_url( 'profiel' ) ) . '">Profiel bekijken</a></section>';
	if ( $a['wie_keek'] && get_option( 'flipwork_wie_keek_mee', 1 ) ) {
		$wie = flipwork_wie_keek_mee( $kid );
		$h  .= '<section class="card stack" aria-labelledby="keek-kop"><h3 id="keek-kop">Wie keek mee</h3>';
		if ( $wie ) {
			$h .= '<ul class="watch">';
			foreach ( $wie as $w ) {
				$h .= '<li><span>' . esc_html( $w['tekst'] ) . '</span><span>' . esc_html( $w['wanneer'] ) . '</span></li>';
			}
			$h .= '</ul>';
		} else {
			$h .= '<p class="fine">Nog niemand. Zodra een bedrijf je profiel opent, zie je hier wat voor bedrijf het is.</p>';
		}
		$h .= '<p class="fine">Je ziet nooit de naam van het bedrijf, tenzij het je een aanbod stuurt.</p></section>';
	}
	return $h . '</aside></div></div>';
}

function flipwork_render_overzicht_werkgever( $a ) {
	$uid  = get_current_user_id();
	$bid  = flipwork_profile_id( $uid, 'bedrijf' );
	$b    = flipwork_bedrijf( $bid );
	$naam = $bid ? $b['naam'] : wp_get_current_user()->display_name;
	$alle = flipwork_offers( array( 'werkgever' => $uid ) );
	$per  = array( 'verstuurd' => array(), 'tegenvoorstel' => array(), 'geaccepteerd' => array(), 'afgewezen' => array(), 'gestopt' => array(), 'aangenomen' => array() );
	foreach ( $alle as $o ) {
		$per[ isset( $per[ $o['status'] ] ) ? $o['status'] : 'verstuurd' ][] = $o;
	}
	$bewaard = array_values( array_filter( flipwork_bewaard(), function ( $id ) {
		return 'kandidaat' === get_post_type( $id );
	} ) );
	$open    = array_values( array_filter( $alle, function ( $o ) {
		return ! in_array( $o['status'], array( 'afgewezen', 'gestopt' ), true );
	} ) );
	$weg     = array_values( array_filter( $alle, function ( $o ) {
		return in_array( $o['status'], array( 'afgewezen', 'gestopt' ), true );
	} ) );

	$h  = '<div class="wrap page flipwork-overzicht flipwork-overzicht-w">' . flipwork_melding_html();
	$h .= '<div class="hello"><h1>' . esc_html( str_replace( '{bedrijf}', $naam, $a['w_kop'] ) ) . '</h1><p class="lead">' . flipwork_tekst( $a['w_tekst'] ) . '</p>';
	if ( ! flipwork_can_search() ) {
		$h .= flipwork_notice( 'Je account wacht op goedkeuring. Je krijgt een mail zodra je kunt zoeken. Vul intussen je <a href="' . esc_url( flipwork_page_url( 'profiel' ) ) . '">bedrijfsprofiel</a> aan.', 'info' );
	} else {
		$h .= flipwork_cta( $a['w_knop'], flipwork_page_url( 'zoeken' ), 'search' );
	}
	$h .= '</div>';

	$h .= '<dl class="stats counter"><div><dt>aanbiedingen verstuurd</dt><dd>' . count( $alle ) . '</dd></div><div><dt>wacht op antwoord</dt><dd>' . count( $per['verstuurd'] ) . '</dd></div><div><dt>tegenvoorstel</dt><dd>' . count( $per['tegenvoorstel'] ) . '</dd></div><div><dt>keer ja gezegd</dt><dd>' . ( count( $per['geaccepteerd'] ) + count( $per['aangenomen'] ) ) . '</dd></div><div><dt>kandidaten bewaard</dt><dd>' . count( $bewaard ) . '</dd></div></dl>';

	// Verstuurd.
	$h .= '<section class="stack" id="verstuurd" aria-labelledby="h-verstuurd"><div class="between"><h2 id="h-verstuurd">Verstuurd <span class="count">(' . count( $open ) . ')</span></h2></div>';
	if ( $open ) {
		$h .= '<div class="rows"><div class="r r--head" aria-hidden="true"><span>Kandidaat</span><span>Aanbod</span><span>Verstuurd</span><span>Status</span></div>';
		foreach ( $open as $o ) {
			$h .= flipwork_aanbod_rij_werkgever( $o );
		}
		$h .= '</div>';
	} else {
		$h .= '<div class="card empty"><p class="fine">Je hebt nog geen aanbod verstuurd. <a href="' . esc_url( flipwork_page_url( 'zoeken' ) ) . '">Zoek kandidaten</a> en stuur een aanbod met salaris.</p></div>';
	}
	$h .= '</section>';

	// Bewaard.
	$h .= '<section class="stack" id="bewaard" aria-labelledby="h-bewaard"><div class="between"><h2 id="h-bewaard">Bewaard <span class="count">(' . count( $bewaard ) . ')</span></h2><span class="fine">Kandidaten waar je later op terugkomt</span></div>';
	if ( $bewaard ) {
		$h .= '<ul class="rows saved">';
		foreach ( $bewaard as $id ) {
			$k  = flipwork_kandidaat( $id );
			$h .= '<li><div><a href="' . esc_url( $k['url'] ) . '" class="strong-link">' . esc_html( $k['code'] ) . '</a><div class="sub fine">' . esc_html( implode( ', ', array_filter( array( $k['functietitel'], $k['ervaring_jaren'] ? $k['ervaring_jaren'] . ' jaar' : '', flipwork_regio_tekst( $k ) ) ) ) ) . '</div>';
			if ( $k['salaris_min'] ) {
				$h .= '<div class="mt-xs"><span class="salaris">' . esc_html( flipwork_salaris_band_tekst( $k['salaris_min'] ) ) . '</span></div>';
			}
			$h .= '</div><div class="row"><a class="btn btn--ghost btn--small" href="' . esc_url( $k['url'] ) . '">Bekijk profiel</a>' . ( $k['online'] ? flipwork_aanbod_knop( $k, 'Stuur aanbod' ) : '<span class="fine">Niet meer online</span>' ) . '</div></li>';
		}
		$h .= '</ul>';
	} else {
		$h .= '<div class="card empty"><p class="fine">Bewaar een kandidaat met het bladwijzertje, dan staat die hier.</p></div>';
	}
	$h .= '</section>';

	// Afgewezen en gestopt.
	if ( $weg ) {
		$h .= '<section class="stack" aria-labelledby="h-afgewezen"><div class="between"><h2 id="h-afgewezen">Afgewezen en gestopt <span class="count">(' . count( $weg ) . ')</span></h2><span class="fine">Een afwijzing is netjes en anoniem</span></div><div class="rows"><div class="r r--head" aria-hidden="true"><span>Kandidaat</span><span>Aanbod</span><span>Verstuurd</span><span>Status</span></div>';
		foreach ( $weg as $o ) {
			$h .= flipwork_aanbod_rij_werkgever( $o );
		}
		$h .= '</div></section>';
	}

	// Bedrijfsprofiel.
	$h .= '<section class="stack" id="bedrijfsprofiel" aria-labelledby="h-bedrijf"><div class="between"><h2 id="h-bedrijf">Bedrijfsprofiel</h2><span class="fine">Kandidaten zien dit bij elk aanbod</span></div><div class="bedrijf">';
	$h .= '<div class="card stack"><div class="row">' . flipwork_logo_html( $b, 'logo-blok' ) . '<div><strong class="strong-l">' . esc_html( $naam ) . '</strong><div class="fine">' . esc_html( $b['soort'] ) . '</div></div></div>';
	$h .= '<dl class="kv"><dt>Plaats</dt><dd>' . esc_html( $b['plaats'] ? $b['plaats'] : '–' ) . '</dd><dt>Website</dt><dd>' . esc_html( $b['website'] ? preg_replace( '#^https?://(www\.)?#', '', untrailingslashit( $b['website'] ) ) : '–' ) . '</dd><dt>Medewerkers</dt><dd>' . esc_html( $b['medewerkers'] ? $b['medewerkers'] : '–' ) . '</dd><dt>Account</dt><dd>' . ( $b['goedgekeurd'] || flipwork_can_search() ? '<span class="tag tag--ok">Goedgekeurd</span>' : '<span class="tag">Wacht op goedkeuring</span>' ) . '</dd></dl>';
	$h .= '<div><a class="btn btn--ghost btn--small" href="' . esc_url( flipwork_page_url( 'profiel' ) ) . '">Wijzig bedrijfsgegevens</a></div></div>';
	$h .= '<div class="card stack"><h3>Wie je zoekt</h3><p class="fine">Hierop berekenen we je matches.</p><dl class="kv">';
	$h .= '<dt>Vakgebied of functie</dt><dd>' . esc_html( implode( ', ', flipwork_term_lijst( $b['zoek_specialisme'], 'specialisme' ) ) ?: '–' ) . '</dd>';
	$h .= '<dt>Vaardigheden</dt><dd>' . esc_html( implode( ', ', flipwork_term_lijst( $b['zoek_tools'], 'vaardigheid' ) ) ?: '–' ) . '</dd>';
	$h .= '<dt>Salarisbudget</dt><dd>' . ( $b['zoek_salaris_max'] ? '<span class="salaris">' . esc_html( flipwork_range( $b['zoek_salaris_min'], $b['zoek_salaris_max'] ) ) . '</span>' : '–' ) . '</dd>';
	$h .= '<dt>Regio</dt><dd>' . esc_html( implode( ', ', array_filter( array( implode( ', ', flipwork_term_lijst( $b['zoek_provincie'], 'provincie' ) ), strtolower( flipwork_werkplek_tekst( $b['zoek_werkplek'] ) ) ) ) ) ?: '–' ) . '</dd>';
	$h .= '<dt>Uren</dt><dd>' . esc_html( $b['zoek_uren'] ? $b['zoek_uren'] : '–' ) . '</dd></dl>';
	$h .= '<div><a class="btn btn--ghost btn--small" href="' . esc_url( flipwork_page_url( 'profiel' ) . '#wie-je-zoekt' ) . '">Wijzig voorkeuren</a></div></div>';
	return $h . '</div></section></div>';
}

/** Pop-up "Kandidaat aangenomen melden": wie, welk aanbod, de kosten en een vinkje ter bevestiging. */
function flipwork_aanname_dialoog( $o, $k ) {
	$id = 'aanname-' . $o['id'];
	$h  = '<dialog class="modal" id="' . $id . '" aria-labelledby="' . $id . '-kop">';
	$h .= '<form method="post" data-ajax novalidate><input type="hidden" name="flipwork_action" value="aanbod_aangenomen"><input type="hidden" name="aanbod_id" value="' . (int) $o['id'] . '">' . flipwork_nonce_field( 'flipwork_aangenomen_' . $o['id'] );
	$h .= '<div class="modal-head"><div class="stack-s"><h2 id="' . $id . '-kop">Kandidaat aangenomen melden</h2><p class="fine">' . esc_html( flipwork_naam( $k ) ? flipwork_naam( $k ) : $k['code'] ) . ' · ' . esc_html( $o['functie'] ) . ' · ' . esc_html( flipwork_range( $o['salaris_min'], $o['salaris_max'] ) ) . ' per maand</p></div><button type="button" class="modal-close" data-close aria-label="Sluiten">×</button></div>';
	$h .= '<div class="modal-body">' . flipwork_fouten_html( 'aangenomen' );
	$h .= '<div class="note note--kosten"><strong>Kosten</strong> ' . esc_html( flipwork_kosten_tekst( 'aanname' ) ) . '</div>';
	$h .= '<p>Meld alleen een aanname als jullie het eens zijn over de baan. De kandidaat krijgt daarna de vraag of het profiel offline mag.</p>';
	$h .= '<label class="check-label"><input type="checkbox" name="bevestig" value="1" required> Ik bevestig dat we deze kandidaat hebben aangenomen' . ( 'gratis' === flipwork_tarief() ? '' : ', en ga akkoord met de kosten hierboven' ) . '.</label>';
	$h .= '</div><div class="modal-foot"><div class="push"><button type="button" class="btn btn--ghost" data-close>Annuleren</button><button type="submit" class="btn btn--primary">Aanname melden</button></div></div></form>';
	$h .= '<div class="modal-done" data-klaar hidden>' . flipwork_ok_dot() . '<h2 tabindex="-1">Aanname gemeld</h2><p>' . esc_html( flipwork_kosten_tekst( 'gemeld' ) ) . '</p><button type="button" class="btn btn--primary" data-close>Sluiten</button></div>';
	return $h . '</dialog>';
}

/** Het volledige aanbod om terug te lezen, met de geschiedenis (werkgever). */
function flipwork_aanbod_details_werkgever( $o ) {
	$h = '<details class="aanbod-details"><summary>Bekijk het volledige aanbod</summary><div class="inner stack-s">';
	$h .= '<dl class="kv"><dt>Functie</dt><dd>' . esc_html( $o['functie'] ) . '</dd><dt>Salaris</dt><dd>' . esc_html( flipwork_range( $o['salaris_min'], $o['salaris_max'] ) ) . ' per maand</dd>';
	if ( flipwork_aanbod_meta( $o ) ) {
		$h .= '<dt>Details</dt><dd>' . esc_html( flipwork_aanbod_meta( $o ) ) . '</dd>';
	}
	$h .= '<dt>Verstuurd</dt><dd>' . esc_html( date_i18n( 'j F Y', $o['datum'] ) ) . '</dd></dl>';
	if ( $o['bericht'] ) {
		$h .= '<div><span class="lbl">Je bericht</span><blockquote class="quote">' . nl2br( esc_html( flipwork_krul( $o['bericht'] ) ) ) . '</blockquote></div>';
	}
	$h .= flipwork_aanbod_historie_html( $o );
	return $h . '</div></details>';
}

/** De geschiedenis van een aanbod als lijstje met datums. */
function flipwork_aanbod_historie_html( $o ) {
	$log = flipwork_list( $o['id'], 'historie' );
	if ( ! $log ) {
		return '';
	}
	$h = '<div><span class="lbl">Verloop</span><ol class="historie">';
	foreach ( $log as $r ) {
		$tekst = isset( $r['tekst'] ) ? (string) $r['tekst'] : '';
		$tekst = preg_replace( '/ en bevestigt de kosten:.*$/', '', $tekst );
		$h    .= '<li><span class="fine">' . esc_html( date_i18n( 'j M Y', (int) $r['t'] ) ) . '</span> ' . esc_html( $tekst ) . '</li>';
	}
	return $h . '</ol></div>';
}

function flipwork_aanbod_rij_werkgever( $o ) {
	$k   = flipwork_kandidaat( $o['kandidaat_id'] );
	$h   = '<div class="r" id="aanbod-' . $o['id'] . '"><div><a href="' . esc_url( $k['url'] ) . '" class="strong-link">' . esc_html( $k['code'] ) . '</a><div class="sub">' . esc_html( $k['functietitel'] ) . '</div>';
	if ( in_array( $o['status'], array( 'geaccepteerd', 'aangenomen' ), true ) ) {
		$contact = array_filter( array( $k['email'], $k['telefoon'] ) );
		$h      .= '<div class="contact"><strong>' . esc_html( flipwork_naam( $k ) ) . '</strong><div class="sub">' . esc_html( implode( ' · ', $contact ) ) . '</div>';
		if ( flipwork_cv_url( $k['id'] ) ) {
			$h .= '<a href="' . esc_url( flipwork_cv_url( $k['id'] ) ) . '">Download cv</a>';
		}
		$h .= '</div>';
	}
	if ( in_array( $o['status'], array( 'afgewezen', 'gestopt' ), true ) ) {
		$h .= '<div class="sub mt-xs">De kandidaat bleef anoniem.</div>';
	}
	$h .= '</div><div><span class="lbl">Aanbod</span>' . esc_html( flipwork_range( $o['salaris_min'], $o['salaris_max'] ) ) . ' per maand<div class="sub">' . esc_html( $o['functie'] ) . '</div></div>';
	$h .= '<div class="sub"><span class="lbl">Verstuurd</span>' . esc_html( flipwork_geleden( $o['datum'] ) ) . '</div>';
	$h .= '<div class="stack-s status-cel">' . flipwork_status_tag( $o['status'], $o['akkoord'] );
	if ( 'geaccepteerd' === $o['status'] ) {
		$h .= '<button type="button" class="link-btn" data-open="aanname-' . $o['id'] . '">Kandidaat aangenomen melden</button>' . flipwork_aanname_dialoog( $o, $k );
	}
	$h .= '</div></div>';
	$h .= flipwork_aanbod_details_werkgever( $o );

	if ( 'tegenvoorstel' === $o['status'] ) {
		$t     = $o['tegen'];
		$wens  = array();
		foreach ( $t['voorwaarden'] as $v ) {
			if ( 'salaris' !== $v && 'anders' !== $v ) {
				$wens[] = flipwork_label( 'voorwaarden', $v );
			}
		}
		if ( $t['anders'] ) {
			$wens[] = $t['anders'];
		}
		if ( $t['wens'] ) {
			$wens[] = $t['wens'];
		}
		$nonce = flipwork_nonce_field( 'flipwork_tegen_' . $o['id'] );
		$h    .= '<div class="reply" data-ajax-doel><div class="inner"><div class="row"><strong>Reactie van ' . esc_html( $k['code'] ) . '</strong><span class="tag tag--accent">Ja, maar</span></div>';
		if ( $t['bericht'] ) {
			$h .= '<blockquote>' . nl2br( esc_html( flipwork_krul( $t['bericht'] ) ) ) . '</blockquote>';
		}
		$h .= '<div class="row">';
		if ( $t['min'] ) {
			$h .= '<span class="fine">Gevraagd salaris</span><span class="salaris">' . esc_html( flipwork_range( $t['min'], $t['max'] ) ) . '</span>';
		}
		foreach ( array_unique( $wens ) as $w ) {
			$h .= '<span class="tool">' . esc_html( $w ) . '</span>';
		}
		$h .= '</div><div class="row">' . flipwork_aanbod_knop( $k, 'Pas aanbod aan', 'btn btn--primary btn--small', $o );
		$h .= '<form method="post" data-ajax="vervang"><input type="hidden" name="flipwork_action" value="tegen_reactie"><input type="hidden" name="aanbod_id" value="' . $o['id'] . '"><input type="hidden" name="keuze" value="akkoord">' . $nonce . '<button type="submit" class="btn btn--ghost btn--small">Ga akkoord</button></form>';
		$h .= '<form method="post" data-ajax="vervang"><input type="hidden" name="flipwork_action" value="tegen_reactie"><input type="hidden" name="aanbod_id" value="' . $o['id'] . '"><input type="hidden" name="keuze" value="vallen">' . $nonce . '<button type="submit" class="btn btn--ghost btn--small">Laat vallen</button></form>';
		$h .= '</div><p class="fine">De naam van de kandidaat blijft verborgen tot er ja is gezegd.</p></div></div>';
	}
	return $h;
}

/* =========================================================================
 * Mijn profiel (kandidaat: vijf stappen, werkgever: bedrijfsprofiel)
 * ========================================================================= */

flipwork_blok(
	'mijn-profiel',
	array(
		'titel'        => 'Mijn profiel',
		'beschrijving' => 'Kandidaten maken hun profiel in vijf stappen met een live voorbeeld. Werkgevers vullen hier hun bedrijfsprofiel en "Wie je zoekt" in.',
		'icoon'        => 'id',
		'stijl'        => 'flipwork-app',
		'script'       => 'flipwork-app',
		'velden'       => array(
			'stap1_kop'  => array( 'type' => 'text', 'label' => 'Stap 1: kop', 'groep' => 'Kandidaat', 'standaard' => 'Wie ben je?' ),
			'stap1_lead' => array( 'type' => 'textarea', 'label' => 'Stap 1: tekst', 'groep' => 'Kandidaat', 'standaard' => 'Bij elk veld staat wie het ziet. Na jouw ja blijft verborgen tot jij ja zegt op een aanbod.' ),
			'stap2_kop'  => array( 'type' => 'text', 'label' => 'Stap 2: kop', 'groep' => 'Kandidaat', 'standaard' => 'Waar heb je gewerkt?' ),
			'stap2_lead' => array( 'type' => 'textarea', 'label' => 'Stap 2: tekst', 'groep' => 'Kandidaat', 'standaard' => 'De nieuwste bovenaan. Namen van werkgevers blijven verborgen tot jij ja zegt.' ),
			'stap3_kop'  => array( 'type' => 'text', 'label' => 'Stap 3: kop', 'groep' => 'Kandidaat', 'standaard' => 'Laat zien wat je hebt gedaan' ),
			'stap3_lead' => array( 'type' => 'textarea', 'label' => 'Stap 3: tekst', 'groep' => 'Kandidaat', 'standaard' => 'Een tuin die je aanlegde, een website die je bouwde, een jaarafsluiting die je deed. Beschrijf kort wat je deed. Heeft het iets meetbaars opgeleverd, dan kun je dat erbij zetten, maar het hoeft niet. Projectnamen en klanten blijven verborgen.' ),
			'stap4_kop'  => array( 'type' => 'text', 'label' => 'Stap 4: kop', 'groep' => 'Kandidaat', 'standaard' => 'Wat zoek je?' ),
			'stap4_lead' => array( 'type' => 'textarea', 'label' => 'Stap 4: tekst', 'groep' => 'Kandidaat', 'standaard' => 'Hierop worden je matches berekend. Bedrijven zien een bandbreedte rond je salariswens, nooit het exacte bedrag.' ),
			'stap5_kop'  => array( 'type' => 'text', 'label' => 'Stap 5: kop', 'groep' => 'Kandidaat', 'standaard' => 'Controleren en publiceren' ),
			'stap5_lead' => array( 'type' => 'textarea', 'label' => 'Stap 5: tekst', 'groep' => 'Kandidaat', 'standaard' => 'Rechts zie je precies wat bedrijven zien. Klopt alles? Dan zet je je profiel online.' ),
			'w_kop'      => array( 'type' => 'text', 'label' => 'Kop', 'groep' => 'Werkgever', 'standaard' => 'Bedrijfsprofiel' ),
			'w_lead'     => array( 'type' => 'textarea', 'label' => 'Tekst', 'groep' => 'Werkgever', 'standaard' => 'Kandidaten zien je bedrijfsgegevens bij elk aanbod. Met "Wie je zoekt" berekenen we het matchpercentage.' ),
		),
		'render'       => 'flipwork_render_mijn_profiel',
	)
);

function flipwork_render_mijn_profiel( $a ) {
	$rol = flipwork_rol();
	if ( 'bezoeker' === $rol ) {
		return '<div class="wrap page"><div class="card stack"><h1>Log in om je profiel te zien</h1><div>' . flipwork_cta( 'Inloggen', flipwork_page_url( 'inloggen' ), 'arrow' ) . '</div></div></div>';
	}
	return 'kandidaat' === $rol ? flipwork_template( 'mijn-profiel', array( 'a' => $a ) ) : flipwork_template( 'bedrijfsprofiel', array( 'a' => $a ) );
}

/* =========================================================================
 * Kandidaten zoeken
 * ========================================================================= */

flipwork_blok(
	'zoeken',
	array(
		'titel'        => 'Kandidaten zoeken',
		'beschrijving' => 'Zoeken en filteren in anonieme profielen, gesorteerd op matchpercentage, met de pop-up Aanbod sturen.',
		'icoon'        => 'search',
		'stijl'        => 'flipwork-app',
		'script'       => 'flipwork-app',
		'velden'       => array(
			'kop'       => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => 'Kandidaten zoeken' ),
			'lead'      => array( 'type' => 'textarea', 'label' => 'Tekst', 'standaard' => 'Anonieme profielen van vakmensen uit elke branche. Je ziet ervaring, vaardigheden, projecten en salarisindicatie. De naam komt pas als de kandidaat ja zegt op jouw aanbod.' ),
			'gesloten'  => array( 'type' => 'textarea', 'label' => 'Tekst voor wie (nog) niet mag zoeken', 'standaard' => 'Zoeken in profielen kan alleen met een goedgekeurd werkgeversaccount. Maak gratis een account, dan controleren we je bedrijf.' ),
		),
		'render'       => function ( $a ) {
			return flipwork_template( 'zoeken', array( 'a' => $a ) );
		},
	)
);

/** "Waarom 72%?": wat wel en niet past, om open te klappen. */
function flipwork_match_uitleg_html( $match ) {
	if ( empty( $match['ingevuld'] ) || empty( $match['redenen'] ) ) {
		return '';
	}
	$h = '<details class="match-uitleg"><summary>Waarom ' . (int) $match['procent'] . '%?</summary><ul class="why">';
	foreach ( $match['redenen'] as $r ) {
		$h .= '<li' . ( $r[1] ? '' : ' class="mis"' ) . '><span class="visually-hidden">' . ( $r[1] ? 'Past: ' : 'Past niet: ' ) . '</span>' . esc_html( $r[0] ) . '</li>';
	}
	return $h . '</ul><p class="fine">Berekend op "Wie je zoekt" in je bedrijfsprofiel.</p></details>';
}

/** Een kaart in de zoekresultaten. */
function flipwork_kandidaat_kaart( $k ) {
	$t  = 't-' . $k['id'];
	$h  = '<article class="card cand" aria-labelledby="' . $t . '"><div class="stack-s cand-main">';
	$status = flipwork_kandidaat_aangenomen( $k['id'] ) ? '<span class="tag tag--warn">Aangenomen via Flipwork</span>' : '<span class="tag ' . ( 'actief' === $k['zoekstatus'] ? 'tag--ok' : 'tag--accent' ) . '">' . esc_html( flipwork_label( 'zoekstatus', $k['zoekstatus'] ) ) . '</span>';
	$h .= '<div class="row"><strong>' . esc_html( $k['code'] ) . '</strong>' . flipwork_match_tag( $k['match'] ) . $status . '</div>';
	$h .= '<h2 id="' . $t . '"><a href="' . esc_url( $k['url'] ) . '">' . esc_html( $k['functietitel'] ) . '</a></h2>';
	$meta = array_filter( array( flipwork_vak_tekst( $k ), $k['ervaring_jaren'] ? $k['ervaring_jaren'] . ' jaar ervaring' : '', flipwork_regio_tekst( $k ), flipwork_werkplek_tekst( $k['werkplekken'] ), flipwork_label( 'beschikbaarheid', $k['beschikbaarheid'] ) ) );
	$h .= '<div class="meta"><span>' . implode( '</span><span>', array_map( 'esc_html', $meta ) ) . '</span></div>';
	$h .= flipwork_tools_html( array_slice( $k['tools'], 0, 6 ) );
	$h .= flipwork_match_uitleg_html( $k['match'] );
	$h .= '<div class="hidden-row">' . ( $k['projecten'] ? '<span>' . count( $k['projecten'] ) . ' ' . ( 1 === count( $k['projecten'] ) ? 'project' : 'projecten' ) . ' in portfolio</span>' : '' ) . '<span>Naam ' . flipwork_redact( 's' ) . '</span><span>Werkgevers ' . flipwork_redact() . '</span></div>';
	$h .= '</div><div class="right"><div>' . ( $k['salaris_min'] ? '<div class="fine">Salarisindicatie</div><span class="salaris salaris--l">' . esc_html( flipwork_salaris_band_tekst( $k['salaris_min'] ) ) . '</span>' : '' ) . '</div>';
	$h .= '<div class="acts">' . flipwork_bewaar_knop( $k['id'] ) . '<a class="btn btn--ghost btn--small" href="' . esc_url( $k['url'] ) . '">Bekijk profiel</a>' . flipwork_aanbod_knop( $k ) . '</div></div>';
	return $h . '</article>';
}

/* =========================================================================
 * Kandidaatprofiel
 * ========================================================================= */

flipwork_blok(
	'kandidaat',
	array(
		'titel'        => 'Kandidaatprofiel',
		'beschrijving' => 'Het profiel van één kandidaat: publiek, of met naam en contact na een ja. Staat in het sjabloon "Kandidaat".',
		'icoon'        => 'businessperson',
		'stijl'        => 'flipwork-app',
		'script'       => 'flipwork-app',
		'multiple'     => false,
		'leeg'         => 'dit blok toont het profiel van de kandidaat die je opent',
		'velden'       => array(
			'terug'      => array( 'type' => 'text', 'label' => 'Terug-link', 'standaard' => '← Terug naar resultaten' ),
			'uitleg_pub' => array( 'type' => 'textarea', 'label' => 'Uitleg bij het publieke profiel', 'standaard' => 'Publieke weergave. Dit zien bedrijven. De zwarte balken zijn namen die verborgen blijven tot de kandidaat ja zegt.' ),
			'uitleg_ja'  => array( 'type' => 'textarea', 'label' => 'Uitleg na een ja', 'standaard' => 'De kandidaat heeft jouw aanbod geaccepteerd. Wat eerst verborgen was, is nu zichtbaar voor jouw bedrijf, in blauw.' ),
		),
		'render'       => function ( $a ) {
			$id = get_the_ID();
			if ( 'kandidaat' !== get_post_type( $id ) ) {
				if ( ! flipwork_in_editor() ) {
					return '';
				}
				$ids = flipwork_zichtbare_ids();
				$id  = $ids ? $ids[0] : 0;
				if ( ! $id ) {
					return '';
				}
			}
			return flipwork_template( 'kandidaat', array( 'a' => $a, 'k' => flipwork_kandidaat( $id ) ) );
		},
	)
);
