<?php
/**
 * Formule Pro : audit chaque semaine et rapport par e-mail quand quelque chose a changé.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MYIAACC_Cron {

	public static function init() {
		add_action( 'myiaacc_weekly', array( __CLASS__, 'weekly' ) );
		if ( ! wp_next_scheduled( 'myiaacc_weekly' ) ) {
			self::schedule();
		}
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( 'myiaacc_weekly' ) ) {
			wp_schedule_event( time() + DAY_IN_SECONDS, 'weekly', 'myiaacc_weekly' );
		}
	}

	public static function unschedule() {
		wp_clear_scheduled_hook( 'myiaacc_weekly' );
	}

	public static function weekly() {
		if ( ! MYIAACC_Plan::can( 'weekly' ) || ! MYIAACC_Settings::get( 'weekly' ) ) {
			return;
		}
		$before = MYIAACC_DB::history();
		$prev   = $before ? end( $before ) : null;
		$s      = MYIAACC_Audit::run_all();
		$to     = sanitize_email( (string) MYIAACC_Settings::get( 'report_email' ) );
		$to     = $to ? $to : (string) get_option( 'admin_email' );
		$diff   = $prev ? (int) $s['index'] - (int) $prev['index'] : 0;
		$lines  = array(
			'Audit d’accessibilité hebdomadaire de ' . home_url( '/' ),
			'',
			'Indice MyIAAccess (tests automatiques) : ' . (int) $s['index'] . ' / 100' . ( $prev ? ' (' . ( $diff >= 0 ? '+' : '' ) . $diff . ' depuis la semaine dernière)' : '' ),
			'Problèmes bloquants : ' . (int) $s['errors'] . ' — à vérifier : ' . (int) $s['warnings'] . ' — pages analysées : ' . (int) $s['pages'],
		);
		$alt = MYIAACC_Alt::counts();
		if ( $alt['missing'] ) {
			$lines[] = 'Images sans texte alternatif dans la médiathèque : ' . $alt['missing'];
		}
		$lines[] = '';
		$lines[] = 'Détail : ' . admin_url( 'admin.php?page=myiaaccess' );
		$lines[] = 'Rappel : un contrôle automatique ne couvre qu’une partie du RGAA ; il ne remplace pas un audit complet.';
		wp_mail( $to, '[Accessibilité] ' . wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) . ' : indice ' . (int) $s['index'] . ' / 100', implode( "\n", $lines ) );
	}
}
