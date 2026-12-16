<?php
/**
 * Chargement de MyIAAccess.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Cœur commun WordPress / PrestaShop (règles RGAA, analyse, corrections, déclaration).
require_once MYIAACC_DIR . 'core/load.php';

foreach ( array( 'settings', 'ai', 'license', 'updater', 'plan', 'db', 'audit', 'alt', 'fix', 'statement', 'cron', 'keyring', 'admin' ) as $myiaacc_part ) {
	require_once MYIAACC_DIR . 'includes/class-myiaacc-' . $myiaacc_part . '.php';
}
unset( $myiaacc_part );

register_activation_hook( MYIAACC_FILE, array( 'MYIAACC_DB', 'install' ) );
register_activation_hook( MYIAACC_FILE, array( 'MYIAACC_Cron', 'schedule' ) );
register_deactivation_hook( MYIAACC_FILE, array( 'MYIAACC_Cron', 'unschedule' ) );

add_action( 'plugins_loaded', function () {
	MYIAACC_DB::maybe_upgrade();
	MYIAACC_License::init();
	MYIAACC_Updater::init();
	MYIAACC_Fix::init();
	MYIAACC_Statement::init();
	MYIAACC_Cron::init();
	if ( is_admin() ) {
		MYIAACC_Keyring::init();
		MYIAACC_Admin::init();
	}
} );
