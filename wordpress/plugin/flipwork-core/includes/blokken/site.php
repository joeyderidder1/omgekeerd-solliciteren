<?php
/**
 * Kop (menu per rol) en voet van de site. Ze staan in de sjabloondelen Header en Footer van het thema.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Het logo uit de huisstijl (horizontaal, kleur): de profielkaart en het woordmerk als paden.
 * De kaart staat er twee keer in, als voor- en achterkant die precies gelijk zijn. Bij scrollen draait
 * de kaart om (flipwork.js zet .is-omgedraaid op de kop), en het logo blijft er hetzelfde uitzien.
 * Is de logotekst iets anders dan Flipwork, dan staat die tekst naast de kaart.
 */
function flipwork_merk_logo( $tekst ) {
	$kaart = '<svg viewBox="0 0 256 256" focusable="false"><path fill="#2842E0" transform="rotate(9 128 128)" d="M70 70H198A22 22 0 0 1 220 92V174A22 22 0 0 1 198 196H70A22 22 0 0 1 48 174V92A22 22 0 0 1 70 70Z"/><g transform="rotate(-7 128 128)"><path fill="#fff" d="M56 67H184A19 19 0 0 1 203 86V168A19 19 0 0 1 184 187H56A19 19 0 0 1 37 168V86A19 19 0 0 1 56 67Z"/><path fill="#0F1A3D" fill-rule="evenodd" d="M56 64H184A22 22 0 0 1 206 86V168A22 22 0 0 1 184 190H56A22 22 0 0 1 34 168V86A22 22 0 0 1 56 64Z M56 77H184A9 9 0 0 1 193 86V168A9 9 0 0 1 184 177H56A9 9 0 0 1 47 168V86A9 9 0 0 1 56 77Z"/><path fill="#0F1A3D" d="M71 104H165A7 7 0 0 1 172 111V125A7 7 0 0 1 165 132H71A7 7 0 0 1 64 125V111A7 7 0 0 1 71 104Z"/><path fill="#0F1A3D" d="M71 144H117A7 7 0 0 1 124 151V157A7 7 0 0 1 117 164H71A7 7 0 0 1 64 157V151A7 7 0 0 1 71 144Z"/></g></svg>';
	$h  = '<span class="logo-kaart" aria-hidden="true"><span class="logo-kaart__draai">';
	$h .= '<span class="logo-kaart__vlak">' . $kaart . '</span>';
	$h .= '<span class="logo-kaart__vlak logo-kaart__vlak--achter">' . $kaart . '</span>';
	$h .= '</span></span>';
	if ( 'flipwork' === strtolower( trim( (string) $tekst ) ) ) {
		$h .= '<svg class="logo-woord" viewBox="256 0 599 256" aria-hidden="true" focusable="false"><path fill="currentColor" d="M257.5 176V68H280.6V176ZM268.3 134.15V116.45H330.25V134.15ZM268.3 85.7V68H333.7V85.7Z M342.25 176V68H364.75V176Z M377.5 176V99.5H400V176ZM376.75 89.3V65H400.75V89.3Z M459.4 177.5Q448.45 177.5 441.85 172.4Q435.25 167.3 434.05 158.45L435.25 158.3V206.75H412.75V99.5H434.8V116.45L433.45 116.15Q435.1 107.75 442.45 102.88Q449.8 98 460.6 98Q470.95 98 478.52 102.88Q486.1 107.75 490.23 116.6Q494.35 125.45 494.35 137.45Q494.35 149.6 490 158.6Q485.65 167.6 477.85 172.55Q470.05 177.5 459.4 177.5ZM453.1 159.5Q461.05 159.5 466 153.8Q470.95 148.1 470.95 137.6Q470.95 127.1 465.92 121.55Q460.9 116 452.8 116Q445 116 439.98 121.62Q434.95 127.25 434.95 137.75Q434.95 148.25 439.98 153.88Q445 159.5 453.1 159.5Z M517.6 176 494.2 99.5H517.9L529.6 152.9H529L543.7 99.5H564.7L579.55 152.9H578.95L590.5 99.5H613.6L590.2 176H568.6L553.6 122.75H554.2L539.2 176Z M655.15 177.5Q642.55 177.5 633.03 172.47Q623.5 167.45 618.17 158.38Q612.85 149.3 612.85 137.45Q612.85 125.6 618.17 116.75Q623.5 107.9 633.03 102.95Q642.55 98 655.15 98Q667.9 98 677.42 102.95Q686.95 107.9 692.2 116.75Q697.45 125.6 697.45 137.45Q697.45 149.3 692.12 158.38Q686.8 167.45 677.28 172.47Q667.75 177.5 655.15 177.5ZM655.15 159.8Q660.4 159.8 664.67 157.1Q668.95 154.4 671.5 149.38Q674.05 144.35 674.05 137.3Q674.05 126.95 668.58 121.33Q663.1 115.7 655.15 115.7Q647.2 115.7 641.73 121.4Q636.25 127.1 636.25 137.3Q636.25 144.35 638.8 149.38Q641.35 154.4 645.62 157.1Q649.9 159.8 655.15 159.8Z M704.2 176V99.5H726.25V117.5H726.7V176ZM726.7 136.1 724.75 117.95Q727.45 108.2 733.6 103.1Q739.75 98 748.9 98Q751.75 98 753.1 98.6V119.6Q752.35 119.3 751 119.23Q749.65 119.15 747.7 119.15Q736.9 119.15 731.8 122.98Q726.7 126.8 726.7 136.1Z M758.65 176V68H781.15V176ZM807.7 176 775.9 136.25 806.95 99.5H832.9L796.45 139.7L797.5 132.65L834.4 176Z"/></svg>';
	} else {
		$h .= '<span class="logo-tekst">' . esc_html( $tekst ) . '</span>';
	}
	return $h;
}

function flipwork_site_logo( $a, $class = 'logo', $kaart = false ) {
	$tekst = '' !== trim( (string) $a['logo_tekst'] ) ? $a['logo_tekst'] : flipwork_site_naam();
	if ( ! empty( $a['logo']['url'] ) && $kaart && ( ! isset( $a['logo_draait'] ) || $a['logo_draait'] ) ) {
		// Eigen logo-afbeelding in de kop: het linkerdeel (de kaart) draait om bij scrollen, de rest staat stil.
		// De kaart staat er twee keer in (voor- en achterkant gelijk), elk als dezelfde afbeelding, bijgesneden.
		$breed  = isset( $a['logo_kaart_breedte'] ) && '' !== (string) $a['logo_kaart_breedte'] ? (float) $a['logo_kaart_breedte'] : 31;
		$breed  = max( 5, min( 95, $breed ) );
		$class .= ' logo--beeld-draait';
		$vlak   = array( 'class' => 'logo-img logo-beeld__vlak', 'alt' => '', 'loading' => 'eager', 'decoding' => 'async' );
		$inner  = '<span class="logo-beeld" style="--logo-kaart:' . esc_attr( $breed ) . '%">';
		$inner .= flipwork_beeld( $a['logo'], array( 'class' => 'logo-img logo-beeld__rest', 'alt' => $tekst ) );
		$inner .= '<span class="logo-beeld__draai" aria-hidden="true">';
		$inner .= flipwork_beeld( $a['logo'], $vlak );
		$inner .= flipwork_beeld( $a['logo'], array_merge( $vlak, array( 'class' => 'logo-img logo-beeld__vlak logo-beeld__vlak--achter' ) ) );
		$inner .= '</span></span>';
	} elseif ( ! empty( $a['logo']['url'] ) ) {
		$inner = flipwork_beeld( $a['logo'], array( 'class' => 'logo-img', 'alt' => $tekst ) );
	} elseif ( $kaart ) {
		// Alleen in de kop: daar staat het logo altijd in beeld, dus daar draait de kaart om.
		$class .= ' logo--merk';
		$inner  = flipwork_merk_logo( $tekst );
	} else {
		$inner = esc_html( $tekst ) . '<i aria-hidden="true"></i>';
	}
	return '<a class="' . esc_attr( $class ) . '" href="' . esc_url( home_url( '/' ) ) . '" aria-label="' . esc_attr( $tekst . ', naar de homepage' ) . '">' . $inner . '</a>';
}

flipwork_blok(
	'kop',
	array(
		'titel'        => 'Kop met menu',
		'beschrijving' => 'Logo en het menu. Elke rol (bezoeker, kandidaat, werkgever) krijgt een eigen menu. De links zelf pas je aan onder Weergave > Menu\'s.',
		'icoon'        => 'menu',
		'multiple'     => false,
		'uitleg'       => 'De links in het menu pas je aan onder Weergave > Menu\'s. Daar staat een menu voor bezoekers, kandidaten en werkgevers, plus de accountmenu\'s onder de initialen.',
		'velden'       => array(
			'logo_tekst'   => array( 'type' => 'text', 'label' => 'Logo als tekst', 'standaard' => '', 'help' => 'Leeg laten = de naam van de site (Instellingen > Algemeen).', 'groep' => 'Logo' ),
			'logo'         => array( 'type' => 'image', 'label' => 'Logo als afbeelding (optioneel)', 'standaard' => array(), 'help' => 'Kies je een afbeelding, dan staat die er in plaats van de tekst.', 'groep' => 'Logo' ),
			'logo_draait'  => array( 'type' => 'toggle', 'label' => 'Kaart in het logo draait om als je scrolt', 'standaard' => true, 'help' => 'Bovenaan staat het logo stil, een stukje naar beneden draait de kaart om. Bij "minder beweging" in de instellingen van de bezoeker staat hij altijd stil.', 'groep' => 'Logo' ),
			'logo_kaart_breedte' => array( 'type' => 'number', 'label' => 'Breedte van de kaart in de logo-afbeelding (procent)', 'standaard' => 31, 'help' => 'Alleen bij een logo als afbeelding: welk deel van links de kaart is die omdraait. 31 past bij het Flipwork-logo met tagline. Draait er een stukje tekst mee, maak het getal kleiner.', 'groep' => 'Logo' ),
			'knop_tekst'   => array( 'type' => 'text', 'label' => 'Knop voor bezoekers', 'standaard' => 'Account maken', 'groep' => 'Knoppen' ),
			'knop_link'    => array( 'type' => 'link', 'label' => 'Link van de knop', 'standaard' => 'pagina:registreren', 'groep' => 'Knoppen' ),
			'uitlog_tekst' => array( 'type' => 'text', 'label' => 'Tekst voor uitloggen', 'standaard' => 'Uitloggen', 'groep' => 'Knoppen' ),
		),
		'render'       => 'flipwork_render_kop',
	)
);

function flipwork_render_kop( $a ) {
	$rol  = flipwork_rol();
	$menu = flipwork_menu_inkorten( flipwork_menu_items( 'flipwork-' . $rol ) );

	$h  = '<div class="flipwork-kop">';
	$h .= '<a class="skip" href="#inhoud">Naar de inhoud</a>';
	$zoek = flipwork_can_search() ? ' data-zoek-url="' . esc_url( flipwork_page_url( 'zoeken' ) ) . '"' : '';
	$h   .= '<header class="site-header" id="site-header" data-rol="' . esc_attr( $rol ) . '"' . $zoek . '><div class="wrap header-row">';
	$h .= flipwork_site_logo( $a, 'logo', true );
	$h .= '<button class="menu-toggle" id="menu-toggle" type="button" aria-expanded="false" aria-controls="site-nav"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"></path></svg>Menu</button>';
	$h .= '<nav class="site-nav" id="site-nav" aria-label="Hoofdmenu">';
	foreach ( $menu as $i => $item ) {
		$teller = $item['teller'] ? '<span class="nav-badge"><span class="visually-hidden">, </span>' . (int) $item['teller'] . '<span class="visually-hidden"> nieuw</span></span>' : '';
		if ( ! empty( $item['kinderen'] ) ) {
			// Uitklapmenu: opent met hover (met een "veilige driehoek" naar het menu toe) of met klikken.
			$sub = 'sub-' . $rol . '-' . $i;
			$h  .= '<div class="uitklap sub' . ( $item['huidig'] ? ' is-current' : '' ) . '" data-uitklap>';
			$h  .= '<button type="button" class="sub-knop uitklap-knop" aria-expanded="false" aria-controls="' . esc_attr( $sub ) . '">' . esc_html( $item['tekst'] ) . $teller . str_replace( '<svg ', '<svg class="chev" ', flipwork_icon( 'chev', 14 ) ) . '</button>';
			$h  .= '<ul class="uitklap-menu sub-menu" id="' . esc_attr( $sub ) . '">';
			$url = trim( (string) $item['url'] );
			if ( $url && '#' !== $url && false === strpos( $url, '#' ) ) {
				$h .= '<li><a href="' . esc_url( $url ) . '"' . ( $item['huidig'] && ! array_filter( wp_list_pluck( $item['kinderen'], 'huidig' ) ) ? ' aria-current="page"' : '' ) . '>' . esc_html( $item['tekst'] ) . '</a></li>';
			}
			foreach ( $item['kinderen'] as $kind ) {
				$h .= '<li><a href="' . esc_url( $kind['url'] ) . '"' . ( $kind['huidig'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $kind['tekst'] ) . '</a></li>';
			}
			$h .= '</ul></div>';
			continue;
		}
		$h .= '<a href="' . esc_url( $item['url'] ) . '"' . ( $item['huidig'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $item['tekst'] ) . $teller . '</a>';
	}

	if ( 'bezoeker' === $rol ) {
		if ( $a['knop_tekst'] ) {
			$h .= '<a class="btn btn--primary btn--small nav-cta" href="' . esc_url( flipwork_link( $a['knop_link'] ) ) . '">' . esc_html( $a['knop_tekst'] ) . '</a>';
		}
	} else {
		$user = wp_get_current_user();
		if ( 'werkgever' === $rol ) {
			$b    = flipwork_profile_id( $user->ID, 'bedrijf' );
			$naam = $b ? get_the_title( $b ) : $user->display_name;
			$wat  = 'werkgever';
		} else {
			$k    = flipwork_profile_id( $user->ID, 'kandidaat' );
			$naam = $k && flipwork_field( $k, 'voornaam' ) ? flipwork_field( $k, 'voornaam' ) : ( $user->first_name ? $user->first_name : $user->display_name );
			$wat  = 'kandidaat';
		}
		$account    = flipwork_menu_items( 'flipwork-account-' . $rol );
		$in_account = (bool) array_filter( wp_list_pluck( $account, 'huidig' ) );
		$h .= '<div class="acct uitklap' . ( $in_account ? ' is-current' : '' ) . '" data-uitklap>';
		$h .= '<button type="button" class="who uitklap-knop" id="acct-knop" aria-expanded="false" aria-controls="acct-menu"><span><span class="visually-hidden">Account van </span>' . esc_html( $naam ) . '</span><b aria-hidden="true">' . esc_html( flipwork_initialen( $naam ) ) . '</b>' . str_replace( '<svg ', '<svg class="chev" ', flipwork_icon( 'chev', 14 ) ) . '</button>';
		$h .= '<ul class="acct-menu uitklap-menu" id="acct-menu"><li class="acct-wie">' . esc_html( $naam ) . ', ingelogd als ' . esc_html( $wat ) . '</li>';
		// Snel naar een pagina met Ctrl K / Cmd K. flipwork.js toont deze regel alleen met een toetsenbord en muis.
		$h .= '<li class="snel-li" hidden><button type="button" class="snel-knop" data-snel>Snel naar…<kbd class="toets" data-toets="k"></kbd></button></li>';
		foreach ( $account as $item ) {
			$h .= '<li><a href="' . esc_url( $item['url'] ) . '"' . ( $item['huidig'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $item['tekst'] ) . '</a></li>';
		}
		if ( flipwork_is_beheerder() ) {
			$h .= '<li><a href="' . esc_url( admin_url() ) . '">Naar het dashboard van WordPress</a></li>';
		}
		$h .= '<li><a class="nav-out" href="' . esc_url( wp_logout_url() ) . '">' . esc_html( $a['uitlog_tekst'] ) . '</a></li>';
		$h .= '</ul></div>';
	}
	$h .= '</nav></div></header></div>';
	return $h;
}

flipwork_blok(
	'voet',
	array(
		'titel'        => 'Voet',
		'beschrijving' => 'Onderkant van elke pagina: een donker blok met een oproep en knop, het logo met een korte tekst, kolommen met links en een regel met het jaartal.',
		'icoon'        => 'editor-insertmore',
		'multiple'     => false,
		'uitleg'       => 'De kolommen pas je aan onder Weergave > Menu\'s > "Links onderaan (footer)". Een link met links eronder (sleep ze een stap naar rechts) wordt een kolom met een kop. Losse links zonder links eronder komen in de onderste regel, naast het jaartal. Is het menu leeg, dan staan er standaardkolommen.',
		'velden'       => array(
			'cta_wie'    => array(
				'type'      => 'keuze',
				'label'     => 'Wie ziet het donkere blok?',
				'opties'    => array(
					'bezoeker' => 'Alleen bezoekers (niet ingelogd)',
					'iedereen' => 'Iedereen',
					'niemand'  => 'Niemand (blok uit)',
				),
				'standaard' => 'bezoeker',
				'groep'     => 'Oproep',
			),
			'cta_kop'    => array( 'type' => 'text', 'label' => 'Kop', 'standaard' => 'Laat je vinden door bedrijven die bij je passen.', 'groep' => 'Oproep' ),
			'cta_tekst'  => array( 'type' => 'text', 'label' => 'Tekst', 'standaard' => 'Gratis voor werkzoekenden. Bedrijven zoeken gratis en betalen pas bij resultaat: per contact of per aanname.', 'groep' => 'Oproep' ),
			'cta_knop'   => array( 'type' => 'text', 'label' => 'Knop', 'standaard' => 'Maak gratis je profiel', 'groep' => 'Oproep' ),
			'cta_link'   => array( 'type' => 'link', 'label' => 'Link van de knop', 'standaard' => 'pagina:registreren', 'groep' => 'Oproep' ),
			'cta2_tekst' => array( 'type' => 'text', 'label' => 'Tweede link', 'standaard' => 'Ik zoek personeel', 'groep' => 'Oproep' ),
			'cta2_link'  => array( 'type' => 'link', 'label' => 'Waar de tweede link heen gaat', 'standaard' => 'pagina:zoeken', 'groep' => 'Oproep' ),
			'logo_tekst' => array( 'type' => 'text', 'label' => 'Logo als tekst', 'standaard' => '', 'help' => 'Leeg laten = de naam van de site.', 'groep' => 'Logo en tekst' ),
			'logo'       => array( 'type' => 'image', 'label' => 'Logo als afbeelding (optioneel)', 'standaard' => array(), 'groep' => 'Logo en tekst' ),
			'slogan'     => array( 'type' => 'text', 'label' => 'Korte tekst onder het logo', 'standaard' => 'Bedrijven kiezen zelf hun nieuwe collega.', 'groep' => 'Logo en tekst' ),
			'tekst'      => array( 'type' => 'text', 'label' => 'Onderste regel', 'standaard' => '© {jaar} Flipwork.', 'help' => '{jaar} wordt het huidige jaar.', 'groep' => 'Logo en tekst' ),
		),
		'render'       => 'flipwork_render_voet',
	)
);

/** Standaardkolommen als het footermenu geen kolommen heeft. Alleen pagina's die bestaan. */
function flipwork_voet_standaard_kolommen() {
	$pagina = function ( $key, $tekst ) {
		$id = flipwork_page_id( $key );
		return $id && 'publish' === get_post_status( $id ) ? array( 'tekst' => $tekst, 'url' => get_permalink( $id ), 'huidig' => is_page( $id ) ) : null;
	};
	$slug = function ( $slugs, $tekst ) {
		foreach ( (array) $slugs as $s ) {
			$p = get_page_by_path( $s );
			if ( $p && 'publish' === $p->post_status ) {
				return array( 'tekst' => $tekst, 'url' => get_permalink( $p ), 'huidig' => is_page( $p->ID ) );
			}
		}
		return null;
	};
	$home     = home_url( '/' );
	$platform = array(
		$pagina( 'werkwijze', 'Zo werkt het' ) ?: array( 'tekst' => 'Zo werkt het', 'url' => $home . '#zo-werkt-het', 'huidig' => false ),
		$pagina( 'privacy-uitleg', 'Jouw privacy' ),
		$pagina( 'prijzen', 'Prijzen' ) ?: array( 'tekst' => 'Prijzen', 'url' => $home . '#prijzen', 'huidig' => false ),
		$pagina( 'vragen', 'Vragen' ),
		$pagina( 'zoeken', 'Kandidaten zoeken' ),
	);
	if ( ! is_user_logged_in() ) {
		$platform[] = $pagina( 'inloggen', 'Inloggen' );
	}
	$privacy = flipwork_privacy_url();
	return array(
		array( 'tekst' => 'Platform', 'kinderen' => array_values( array_filter( $platform ) ) ),
		array( 'tekst' => 'Over Flipwork', 'kinderen' => array_values( array_filter( array_filter( array( $pagina( 'over-ons', 'Over ons' ), $pagina( 'blog', 'Blog' ), $pagina( 'nieuws', 'Nieuws' ), $pagina( 'contact', 'Contact' ) ) ), 'flipwork_menu_item_heeft_inhoud' ) ) ),
		array( 'tekst' => 'Juridisch', 'kinderen' => array_values( array_filter( array(
			$privacy ? array( 'tekst' => 'Privacy', 'url' => $privacy, 'huidig' => false ) : null,
			$slug( array( 'algemene-voorwaarden', 'voorwaarden' ), 'Algemene voorwaarden' ),
			$pagina( 'bedrijfsgegevens', 'Bedrijfsgegevens' ),
			$slug( array( 'cookies', 'cookiebeleid', 'cookieverklaring' ), 'Cookies' ),
		) ) ) ),
	);
}

function flipwork_render_voet( $a ) {
	$a = wp_parse_args( $a, array( 'cta_wie' => 'bezoeker', 'cta_kop' => '', 'cta_tekst' => '', 'cta_knop' => '', 'cta_link' => '', 'cta2_tekst' => '', 'cta2_link' => '', 'slogan' => '', 'tekst' => '' ) );
	$h = '<footer class="site-footer site-footer--v2"><div class="wrap footer-stapel">';

	$cta = 'iedereen' === $a['cta_wie'] || ( 'bezoeker' === $a['cta_wie'] && 'bezoeker' === flipwork_rol() );
	// Staat er al een slotblok met een grote oproep op de pagina (zoals op de homepage), dan geen tweede oproep eronder.
	if ( $cta && is_singular() && has_block( 'flipwork/slot', get_queried_object_id() ) ) {
		$cta = false;
	}
	if ( $cta && '' !== trim( (string) $a['cta_kop'] ) ) {
		$h .= '<div class="footer-cta"><span class="footer-gloed" aria-hidden="true"></span><div class="footer-cta-tekst"><p class="footer-cta-kop">' . esc_html( $a['cta_kop'] ) . '</p>';
		if ( $a['cta_tekst'] ) {
			$h .= '<p class="footer-cta-lead">' . esc_html( $a['cta_tekst'] ) . '</p>';
		}
		$h .= '</div><div class="footer-cta-knoppen">';
		if ( $a['cta_knop'] ) {
			$h .= '<a class="footer-pil" href="' . esc_url( flipwork_link( $a['cta_link'] ) ) . '">' . esc_html( $a['cta_knop'] ) . '<span class="footer-pil-ico" aria-hidden="true">' . flipwork_icon( 'arrow', 18 ) . '</span></a>';
		}
		if ( $a['cta2_tekst'] ) {
			$h .= '<a class="footer-link2" href="' . esc_url( flipwork_link( $a['cta2_link'] ) ) . '">' . esc_html( $a['cta2_tekst'] ) . '</a>';
		}
		$h .= '</div></div>';
	}

	// Kolommen: menu-items met kinderen. Losse items gaan naar de onderste regel.
	$menu     = flipwork_menu_items( 'flipwork-voet' );
	$kolommen = array_values( array_filter( $menu, function ( $l ) {
		return ! empty( $l['kinderen'] );
	} ) );
	$los      = array_values( array_filter( $menu, function ( $l ) {
		return empty( $l['kinderen'] );
	} ) );
	if ( ! $kolommen ) {
		$kolommen = flipwork_voet_standaard_kolommen();
		// Staat de privacyverklaring al in een kolom, dan niet nog eens onderaan.
		$los = array_values( array_filter( $los, function ( $l ) {
			return untrailingslashit( $l['url'] ) !== untrailingslashit( (string) flipwork_privacy_url() );
		} ) );
	} else {
		// Eigen footermenu: de privacyverklaring en de bedrijfsgegevens horen er altijd bij.
		$al = array();
		foreach ( $menu as $l ) {
			$al[] = untrailingslashit( strtok( (string) $l['url'], '?#' ) );
			foreach ( $l['kinderen'] as $kind ) {
				$al[] = untrailingslashit( strtok( (string) $kind['url'], '?#' ) );
			}
		}
		$bg = flipwork_page_id( 'bedrijfsgegevens' );
		foreach ( array(
			'Privacy'          => flipwork_privacy_url(),
			'Bedrijfsgegevens' => $bg && 'publish' === get_post_status( $bg ) ? get_permalink( $bg ) : '',
		) as $tekst => $url ) {
			if ( $url && ! in_array( untrailingslashit( $url ), $al, true ) ) {
				$los[] = array( 'tekst' => $tekst, 'url' => $url, 'huidig' => untrailingslashit( $url ) === untrailingslashit( strtok( home_url( add_query_arg( array() ) ), '?#' ) ) );
			}
		}
	}
	$h .= '<div class="footer-midden"><div class="footer-merk">' . flipwork_site_logo( $a );
	if ( $a['slogan'] ) {
		$h .= '<p>' . esc_html( $a['slogan'] ) . '</p>';
	}
	$h .= '</div><div class="footer-kolommen">';
	foreach ( $kolommen as $i => $kol ) {
		if ( empty( $kol['kinderen'] ) ) {
			continue;
		}
		$kid = 'voet-kol-' . $i;
		$h  .= '<nav class="footer-kol" aria-labelledby="' . $kid . '"><p class="footer-kol-kop" id="' . $kid . '">' . esc_html( $kol['tekst'] ) . '</p><ul>';
		foreach ( $kol['kinderen'] as $l ) {
			$h .= '<li><a href="' . esc_url( $l['url'] ) . '"' . ( ! empty( $l['huidig'] ) ? ' aria-current="page"' : '' ) . '>' . esc_html( $l['tekst'] ) . '</a></li>';
		}
		$h .= '</ul></nav>';
	}
	$regel = flipwork_bedrijfsgegevens_regel();
	$h    .= '</div></div><div class="footer-onder"><span>' . esc_html( str_replace( '{jaar}', gmdate( 'Y' ), $a['tekst'] ) ) . ( $regel ? ' <span class="footer-bedrijf">' . esc_html( $regel ) . '</span>' : '' ) . '</span>';
	if ( $los ) {
		$h .= '<nav aria-label="Links onderaan"><ul>';
		foreach ( $los as $l ) {
			$h .= '<li><a href="' . esc_url( $l['url'] ) . '"' . ( $l['huidig'] ? ' aria-current="page"' : '' ) . '>' . esc_html( $l['tekst'] ) . '</a></li>';
		}
		$h .= '</ul></nav>';
	}
	return $h . '</div></div></footer>';
}
