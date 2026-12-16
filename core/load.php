<?php
/**
 * Cœur commun MyIAAccess : mêmes fichiers dans l'extension WordPress et le module PrestaShop.
 * Source unique : le dépôt WordPress (core/). Copie et contrôle : tools/sync_core.py.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( '_PS_VERSION_' ) ) {
	exit;
}

foreach ( array( 'format', 'rules', 'checker', 'fixer', 'statement' ) as $myiaacc_core ) {
	require_once __DIR__ . '/class-myiaacc-core-' . $myiaacc_core . '.php';
}
unset( $myiaacc_core );
