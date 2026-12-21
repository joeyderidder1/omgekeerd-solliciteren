<?php
/**
 * Eenmalige overstap naar de naam Flipwork (plugin 4.0.0).
 *
 * Tot versie 3.5 had het platform een andere naam. Die oude naam zat ook in de database: in de namen van
 * instellingen, gebruikers- en berichtgegevens, rollen, blokken op pagina's, shortcodes, menu's, twee eigen
 * tabellen, cron-taken, de themamap en de pluginmap. Dit bestand zet dat bij de eerste keer laden van 4.0.0
 * allemaal om naar Flipwork, zonder dat er gegevens verloren gaan:
 *
 * - Instellingen, gebruikersgegevens, berichtgegevens, term- en reactiegegevens: namen en waarden (ook in
 *   opgeslagen arrays, veilig opnieuw geserialiseerd).
 * - Pagina's, berichten, sjablonen uit de Site-editor en globale stijlen: blokken, klassen, shortcodes en tekst.
 * - Rollen (kandidaat en werkgever) en de rollen van alle gebruikers.
 * - De tabellen voor de e-maillog en de vooraanmeldingen.
 * - Het actieve thema en de lijst met actieve plugins.
 * - Daarna worden de overstap-plugin en de oude themamap opgeruimd.
 *
 * Webadressen en e-mailadressen met de oude naam blijven staan (die kunnen nog werken); de overstap meldt
 * ze in wp-admin, samen met pagina's die een andere vacaturesite bij naam noemen, zodat je ze zelf nakijkt.
 *
 * Dit bestand mag weg zodra elke installatie op 4.0.0 of hoger staat (zie wordpress/UPDATES.md).
 */

defined( 'ABSPATH' ) || exit;

/** De oude naam, alleen nodig om oude gegevens te herkennen. Staat alleen in dit bestand en in de overstap-plugin. */
const FLIPWORK_OUDE_NAAM = 'deedni';

/** Klaar met de overstap (of nooit nodig geweest)? */
function flipwork_overstap_klaar() {
	return (bool) get_option( 'flipwork_overstap_klaar' );
}

/**
 * Staan er nog gegevens onder de oude naam die eerst moeten worden omgezet? Zolang dat zo is, maken
 * activeren en bijwerken niets nieuws aan (anders zouden pagina's en menu's dubbel worden gemaakt).
 */
function flipwork_overstap_bezig() {
	static $bezig = null;
	if ( flipwork_overstap_klaar() ) {
		return false;
	}
	if ( null === $bezig ) {
		global $wpdb;
		$bezig = (bool) $wpdb->get_var( $wpdb->prepare( "SELECT option_id FROM {$wpdb->options} WHERE option_name = %s LIMIT 1", FLIPWORK_OUDE_NAAM . '_db_version' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		if ( ! $bezig ) {
			update_option( 'flipwork_overstap_klaar', 'nieuw', true );
		}
	}
	return $bezig;
}

/** Het plugin-bestand van de oude plugin, zoals het in active_plugins staat. */
function flipwork_overstap_oude_plugin() {
	return FLIPWORK_OUDE_NAAM . '-core/' . FLIPWORK_OUDE_NAAM . '-core.php';
}

/**
 * Start de overstap. Wordt aangeroepen zodra de plugin geladen wordt, vóór het thema en vóór 'init'.
 */
function flipwork_overstap() {
	// De oude plugin uit de lijst met actieve plugins halen (vanaf het volgende verzoek laadt alleen Flipwork Core).
	$actief = (array) get_option( 'active_plugins', array() );
	$nieuw  = plugin_basename( FLIPWORK_FILE );
	// Alleen vanaf de gewone plek; draait Flipwork Core nog vanuit de overstap-map, dan blijft die actief.
	if ( ( 'flipwork-core/flipwork-core.php' === $nieuw && in_array( flipwork_overstap_oude_plugin(), $actief, true ) ) || count( array_unique( $actief ) ) !== count( $actief ) ) {
		$lijst = array();
		foreach ( $actief as $p ) {
			$lijst[] = ( flipwork_overstap_oude_plugin() === $p && 'flipwork-core/flipwork-core.php' === $nieuw ) ? $nieuw : $p;
		}
		$lijst = array_values( array_unique( $lijst ) );
		sort( $lijst );
		update_option( 'active_plugins', $lijst );
	}

	if ( ! flipwork_overstap_bezig() ) {
		if ( is_admin() ) {
			add_action( 'admin_init', 'flipwork_overstap_opruimen' );
			add_action( 'admin_notices', 'flipwork_overstap_melding' );
		}
		return;
	}

	// Draait de volledige oude plugin in dit verzoek nog mee (handmatig geüpload naast de oude)? Dan pas bij
	// het volgende verzoek omzetten, als die niet meer geladen wordt. Anders maakt de oude plugin alles opnieuw aan.
	if ( defined( strtoupper( FLIPWORK_OUDE_NAAM ) . '_VERSION' ) ) {
		return;
	}

	// Het oude thema is nog actief, maar het Flipwork-thema staat er nog niet: dan wachten, anders mist de site
	// zijn kop en voet. De overstap-plugin zet het thema er zelf neer; bij handmatig installeren doe je dat eerst.
	$oud_thema = get_option( 'template' ) === FLIPWORK_OUDE_NAAM || get_option( 'stylesheet' ) === FLIPWORK_OUDE_NAAM;
	if ( $oud_thema && ! wp_get_theme( 'flipwork' )->exists() ) {
		add_action( 'admin_notices', 'flipwork_overstap_melding_thema' );
		return;
	}

	if ( ! flipwork_overstap_slot() ) {
		return;
	}
	flipwork_overstap_uitvoeren();
}

/**
 * Eén verzoek tegelijk zet om. Een ander verzoek wacht even (maximaal 15 seconden) tot dat klaar is.
 *
 * @return bool true als dit verzoek moet omzetten.
 */
function flipwork_overstap_slot() {
	global $wpdb;
	if ( add_option( 'flipwork_overstap_slot', time(), '', false ) ) {
		return true;
	}
	$sinds = (int) $wpdb->get_var( "SELECT option_value FROM {$wpdb->options} WHERE option_name = 'flipwork_overstap_slot'" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	if ( $sinds && time() - $sinds > 300 ) {
		// Een eerdere poging is halverwege gestopt: opnieuw (elke stap kan veilig nog een keer).
		$wpdb->update( $wpdb->options, array( 'option_value' => time() ), array( 'option_name' => 'flipwork_overstap_slot' ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		return true;
	}
	for ( $i = 0; $i < 30; $i++ ) {
		usleep( 500000 );
		if ( $wpdb->get_var( "SELECT option_id FROM {$wpdb->options} WHERE option_name = 'flipwork_overstap_klaar'" ) ) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery
			wp_cache_flush();
			return false;
		}
	}
	return false;
}

/**
 * Vervangt de oude naam in één stuk tekst.
 * - In namen, klassen, blokken, sleutels en paden (aan een _ - / . of letter vast): flipwork.
 * - Als losse naam in lopende tekst: Flipwork.
 * - Webadressen en e-mailadressen (naam.nl, @naam.nl) blijven staan.
 * Met $naam = true gaat het om een naam of sleutel: dan altijd flipwork.
 */
function flipwork_overstap_tekst( $s, $naam = false ) {
	if ( ! is_string( $s ) || false === stripos( $s, FLIPWORK_OUDE_NAAM ) ) {
		return $s;
	}
	if ( $naam ) {
		// Een naam of sleutel (optienaam, slug, posttype): altijd kleine letters.
		return str_ireplace( FLIPWORK_OUDE_NAAM, 'flipwork', $s );
	}
	return preg_replace_callback(
		'/' . FLIPWORK_OUDE_NAAM . '/i',
		function ( $m ) use ( $s ) {
			$woord = $m[0][0];
			$pos   = $m[0][1];
			$voor  = $pos > 0 ? $s[ $pos - 1 ] : '';
			$na    = (string) substr( $s, $pos + strlen( $woord ), 12 );
			if ( preg_match( '/^\.(nl|com|net|org|eu|be|io|nu|app|work|co)\b/i', $na ) ) {
				return $woord;
			}
			$hoofd = strtoupper( $woord ) === $woord;
			if ( preg_match( '/[A-Za-z0-9_$.\/\-]/', $voor ) || preg_match( '/^([A-Za-z0-9_\/\-]|[.:][A-Za-z])/', $na )
				|| ( '"' === $voor && preg_match( '/"theme"\s*:\s*"$/', substr( $s, max( 0, $pos - 20 ), min( 20, $pos ) ) ) ) ) {
				return $hoofd ? 'FLIPWORK' : ( ctype_upper( $woord[0] ) ? 'Flipwork' : 'flipwork' );
			}
			return $hoofd ? 'FLIPWORK' : 'Flipwork';
		},
		$s,
		-1,
		$telling,
		PREG_OFFSET_CAPTURE
	);
}

/** Vervangt de oude naam in een waarde, ook in arrays en objecten (sleutels en waarden). */
function flipwork_overstap_waarde( $v ) {
	if ( is_string( $v ) ) {
		if ( is_serialized( $v ) ) {
			$los = @unserialize( $v, array( 'allowed_classes' => false ) ); // phpcs:ignore
			if ( false !== $los || 'b:0;' === $v ) {
				return serialize( flipwork_overstap_waarde( $los ) ); // phpcs:ignore
			}
		}
		return flipwork_overstap_tekst( $v );
	}
	if ( is_array( $v ) ) {
		$uit = array();
		foreach ( $v as $k => $x ) {
			$uit[ is_string( $k ) ? flipwork_overstap_tekst( $k ) : $k ] = flipwork_overstap_waarde( $x );
		}
		return $uit;
	}
	if ( is_object( $v ) && ! ( $v instanceof __PHP_Incomplete_Class ) ) {
		foreach ( get_object_vars( $v ) as $k => $x ) {
			$v->$k = flipwork_overstap_waarde( $x );
		}
	}
	return $v;
}

/** Een waarde uit de database omzetten: geserialiseerd blijft geserialiseerd. */
function flipwork_overstap_db_waarde( $ruw ) {
	if ( ! is_string( $ruw ) ) {
		return $ruw;
	}
	if ( is_serialized( $ruw ) ) {
		$los = @unserialize( $ruw, array( 'allowed_classes' => true ) ); // phpcs:ignore
		if ( false === $los && 'b:0;' !== $ruw ) {
			return $ruw; // Kapotte of onleesbare data: niet aankomen.
		}
		return serialize( flipwork_overstap_waarde( $los ) ); // phpcs:ignore
	}
	return flipwork_overstap_tekst( $ruw );
}

/** De hele overstap. Elke stap kan veilig opnieuw, als een eerdere poging halverwege stopte. */
function flipwork_overstap_uitvoeren() {
	global $wpdb;
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore
	}
	$oud  = FLIPWORK_OUDE_NAAM;
	$like = '%' . $wpdb->esc_like( $oud ) . '%';
	$log  = array();

	// 1. Tijdelijke gegevens (caches, updatecontroles, tellers) met de oude naam: weggooien, die komen vanzelf terug.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE (option_name LIKE '\\_transient\\_%%' OR option_name LIKE '\\_site\\_transient\\_%%') AND (option_name LIKE %s OR option_value LIKE %s)", $like, $like ) ); // phpcs:ignore

	// 2. Instellingen: naam en waarde. active_plugins, het thema en de slot-instelling apart.
	$overslaan = array( 'active_plugins', 'template', 'stylesheet', 'flipwork_overstap_slot' );
	$rijen     = $wpdb->get_results( $wpdb->prepare( "SELECT option_id, option_name, option_value FROM {$wpdb->options} WHERE option_name LIKE %s OR option_value LIKE %s", $like, $like ) ); // phpcs:ignore
	foreach ( $rijen as $r ) {
		if ( in_array( $r->option_name, $overslaan, true ) ) {
			continue;
		}
		$naam   = flipwork_overstap_tekst( $r->option_name, true );
		$waarde = flipwork_overstap_db_waarde( $r->option_value );
		if ( $naam !== $r->option_name ) {
			// Bestaat de nieuwe naam al (bijvoorbeeld een standaardwaarde)? De oude, echte waarde wint.
			$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s", $naam ) ); // phpcs:ignore
		}
		$wpdb->update( $wpdb->options, array( 'option_name' => $naam, 'option_value' => $waarde ), array( 'option_id' => $r->option_id ) ); // phpcs:ignore
	}
	$log[] = count( $rijen ) . ' instellingen';

	// 3. Meta van gebruikers, berichten, termen en reacties. Ook de oude korte sleutels (_dn_...) van kandidaten.
	$metas = array(
		array( $wpdb->usermeta, 'umeta_id' ),
		array( $wpdb->postmeta, 'meta_id' ),
		array( $wpdb->termmeta, 'meta_id' ),
		array( $wpdb->commentmeta, 'meta_id' ),
	);
	foreach ( $metas as $m ) {
		list( $tabel, $id ) = $m;
		$rijen = $wpdb->get_results( $wpdb->prepare( "SELECT {$id} AS id, meta_key, meta_value FROM {$tabel} WHERE meta_key LIKE %s OR meta_value LIKE %s OR meta_key LIKE '\\_dn\\_%%'", $like, $like ) ); // phpcs:ignore
		foreach ( $rijen as $r ) {
			$sleutel = flipwork_overstap_tekst( (string) $r->meta_key, true );
			if ( 0 === strpos( $sleutel, '_dn_' ) ) {
				$sleutel = '_fw_' . substr( $sleutel, 4 );
			}
			$wpdb->update( $tabel, array( 'meta_key' => $sleutel, 'meta_value' => flipwork_overstap_db_waarde( $r->meta_value ) ), array( $id => $r->id ) ); // phpcs:ignore
		}
		$log[] = count( $rijen ) . ' rijen in ' . $tabel;
	}

	// 4. Pagina's, berichten, menu-items, sjablonen en stijlen uit de Site-editor.
	$kolommen = array( 'post_content', 'post_title', 'post_excerpt', 'post_name', 'post_content_filtered', 'post_type' );
	$where    = implode( ' OR ', array_map( function ( $k ) { return "{$k} LIKE %s"; }, $kolommen ) );
	$rijen    = $wpdb->get_results( $wpdb->prepare( "SELECT ID, " . implode( ', ', $kolommen ) . " FROM {$wpdb->posts} WHERE {$where}", array_fill( 0, count( $kolommen ), $like ) ) ); // phpcs:ignore
	foreach ( $rijen as $r ) {
		$nieuw = array();
		foreach ( $kolommen as $k ) {
			$nieuw[ $k ] = flipwork_overstap_tekst( (string) $r->$k, in_array( $k, array( 'post_name', 'post_type' ), true ) );
		}
		$wpdb->update( $wpdb->posts, $nieuw, array( 'ID' => $r->ID ) ); // phpcs:ignore
		clean_post_cache( (int) $r->ID );
	}
	$log[] = count( $rijen ) . ' berichten en pagina\'s';

	// 5. Termen (menu's, de koppeling van sjablonen aan het thema) en taxonomieën.
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT term_id, name, slug FROM {$wpdb->terms} WHERE name LIKE %s OR slug LIKE %s", $like, $like ) ) as $r ) { // phpcs:ignore
		// Een term die precies de oude naam heeft, is de koppeling van sjablonen en stijlen aan het thema (wp_theme): die wordt flipwork.
		$naam = strtolower( $r->name ) === FLIPWORK_OUDE_NAAM ? 'flipwork' : flipwork_overstap_tekst( $r->name );
		$wpdb->update( $wpdb->terms, array( 'name' => $naam, 'slug' => flipwork_overstap_tekst( $r->slug, true ) ), array( 'term_id' => $r->term_id ) ); // phpcs:ignore
	}
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT term_taxonomy_id, taxonomy, description FROM {$wpdb->term_taxonomy} WHERE taxonomy LIKE %s OR description LIKE %s", $like, $like ) ) as $r ) { // phpcs:ignore
		$wpdb->update( $wpdb->term_taxonomy, array( 'taxonomy' => flipwork_overstap_tekst( $r->taxonomy, true ), 'description' => flipwork_overstap_tekst( $r->description ) ), array( 'term_taxonomy_id' => $r->term_taxonomy_id ) ); // phpcs:ignore
	}
	foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT comment_ID, comment_content FROM {$wpdb->comments} WHERE comment_content LIKE %s", $like ) ) as $r ) { // phpcs:ignore
		$wpdb->update( $wpdb->comments, array( 'comment_content' => flipwork_overstap_tekst( $r->comment_content ) ), array( 'comment_ID' => $r->comment_ID ) ); // phpcs:ignore
	}

	// 6. De eigen tabellen: e-maillog en vooraanmeldingen. Eerst de naam, dan de tekst erin.
	foreach ( array( 'maillog', 'aanmeldingen' ) as $soort ) {
		$van  = $wpdb->prefix . $oud . '_' . $soort;
		$naar = $wpdb->prefix . 'flipwork_' . $soort;
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $van ) ) ) === $van ) { // phpcs:ignore
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $naar ) ) ) === $naar ) { // phpcs:ignore
				if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$naar}`" ) > 0 ) { // phpcs:ignore
					$log[] = "tabel {$naar} bestond al met inhoud: {$van} niet hernoemd";
					continue;
				}
				$wpdb->query( "DROP TABLE `{$naar}`" ); // phpcs:ignore
			}
			$fouten = $wpdb->suppress_errors( true );
			$wpdb->query( "RENAME TABLE `{$van}` TO `{$naar}`" ); // phpcs:ignore
			$wpdb->suppress_errors( $fouten );
			if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $naar ) ) ) !== $naar ) { // phpcs:ignore
				flipwork_overstap_tabel_kopieren( $van, $naar, $soort );
			}
		}
		if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $naar ) ) ) !== $naar ) { // phpcs:ignore
			continue;
		}
		$tekstkolommen = array();
		foreach ( (array) $wpdb->get_results( "SHOW COLUMNS FROM `{$naar}`" ) as $c ) { // phpcs:ignore
			if ( preg_match( '/char|text/i', $c->Type ) ) {
				$tekstkolommen[] = $c->Field;
			}
		}
		if ( ! $tekstkolommen ) {
			continue;
		}
		$where = implode( ' OR ', array_map( function ( $k ) { return "`{$k}` LIKE %s"; }, $tekstkolommen ) );
		$rijen = $wpdb->get_results( $wpdb->prepare( "SELECT * FROM `{$naar}` WHERE {$where}", array_fill( 0, count( $tekstkolommen ), $like ) ), ARRAY_A ); // phpcs:ignore
		foreach ( $rijen as $r ) {
			$nieuw = array();
			foreach ( $tekstkolommen as $k ) {
				$nieuw[ $k ] = flipwork_overstap_db_waarde( $r[ $k ] );
			}
			$wpdb->update( $naar, $nieuw, array( 'id' => $r['id'] ) ); // phpcs:ignore
		}
		$log[] = count( $rijen ) . ' rijen in ' . $naar;
	}

	// 7. Het thema: van de oude themamap naar het Flipwork-thema (alle aanpassingen uit de Site-editor zijn in stap 4 en 5 al meeverhuisd).
	foreach ( array( 'template', 'stylesheet' ) as $optie ) {
		if ( get_option( $optie ) === $oud && wp_get_theme( 'flipwork' )->exists() ) {
			update_option( $optie, 'flipwork' );
		}
	}

	// 8. Rewrite-regels opnieuw laten opbouwen en alle caches legen.
	delete_option( 'rewrite_rules' );
	wp_cache_flush();
	if ( isset( $GLOBALS['wp_roles'] ) && $GLOBALS['wp_roles'] instanceof WP_Roles ) {
		$GLOBALS['wp_roles']->for_site();
	}

	update_option( 'flipwork_overstap_rest', flipwork_overstap_rest_zoeken(), false );
	update_option( 'flipwork_overstap_klaar', gmdate( 'c' ) . ' ' . implode( ', ', $log ), true );
	delete_option( 'flipwork_overstap_slot' );
}

/**
 * Reserve als de database RENAME TABLE niet kent: nieuwe tabel aanmaken met de installatie van de plugin,
 * de rijen overzetten en pas na een geslaagde controle de oude tabel weghalen.
 */
function flipwork_overstap_tabel_kopieren( $van, $naar, $soort ) {
	global $wpdb;
	$installeer = 'flipwork_' . $soort . '_installeer';
	if ( ! function_exists( $installeer ) ) {
		return;
	}
	$installeer();
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $naar ) ) ) !== $naar ) { // phpcs:ignore
		return;
	}
	$oud  = wp_list_pluck( (array) $wpdb->get_results( "SHOW COLUMNS FROM `{$van}`" ), 'Field' ); // phpcs:ignore
	$nieuw = wp_list_pluck( (array) $wpdb->get_results( "SHOW COLUMNS FROM `{$naar}`" ), 'Field' ); // phpcs:ignore
	$kolommen = '`' . implode( '`, `', array_intersect( $oud, $nieuw ) ) . '`';
	$wpdb->query( "DELETE FROM `{$naar}`" ); // phpcs:ignore
	$wpdb->query( "INSERT INTO `{$naar}` ({$kolommen}) SELECT {$kolommen} FROM `{$van}`" ); // phpcs:ignore
	if ( (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$naar}`" ) === (int) $wpdb->get_var( "SELECT COUNT(*) FROM `{$van}`" ) ) { // phpcs:ignore
		$wpdb->query( "DROP TABLE `{$van}`" ); // phpcs:ignore
	}
}

/**
 * Wat niet automatisch kan: webadressen en e-mailadressen met de oude naam, en inhoud die een
 * andere vacaturesite bij naam noemt. Die laat de overstap zien in wp-admin.
 */
function flipwork_overstap_rest_zoeken() {
	global $wpdb;
	$rest = array();
	$zoek = array(
		FLIPWORK_OUDE_NAAM => 'de oude naam (in een webadres of e-mailadres)',
		strrev( FLIPWORK_OUDE_NAAM ) => 'een andere vacaturesite bij naam',
	);
	foreach ( $zoek as $woord => $waarom ) {
		$like = '%' . $wpdb->esc_like( $woord ) . '%';
		$ids  = $wpdb->get_col( $wpdb->prepare( "SELECT ID FROM {$wpdb->posts} WHERE post_status IN ('publish','draft','pending','private','future') AND post_type NOT IN ('revision') AND (post_content LIKE %s OR post_title LIKE %s OR post_excerpt LIKE %s) LIMIT 50", $like, $like, $like ) ); // phpcs:ignore
		foreach ( $ids as $id ) {
			$rest[] = array( 'post' => (int) $id, 'waarom' => $waarom );
		}
		$opties = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_value LIKE %s AND option_name NOT LIKE '\\_%%' AND option_name NOT IN ('flipwork_overstap_klaar','flipwork_overstap_rest','recently_activated','uninstall_plugins') LIMIT 20", $like ) ); // phpcs:ignore
		foreach ( $opties as $naam ) {
			$rest[] = array( 'optie' => $naam, 'waarom' => $waarom );
		}
	}
	return $rest;
}

/**
 * Opruimen na de overstap (in wp-admin): de overstap-plugin en de oude themamap. Alleen als ze niet meer
 * actief zijn, en alleen als WordPress zelf bestanden mag schrijven (anders een melding).
 */
function flipwork_overstap_opruimen() {
	if ( ! current_user_can( 'activate_plugins' ) || get_option( 'flipwork_overstap_opgeruimd' ) ) {
		return;
	}
	$oud     = FLIPWORK_OUDE_NAAM;
	$mappen  = array();
	$actief  = (array) get_option( 'active_plugins', array() );
	$brug    = WP_PLUGIN_DIR . '/' . $oud . '-core';
	if ( is_dir( $brug ) && ! in_array( flipwork_overstap_oude_plugin(), $actief, true ) && file_exists( $brug . '/flipwork-core/flipwork-core.php' )
		&& 0 !== strpos( wp_normalize_path( FLIPWORK_DIR ), wp_normalize_path( $brug ) ) ) {
		$mappen[] = $brug; // De overstap-plugin (bevat zelf een kopie van Flipwork Core).
	}
	$thema = get_theme_root() . '/' . $oud;
	if ( is_dir( $thema ) && get_option( 'template' ) !== $oud && get_option( 'stylesheet' ) !== $oud ) {
		$mappen[] = $thema;
	}
	$over = array();
	if ( $mappen ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		if ( 'direct' === get_filesystem_method() && WP_Filesystem() ) {
			global $wp_filesystem;
			foreach ( $mappen as $map ) {
				if ( ! $wp_filesystem->delete( $map, true ) ) {
					$over[] = $map;
				}
			}
		} else {
			$over = $mappen;
		}
	}
	// De volledige oude plugin (bij handmatig installeren) laten we staan: die verwijder je zelf onder Plugins.
	if ( is_dir( WP_PLUGIN_DIR . '/' . $oud . '-core' ) && ! in_array( $brug, $mappen, true ) ) {
		$over[] = WP_PLUGIN_DIR . '/' . $oud . '-core';
	}
	update_option( 'flipwork_overstap_opgeruimd', $over ? array_values( array_unique( $over ) ) : 1, false );
	wp_clean_plugins_cache( false );
	wp_clean_themes_cache( false );
}

/** Melding in wp-admin: wat je na de overstap zelf nog moet nakijken. */
function flipwork_overstap_melding() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	if ( isset( $_GET['flipwork_overstap_gezien'] ) && check_admin_referer( 'flipwork_overstap_gezien' ) ) { // phpcs:ignore
		update_option( 'flipwork_overstap_gezien', 1, false );
		return;
	}
	if ( get_option( 'flipwork_overstap_gezien' ) || 'nieuw' === get_option( 'flipwork_overstap_klaar' ) ) {
		return;
	}
	$rest = (array) get_option( 'flipwork_overstap_rest', array() );
	$over = get_option( 'flipwork_overstap_opgeruimd' );
	echo '<div class="notice notice-success"><p><strong>De site heet nu Flipwork.</strong> Instellingen, gebruikers, pagina\'s, menu\'s, blokken, sjablonen en de e-maillog zijn omgezet.</p>';
	if ( is_array( $over ) && $over ) {
		echo '<p>Deze oude mappen kon WordPress niet zelf weghalen. Verwijder ze via Plugins of Thema\'s, of via FTP:</p><ul style="list-style:disc;padding-left:20px">';
		foreach ( $over as $map ) {
			echo '<li><code>' . esc_html( str_replace( ABSPATH, '', $map ) ) . '</code></li>';
		}
		echo '</ul>';
	}
	if ( $rest ) {
		echo '<p>Kijk deze nog zelf na:</p><ul style="list-style:disc;padding-left:20px">';
		foreach ( $rest as $r ) {
			if ( ! empty( $r['post'] ) ) {
				echo '<li><a href="' . esc_url( (string) get_edit_post_link( $r['post'] ) ) . '">' . esc_html( get_the_title( $r['post'] ) ?: '#' . $r['post'] ) . '</a>: ' . esc_html( $r['waarom'] ) . '</li>';
			} elseif ( ! empty( $r['optie'] ) ) {
				echo '<li>Instelling <code>' . esc_html( $r['optie'] ) . '</code>: ' . esc_html( $r['waarom'] ) . '</li>';
			}
		}
		echo '</ul>';
	}
	echo '<p><a class="button" href="' . esc_url( wp_nonce_url( add_query_arg( 'flipwork_overstap_gezien', 1 ), 'flipwork_overstap_gezien' ) ) . '">Begrepen, verberg deze melding</a></p></div>';
}

function flipwork_overstap_melding_thema() {
	if ( ! current_user_can( 'switch_themes' ) ) {
		return;
	}
	echo '<div class="notice notice-error"><p><strong>Flipwork Core:</strong> upload eerst het Flipwork-thema (<code>flipwork-thema.zip</code>) onder Weergave &gt; Thema\'s. Daarna zet de plugin je instellingen en pagina\'s vanzelf om.</p></div>';
}
