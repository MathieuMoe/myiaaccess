<?php
/**
 * Désinstallation : résultats d'audit, historique et réglages supprimés. Les textes alternatifs
 * enregistrés dans la médiathèque et la page de déclaration restent (ils appartiennent au site).
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'myiaacc_pages' ); // phpcs:ignore WordPress.DB
foreach ( array( 'myiaacc_settings', 'myiaacc_license', 'myiaacc_schema', 'myiaacc_history', 'myiaacc_last_audit', 'myiaacc_quota_alt', 'myiaacc_update_diag' ) as $myiaacc_o ) {
	delete_option( $myiaacc_o );
}
delete_post_meta_by_key( '_myiaacc_decorative' );
delete_transient( 'myiaacc_ai_cooldown' );
delete_site_transient( 'myiaacc_update_info' );
foreach ( array( 'myiaacc_weekly', 'myiaacc_license_check' ) as $myiaacc_h ) {
	wp_clear_scheduled_hook( $myiaacc_h );
}
