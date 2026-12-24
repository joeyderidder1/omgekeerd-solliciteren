<?php
/**
 * Voorbeelden in de blokkenkiezer: zweef je in de editor over een Flipwork-blok, dan zie je
 * het echte blok met de standaardteksten (zie 'example' in assets/js/editor.js).
 *
 * De meeste blokken hebben daar niets extra voor nodig. Hier staan alleen de uitzonderingen:
 * - 'voorbeeld': andere waarden voor de velden, alleen in dat voorbeeld (bijvoorbeeld een rol);
 * - 'voorbeeld_render': eigen voorbeeldinhoud, voor blokken die anders een bericht, een profiel
 *   of ingevulde instellingen nodig hebben;
 * - 'voorbeeld_breedte': de breedte in pixels waarop het voorbeeld getekend wordt (standaard 1200).
 *
 * Alles met fictieve gegevens. Niets hiervan komt op de site of wordt opgeslagen.
 */

defined( 'ABSPATH' ) || exit;

/** De voorbeeldinstellingen per blok (worden bij de registratie bij het blok gevoegd). */
function flipwork_blok_voorbeelden() {
	return array(
		'welkom'             => array( 'voorbeeld' => array( 'voorbeeld_rol' => 'kandidaat' ) ),
		'mijn-profiel'       => array( 'voorbeeld' => array( 'voorbeeld_rol' => 'kandidaat' ) ),
		'overzicht'          => array( 'voorbeeld' => array( 'voorbeeld_rol' => 'kandidaat' ) ),
		'kandidaten-publiek' => array( 'voorbeeld' => array( 'voorbeeld_rol' => 'bezoeker' ) ),
		'paginakop'          => array(
			'voorbeeld' => array(
				'kop'  => 'Over *Flipwork*',
				'lead' => 'Wij draaien solliciteren om. Jij maakt een anoniem profiel, bedrijven sturen jou een aanbod met salaris erbij.',
			),
		),
		'bedrijfsgegevens'   => array(
			'voorbeeld'        => array( 'kop' => 'Bedrijfsgegevens' ),
			'voorbeeld_render' => 'flipwork_voorbeeld_bedrijfsgegevens',
			'voorbeeld_breedte' => 800,
		),
		'artikel'            => array( 'voorbeeld_render' => 'flipwork_voorbeeld_artikel' ),
		'kandidaat'          => array( 'voorbeeld_render' => 'flipwork_voorbeeld_kandidaat_blok' ),
	);
}

/** Voorbeeldinstellingen van één blok, of een lege lijst. */
function flipwork_blok_voorbeeld( $naam ) {
	$alle = flipwork_blok_voorbeelden();
	return isset( $alle[ $naam ] ) ? $alle[ $naam ] : array();
}

/** Bedrijfsgegevens: de echte gegevens als die zijn ingevuld, anders fictieve. */
function flipwork_voorbeeld_bedrijfsgegevens( $a ) {
	if ( ! flipwork_bedrijfsgegevens_ontbreekt() ) {
		return flipwork_bedrijfsgegevens_html( $a['kop'] );
	}
	$rijen = array(
		'Bedrijfsnaam' => 'Voorbeeld B.V.',
		'KvK-nummer'   => '12345678',
		'Adres'        => 'Voorbeeldstraat 1, 3511 AB Utrecht',
		'E-mail'       => 'hallo@voorbeeld.nl',
		'Telefoon'     => '030 123 45 67',
	);
	$h = '<div class="fw-bedrijfsgegevens">' . ( $a['kop'] ? '<h2>' . esc_html( $a['kop'] ) . '</h2>' : '' ) . '<dl class="kv">';
	foreach ( $rijen as $label => $w ) {
		$h .= '<dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $w ) . '</dd>';
	}
	return $h . '</dl></div>';
}

/** Artikel: een kort voorbeeldbericht in dezelfde opmaak als een echt bericht. */
function flipwork_voorbeeld_artikel( $a ) {
	$beeld = flipwork_img( 'werken-laptop.jpg' );
	$h     = '<article class="pg-artikel"><div class="wrap pg-artikel-kop">';
	$h    .= '<a class="pg-terug" href="#">← Terug naar de blog</a><span class="pg-label">Werkzoekenden</span>';
	$h    .= '<h1>Zo schrijf je een profiel waar bedrijven op reageren</h1>';
	$h    .= '<p class="pg-artikel-meta fine"><span>' . esc_html( $a['auteur'] ? $a['auteur'] : 'Redactie Flipwork' ) . '</span><time>' . esc_html( date_i18n( 'j F Y' ) ) . '</time><span>4 min lezen</span></p></div>';
	$h    .= '<div class="wrap"><figure class="pg-artikel-beeld"><img src="' . esc_url( $beeld['url'] ) . '" alt=""></figure></div>';
	$h    .= '<div class="wrap"><div class="pg-artikel-tekst pg-prose">';
	$h    .= '<p>Een bedrijf ziet eerst alleen je functie, je ervaring en wat je hebt gedaan. Je naam blijft verborgen tot jij ja zegt. Daarom telt elke zin in je profiel.</p>';
	$h    .= '<h2>Begin met wat je kunt</h2><p>Schrijf in twee of drie zinnen wat je goed doet en voor wie. Concreet werkt beter dan algemeen: "Ik leg tuinen aan van ontwerp tot oplevering" zegt meer dan "Ik ben een harde werker".</p>';
	if ( $a['cta_kop'] ) {
		$h .= '<aside class="pg-artikel-cta"><div><strong>' . esc_html( $a['cta_kop'] ) . '</strong>' . ( $a['cta_tekst'] ? '<span>' . esc_html( $a['cta_tekst'] ) . '</span>' : '' ) . '</div>';
		$h .= '<a class="pg-pil" href="#">' . esc_html( $a['cta_knop'] ) . '<span class="pg-pil-ico" aria-hidden="true">' . flipwork_icon( 'arrow', 18 ) . '</span></a></aside>';
	}
	return $h . '</div></div></article>';
}

/** Kandidaatprofiel: het eerste echte profiel, of anders een fictief profiel. */
function flipwork_voorbeeld_kandidaat_blok( $a ) {
	$ids = flipwork_zichtbare_ids();
	$k   = $ids ? flipwork_kandidaat( $ids[0] ) : flipwork_voorbeeld_kandidaat();
	return flipwork_template( 'kandidaat', array( 'a' => $a, 'k' => $k ) );
}

/**
 * Een fictieve kandidaat met dezelfde velden als flipwork_kandidaat(), voor voorbeelden in de editor
 * op een site waar nog geen profielen staan.
 */
function flipwork_voorbeeld_kandidaat() {
	$k = flipwork_kandidaat( 0 );
	return array_merge(
		$k,
		array(
			'code'            => 'K-2048',
			'url'             => '#',
			'user_id'         => 0,
			'email'           => 'sanne@voorbeeld.nl',
			'functietitel'    => 'Allround hovenier',
			'ervaring_jaren'  => 8,
			'samenvatting'    => 'Ik leg tuinen aan van ontwerp tot oplevering: bestrating, beplanting en onderhoud. Het liefst bij een bedrijf dat zelf ook ontwerpt.',
			'regio'           => 'Utrecht',
			'salaris_min'     => 3100,
			'beschikbaarheid' => '1_maand',
			'zoekstatus'      => 'open',
			'werkplekken'     => array( 'op_locatie' ),
			'opleiding'       => 'MBO Hovenier niveau 4; VCA basis',
			'werkervaring'    => array(
				array( 'periode' => '2019 – nu', 'werkgever' => 'Groen & Co', 'functie' => 'Voorman hoveniers', 'soort' => 'Vast', 'tekst' => 'Leid een ploeg van drie, plan de aanleg en het onderhoud bij particulieren.' ),
				array( 'periode' => '2016 – 2019', 'werkgever' => 'Tuinen van Dijk', 'functie' => 'Hovenier', 'soort' => 'Vast', 'tekst' => 'Aanleg en onderhoud van tuinen en bedrijfsterreinen.' ),
			),
			'projecten'       => array(
				array( 'titel' => 'Daktuin op een kantoorpand', 'klant' => 'Vastgoedbedrijf', 'rol' => 'Uitvoerder', 'branche' => 'Zakelijk', 'tools' => 'Sedum, Bestrating', 'aanpak' => 'Van ontwerp tot oplevering in zes weken.', 'resultaten' => array( array( 'cijfer' => '450 m²', 'tekst' => 'groen dak, binnen budget' ) ) ),
			),
			'voornaam'        => 'Sanne',
			'achternaam'      => 'de Vries',
			'telefoon'        => '06 12 34 56 78',
			'zichtbaar'       => true,
			'online'          => true,
			'tools'           => array( 'Bestrating', 'Snoeien', 'Beplantingsplan', 'VCA' ),
			'provincie'       => array( 'Utrecht' ),
		)
	);
}
