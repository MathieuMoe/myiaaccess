<?php
/**
 * Réglages de MyIAAccess : une option unique, secrets chiffrés (clés d'IA, licence).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MYIAACC_Settings {

	/** Réglages par défaut. */
	public static function defaults() {
		return array(
			// IA (clé du client, chiffrée).
			'provider_chain' => array( 'gemini' ),
			'ai_mode'        => 'chain',
			'temperature'    => 0.3,
			'max_tokens'     => 1024,
			'custom_base'    => '',
			// Corrections côté serveur (prudentes, réversibles).
			'fix_alt'        => 1,
			'fix_zoom'       => 1,
			'fix_lang'       => 1,
			'fix_iframe'     => 1,
			'fix_newwin'     => 1,
			'fix_labels'     => 1,
			'fix_skip'       => 1,
			// Textes alternatifs.
			'alt_lang'       => '',
			'alt_context'    => 1,
			// Audit.
			'extra_urls'     => '',
			'weekly'         => 1,
			'report_email'   => '',
			// Déclaration d'accessibilité.
			'st_entity'      => '',
			'st_email'       => '',
			'st_contact_url' => '',
			'st_rate'        => '',
			'st_audit_date'  => '',
			'st_auditor'     => '',
			'st_environment' => '',
			'st_derogations' => '',
			'st_exempt'      => '',
			'st_extra_nc'    => '',
			'st_plan_url'    => '',
			'st_page_id'     => 0,
			'manual'         => array(),
			// Mises à jour (mode développeur).
			'update_repo'    => '',
		);
	}

	/** Réglages contenant un secret (chiffré en base). */
	public static function is_secret( $key ) {
		return in_array( $key, array( 'license_key', 'site_secret' ), true ) || '_key' === substr( $key, -4 ) || 0 === strpos( $key, 'tok_' );
	}

	public static function all() {
		$v = get_option( MYIAACC_OPTION, array() );
		return is_array( $v ) ? $v : array();
	}

	public static function get( $key, $default = null ) {
		$all = self::all();
		if ( array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		$d = self::defaults();
		if ( array_key_exists( $key, $d ) ) {
			return $d[ $key ];
		}
		return $default;
	}

	/** Valeur d'un secret, déchiffrée. */
	public static function secret( $key ) {
		$v = (string) self::get( $key, '' );
		return '' === $v ? '' : self::decrypt( $v );
	}

	/** Met à jour plusieurs réglages ; les secrets sont chiffrés. */
	public static function update( array $values ) {
		$all = self::all();
		foreach ( $values as $k => $v ) {
			if ( self::is_secret( $k ) && is_string( $v ) ) {
				$v = '' === $v ? '' : self::encrypt( $v );
			}
			$all[ $k ] = $v;
		}
		update_option( MYIAACC_OPTION, $all, false );
	}

	/** Secret propre à ce site. */
	public static function site_secret() {
		$s = self::secret( 'site_secret' );
		if ( '' === $s ) {
			$s = wp_generate_password( 48, false, false );
			self::update( array( 'site_secret' => $s ) );
		}
		return $s;
	}

	private static function crypt_key() {
		$salt = ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' ) . ( defined( 'SECURE_AUTH_SALT' ) ? SECURE_AUTH_SALT : '' ) . 'myiaaccess';
		return hash( 'sha256', $salt, true );
	}

	public static function encrypt( $plain ) {
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return 'b64:' . base64_encode( $plain ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}
		$iv  = random_bytes( 12 );
		$tag = '';
		$c   = openssl_encrypt( $plain, 'aes-256-gcm', self::crypt_key(), OPENSSL_RAW_DATA, $iv, $tag );
		return 'v1:' . base64_encode( $iv . $tag . $c ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	public static function decrypt( $stored ) {
		$stored = (string) $stored;
		if ( 0 === strpos( $stored, 'b64:' ) ) {
			return (string) base64_decode( substr( $stored, 4 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		}
		if ( 0 !== strpos( $stored, 'v1:' ) || ! function_exists( 'openssl_decrypt' ) ) {
			return $stored;
		}
		$raw = base64_decode( substr( $stored, 3 ) ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( strlen( $raw ) < 29 ) {
			return '';
		}
		$p = openssl_decrypt( substr( $raw, 28 ), 'aes-256-gcm', self::crypt_key(), OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ) );
		return false === $p ? '' : $p;
	}

	/** Chiffre un tableau. */
	public static function seal( array $data ) {
		return self::encrypt( wp_json_encode( $data ) );
	}

	public static function unseal( $stored ) {
		$d = json_decode( self::decrypt( (string) $stored ), true );
		return is_array( $d ) ? $d : array();
	}
}
