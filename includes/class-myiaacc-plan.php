<?php
/**
 * Formules : ce que la version gratuite et la formule Pro permettent.
 * Les corrections automatiques, la déclaration et le garde-fou sont dans les deux formules.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MYIAACC_Plan {

	/** Pages analysées par audit. */
	public static function max_pages() {
		return MYIAACC_PRO ? 200 : 10;
	}

	/** Textes alternatifs proposés par l'IA chaque mois. 0 = illimité. */
	public static function alts_per_month() {
		return MYIAACC_PRO ? 0 : 30;
	}

	/** weekly (audit chaque semaine + rapport par e-mail), bulk (textes alternatifs en série), history (évolution), report (rapport imprimable). */
	public static function can( $feature ) {
		return in_array( $feature, array( 'weekly', 'bulk', 'history', 'report' ), true ) ? MYIAACC_PRO : true;
	}

	public static function quota( $use = false ) {
		$limit = self::alts_per_month();
		if ( 0 === $limit ) {
			return true;
		}
		$q = get_option( 'myiaacc_quota_alt', array() );
		$m = gmdate( 'Y-m' );
		$n = ( is_array( $q ) && isset( $q['m'] ) && $q['m'] === $m ) ? (int) $q['n'] : 0;
		if ( $n >= $limit ) {
			return false;
		}
		if ( $use ) {
			update_option( 'myiaacc_quota_alt', array( 'm' => $m, 'n' => $n + 1 ), false );
		}
		return true;
	}

	/** Restant ce mois-ci ; -1 = illimité. */
	public static function quota_left() {
		$limit = self::alts_per_month();
		if ( 0 === $limit ) {
			return -1;
		}
		$q = get_option( 'myiaacc_quota_alt', array() );
		$n = ( is_array( $q ) && isset( $q['m'] ) && gmdate( 'Y-m' ) === $q['m'] ) ? (int) $q['n'] : 0;
		return max( 0, $limit - $n );
	}
}
