<?php
/**
 * Het profiel van één kandidaat. Verborgen gegevens (naam, werkgevers, klanten, contact) staan alleen
 * in de HTML voor wie ze mag zien: de kandidaat zelf, een beheerder of een bedrijf waar de kandidaat ja op zei.
 *
 * Variabelen: $a (velden van het blok), $k (flipwork_kandidaat()).
 * Overschrijven? Kopieer dit bestand naar je-thema/flipwork/kandidaat.php.
 */

defined( 'ABSPATH' ) || exit;

$eigen    = is_user_logged_in() && (int) $k['user_id'] === get_current_user_id();
$toegang  = flipwork_has_contact_access( $k['id'] ) || flipwork_in_editor();
$werkgever = flipwork_is_werkgever() && ! $eigen;
$match    = $werkgever ? flipwork_match_huidig( $k['id'] ) : array( 'ingevuld' => false );
$bedrijf  = $werkgever ? flipwork_bedrijf( flipwork_profile_id( get_current_user_id(), 'bedrijf' ) ) : null;
$gedeeld_standaard = $toegang && $werkgever;
// Openbare weergave (bezoeker zonder account, of ingelogd zonder toegang tot zoeken): nog strenger dan wat
// bedrijven zien. Geen profielcode, geen salaris, ervaring als band en regio alleen als provincie.
$bezoeker = ! $eigen && ! $toegang && function_exists( 'flipwork_publiek_profiel_weergave' ) && flipwork_publiek_profiel_weergave( $k['id'] );
if ( $bezoeker ) {
	$k['salaris_min'] = 0;
	$k['regio']       = '';
}

/** Verborgen waarde: balk, en voor wie mag ook de echte waarde (getoond in de gedeelde weergave). */
$v = function ( $waarde, $maat = '' ) use ( $toegang ) {
	$h = '<span class="v-pub">' . flipwork_redact( $maat ) . '</span>';
	if ( $toegang ) {
		$h .= '<span class="v-shared">' . ( '' !== (string) $waarde ? esc_html( $waarde ) : '<span class="fine">niet ingevuld</span>' ) . '</span>';
	}
	return $h;
};

$opzeg = flipwork_label( 'beschikbaarheid', $k['beschikbaarheid'] );
$terug = ( $bezoeker || flipwork_is_werkgever() ) ? flipwork_page_url( 'zoeken' ) : flipwork_page_url( $eigen ? 'profiel' : 'dashboard' );
$bestaand = $werkgever ? flipwork_offers_between( $k['id'], get_current_user_id() ) : array();
$aanbod   = $bestaand ? flipwork_aanbod( $bestaand[0] ) : null;
?>
<div class="wrap page flipwork-kandidaat<?php echo $gedeeld_standaard ? ' is-shared' : ''; ?>" data-k-profiel>
	<?php echo flipwork_melding_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>
	<div class="topbar">
		<a class="crumb" href="<?php echo esc_url( $terug ); ?>"><?php echo esc_html( $eigen ? '← Terug naar mijn profiel' : ( $bezoeker ? '← Terug naar het overzicht' : $a['terug'] ) ); ?></a>
		<?php if ( $toegang ) : ?>
			<div class="seg" role="group" aria-label="Weergave van dit profiel">
				<button type="button" aria-pressed="<?php echo $gedeeld_standaard ? 'false' : 'true'; ?>" data-view="pub">Zo ziet iedereen het</button>
				<button type="button" aria-pressed="<?php echo $gedeeld_standaard ? 'true' : 'false'; ?>" data-view="shared"><?php echo $eigen ? 'Na jouw ja' : 'Na jouw aanbod en een ja'; ?></button>
			</div>
		<?php endif; ?>
	</div>
	<p class="view-note" role="status">
		<span class="v-pub"><?php echo esc_html( $eigen ? 'Zo zien bedrijven je profiel. De zwarte balken blijven verborgen tot jij ja zegt op een aanbod.' : ( $bezoeker ? 'Openbaar profiel. Naam, werkgevers, klanten, contactgegevens en salaris blijven verborgen tot de kandidaat ja zegt op een aanbod.' : $a['uitleg_pub'] ) ); ?></span>
		<?php if ( $toegang ) : ?>
			<span class="v-shared v-plain"><?php echo esc_html( $eigen ? 'Zo ziet een bedrijf je profiel nadat jij ja zei op zijn aanbod.' : $a['uitleg_ja'] ); ?></span>
		<?php endif; ?>
	</p>

	<div class="split">
		<article class="k-kolom">
			<section class="card card--flush k-kop" aria-labelledby="h-k">
				<div class="k-band" aria-hidden="true"></div>
				<div class="k-kop-tekst">
					<div class="row">
						<?php if ( ! $bezoeker ) : ?>
							<strong class="k-code"><?php echo esc_html( $k['code'] ); ?></strong>
						<?php endif; ?>
						<span class="tag <?php echo 'actief' === $k['zoekstatus'] ? 'tag--ok' : 'tag--accent'; ?>"><?php echo esc_html( flipwork_label( 'zoekstatus', $k['zoekstatus'] ) ); ?></span>
						<?php if ( ! empty( $match['ingevuld'] ) ) : ?>
							<span class="match-tag"><?php echo (int) $match['procent']; ?>% match<?php echo $bedrijf && $bedrijf['naam'] ? ' met ' . esc_html( $bedrijf['naam'] ) : ''; ?></span>
						<?php endif; ?>
						<?php if ( $k['bevestigd_op'] ) : ?>
							<span class="fine">Bevestigd <?php echo esc_html( flipwork_geleden( $k['bevestigd_op'] ) ); ?></span>
						<?php endif; ?>
						<?php if ( $eigen && ! $k['zichtbaar'] ) : ?>
							<span class="tag">Nog niet online</span>
						<?php endif; ?>
					</div>
					<h1 id="h-k"><?php echo esc_html( $k['functietitel'] ? $k['functietitel'] : 'Kandidaat' ); ?></h1>
					<p class="row k-naam">Naam <?php echo $v( flipwork_naam( $k ), 'l' ); // phpcs:ignore ?></p>
				</div>
				<dl class="facts k-feiten">
					<?php if ( flipwork_vak_tekst( $k ) ) : ?>
						<div><dt>Vakgebied</dt><dd><?php echo esc_html( flipwork_vak_tekst( $k ) ); ?></dd></div>
					<?php endif; ?>
					<div><dt>Ervaring</dt><dd><?php echo esc_html( $bezoeker ? flipwork_ervaring_band( $k['ervaring_jaren'] ) : ( $k['ervaring_jaren'] ? $k['ervaring_jaren'] . ' jaar' : '–' ) ); ?></dd></div>
					<div><dt>Regio</dt><dd><?php echo esc_html( flipwork_regio_tekst( $k ) ? flipwork_regio_tekst( $k ) : '–' ); ?></dd></div>
					<div><dt>Werkplek</dt><dd><?php echo esc_html( flipwork_werkplek_tekst( $k['werkplekken'] ) ? flipwork_werkplek_tekst( $k['werkplekken'] ) : '–' ); ?></dd></div>
					<div><dt>Beschikbaar</dt><dd><?php echo esc_html( $opzeg ? $opzeg : '–' ); ?></dd></div>
				</dl>
			</section>

			<?php if ( $k['samenvatting'] || $k['tools'] ) : ?>
				<section class="card blok" aria-labelledby="h-over">
					<div class="blok-kop">
						<span class="blok-ico"><?php echo flipwork_icon( 'user', 18 ); // phpcs:ignore ?></span>
						<h2 id="h-over">Over mij</h2>
					</div>
					<?php if ( $k['samenvatting'] ) : ?>
						<div class="lees"><?php echo wp_kses_post( wpautop( esc_html( $k['samenvatting'] ) ) ); ?></div>
					<?php endif; ?>
					<?php if ( $k['tools'] ) : ?>
						<div class="stack-s">
							<p class="blok-label">Vaardigheden en tools</p>
							<?php echo flipwork_tools_html( $k['tools'] ); // phpcs:ignore ?>
						</div>
					<?php endif; ?>
				</section>
			<?php endif; ?>

			<?php if ( $k['werkervaring'] ) : ?>
				<section class="card blok" aria-labelledby="h-werk">
					<div class="blok-kop">
						<span class="blok-ico"><?php echo flipwork_icon( 'koffer', 18 ); // phpcs:ignore ?></span>
						<h2 id="h-werk">Werkervaring</h2>
						<span class="fine blok-meta"><?php echo count( $k['werkervaring'] ); ?> <?php echo 1 === count( $k['werkervaring'] ) ? 'functie' : 'functies'; ?></span>
					</div>
					<ol class="tijdlijn">
						<?php foreach ( $k['werkervaring'] as $w ) : ?>
							<?php $w = wp_parse_args( $w, array( 'functie' => '', 'werkgever' => '', 'soort' => '', 'periode' => '', 'tekst' => '' ) ); ?>
							<li class="job">
								<span class="when"><?php echo esc_html( $w['periode'] ); ?></span>
								<div class="stack-s">
									<strong><?php echo esc_html( $w['functie'] ); ?></strong>
									<span class="fine">Werkgever <?php echo $v( $w['werkgever'] ); // phpcs:ignore ?><?php echo $w['soort'] ? ' · ' . esc_html( $w['soort'] ) : ''; ?></span>
									<?php if ( $w['tekst'] ) : ?><p><?php echo esc_html( $w['tekst'] ); ?></p><?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
					</ol>
				</section>
			<?php endif; ?>

			<?php if ( $k['projecten'] ) : ?>
				<section class="card blok" aria-labelledby="h-cases">
					<div class="blok-kop">
						<span class="blok-ico"><?php echo flipwork_icon( 'map', 18 ); // phpcs:ignore ?></span>
						<h2 id="h-cases">Projecten</h2>
						<span class="fine blok-meta">Klantnamen en links pas na een ja</span>
					</div>
					<div class="cases">
						<?php foreach ( $k['projecten'] as $pr ) : ?>
							<?php
							$pr     = wp_parse_args( $pr, array( 'titel' => '', 'klant' => '', 'rol' => '', 'branche' => '', 'tools' => '', 'aanpak' => '', 'link' => '', 'resultaten' => array() ) );
							$res    = array_values( (array) $pr['resultaten'] );
							$eerste = $res ? array_shift( $res ) : null;
							?>
							<div class="case stack-s">
								<?php if ( $eerste && $eerste['cijfer'] ) : ?><div class="big"><?php echo esc_html( $eerste['cijfer'] ); ?></div><?php endif; ?>
								<p><strong><?php echo esc_html( $pr['titel'] ); ?></strong><?php echo $eerste && $eerste['tekst'] ? '<br>' . esc_html( $eerste['tekst'] ) : ''; ?></p>
								<?php foreach ( $res as $r ) : ?>
									<p class="fine"><?php echo $r['cijfer'] ? '<strong>' . esc_html( $r['cijfer'] ) . '</strong> ' : ''; ?><?php echo esc_html( $r['tekst'] ); ?></p>
								<?php endforeach; ?>
								<dl class="kv">
									<?php if ( $pr['rol'] ) : ?><dt>Rol</dt><dd><?php echo esc_html( $pr['rol'] ); ?></dd><?php endif; ?>
									<?php if ( $pr['branche'] ) : ?><dt>Branche</dt><dd><?php echo esc_html( $pr['branche'] ); ?></dd><?php endif; ?>
									<dt>Klant</dt><dd><?php echo $v( $pr['klant'], 's' ); // phpcs:ignore ?></dd>
								</dl>
								<?php if ( $pr['aanpak'] ) : ?><p class="fine"><?php echo esc_html( $pr['aanpak'] ); ?></p><?php endif; ?>
								<?php echo flipwork_tools_html( $pr['tools'] ); // phpcs:ignore ?>
								<?php if ( $toegang && $pr['link'] ) : ?><a class="v-shared" href="<?php echo esc_url( $pr['link'] ); ?>" rel="noopener nofollow" target="_blank">Bekijk het werk</a><?php endif; ?>
							</div>
						<?php endforeach; ?>
					</div>
				</section>
			<?php endif; ?>

			<div class="k-duo<?php echo $k['opleiding'] ? '' : ' k-duo--een'; ?>">
				<?php if ( $k['opleiding'] ) : ?>
					<section class="card blok" aria-labelledby="h-opl">
						<div class="blok-kop">
							<span class="blok-ico"><?php echo flipwork_icon( 'diploma', 18 ); // phpcs:ignore ?></span>
							<h2 id="h-opl">Opleiding en certificaten</h2>
						</div>
						<ul class="opl-lijst">
							<?php foreach ( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n|;/', $k['opleiding'] ) ) ) as $regel ) : ?>
								<li><?php echo esc_html( $regel ); ?></li>
							<?php endforeach; ?>
						</ul>
					</section>
				<?php endif; ?>

				<section class="card blok blok--contact" aria-labelledby="h-contact">
					<div class="blok-kop">
						<span class="blok-ico"><?php echo flipwork_icon( 'slot', 18 ); // phpcs:ignore ?></span>
						<h2 id="h-contact">Contactgegevens</h2>
						<span class="tag tag--ink blok-meta">Alleen na ja</span>
					</div>
					<dl class="contact-kv">
						<dt>Naam</dt><dd><?php echo $v( flipwork_naam( $k ) ); // phpcs:ignore ?></dd>
						<dt>E-mail</dt><dd><span class="v-pub"><?php echo flipwork_redact( 'l' ); // phpcs:ignore ?></span><?php if ( $toegang ) : ?><span class="v-shared"><a href="mailto:<?php echo esc_attr( $k['email'] ); ?>"><?php echo esc_html( $k['email'] ); ?></a></span><?php endif; ?></dd>
						<dt>Telefoon</dt><dd><?php echo $v( $k['telefoon'] ); // phpcs:ignore ?></dd>
						<dt>LinkedIn</dt><dd><span class="v-pub"><?php echo flipwork_redact( 'l' ); // phpcs:ignore ?></span><?php if ( $toegang ) : ?><span class="v-shared"><?php echo $k['linkedin'] ? '<a href="' . esc_url( $k['linkedin'] ) . '" rel="noopener nofollow" target="_blank">' . esc_html( preg_replace( '#^https?://(www\.)?#', '', $k['linkedin'] ) ) . '</a>' : '<span class="fine">niet ingevuld</span>'; // phpcs:ignore ?></span><?php endif; ?></dd>
						<?php if ( $toegang && $k['cv'] && ! flipwork_in_editor() ) : ?>
							<dt class="v-shared">Cv</dt><dd class="v-shared"><a href="<?php echo esc_url( flipwork_cv_url( $k['id'] ) ); ?>">Download cv</a></dd>
						<?php endif; ?>
					</dl>
				</section>
			</div>
		</article>

		<aside class="sticky-side stack">
			<div class="card side-card">
				<?php if ( $k['salaris_min'] ) : ?>
					<div><div class="fine">Salarisindicatie van de kandidaat</div><span class="salaris"><?php echo esc_html( flipwork_salaris_band_tekst( $k['salaris_min'] ) ); ?></span> <span class="fine">per maand, bruto</span></div>
				<?php endif; ?>
				<?php if ( $eigen ) : ?>
					<p class="fine">Dit is je eigen profiel. Bedrijven zien het zonder de zwarte balken pas na jouw ja.</p>
					<a class="btn btn--primary" href="<?php echo esc_url( flipwork_page_url( 'profiel' ) ); ?>">Profiel bewerken</a>
				<?php elseif ( $bezoeker ) : ?>
					<p><strong>Interesse in deze kandidaat?</strong></p>
					<p class="fine">Met een account als werkgever zie je de ervaring in jaren, de salarisindicatie en je matchpercentage, en stuur je een aanbod. Zegt de kandidaat ja, dan zie je naam en contactgegevens.</p>
					<?php if ( ! is_user_logged_in() ) : ?>
						<a class="btn btn--primary" href="<?php echo esc_url( add_query_arg( 'rol', 'werkgever', flipwork_page_url( 'registreren' ) ) ); ?>">Account maken als werkgever</a>
						<a class="btn btn--ghost" href="<?php echo esc_url( flipwork_page_url( 'inloggen', array( 'redirect_to' => rawurlencode( $k['url'] ) ) ) ); ?>">Inloggen</a>
					<?php elseif ( flipwork_is_werkgever() ) : ?>
						<p class="fine">We controleren je bedrijf nog. Je krijgt een mail zodra je kunt zoeken en een aanbod kunt sturen.</p>
					<?php endif; ?>
				<?php elseif ( flipwork_can_search() ) : ?>
					<?php $waarschuwing = flipwork_aangenomen_waarschuwing( $k['id'] ); ?>
					<?php if ( $waarschuwing ) : ?>
						<p class="note note--waarschuwing"><?php echo esc_html( $waarschuwing ); ?></p>
					<?php endif; ?>
					<?php if ( $aanbod ) : ?>
						<p class="fine">Je stuurde <?php echo esc_html( flipwork_geleden( $aanbod['datum'] ) ); ?> een aanbod: <?php echo flipwork_status_tag( $aanbod['status'], $aanbod['akkoord'] ); // phpcs:ignore ?></p>
						<?php if ( 'tegenvoorstel' === $aanbod['status'] ) : ?>
							<?php echo flipwork_aanbod_knop( $k, 'Aanbod aanpassen', 'btn btn--primary', $aanbod ); // phpcs:ignore ?>
						<?php endif; ?>
						<a class="btn btn--ghost" href="<?php echo esc_url( flipwork_page_url( 'dashboard' ) . '#verstuurd' ); ?>">Bekijk op je overzicht</a>
					<?php else : ?>
						<p class="fine">Jij biedt een eigen bedrag, daarna beslist de kandidaat.</p>
						<?php echo flipwork_aanbod_knop( $k, 'Aanbod sturen', 'btn btn--primary' ); // phpcs:ignore ?>
					<?php endif; ?>
					<?php echo flipwork_bewaar_knop( $k['id'], 'tekst' ); // phpcs:ignore ?>
				<?php endif; ?>
			</div>

			<?php if ( ! empty( $match['ingevuld'] ) && $match['redenen'] ) : ?>
				<div class="card stack-s">
					<div class="between"><h3 class="why-kop">Waarom deze match</h3><span class="match-tag"><?php echo (int) $match['procent']; ?>%</span></div>
					<ul class="why">
						<?php foreach ( $match['redenen'] as $r ) : ?>
							<li<?php echo $r[1] ? '' : ' class="mis"'; ?>><?php echo esc_html( $r[0] ); ?></li>
						<?php endforeach; ?>
					</ul>
					<p class="fine">Berekend op je bedrijfsprofiel en wie je zoekt.</p>
				</div>
			<?php endif; ?>

			<div class="card share-list">
				<h3>Wat deelt de kandidaat na een ja</h3>
				<p class="fine"><?php echo esc_html( $bezoeker ? 'Zichtbaar voor iedereen' : 'Nu al zichtbaar' ); ?></p>
				<ul>
					<?php foreach ( $bezoeker ? array( 'Functie, ervaring, provincie en werkplek', 'Vaardigheden, opleiding en certificaten', 'Projecten en eventuele resultaten', 'Werkervaring zonder werkgever' ) : array( 'Functie, ervaring, regio en werkplek', 'Vaardigheden, opleiding en certificaten', 'Projecten en eventuele resultaten', 'Werkervaring zonder werkgever', 'Salarisindicatie, als bandbreedte' ) as $t ) : ?>
						<li><span class="ok-ico"><?php echo flipwork_icon( 'check', 16 ); // phpcs:ignore ?></span><?php echo esc_html( $t ); ?></li>
					<?php endforeach; ?>
				</ul>
				<?php if ( $bezoeker ) : ?>
					<p class="fine">Voor werkgevers met een account</p>
					<ul>
						<?php foreach ( array( 'Ervaring in jaren', 'Salarisindicatie, als bandbreedte', 'Matchpercentage met je bedrijf' ) as $t ) : ?>
							<li><span class="redact redact--ico" aria-hidden="true"></span><?php echo esc_html( $t ); ?></li>
						<?php endforeach; ?>
					</ul>
				<?php endif; ?>
				<p class="fine">Pas na een ja</p>
				<ul>
					<?php foreach ( array( 'Voor- en achternaam', 'Namen van werkgevers', 'Projectnamen en klanten', 'Links naar werk', 'E-mail, telefoon en LinkedIn' ) as $t ) : ?>
						<li><span class="redact redact--ico" aria-hidden="true"></span><?php echo esc_html( $t ); ?></li>
					<?php endforeach; ?>
				</ul>
			</div>
		</aside>
	</div>
</div>
