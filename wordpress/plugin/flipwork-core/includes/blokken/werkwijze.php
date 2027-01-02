<?php
/**
 * Blokken voor de pagina Werkwijze: een kop met de keuze tussen de twee routes, en per route
 * de stappen met uitgebreide uitleg. De homepage toont de korte versie (blok Zo werkt het).
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Werkwijze: kop met de twee routes ---------- */

flipwork_blok(
	'werkwijze-kop',
	array(
		'titel'        => 'Werkwijze: kop met de twee routes',
		'beschrijving' => 'Titel en inleiding, met twee kaarten die naar de route voor werkzoekenden en de route voor werkgevers springen.',
		'icoon'        => 'randomize',
		'stijl'        => 'flipwork-paginas',
		'velden'       => array(
			'kop'      => array( 'type' => 'text', 'label' => 'Titel', 'standaard' => 'Zo werkt *Flipwork*', 'help' => 'Woorden tussen *sterretjes* worden grijs.' ),
			'lead'     => array( 'type' => 'textarea', 'label' => 'Inleiding', 'standaard' => 'Bij Flipwork solliciteer je niet. Werkzoekenden maken een anoniem profiel en bedrijven sturen een aanbod met salaris. De kandidaat ziet bij een aanbod meteen welk bedrijf het is. Zegt de kandidaat ja, dan krijgen ze elkaars naam en contactgegevens. Kies hieronder je route.' ),
			'k_titel'  => array( 'type' => 'text', 'label' => 'Titel', 'groep' => 'Kaart 1: werkzoekenden', 'standaard' => 'Ik zoek werk' ),
			'k_tekst'  => array( 'type' => 'text', 'label' => 'Tekst', 'groep' => 'Kaart 1: werkzoekenden', 'standaard' => 'Anoniem profiel, aanbiedingen met salaris, jij beslist.' ),
			'k_link'   => array( 'type' => 'link', 'label' => 'Link', 'groep' => 'Kaart 1: werkzoekenden', 'standaard' => '#werkzoekenden' ),
			'w_titel'  => array( 'type' => 'text', 'label' => 'Titel', 'groep' => 'Kaart 2: werkgevers', 'standaard' => 'Ik zoek personeel' ),
			'w_tekst'  => array( 'type' => 'text', 'label' => 'Tekst', 'groep' => 'Kaart 2: werkgevers', 'standaard' => 'Zoek zelf, stuur een aanbod, betaal pas bij resultaat.' ),
			'w_link'   => array( 'type' => 'link', 'label' => 'Link', 'groep' => 'Kaart 2: werkgevers', 'standaard' => '#werkgevers' ),
		),
		'render'       => function ( $a ) {
			$h  = '<section class="pg-kop ww-kop"' . flipwork_anker_attr( $a ) . '><div class="wrap"><h1>' . flipwork_tekst( $a['kop'] ) . '</h1>';
			if ( '' !== trim( (string) $a['lead'] ) ) {
				$h .= '<p class="lead">' . flipwork_tekst( $a['lead'] ) . '</p>';
			}
			$kaarten = '';
			foreach ( array( 'k' => 'user', 'w' => 'search' ) as $wie => $ico ) {
				$titel = trim( (string) $a[ $wie . '_titel' ] );
				if ( '' === $titel ) {
					continue;
				}
				$url = $a[ $wie . '_link' ];
				// Een anker springt op deze pagina zelf, niet naar de homepage.
				$href = 0 === strpos( (string) $url, '#' ) ? $url : flipwork_link( $url );
				$kaarten .= '<li><a class="ww-keuze" href="' . esc_url( $href ) . '"><span class="ww-keuze-ico" aria-hidden="true">' . flipwork_icon( $ico, 22 ) . '</span><span class="ww-keuze-tekst"><strong>' . esc_html( $titel ) . '</strong><span>' . esc_html( $a[ $wie . '_tekst' ] ) . '</span></span><span class="ww-keuze-pijl" aria-hidden="true">↓</span></a></li>';
			}
			if ( $kaarten ) {
				$h .= '<nav aria-label="Kies je route"><ul class="ww-keuzes">' . $kaarten . '</ul></nav>';
			}
			return $h . '</div></section>';
		},
	)
);

/* ---------- Werkwijze: één route ---------- */

/** De standaardstappen per route, met de uitgebreide uitleg. */
function flipwork_werkwijze_stappen( $wie ) {
	$s = array(
		'k' => array(
			array( 'Je maakt een anoniem profiel', "Je vult je vak in, je vaardigheden, je ervaring en wat je hebt bereikt. Daarnaast geef je aan wat je zoekt: regio, uren, werkplek en het salaris dat je minimaal wilt.\n\nJe naam, werkgevers en klanten zien bedrijven pas na jouw ja. Je voornaam is verplicht bij het aanmelden; een foto vragen we niet. Je salariswens tonen we als een band van €750, zodat je exacte bedrag ook geheim blijft. Een profiel maken kost ongeveer tien minuten.", 'Zet je huidige werkgever op de blokkeerlijst. Dan vindt die je profiel niet.' ),
			array( 'Bedrijven vinden je', "Werkgevers zoeken op vak, vaardigheden, ervaring en regio. Ze zien je profiel onder een code, zoals K-2041, met wat je kunt en wat je hebt gedaan.\n\nE-mailadressen, telefoonnummers en links in je teksten halen we automatisch weg, zodat niemand je buiten Flipwork om kan benaderen.", '' ),
			array( 'Er komt een aanbod binnen', "Een aanbod noemt altijd de functie, het salaris en een persoonlijk bericht van het bedrijf. Zonder salaris kan een bedrijf geen aanbod versturen.\n\nJe krijgt een e-mail en ziet het aanbod in je overzicht. Daar lees je ook welk bedrijf het is, zodat je weet met wie je te maken hebt.", '' ),
			array( 'Jij zegt ja, nee of ja, maar', "**Ja:** we delen je naam, contactgegevens en cv, en de namen van je werkgevers en klanten met dit ene bedrijf. Jij krijgt de contactgegevens van het bedrijf.\n\n**Nee:** het bedrijf ziet nooit wie je bent. Je hoeft niets uit te leggen.\n\n**Ja, maar:** je noemt een voorwaarde, zoals meer salaris of een dag thuiswerken. Het bedrijf kan het aanbod aanpassen en jij blijft anoniem tot je echt ja zegt.", '' ),
			array( 'Jullie maken kennis', "Na jouw ja ziet het bedrijf je gegevens en neemt het contact met je op voor een eerste gesprek. Jij ziet in je overzicht wie je contactpersoon is.", '' ),
			array( 'Aangenomen?', "Meldt het bedrijf dat je bent aangenomen, dan kies je in je overzicht: je profiel offline zetten, of blijven zoeken. Je kunt het later altijd weer aanzetten.", 'Flipwork is voor werkzoekenden altijd gratis.' ),
		),
		'w' => array(
			array( 'Je maakt een account', "Je maakt een werkgeversaccount met je bedrijfsnaam en een contactpersoon, en bevestigt je e-mailadres. Na een korte controle door Flipwork kun je zoeken en profielen bekijken.", '' ),
			array( 'Je zoekt zelf', "Filter op vak, vaardigheden, ervaring, regio en beschikbaarheid. Andere namen voor hetzelfde vak tellen mee: zoek je een hovenier, dan vind je ook een tuinman.\n\nBij elk profiel zie je een matchpercentage. Klik op \"Waarom?\" en je ziet wat wel en niet past.", 'Filteren op leeftijd, geslacht of afkomst kan niet. Je kiest op wat iemand kan.' ),
			array( 'Je bekijkt een profiel', "Je ziet ervaring, vaardigheden, projecten en resultaten, en het salaris als bandbreedte. De naam, de namen van werkgevers en klanten en de contactgegevens blijven verborgen tot de kandidaat ja zegt.", '' ),
			array( 'Je stuurt een aanbod', "Een aanbod bevat de functie, het salaris en een persoonlijk bericht: waarom past deze kandidaat bij jullie? Een aanbod zonder salaris kan niet worden verstuurd.\n\nIn het formulier staan de kosten en wanneer je betaalt, zodat je vooraf weet waar je aan toe bent.", '' ),
			array( 'De kandidaat beslist', "**Ja:** je ziet naam, contactgegevens en cv, en de namen van werkgevers en klanten.\n\n**Ja, maar:** de kandidaat noemt een voorwaarde. Jij past het aanbod aan of laat het zo.\n\n**Nee:** de kandidaat blijft anoniem en je betaalt niets.", '' ),
			array( 'Kennismaken en aannemen', "Na een ja neem je zelf contact op en plan je het eerste gesprek. Neem je de kandidaat aan, dan meld je dat in je overzicht. Je ziet dan eerst de kosten en bevestigt het met een vinkje.", 'Je betaalt pas bij resultaat: een klein bedrag per ja, de rest bij een aanname.' ),
		),
	);
	return array_map(
		function ( $x ) {
			return array( 'titel' => $x[0], 'tekst' => $x[1], 'tip' => $x[2] );
		},
		$s[ $wie ]
	);
}

flipwork_blok(
	'werkwijze-route',
	array(
		'titel'        => 'Werkwijze: route met stappen',
		'beschrijving' => 'Eén route (werkzoekenden of werkgevers) met een kop, genummerde stappen met uitgebreide uitleg en een knop.',
		'icoon'        => 'list-view',
		'stijl'        => array( 'flipwork-home', 'flipwork-paginas' ),
		'achtergrond'  => 'standaard',
		'anker'        => 'werkzoekenden',
		'velden'       => array(
			'label'     => array( 'type' => 'text', 'label' => 'Label boven de kop', 'standaard' => 'Voor werkzoekenden' ),
			'kop'       => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => 'Bedrijven *vinden jou*', 'help' => 'Woorden tussen *sterretjes* worden grijs.' ),
			'lead'      => array( 'type' => 'textarea', 'label' => 'Inleiding', 'standaard' => 'Je maakt één keer een profiel. Daarna doen bedrijven de eerste stap, en jij houdt de regie over wie je naam ziet.' ),
			'stappen'   => array(
				'type'      => 'lijst',
				'label'     => 'Stappen',
				'velden'    => array(
					'titel' => array( 'type' => 'text', 'label' => 'Stap' ),
					'tekst' => array( 'type' => 'textarea', 'label' => 'Uitleg', 'help' => 'Een lege regel begint een nieuwe alinea. **Dikgedrukt** kan ook.' ),
					'tip'   => array( 'type' => 'text', 'label' => 'Goed om te weten (optioneel)' ),
				),
				'standaard' => flipwork_werkwijze_stappen( 'k' ),
			),
			'knop'      => array( 'type' => 'text', 'label' => 'Knop (leeg = geen)', 'standaard' => 'Maak gratis je profiel' ),
			'knop_link' => array( 'type' => 'link', 'label' => 'Link van de knop', 'standaard' => 'pagina:registreren' ),
		),
		'render'       => function ( $a ) {
			$id = flipwork_uid( 'h-ww' );
			$h  = '<section class="pg-sec ww-route' . flipwork_achtergrond_klasse( $a ) . '"' . flipwork_anker_attr( $a ) . ' aria-labelledby="' . $id . '"><div class="wrap ww-raster">';
			$h .= '<div class="ww-intro">' . flipwork_eyebrow( $a['label'] ) . '<h2 id="' . $id . '" class="pg-h2 ww-h2">' . flipwork_tekst( $a['kop'] ) . '</h2>';
			if ( '' !== trim( (string) $a['lead'] ) ) {
				$h .= '<p class="lead">' . flipwork_tekst( $a['lead'] ) . '</p>';
			}
			if ( '' !== trim( (string) $a['knop'] ) ) {
				$h .= '<p class="ww-knop">' . flipwork_cta( $a['knop'], flipwork_link( $a['knop_link'] ), 'arrow' ) . '</p>';
			}
			$h .= '</div><ol class="ww-stappen">';
			$n  = 0;
			foreach ( (array) $a['stappen'] as $s ) {
				$s = wp_parse_args( $s, array( 'titel' => '', 'tekst' => '', 'tip' => '' ) );
				if ( '' === trim( (string) $s['titel'] ) ) {
					continue;
				}
				++$n;
				$h .= '<li class="ww-stap"><span class="ww-nr" aria-hidden="true">' . $n . '</span><div class="ww-stap-tekst"><h3>' . esc_html( $s['titel'] ) . '</h3>' . flipwork_alineas( $s['tekst'] );
				if ( '' !== trim( (string) $s['tip'] ) ) {
					$h .= '<p class="ww-tip"><strong>Goed om te weten:</strong> ' . esc_html( $s['tip'] ) . '</p>';
				}
				$h .= '</div></li>';
			}
			return $h . '</ol></div></section>';
		},
	)
);
