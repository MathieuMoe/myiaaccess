<?php
/**
 * Corrections côté serveur : la page est corrigée avant d'être envoyée au visiteur (pas de script
 * ajouté dans le navigateur, pas de bouton superposé). Chaque correction se coupe dans les réglages.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MYIAACC_Fix {

	/** Corrections disponibles : clé => libellé, règle(s) corrigée(s), explication. */
	public static function catalog() {
		return array(
			'alt'    => array( 'Textes alternatifs depuis la médiathèque', array( 'img-alt', 'img-alt-file' ), 'Les images insérées avant que leur description soit écrite gardent souvent un alt vide dans le contenu. La description de la médiathèque est ajoutée à l’affichage ; les images décoratives reçoivent alt="".' ),
			'zoom'   => array( 'Zoom autorisé sur mobile', array( 'zoom' ), 'Retire « user-scalable=no » et « maximum-scale » de la balise viewport du thème : les visiteurs malvoyants peuvent agrandir.' ),
			'lang'   => array( 'Langue de la page', array( 'html-lang' ), 'Ajoute lang="' . esc_attr( str_replace( '_', '-', get_locale() ) ) . '" si le thème l’a oublié : la synthèse vocale lit avec le bon accent.' ),
			'iframe' => array( 'Titre des vidéos et cartes intégrées', array( 'iframe-title' ), 'Donne un titre aux cadres YouTube, Vimeo, Google Maps, Calendly… : « Vidéo YouTube », « Carte Google Maps ».' ),
			'newwin' => array( 'Liens vers une nouvelle fenêtre signalés', array( 'link-newwin' ), 'Ajoute « (nouvelle fenêtre) », lu par les lecteurs d’écran et invisible à l’écran.' ),
			'labels' => array( 'Champs sans étiquette nommés', array( 'field-placeholder', 'button-empty' ), 'Un champ qui n’a qu’un texte d’exemple (« Rechercher… ») reçoit ce texte comme nom (aria-label), et le bouton loupe du bloc Recherche de WordPress est nommé « Rechercher ». Une étiquette visible reste préférable.' ),
			'skip'   => array( 'Lien « Aller au contenu »', array( 'skip-link' ), 'Ajoute en début de page un lien vers le contenu principal, visible quand on navigue au clavier (seulement si le thème n’en a pas).' ),
		);
	}

	public static function enabled( $key ) {
		return (bool) MYIAACC_Settings::get( 'fix_' . $key );
	}

	public static function any() {
		foreach ( array_keys( self::catalog() ) as $k ) {
			if ( self::enabled( $k ) ) {
				return true;
			}
		}
		return false;
	}

	/** Règles couvertes par les corrections actives. */
	public static function fixed_rules() {
		$out = array();
		foreach ( self::catalog() as $k => $c ) {
			if ( self::enabled( $k ) ) {
				$out = array_merge( $out, $c[1] );
			}
		}
		return $out;
	}

	public static function init() {
		if ( is_admin() || ! self::any() ) {
			return;
		}
		add_action( 'template_redirect', array( __CLASS__, 'start' ), 0 );
		if ( self::enabled( 'alt' ) ) {
			// Images affichées par les fonctions de WordPress (vignettes, galeries, WooCommerce).
			add_filter( 'wp_get_attachment_image_attributes', array( __CLASS__, 'image_attributes' ), 20, 2 );
		}
	}

	public static function start() {
		if ( wp_doing_ajax() || wp_is_json_request() || is_feed() || is_embed() || is_robots() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST ) ) {
			return;
		}
		// Audit « sans corrections » (jeton signé) : la page est laissée telle que le thème la produit.
		if ( isset( $_GET['myiaacc_raw'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '/', PHP_URL_PATH ); // phpcs:ignore
			if ( hash_equals( substr( hash_hmac( 'sha256', $path . 'raw', MYIAACC_Settings::site_secret() ), 0, 20 ), sanitize_text_field( wp_unslash( $_GET['myiaacc_raw'] ) ) ) ) { // phpcs:ignore
				return;
			}
		}
		if ( ! apply_filters( 'myiaacc_fix_page', true ) ) {
			return;
		}
		ob_start( array( __CLASS__, 'filter' ) );
	}

	public static function filter( $html ) {
		if ( ! is_string( $html ) || false === stripos( substr( $html, 0, 2000 ), '<html' ) ) {
			return $html;
		}
		foreach ( headers_list() as $h ) {
			if ( 0 === stripos( $h, 'content-type:' ) && false === stripos( $h, 'text/html' ) ) {
				return $html;
			}
		}
		$o   = array(
			'zoom'   => self::enabled( 'zoom' ),
			'lang'   => self::enabled( 'lang' ) ? str_replace( '_', '-', get_locale() ) : '',
			'iframe' => self::enabled( 'iframe' ),
			'newwin' => self::enabled( 'newwin' ),
			'labels' => self::enabled( 'labels' ),
			'skip'   => self::enabled( 'skip' ),
			'alt'    => self::enabled( 'alt' ) ? array( 'MYIAACC_Alt', 'lookup' ) : null,
		);
		$log = array();
		$out = MYIAACC_Core_Fixer::apply( $html, (array) apply_filters( 'myiaacc_fixer_options', $o ), $log );
		if ( ! empty( $log['newwin'] ) || ! empty( $log['skip'] ) ) {
			$out = preg_replace( '/<\/head>/i', '<style id="myiaacc-css">' . MYIAACC_Core_Fixer::css() . '</style></head>', $out, 1 );
		}
		return $out;
	}

	public static function image_attributes( $attr, $attachment ) {
		$alt = MYIAACC_Alt::lookup( is_object( $attachment ) ? $attachment->ID : 0, '' );
		if ( null !== $alt && ( ! isset( $attr['alt'] ) || '' === trim( (string) $attr['alt'] ) || MYIAACC_Core_Checker::filename_like( $attr['alt'] ) ) ) {
			$attr['alt'] = $alt;
		}
		return $attr;
	}
}
