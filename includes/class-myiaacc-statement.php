<?php
/**
 * Déclaration d'accessibilité : rassemble l'audit, les vérifications manuelles et les informations
 * saisies, crée ou met à jour la page « Déclaration d'accessibilité », et fournit la mention de pied
 * de page [myiaacc_mention]. Garde-fou : repère les affirmations non prouvées dans les contenus.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MYIAACC_Statement {

	public static function init() {
		add_shortcode( 'myiaacc_mention', array( __CLASS__, 'mention_shortcode' ) );
	}

	public static function rate() {
		$r = MYIAACC_Settings::get( 'st_rate' );
		return '' === (string) $r || null === $r ? null : max( 0, min( 100, (float) str_replace( ',', '.', (string) $r ) ) );
	}

	public static function status() {
		return MYIAACC_Core_Statement::status( self::rate() );
	}

	/** Données de la déclaration. */
	public static function data() {
		$g     = function ( $k ) {
			return (string) MYIAACC_Settings::get( $k );
		};
		$s     = MYIAACC_Audit::summary();
		$lines = function ( $t ) {
			return array_values( array_filter( array_map( 'trim', preg_split( '/\r?\n/', (string) $t ) ) ) );
		};
		$nc    = array();
		foreach ( $s['rules'] as $rule => $r ) {
			$def = MYIAACC_Core_Rules::get( $rule );
			if ( $def && $r['pages'] > 0 ) {
				$nc[] = $def['title'] . ' (critère ' . $def['rgaa'] . ' du RGAA) : ' . $r['pages'] . ' page(s) concernée(s).';
			}
		}
		$manual = (array) MYIAACC_Settings::get( 'manual', array() );
		foreach ( MYIAACC_Core_Rules::manual() as $k => $m ) {
			if ( isset( $manual[ $k ] ) && 'ko' === $manual[ $k ]['state'] ) {
				$nc[] = $m['title'] . ' (critère ' . $m['rgaa'] . ' du RGAA) : non respecté lors de la vérification manuelle' . ( ! empty( $manual[ $k ]['note'] ) ? ' — ' . $manual[ $k ]['note'] : '' ) . '.';
			}
		}
		$nc    = array_merge( $nc, $lines( $g( 'st_extra_nc' ) ) );
		$tech  = array( 'HTML5', 'CSS', 'JavaScript', 'WordPress' );
		if ( class_exists( 'WooCommerce' ) ) {
			$tech[] = 'WooCommerce';
		}
		$pages = wp_list_pluck( array_filter( MYIAACC_DB::pages(), function ( $p ) {
			return '' === $p['error'];
		} ), 'url' );
		$contact = $g( 'st_contact_url' );
		return array(
			'entity'       => '' !== $g( 'st_entity' ) ? $g( 'st_entity' ) : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'url'          => home_url( '/' ),
			'rate'         => self::rate(),
			'audit_date'   => $g( 'st_audit_date' ),
			'auditor'      => $g( 'st_auditor' ),
			'auto_date'    => $s['last'] ? MYIAACC_Core_Format::date_fr( $s['last'] ) : '',
			'auto_pages'   => $pages,
			'nonconform'   => $nc,
			'derogations'  => $lines( $g( 'st_derogations' ) ),
			'exempt'       => $lines( $g( 'st_exempt' ) ),
			'technologies' => $tech,
			'environment'  => $g( 'st_environment' ),
			'tools'        => array_values( array_filter( array( 'MyIAAccess ' . MYIAACC_VERSION . ' (contrôle automatique)', $g( 'st_auditor' ) ? 'Audit réalisé par ' . $g( 'st_auditor' ) : '' ) ) ),
			'email'        => '' !== $g( 'st_email' ) ? $g( 'st_email' ) : (string) get_option( 'admin_email' ),
			'contact_url'  => $contact,
			'date'         => MYIAACC_Core_Format::date_fr( time() ),
			'plan_url'     => $g( 'st_plan_url' ),
		);
	}

	/** Crée ou met à jour la page (en brouillon tant que l'équipe ne la publie pas). */
	public static function save_page( $publish = false ) {
		$html = MYIAACC_Core_Statement::html( self::data() );
		$id   = (int) MYIAACC_Settings::get( 'st_page_id' );
		$post = array(
			'post_type'    => 'page',
			'post_title'   => 'Déclaration d’accessibilité',
			'post_content' => "<!-- wp:html -->\n" . $html . "\n<!-- /wp:html -->",
		);
		if ( $id && get_post( $id ) && 'trash' !== get_post_status( $id ) ) {
			$post['ID'] = $id;
			if ( $publish ) {
				$post['post_status'] = 'publish';
			}
			$r = wp_update_post( wp_slash( $post ), true );
		} else {
			$post['post_status'] = $publish ? 'publish' : 'draft';
			$post['post_name']   = 'accessibilite';
			$r                   = wp_insert_post( wp_slash( $post ), true );
		}
		if ( is_wp_error( $r ) ) {
			return $r;
		}
		MYIAACC_Settings::update( array( 'st_page_id' => (int) $r ) );
		return (int) $r;
	}

	public static function page_url() {
		$id = (int) MYIAACC_Settings::get( 'st_page_id' );
		return $id && 'publish' === get_post_status( $id ) ? get_permalink( $id ) : '';
	}

	/** [myiaacc_mention] : « Accessibilité : non conforme », lien vers la déclaration. */
	public static function mention_shortcode() {
		$t   = MYIAACC_Core_Statement::mention( self::status() );
		$url = self::page_url();
		return $url ? '<a href="' . esc_url( $url ) . '">' . esc_html( $t ) . '</a>' : esc_html( $t );
	}

	/**
	 * Garde-fou : affirmations d'accessibilité dans les contenus publiés.
	 *
	 * @return array Liste de post_id, title, type, phrase, context, ok.
	 */
	public static function claims() {
		global $wpdb;
		$status = self::status();
		$rows   = $wpdb->get_results( "SELECT ID, post_title, post_type, post_content, post_excerpt FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('page','post','product') AND ( post_content LIKE '%accessib%' OR post_content LIKE '%RGAA%' OR post_content LIKE '%WCAG%' OR post_content LIKE '%accesib%' OR post_excerpt LIKE '%accessib%' ) LIMIT 500", ARRAY_A ); // phpcs:ignore
		$out    = array();
		$own    = (int) MYIAACC_Settings::get( 'st_page_id' );
		foreach ( (array) $rows as $r ) {
			if ( (int) $r['ID'] === $own ) {
				continue;
			}
			foreach ( MYIAACC_Core_Statement::claims( $r['post_title'] . ' ' . $r['post_content'] . ' ' . $r['post_excerpt'] ) as $c ) {
				$out[] = array( 'post_id' => (int) $r['ID'], 'title' => $r['post_title'], 'type' => $r['post_type'], 'phrase' => $c['phrase'], 'context' => $c['context'], 'ok' => MYIAACC_Core_Statement::claim_ok( $c['phrase'], $status ) );
			}
		}
		return $out;
	}
}
