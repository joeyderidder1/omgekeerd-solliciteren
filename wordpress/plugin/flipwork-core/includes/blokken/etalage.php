<?php
/**
 * Twee etalageblokken: een boog met anonieme kandidaatkaarten die meedraait als je scrolt,
 * en een sectie met quotes en foto's. Alle teksten, kaarten en foto's pas je aan in de editor.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Kandidaten in een boog ---------- */

flipwork_blok(
	'kandidaten-boog',
	array(
		'titel'        => 'Kandidaten in een boog',
		'beschrijving' => 'Anonieme kandidaatkaarten in een boog die meedraait als je scrolt, met een kop en knop in het midden. De kaarten hebben dezelfde stijl als de voorbeeldkaart in de hero.',
		'icoon'        => 'groups',
		'stijl'        => 'flipwork-home',
		'script'       => 'flipwork-home',
		'achtergrond'  => 'standaard',
		'velden'       => array(
			'label'   => array( 'type' => 'text', 'label' => 'Label boven de kop', 'standaard' => 'Ontdek wie er klaarstaat' ),
			'kop'     => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => 'Talent dat op jouw *aanbod wacht.*', 'help' => 'Woorden tussen *sterretjes* worden grijs.' ),
			'lead'    => array( 'type' => 'textarea', 'label' => 'Tekst', 'standaard' => 'Zo ziet een profiel eruit: ervaring, vaardigheden en een salarisindicatie. De naam blijft verborgen tot de kandidaat ja zegt.' ),
			'knop'    => array( 'type' => 'text', 'label' => 'Knop', 'standaard' => 'Bekijk alle profielen' ),
			'knop_link' => array( 'type' => 'link', 'label' => 'Link van de knop', 'standaard' => 'pagina:zoeken' ),
			'draaien' => array( 'type' => 'toggle', 'label' => 'Kaarten draaien mee als je scrolt', 'standaard' => true, 'help' => 'Uit: de kaarten staan stil. Bij "minder beweging" in de instellingen van de bezoeker staan ze altijd stil.' ),
			'kaarten' => array(
				'type'      => 'lijst',
				'label'     => 'Kaarten',
				'velden'    => array(
					'code'     => array( 'type' => 'text', 'label' => 'Code' ),
					'functie'  => array( 'type' => 'text', 'label' => 'Functie' ),
					'ervaring' => array( 'type' => 'text', 'label' => 'Ervaring' ),
					'regio'    => array( 'type' => 'text', 'label' => 'Regio' ),
					'salaris'  => array( 'type' => 'text', 'label' => 'Salaris' ),
					'tools'    => array( 'type' => 'text', 'label' => 'Vaardigheden (met komma\'s, maximaal drie)' ),
				),
				'standaard' => array(
					array( 'code' => 'K-2041', 'functie' => 'Allround hovenier', 'ervaring' => '7 jaar', 'regio' => 'Utrecht', 'salaris' => '€2.500–3.250', 'tools' => 'Bestrating, Snoeien, Rijbewijs BE' ),
					array( 'code' => 'K-2057', 'functie' => 'Webdesigner', 'ervaring' => '5 jaar', 'regio' => 'Rotterdam', 'salaris' => '€3.250–4.000', 'tools' => 'Figma, WordPress' ),
					array( 'code' => 'K-2063', 'functie' => 'Accountant', 'ervaring' => '9 jaar', 'regio' => 'Gelderland', 'salaris' => '€4.250–5.000', 'tools' => 'Exact Online, RA of AA' ),
					array( 'code' => 'K-2078', 'functie' => 'Elektricien', 'ervaring' => '6 jaar', 'regio' => 'Amsterdam', 'salaris' => '€2.750–3.500', 'tools' => 'NEN 3140, VCA' ),
					array( 'code' => 'K-2082', 'functie' => 'Verpleegkundige', 'ervaring' => '4 jaar', 'regio' => 'Brabant', 'salaris' => '€3.000–3.750', 'tools' => 'BIG-registratie, Ouderenzorg' ),
					array( 'code' => 'K-2090', 'functie' => 'Performance marketeer', 'ervaring' => '6 jaar', 'regio' => 'Remote', 'salaris' => '€3.750–4.500', 'tools' => 'Google Ads, GA4' ),
					array( 'code' => 'K-2104', 'functie' => 'Chauffeur CE', 'ervaring' => '11 jaar', 'regio' => 'Den Haag', 'salaris' => '€2.500–3.250', 'tools' => 'Rijbewijs CE, Code 95' ),
					array( 'code' => 'K-2115', 'functie' => 'Boekhouder', 'ervaring' => '3 jaar', 'regio' => 'Groningen', 'salaris' => '€2.500–3.250', 'tools' => 'Twinfield, Btw-aangiftes' ),
					array( 'code' => 'K-2121', 'functie' => 'Kok', 'ervaring' => '8 jaar', 'regio' => 'Utrecht', 'salaris' => '€2.500–3.250', 'tools' => 'HACCP, À la carte koken' ),
					array( 'code' => 'K-2136', 'functie' => 'Front-end developer', 'ervaring' => '5 jaar', 'regio' => 'Eindhoven', 'salaris' => '€3.750–4.500', 'tools' => 'React, JavaScript' ),
				),
			),
			'voetnoot' => array( 'type' => 'text', 'label' => 'Kleine tekst onderaan', 'standaard' => 'Voorbeeldkaarten met fictieve gegevens.' ),
		),
		'render'       => 'flipwork_render_boog',
	)
);

/** Eén kaart in de boog: dezelfde opbouw als de voorbeeldkaart in de hero, zonder beeld. */
function flipwork_boog_kaart( $k, $o ) {
	$k     = wp_parse_args( $k, array( 'code' => '', 'functie' => '', 'ervaring' => '', 'regio' => '', 'salaris' => '', 'tools' => '' ) );
	$tools = array_slice( array_filter( array_map( 'trim', explode( ',', (string) $k['tools'] ) ) ), 0, 3 );
	$h     = '<li class="boog-kaart' . ( abs( $o ) > 4 ? ' is-weg' : '' ) . '" style="--o:' . $o . '">';
	$h    .= '<div class="between fine"><strong class="ink">' . esc_html( $k['code'] ) . '</strong><span>Anoniem</span></div>';
	$h    .= '<div class="t">' . esc_html( $k['functie'] ) . '</div>';
	if ( $k['salaris'] ) {
		$h .= '<p class="bk-salaris"><span class="salaris">' . esc_html( $k['salaris'] ) . '</span> <span class="fine">p/m</span></p>';
	}
	$h .= '<dl class="kv">';
	if ( $k['ervaring'] ) {
		$h .= '<dt>Ervaring</dt><dd>' . esc_html( $k['ervaring'] ) . '</dd>';
	}
	if ( $k['regio'] ) {
		$h .= '<dt>Regio</dt><dd>' . esc_html( $k['regio'] ) . '</dd>';
	}
	$h .= '<dt>Naam</dt><dd>' . flipwork_redact( 's', 'naam verborgen' ) . '</dd></dl>';
	$h .= flipwork_tools_html( $tools );
	return $h . '</li>';
}

function flipwork_render_boog( $a ) {
	$kaarten = array_values(
		array_filter(
			(array) $a['kaarten'],
			function ( $k ) {
				return ! empty( $k['functie'] );
			}
		)
	);
	$id = flipwork_uid( 'h-boog' );
	$n  = count( $kaarten );
	$h  = '<section class="sec boog' . flipwork_achtergrond_klasse( $a ) . '"' . flipwork_anker_attr( $a ) . ' aria-labelledby="' . $id . '" data-boog' . ( $a['draaien'] ? ' data-boog-scroll' : '' ) . '>';
	$h .= '<div class="boog-ring" aria-hidden="true"></div>';
	if ( $n ) {
		$h .= '<ul class="boog-baan" aria-label="Voorbeelden van anonieme profielen">';
		$midden = (int) floor( ( $n - 1 ) / 2 );
		foreach ( $kaarten as $i => $k ) {
			$h .= flipwork_boog_kaart( $k, $i - $midden );
		}
		$h .= '</ul>';
	}
	$h .= '<div class="wrap boog-midden">';
	$h .= flipwork_eyebrow( $a['label'] );
	$h .= '<h2 id="' . esc_attr( $id ) . '" class="big-h">' . flipwork_tekst( $a['kop'] ) . '</h2>';
	if ( $a['lead'] ) {
		$h .= '<p class="lead">' . flipwork_tekst( $a['lead'] ) . '</p>';
	}
	$h .= '<div class="boog-acties">' . flipwork_cta( $a['knop'], flipwork_link( $a['knop_link'] ), 'search' ) . '</div>';
	if ( $a['voetnoot'] ) {
		$h .= '<p class="fine boog-voet">' . esc_html( $a['voetnoot'] ) . '</p>';
	}
	return $h . '</div></section>';
}

/* ---------- Quotes met foto's ---------- */

flipwork_blok(
	'quotes',
	array(
		'titel'        => 'Quotes met foto\'s',
		'beschrijving' => 'Ervaringen van kandidaten en werkgevers, met een stapel foto\'s die meebeweegt. Wissel met de pijltjes.',
		'icoon'        => 'format-quote',
		'stijl'        => 'flipwork-home',
		'script'       => 'flipwork-home',
		'achtergrond'  => 'geel',
		'velden'       => array(
			'label'  => array( 'type' => 'text', 'label' => 'Label boven de kop', 'standaard' => 'Ervaringen' ),
			'kop'    => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => 'Zo voelt het *als zij jou vinden.*', 'help' => 'Woorden tussen *sterretjes* worden zachter.' ),
			'quotes' => array(
				'type'      => 'lijst',
				'label'     => 'Quotes',
				'velden'    => array(
					'tekst' => array( 'type' => 'textarea', 'label' => 'Quote' ),
					'naam'  => array( 'type' => 'text', 'label' => 'Naam' ),
					'rol'   => array( 'type' => 'text', 'label' => 'Functie of bedrijf' ),
					'foto'  => array( 'type' => 'image', 'label' => 'Foto' ),
				),
				'standaard' => array(
					array( 'tekst' => 'Binnen een week had ik twee aanbiedingen, allebei met salaris erbij. Ik hoefde geen enkele brief te schrijven.', 'naam' => 'Lotte', 'rol' => 'Hovenier, Utrecht', 'foto' => flipwork_img( 'werken-laptop.jpg', 'Iemand werkt aan een laptop' ) ),
					array( 'tekst' => 'We zochten maanden via vacatures. Hier zagen we meteen wat iemand kan, en na één aanbod zat de nieuwe collega aan tafel.', 'naam' => 'Mark', 'rol' => 'Eigenaar van een installatiebedrijf', 'foto' => flipwork_img( 'overleg.jpg', 'Twee collega\'s in overleg' ) ),
					array( 'tekst' => 'Mijn huidige werkgever kan mijn profiel niet zien. Daardoor durfde ik eindelijk rond te kijken.', 'naam' => 'Yara', 'rol' => 'Accountant, Arnhem', 'foto' => flipwork_img( 'telefoon-laptop.jpg', 'Een telefoon en laptop op een bureau' ) ),
					array( 'tekst' => 'Ik koos op ervaring en vakmanschap, niet op een cv-foto. Dat voelt eerlijker voor iedereen.', 'naam' => 'Daan', 'rol' => 'Bedrijfsleider van een webbureau', 'foto' => flipwork_img( 'marketing-analyse.jpg', 'Iemand wijst naar cijfers op een tablet' ) ),
				),
			),
			'voetnoot' => array( 'type' => 'text', 'label' => 'Kleine tekst onderaan', 'standaard' => 'Voorbeeldquotes met fictieve namen.' ),
		),
		'render'       => 'flipwork_render_quotes',
	)
);

function flipwork_render_quotes( $a ) {
	$quotes = array_values(
		array_filter(
			(array) $a['quotes'],
			function ( $q ) {
				return ! empty( $q['tekst'] );
			}
		)
	);
	if ( ! $quotes ) {
		return '';
	}
	$id = flipwork_uid( 'h-quotes' );
	$h  = '<section class="sec quotes' . flipwork_achtergrond_klasse( $a ) . '"' . flipwork_anker_attr( $a ) . ' aria-labelledby="' . $id . '" data-quotes><div class="wrap quotes-grid">';

	$h .= '<div class="q-fotos" aria-hidden="true">';
	foreach ( $quotes as $i => $q ) {
		if ( ! empty( $q['foto']['url'] ) ) {
			$h .= '<figure class="q-foto" data-q-foto="' . $i . '" style="--i:' . $i . '">' . flipwork_beeld( $q['foto'], array( 'loading' => 'lazy', 'alt' => '' ) ) . '</figure>';
		}
	}
	$h .= '</div>';

	$h .= '<div class="q-tekst">';
	$h .= flipwork_eyebrow( $a['label'] );
	$h .= '<h2 id="' . esc_attr( $id ) . '" class="q-kop">' . flipwork_tekst( $a['kop'] ) . '</h2>';
	$h .= '<div class="q-lijst" aria-live="polite">';
	foreach ( $quotes as $i => $q ) {
		$q    = wp_parse_args( $q, array( 'tekst' => '', 'naam' => '', 'rol' => '' ) );
		$init = function_exists( 'mb_substr' ) ? mb_strtoupper( mb_substr( trim( $q['naam'] ), 0, 1 ) ) : strtoupper( substr( trim( $q['naam'] ), 0, 1 ) );
		$h   .= '<figure class="q-item' . ( 0 === $i ? ' is-aan' : '' ) . '" data-q-item="' . $i . '">';
		$h   .= '<blockquote><p>' . esc_html( flipwork_krul( $q['tekst'] ) ) . '</p></blockquote>';
		$h   .= '<figcaption><span class="q-av" aria-hidden="true">' . esc_html( $init ) . '</span><span><strong>' . esc_html( $q['naam'] ) . '</strong>' . esc_html( $q['rol'] ) . '</span></figcaption></figure>';
	}
	$h .= '</div>';
	if ( count( $quotes ) > 1 ) {
		$h .= '<div class="q-nav" data-q-nav hidden><button type="button" class="rond" data-q-stap="-1" aria-label="Vorige quote"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 6l-6 6 6 6"/></svg></button>';
		$h .= '<span class="q-teller" data-q-teller>1 / ' . count( $quotes ) . '</span>';
		$h .= '<button type="button" class="rond" data-q-stap="1" aria-label="Volgende quote">' . flipwork_icon( 'arrow', 20 ) . '</button></div>';
	}
	if ( $a['voetnoot'] ) {
		$h .= '<p class="fine q-voet">' . esc_html( $a['voetnoot'] ) . '</p>';
	}
	return $h . '</div></div></section>';
}
