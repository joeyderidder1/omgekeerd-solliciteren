<?php
/**
 * Homepage-blokken met scrolleffecten, uit het ontwerp van homepage versie 11.
 * De vormgeving volgt de huisstijl van de site (home.css): koppen met *zachte* woorden,
 * de gewone kaarten, salaris in geel en de zwarte balk. De beweging staat in home.js.
 * Bij "minder beweging" (en in de editor) staat elk blok stil in de eindstand.
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Zo draait het om ---------- */

flipwork_blok(
	'omkering',
	array(
		'titel'        => 'Homepage: zo draait het om (scrollen)',
		'beschrijving' => 'Blijft staan terwijl je scrolt: een vacature draait om naar een anoniem profiel, aanbiedingen komen binnen en na ja gaan de balken open.',
		'icoon'        => 'image-rotate',
		'stijl'        => 'flipwork-home',
		'script'       => 'flipwork-home',
		'achtergrond'  => 'donker',
		'anker'        => 'zo-werkt-het',
		'uitleg'       => 'In de editor zie je de eindstand. Op de site speelt de bezoeker het af door te scrollen. Bij minder beweging staat alles stil en zijn alle stappen te lezen.',
		'velden'       => array(
			'kop'        => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => 'Zo draait *het om*', 'help' => 'Zet *sterretjes* om woorden voor de zachte kleur.' ),
			'stappen'    => array(
				'type'      => 'lijst',
				'label'     => 'Stappen (de eerste vier horen bij de vier momenten)',
				'groep'     => 'Stappen',
				'velden'    => array(
					'titel' => array( 'type' => 'text', 'label' => 'Titel' ),
					'tekst' => array( 'type' => 'textarea', 'label' => 'Tekst' ),
				),
				'standaard' => array(
					array( 'titel' => 'Vroeger zocht jij', 'tekst' => 'Vacature vinden, brief schrijven, wachten. En dan maar hopen dat je tussen de honderd reacties opvalt.' ),
					array( 'titel' => 'Nu maak je één profiel', 'tekst' => 'Je vak, vaardigheden, ervaring en wat je wilt verdienen, in ongeveer tien minuten. Je naam zien bedrijven pas na je ja, een foto is niet nodig.' ),
					array( 'titel' => 'Bedrijven sturen een aanbod', 'tekst' => 'Met functie, salaris en een persoonlijk bericht. Zonder salaris kan een bedrijf het aanbod niet versturen.' ),
					array( 'titel' => 'Jij zegt ja, nee of ja, maar', 'tekst' => 'Pas na jouw ja ziet het bedrijf je naam, contactgegevens en cv. Bij nee blijf je anoniem.' ),
				),
			),
			'vac_meta'   => array( 'type' => 'text', 'label' => 'Regel boven de vacature', 'groep' => 'Moment 1: de oude vacature', 'standaard' => 'Vacature, geplaatst 3 weken geleden' ),
			'vac_kop'    => array( 'type' => 'text', 'label' => 'Kop van de vacature', 'groep' => 'Moment 1: de oude vacature', 'standaard' => 'Gezocht: enthousiaste allround hovenier (m/v)' ),
			'vac_eisen'  => array( 'type' => 'textarea', 'label' => 'Regels in de vacature (één per regel)', 'groep' => 'Moment 1: de oude vacature', 'standaard' => "Stuur je cv en motivatiebrief\nSalaris in overleg\nReageren tot vrijdag 12:00" ),
			'vac_teller' => array( 'type' => 'text', 'label' => 'Tekst onderaan', 'groep' => 'Moment 1: de oude vacature', 'standaard' => '143 sollicitanten' ),
			'vac_knop'   => array( 'type' => 'text', 'label' => 'Knop in de vacature', 'groep' => 'Moment 1: de oude vacature', 'standaard' => 'Solliciteer' ),
			'vac_stempel' => array( 'type' => 'text', 'label' => 'Stempel', 'groep' => 'Moment 1: de oude vacature', 'standaard' => 'Zo ging het' ),
			'prof_code'  => array( 'type' => 'text', 'label' => 'Profielcode', 'groep' => 'Moment 2: het profiel', 'standaard' => 'K-2041' ),
			'prof_label' => array( 'type' => 'text', 'label' => 'Label rechtsboven', 'groep' => 'Moment 2: het profiel', 'standaard' => 'Jouw profiel' ),
			'prof_titel' => array( 'type' => 'text', 'label' => 'Functie', 'groep' => 'Moment 2: het profiel', 'standaard' => 'Allround hovenier' ),
			'rijen'      => array(
				'type'      => 'lijst',
				'label'     => 'Regels in het profiel',
				'groep'     => 'Moment 2: het profiel',
				'velden'    => array(
					'label'  => array( 'type' => 'text', 'label' => 'Label' ),
					'waarde' => array( 'type' => 'text', 'label' => 'Waarde' ),
					'geheim' => array( 'type' => 'toggle', 'label' => 'Verborgen tot ja (zwarte balk)' ),
				),
				'standaard' => array(
					array( 'label' => 'Naam', 'waarde' => 'Sanne de Vries', 'geheim' => true ),
					array( 'label' => 'Contact', 'waarde' => 'sanne@voorbeeld.nl', 'geheim' => true ),
					array( 'label' => 'Cv', 'waarde' => 'cv-sanne.pdf', 'geheim' => true ),
					array( 'label' => 'Ervaring', 'waarde' => '7 jaar', 'geheim' => false ),
					array( 'label' => 'Regio', 'waarde' => 'Utrecht en omgeving', 'geheim' => false ),
					array( 'label' => 'Salaris', 'waarde' => 'vanaf €2.900', 'geheim' => false ),
				),
			),
			'prof_tags'  => array( 'type' => 'text', 'label' => 'Vaardigheden', 'groep' => 'Moment 2: het profiel', 'standaard' => 'Bestrating · Snoeien · Rijbewijs BE', 'help' => 'Scheid met een punt (·).' ),
			'aanbod'     => array(
				'type'      => 'lijst',
				'label'     => 'Aanbiedingen (de eerste wordt aangenomen)',
				'groep'     => 'Moment 3 en 4: de aanbiedingen',
				'velden'    => array(
					'bedrijf' => array( 'type' => 'text', 'label' => 'Bedrijf' ),
					'wanneer' => array( 'type' => 'text', 'label' => 'Wanneer' ),
					'functie' => array( 'type' => 'text', 'label' => 'Functie' ),
					'salaris' => array( 'type' => 'text', 'label' => 'Salaris' ),
					'bericht' => array( 'type' => 'text', 'label' => 'Bericht (leeg = geen)' ),
				),
				'standaard' => array(
					array( 'bedrijf' => 'Groenwerk Utrecht', 'wanneer' => 'dag 5', 'functie' => 'Allround hovenier', 'salaris' => '€2.900–3.400', 'bericht' => 'Je projecten passen precies bij ons werk.' ),
					array( 'bedrijf' => 'Tuin & Co', 'wanneer' => 'dag 6', 'functie' => 'Voorman hovenier', 'salaris' => '€3.200–3.700', 'bericht' => '' ),
					array( 'bedrijf' => 'Gemeente Zeist', 'wanneer' => 'dag 8', 'functie' => 'Groenbeheerder', 'salaris' => '€3.100–3.500', 'bericht' => '' ),
				),
			),
			'aanbod_label' => array( 'type' => 'text', 'label' => 'Label boven elke aanbieding', 'groep' => 'Moment 3 en 4: de aanbiedingen', 'standaard' => 'Aanbod van werkgever', 'help' => 'Laat zien dat de kaarten aanbiedingen van bedrijven zijn. Leeg = geen label.' ),
			'teller'     => array( 'type' => 'text', 'label' => 'Teller onder het profiel', 'groep' => 'Moment 3 en 4: de aanbiedingen', 'standaard' => '{n} aanbiedingen van werkgevers', 'help' => '{n} wordt het aantal aanbiedingen dat al binnen is. Leeg = geen teller.' ),
			'teller_1'   => array( 'type' => 'text', 'label' => 'Teller bij één aanbieding', 'groep' => 'Moment 3 en 4: de aanbiedingen', 'standaard' => '1 aanbod van een werkgever' ),
			'knop_ja'    => array( 'type' => 'text', 'label' => 'Knop ja', 'groep' => 'Moment 3 en 4: de aanbiedingen', 'standaard' => 'Ja' ),
			'knop_maar'  => array( 'type' => 'text', 'label' => 'Knop ja, maar', 'groep' => 'Moment 3 en 4: de aanbiedingen', 'standaard' => 'Ja, maar...' ),
			'knop_nee'   => array( 'type' => 'text', 'label' => 'Knop nee', 'groep' => 'Moment 3 en 4: de aanbiedingen', 'standaard' => 'Nee' ),
			'gedeeld'    => array( 'type' => 'text', 'label' => 'Melding na ja', 'groep' => 'Moment 3 en 4: de aanbiedingen', 'standaard' => '{bedrijf} ziet nu wie je bent', 'help' => '{bedrijf} wordt het bedrijf van de eerste aanbieding.' ),
			'notitie'    => array( 'type' => 'text', 'label' => 'Kleine tekst onder de stappen', 'standaard' => 'Voorbeeld met fictieve gegevens.' ),
		),
		'render'       => function ( $a ) {
			$id      = flipwork_uid( 'h-omk' );
			$stappen = array_values( array_filter( (array) $a['stappen'], function ( $s ) {
				return ! empty( $s['titel'] );
			} ) );
			$aanbod  = array_slice( array_values( array_filter( (array) $a['aanbod'], function ( $o ) {
				return ! empty( $o['functie'] ) || ! empty( $o['bedrijf'] );
			} ) ), 0, 3 );
			if ( ! $stappen ) {
				return '';
			}
			$eerste = $aanbod ? $aanbod[0]['bedrijf'] : '';

			$h  = '<section class="sec omk' . flipwork_achtergrond_klasse( $a ) . '"' . flipwork_anker_attr( $a ) . ' aria-labelledby="' . $id . '" data-omkering>';
			$h .= '<div class="omk-baan"><div class="omk-pin"><div class="wrap omk-raster"><div class="omk-tekst">';
			$h .= '<h2 id="' . $id . '" class="big-h">' . flipwork_tekst( $a['kop'] ) . '</h2><ol class="omk-stappen" data-omk-stappen>';
			foreach ( $stappen as $i => $s ) {
				$h .= '<li><button type="button" data-omk-stap="' . (int) $i . '"' . ( 0 === $i ? ' aria-current="step"' : '' ) . '><span class="n">' . ( $i + 1 ) . '</span><strong>' . esc_html( $s['titel'] ) . '</strong><span class="d">' . esc_html( isset( $s['tekst'] ) ? $s['tekst'] : '' ) . '</span></button></li>';
			}
			$h .= '</ol>' . ( '' !== trim( (string) $a['notitie'] ) ? '<p class="fine omk-notitie">' . esc_html( $a['notitie'] ) . '</p>' : '' ) . '</div>';

			// Het toneel is versiering: de stappen links vertellen hetzelfde verhaal.
			$h .= '<div class="omk-toneel" aria-hidden="true"><div class="omk-kaart">';
			$h .= '<div class="omk-zijde omk-vac"><p class="fine">' . esc_html( $a['vac_meta'] ) . '</p><p class="omk-vac-kop">' . esc_html( $a['vac_kop'] ) . '</p>';
			$h .= '<span class="omk-regels"><i style="width:92%"></i><i style="width:84%"></i><i style="width:96%"></i><i style="width:60%"></i></span><ul>';
			foreach ( preg_split( '/\r?\n/', (string) $a['vac_eisen'] ) as $eis ) {
				if ( '' !== trim( $eis ) ) {
					$h .= '<li>' . esc_html( trim( $eis ) ) . '</li>';
				}
			}
			$h .= '</ul><div class="omk-vac-onder"><span>' . esc_html( $a['vac_teller'] ) . '</span><span class="omk-nepknop">' . esc_html( $a['vac_knop'] ) . '</span></div>';
			if ( '' !== trim( (string) $a['vac_stempel'] ) ) {
				$h .= '<span class="omk-stempel">' . esc_html( $a['vac_stempel'] ) . '</span>';
			}
			$h .= '</div>';

			$h .= '<div class="omk-zijde omk-prof offer-demo"><div class="between fine"><strong>' . esc_html( $a['prof_code'] ) . '</strong><span>' . esc_html( $a['prof_label'] ) . '</span></div><div class="t">' . esc_html( $a['prof_titel'] ) . '</div><dl>';
			foreach ( (array) $a['rijen'] as $r ) {
				$r  = wp_parse_args( $r, array( 'label' => '', 'waarde' => '', 'geheim' => false ) );
				$h .= '<dt>' . esc_html( $r['label'] ) . '</dt><dd>' . ( $r['geheim'] ? '<span class="omk-geheim">' . esc_html( $r['waarde'] ) . '<i></i></span>' : esc_html( $r['waarde'] ) ) . '</dd>';
			}
			$h .= '</dl><div class="tags">';
			foreach ( preg_split( '/\s*[·|]\s*/u', (string) $a['prof_tags'] ) as $tag ) {
				if ( '' !== trim( $tag ) ) {
					$h .= '<span class="tag">' . esc_html( trim( $tag ) ) . '</span>';
				}
			}
			$h .= '</div>';
			// Teller onderaan het profiel: telt mee terwijl de aanbiedingen binnenkomen.
			if ( $aanbod && '' !== trim( (string) $a['teller'] ) ) {
				$h .= '<div class="omk-teller">' . flipwork_omk_post_icoon() . '<span class="omk-teller-tekst">';
				foreach ( $aanbod as $i => $o ) {
					$tekst = 0 === $i && '' !== trim( (string) $a['teller_1'] ) ? $a['teller_1'] : str_replace( '{n}', (string) ( $i + 1 ), $a['teller'] );
					$h    .= '<span class="omk-teller--' . (int) $i . '">' . esc_html( $tekst ) . '</span>';
				}
				$h .= '</span></div>';
			}
			$h .= '</div></div>';

			foreach ( $aanbod as $i => $o ) {
				$o  = wp_parse_args( $o, array( 'bedrijf' => '', 'wanneer' => '', 'functie' => '', 'salaris' => '', 'bericht' => '' ) );
				$h .= '<div class="omk-aanbod omk-aanbod--' . (int) $i . ' offer-demo">';
				if ( '' !== trim( (string) $a['aanbod_label'] ) ) {
					$h .= '<div class="between omk-aanbod-kop"><span class="omk-aanbod-label">' . flipwork_omk_post_icoon() . esc_html( $a['aanbod_label'] ) . '</span><span class="fine">' . esc_html( $o['wanneer'] ) . '</span></div>';
					$h .= '<p class="omk-aanbod-van fine">van <strong>' . esc_html( $o['bedrijf'] ) . '</strong></p>';
				} else {
					$h .= '<div class="between fine"><strong>' . esc_html( $o['bedrijf'] ) . '</strong><span>' . esc_html( $o['wanneer'] ) . '</span></div>';
				}
				$h .= '<div class="t">' . esc_html( $o['functie'] ) . '</div>' . ( $o['salaris'] ? '<p><span class="salaris">' . esc_html( $o['salaris'] ) . '</span></p>' : '' );
				if ( '' !== trim( $o['bericht'] ) ) {
					$h .= '<p class="fine">“' . esc_html( $o['bericht'] ) . '”</p>';
				}
				if ( 0 === $i ) {
					$h .= '<div class="omk-keuze"><span class="ja">' . esc_html( $a['knop_ja'] ) . '</span><span>' . esc_html( $a['knop_maar'] ) . '</span><span>' . esc_html( $a['knop_nee'] ) . '</span></div>';
				}
				$h .= '</div>';
			}
			if ( '' !== trim( (string) $a['gedeeld'] ) ) {
				$h .= '<p class="omk-gedeeld">' . esc_html( str_replace( '{bedrijf}', $eerste, $a['gedeeld'] ) ) . '</p>';
			}
			return $h . '</div></div></div></div></section>';
		},
	)
);

/** Klein envelopje voor het aanbod-label en de teller (versiering). */
function flipwork_omk_post_icoon() {
	return '<svg class="omk-icoon" viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><rect x="3" y="5" width="18" height="14" rx="3" fill="none" stroke="currentColor" stroke-width="2"/><path d="m4 7 8 6 8-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/* ---------- Voor elk vak ---------- */

flipwork_blok(
	'vakken',
	array(
		'titel'        => 'Homepage: voor elk vak (scrollen)',
		'beschrijving' => 'Twee rijen grote beroepen met foto\'s ertussen, die bij het scrollen tegen elkaar in schuiven.',
		'icoon'        => 'leftright',
		'stijl'        => 'flipwork-home',
		'script'       => 'flipwork-home',
		'velden'       => array(
			'kop'   => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => 'Voor elk vak. *Niet alleen kantoor*' ),
			'lead'  => array( 'type' => 'textarea', 'label' => 'Tekst', 'standaard' => 'Van de keuken tot de klas. Wat je kunt, zie je terug in je profiel, en daar zoeken bedrijven op.' ),
			'rij1'  => array( 'type' => 'textarea', 'label' => 'Bovenste rij (één per regel)', 'groep' => 'Rijen', 'standaard' => "Hovenier\n[foto1]\n*Webdesigner*\nAccountant\n€vanaf €4.600\n*Elektricien*\n[foto2]\nKok" ),
			'rij2'  => array( 'type' => 'textarea', 'label' => 'Onderste rij (één per regel)', 'groep' => 'Rijen', 'standaard' => "*Verpleegkundige*\n[foto3]\nChauffeur\n*Leerkracht*\n€vanaf €3.400\nMarketeer\n[foto4]\n*Monteur*" ),
			'help'  => array( 'type' => 'text', 'label' => 'Naam voor schermlezers', 'groep' => 'Rijen', 'standaard' => 'Beroepen', 'help' => 'Per regel: een woord, *woord* voor de omlijnde letter, [foto1] tot [foto4] voor een foto, of een regel die begint met € voor een geel salarislabel.' ),
			'foto1' => array( 'type' => 'image', 'label' => 'Foto 1', 'groep' => 'Foto\'s', 'standaard' => flipwork_img( 'telefoon-laptop.jpg' ) ),
			'foto2' => array( 'type' => 'image', 'label' => 'Foto 2', 'groep' => 'Foto\'s', 'standaard' => flipwork_img( 'overleg.jpg' ) ),
			'foto3' => array( 'type' => 'image', 'label' => 'Foto 3', 'groep' => 'Foto\'s', 'standaard' => flipwork_img( 'kennismaking-gesprek.webp' ) ),
			'foto4' => array( 'type' => 'image', 'label' => 'Foto 4', 'groep' => 'Foto\'s', 'standaard' => flipwork_img( 'werken-laptop.jpg' ) ),
		),
		'render'       => function ( $a ) {
			$id     = flipwork_uid( 'h-vak' );
			$woorden = array();
			$rijen   = '';
			foreach ( array( 'rij1', 'rij2' ) as $n => $veld ) {
				$rij = '';
				foreach ( preg_split( '/\r?\n/', (string) $a[ $veld ] ) as $regel ) {
					$regel = trim( $regel );
					if ( '' === $regel ) {
						continue;
					}
					if ( preg_match( '/^\[foto([1-4])\]$/', $regel, $m ) ) {
						$img = $a[ 'foto' . $m[1] ];
						if ( ! empty( $img['url'] ) ) {
							$rij .= '<span class="vak-ph">' . flipwork_beeld( array_merge( $img, array( 'alt' => '' ) ), array( 'loading' => 'lazy', 'sizes' => '320px' ) ) . '</span>';
						}
					} elseif ( 0 === strpos( $regel, '€' ) ) {
						$rij .= '<span class="salaris vak-sal">' . esc_html( trim( substr( $regel, strlen( '€' ) ) ) ) . '</span>';
					} elseif ( preg_match( '/^\*(.+)\*$/u', $regel, $m ) ) {
						$rij      .= '<span class="vak-hol">' . esc_html( $m[1] ) . '</span>';
						$woorden[] = $m[1];
					} else {
						$rij      .= '<span>' . esc_html( $regel ) . '</span>';
						$woorden[] = $regel;
					}
				}
				if ( $rij ) {
					$rijen .= '<div class="vak-rij vak-rij--' . ( $n + 1 ) . '">' . $rij . '</div>';
				}
			}
			if ( ! $rijen ) {
				return '';
			}
			$h  = '<section class="sec vak" aria-labelledby="' . $id . '" data-fw-scroll><div class="wrap">' . flipwork_sec_head( $id, $a['kop'], $a['lead'] ) . '</div>';
			$h .= '<ul class="visually-hidden" aria-label="' . esc_attr( $a['help'] ) . '">';
			foreach ( $woorden as $w ) {
				$h .= '<li>' . esc_html( $w ) . '</li>';
			}
			return $h . '</ul><div class="vak-rijen" aria-hidden="true">' . $rijen . '</div></section>';
		},
	)
);

/* ---------- Wat we nooit vragen ---------- */

flipwork_blok(
	'nooit',
	array(
		'titel'        => 'Homepage: je naam blijft van jou (scrollen)',
		'beschrijving' => 'Kop en blokkeerlijst links, rechts grote regels die bij het scrollen één voor één worden doorgestreept.',
		'icoon'        => 'lock',
		'stijl'        => 'flipwork-home',
		'script'       => 'flipwork-home',
		'achtergrond'  => 'donker',
		'anker'        => 'privacy',
		'velden'       => array(
			'kop'     => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => 'Je naam blijft van jou *tot je ja zegt*' ),
			'tekst'   => array( 'type' => 'textarea', 'label' => 'Tekst', 'standaard' => 'Zet je huidige werkgever op je **blokkeerlijst**. Dan ziet dat bedrijf je profiel niet als het is ingelogd en kan het je geen aanbod sturen.', 'help' => 'Zet **dubbele sterretjes** om woorden voor vet.' ),
			'boven'   => array( 'type' => 'text', 'label' => 'Tekst boven de regels', 'standaard' => 'Dit vragen we nooit:' ),
			'regels'  => array( 'type' => 'textarea', 'label' => 'Regels die worden doorgestreept (één per regel)', 'standaard' => "Je leeftijd\nJe geslacht\nJe afkomst\nJe gezondheid" ),
			'onder'   => array( 'type' => 'textarea', 'label' => 'Tekst onder de regels', 'standaard' => 'Omdat we er niet naar vragen, kan een bedrijf er ook niet op filteren. Het kiest op ervaring, vaardigheden en vakmanschap.' ),
		),
		'render'       => function ( $a ) {
			$id     = flipwork_uid( 'h-nooit' );
			$regels = array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', (string) $a['regels'] ) ), 'strlen' ) );
			$h      = '<section class="sec nooit' . flipwork_achtergrond_klasse( $a ) . '"' . flipwork_anker_attr( $a ) . ' aria-labelledby="' . $id . '" data-fw-scroll style="--aantal:' . max( 1, count( $regels ) ) . '"><div class="wrap nooit-raster">';
			$h     .= '<div class="nooit-intro"><h2 id="' . $id . '" class="big-h">' . flipwork_tekst( $a['kop'] ) . '</h2>' . ( '' !== trim( (string) $a['tekst'] ) ? '<p class="lead">' . flipwork_tekst( $a['tekst'] ) . '</p>' : '' ) . '</div><div>';
			if ( $regels ) {
				$h .= ( '' !== trim( (string) $a['boven'] ) ? '<p class="nooit-boven">' . esc_html( $a['boven'] ) . '</p>' : '' ) . '<ul class="nooit-lijst">';
				foreach ( $regels as $i => $r ) {
					$h .= '<li>' . esc_html( $r ) . '<i aria-hidden="true" style="--n:' . (int) $i . '"></i></li>';
				}
				$h .= '</ul>';
			}
			$h .= ( '' !== trim( (string) $a['onder'] ) ? '<p class="nooit-onder">' . flipwork_tekst( $a['onder'] ) . '</p>' : '' );
			return $h . '</div></div></section>';
		},
	)
);

/* ---------- Prijzen als liniaal ---------- */

flipwork_blok(
	'prijzen-liniaal',
	array(
		'titel'        => 'Homepage: prijzen als liniaal (scrollen)',
		'beschrijving' => 'De prijzen als balken op een liniaal van een percentage van het jaarsalaris. De balken groeien als het blok in beeld komt.',
		'icoon'        => 'chart-bar',
		'stijl'        => 'flipwork-home',
		'script'       => 'flipwork-home',
		'achtergrond'  => 'zacht',
		'anker'        => 'prijzen',
		'velden'       => array(
			'kop'     => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => '{ja} per ja, *{pct} bij aanname*', 'help' => '{ja} = bedrag per ja, {pct} = percentage bij aanname, uit Instellingen > Flipwork > Kosten.' ),
			'lead'    => array( 'type' => 'textarea', 'label' => 'Tekst', 'standaard' => 'Zoeken en aanbiedingen sturen kost niets. Voor werkzoekenden is Flipwork altijd gratis.' ),
			'max'     => array( 'type' => 'number', 'label' => 'Liniaal loopt tot (procent)', 'standaard' => 25 ),
			'balken'  => array(
				'type'      => 'lijst',
				'label'     => 'Balken',
				'velden'    => array(
					'naam'   => array( 'type' => 'text', 'label' => 'Naam' ),
					'van'    => array( 'type' => 'number', 'label' => 'Van (procent, 0 = vanaf het begin)' ),
					'tot'    => array( 'type' => 'number', 'label' => 'Tot (procent)' ),
					'tekst'  => array( 'type' => 'text', 'label' => 'Uitleg' ),
					'eigen'  => array( 'type' => 'toggle', 'label' => 'Dit is Flipwork (accentkleur)' ),
				),
				'standaard' => array(
					array( 'naam' => 'Flipwork, bij aanname', 'van' => 0, 'tot' => 7.5, 'tekst' => 'Van het jaarsalaris, als je iemand aanneemt, min de {ja} die je bij de ja al betaalde.', 'eigen' => true ),
					array( 'naam' => 'Recruitmentbureau', 'van' => 20, 'tot' => 25, 'tekst' => 'Ter vergelijking. Meestal te betalen bij de start, met weinig inzicht in de kandidaat.', 'eigen' => false ),
				),
			),
			'contact' => array( 'type' => 'textarea', 'label' => 'Kader onder de liniaal (leeg = geen)', 'standaard' => '**Bij een ja:** {ja} per kandidaat die ja zegt, ook als je daarna niemand aanneemt. Neem je de kandidaat aan, dan gaat die {ja} af van de {pct}. Zegt iemand nee, dan betaal je niets.', 'help' => '{ja} wordt het bedrag per ja, {pct} het percentage bij aanname, uit de instellingen van Flipwork.' ),
		),
		'render'       => function ( $a ) {
			$id  = flipwork_uid( 'h-lini' );
			$max = max( 1, (float) $a['max'] );
			$h   = '<section class="sec lini' . flipwork_achtergrond_klasse( $a ) . '"' . flipwork_anker_attr( $a ) . ' aria-labelledby="' . $id . '" data-fw-scroll data-fw-scroll-modus="binnen"><div class="wrap lini-raster">';
			$h  .= flipwork_sec_head( $id, flipwork_prijs_tokens( $a['kop'] ), flipwork_prijs_tokens( $a['lead'] ), 'h2', false ) . '<div class="lini-balken">';
			if ( flipwork_testfase() && 'gratis' === flipwork_tarief() ) {
				$h .= '<p class="prices-test">Tijdens de testfase betaal je niets. Deze prijzen gelden daarna.</p>';
			}
			foreach ( (array) $a['balken'] as $b ) {
				$b   = wp_parse_args( $b, array( 'naam' => '', 'van' => 0, 'tot' => 0, 'tekst' => '', 'eigen' => false ) );
				$van = max( 0, min( $max, (float) $b['van'] ) );
				$tot = max( $van, min( $max, (float) $b['tot'] ) );
				$lbl = ( $van > 0 ? flipwork_procent( $van ) . '–' : '' ) . flipwork_procent( $tot );
				$h  .= '<div class="lini-balk' . ( $b['eigen'] ? ' lini-balk--eigen' : '' ) . '" style="--van:' . round( $van / $max * 100, 2 ) . '%;--tot:' . round( $tot / $max * 100, 2 ) . '%">';
				$h  .= '<div class="lini-kop"><strong>' . esc_html( $b['naam'] ) . '</strong><span>' . esc_html( str_replace( '%–', '–', $lbl ) ) . '</span></div>';
				$h  .= '<div class="lini-baan" role="img" aria-label="' . esc_attr( $lbl . ' van het jaarsalaris' ) . '">' . ( $van > 0 ? '<i class="lini-voor"></i>' : '' ) . '<i class="lini-vul"></i></div>';
				$h  .= ( '' !== trim( $b['tekst'] ) ? '<p class="fine">' . esc_html( flipwork_prijs_tokens( $b['tekst'] ) ) . '</p>' : '' ) . '</div>';
			}
			$h .= '<div class="lini-as" aria-hidden="true">';
			for ( $i = 0; $i <= 5; $i++ ) {
				$h .= '<span>' . esc_html( flipwork_procent( round( $max * $i / 5, 1 ) ) ) . '</span>';
			}
			$h .= '</div>';
			if ( '' !== trim( (string) $a['contact'] ) ) {
				$h .= '<p class="lini-contact">' . flipwork_tekst( flipwork_prijs_tokens( $a['contact'] ) ) . '</p>';
			}
			return $h . '</div></div></section>';
		},
	)
);
