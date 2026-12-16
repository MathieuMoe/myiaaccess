<?php
/**
 * Données de MyIAAccess : résultat du dernier audit de chaque page, et historique des audits.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MYIAACC_DB {

	const SCHEMA = 1;

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'myiaacc_pages';
	}

	public static function install() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( 'CREATE TABLE ' . self::table() . " (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			url_hash char(32) NOT NULL,
			url varchar(500) NOT NULL DEFAULT '',
			type varchar(20) NOT NULL DEFAULT 'page',
			title varchar(255) NOT NULL DEFAULT '',
			score tinyint(3) unsigned NOT NULL DEFAULT 0,
			raw_score tinyint(3) unsigned NOT NULL DEFAULT 0,
			errors int(10) unsigned NOT NULL DEFAULT 0,
			warnings int(10) unsigned NOT NULL DEFAULT 0,
			issues longtext NULL,
			raw_issues longtext NULL,
			stats longtext NULL,
			overlays varchar(255) NOT NULL DEFAULT '',
			http_code smallint(5) unsigned NOT NULL DEFAULT 0,
			error varchar(255) NOT NULL DEFAULT '',
			checked_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY url_hash (url_hash)
		) " . $wpdb->get_charset_collate() . ';' );
		update_option( 'myiaacc_schema', self::SCHEMA, false );
	}

	public static function maybe_upgrade() {
		if ( (int) get_option( 'myiaacc_schema', 0 ) < self::SCHEMA ) {
			self::install();
		}
	}

	public static function save( array $r ) {
		global $wpdb;
		$row = array(
			'url_hash'   => md5( $r['url'] ),
			'url'        => substr( $r['url'], 0, 500 ),
			'type'       => sanitize_key( $r['type'] ),
			'title'      => substr( (string) $r['title'], 0, 255 ),
			'score'      => (int) $r['score'],
			'raw_score'  => (int) $r['raw_score'],
			'errors'     => (int) $r['errors'],
			'warnings'   => (int) $r['warnings'],
			'issues'     => wp_json_encode( $r['issues'] ),
			'raw_issues' => wp_json_encode( $r['raw_issues'] ),
			'stats'      => wp_json_encode( $r['stats'] ),
			'overlays'   => implode( ',', (array) $r['overlays'] ),
			'http_code'  => (int) $r['http_code'],
			'error'      => substr( (string) $r['error'], 0, 255 ),
			'checked_at' => gmdate( 'Y-m-d H:i:s' ),
		);
		$id = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE url_hash = %s', $row['url_hash'] ) ); // phpcs:ignore
		if ( $id ) {
			$wpdb->update( self::table(), $row, array( 'id' => $id ) ); // phpcs:ignore
			return $id;
		}
		$wpdb->insert( self::table(), $row ); // phpcs:ignore
		return (int) $wpdb->insert_id;
	}

	public static function pages() {
		global $wpdb;
		$rows = (array) $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' ORDER BY score ASC, url ASC', ARRAY_A ); // phpcs:ignore
		foreach ( $rows as $k => $r ) {
			$rows[ $k ] = self::decode( $r );
		}
		return $rows;
	}

	public static function page( $id ) {
		global $wpdb;
		$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', (int) $id ), ARRAY_A ); // phpcs:ignore
		return $r ? self::decode( $r ) : null;
	}

	/** Retire les pages qui ne font plus partie de l'audit. */
	public static function keep_only( array $urls ) {
		global $wpdb;
		$keep = array_map( 'md5', $urls );
		foreach ( (array) $wpdb->get_col( 'SELECT url_hash FROM ' . self::table() ) as $h ) { // phpcs:ignore
			if ( ! in_array( $h, $keep, true ) ) {
				$wpdb->delete( self::table(), array( 'url_hash' => $h ) ); // phpcs:ignore
			}
		}
	}

	private static function decode( array $r ) {
		foreach ( array( 'issues', 'raw_issues', 'stats' ) as $k ) {
			$d       = json_decode( (string) $r[ $k ], true );
			$r[ $k ] = is_array( $d ) ? $d : array();
		}
		$r['overlays'] = array_filter( explode( ',', (string) $r['overlays'] ) );
		return $r;
	}

	/* --- Historique ---------------------------------------------------------- */

	public static function history() {
		$h = get_option( 'myiaacc_history', array() );
		return is_array( $h ) ? $h : array();
	}

	public static function add_history( array $summary ) {
		$h   = self::history();
		$h[] = array( 't' => time(), 'index' => $summary['index'], 'raw' => $summary['raw_index'], 'errors' => $summary['errors'], 'warnings' => $summary['warnings'], 'pages' => $summary['pages'] );
		update_option( 'myiaacc_history', array_slice( $h, -104 ), false );
	}
}
