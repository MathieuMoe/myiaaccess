<?php
/**
 * Cœur commun MyIAAccess — petites fonctions d'affichage communes aux deux plateformes.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( '_PS_VERSION_' ) ) {
	exit;
}

class MYIAACC_Core_Format {

	/** Texte → HTML sûr. */
	public static function h( $s ) {
		return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
	}

	/** Texte → HTML sûr avec retours à la ligne et liens cliquables. */
	public static function text_html( $s ) {
		$h = self::h( $s );
		$h = preg_replace( '#\bhttps?://[^\s<]+#u', '<a href="$0" target="_blank" rel="noopener noreferrer">$0</a>', $h );
		return nl2br( $h );
	}

	/** Date en français : « 15 décembre 2026 ». */
	public static function date_fr( $ts ) {
		$m = array( 1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre' );
		$ts = (int) $ts;
		return (int) date( 'j', $ts ) . ' ' . $m[ (int) date( 'n', $ts ) ] . ' ' . date( 'Y', $ts );
	}

	/** Durée lisible : « 3 min », « 2 h », « 4 j ». */
	public static function duration( $seconds ) {
		$s = max( 0, (int) $seconds );
		if ( $s < 3600 ) {
			return max( 1, (int) round( $s / 60 ) ) . ' min';
		}
		if ( $s < 172800 ) {
			return (int) round( $s / 3600 ) . ' h';
		}
		return (int) round( $s / 86400 ) . ' j';
	}

	/** « il y a 3 h ». */
	public static function ago( $ts, $now = null ) {
		$now = null === $now ? time() : (int) $now;
		return 'il y a ' . self::duration( $now - (int) $ts );
	}

	/** Montant : « 39,90 € ». */
	public static function money( $v, $cur = '€' ) {
		return number_format( (float) $v, 2, ',', ' ' ) . ' ' . $cur;
	}

	/** Extrait court sur une ligne. */
	public static function excerpt( $s, $len = 140 ) {
		$s = trim( preg_replace( '/\s+/u', ' ', (string) $s ) );
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $s, 'UTF-8' ) > $len ) {
			return rtrim( mb_substr( $s, 0, $len - 1, 'UTF-8' ) ) . '…';
		}
		return strlen( $s ) > $len ? rtrim( substr( $s, 0, $len - 1 ) ) . '…' : $s;
	}

	/** Prénom d'un nom complet. */
	public static function first_name( $name ) {
		$p = preg_split( '/\s+/u', trim( (string) $name ) );
		return $p ? (string) $p[0] : '';
	}
}
