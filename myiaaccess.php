<?php
/**
 * Plugin Name:       MyIAAccess
 * Plugin URI:        https://mam-com.com
 * Description:       Accessibilité réellement corrigée, sans widget superposé : audit automatique RGAA / WCAG des pages clés (accueil, produits, panier, commande), corrections appliquées dans le code envoyé aux visiteurs (zoom, langue, titres des vidéos, liens, étiquettes, lien d'évitement), textes alternatifs des images rédigés par l'IA et enregistrés dans la médiathèque, déclaration d'accessibilité au format RGAA et garde-fou contre les affirmations non prouvées. Gratuit ; une clé de licence débloque la formule Pro.
 * Version:           0.3.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Mathieu Moe
 * Author URI:        https://mam-com.com
 * Text Domain:       myiaaccess
 * License:           GPL-2.0-or-later
 * Update URI:        https://licences.mam-com.com/myiaaccess
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( defined( 'MYIAACC_FILE' ) ) {
	return;
}

define( 'MYIAACC_VERSION', '0.3.0' );
define( 'MYIAACC_FILE', __FILE__ );
define( 'MYIAACC_DIR', plugin_dir_path( __FILE__ ) );
define( 'MYIAACC_URL', plugin_dir_url( __FILE__ ) );
define( 'MYIAACC_OPTION', 'myiaacc_settings' );

/*
 * Formules : gratuite sans licence ; Pro avec une clé de licence valide sur ce site
 * (vérifiée chaque jour auprès de licences.mam-com.com).
 */
$myiaacc_set   = get_option( MYIAACC_OPTION, array() );
$myiaacc_state = get_option( 'myiaacc_license', array() );
$myiaacc_pro   = is_array( $myiaacc_set ) && ! empty( $myiaacc_set['license_key'] ) && is_array( $myiaacc_state ) && ! empty( $myiaacc_state['valid'] );
define( 'MYIAACC_PRO', (bool) apply_filters( 'myiaacc_pro', $myiaacc_pro ) );
define( 'MYIAACC_TIER', MYIAACC_PRO ? 'pro' : 'free' );
unset( $myiaacc_set, $myiaacc_state, $myiaacc_pro );

require_once MYIAACC_DIR . 'includes/main.php';
