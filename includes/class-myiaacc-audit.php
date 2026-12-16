<?php
/**
 * Audit automatique : choix des pages clés, lecture de chaque page telle qu'un visiteur la reçoit
 * (avec les corrections de MyIAAccess) et telle que le thème la produit (sans elles), puis synthèse.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MYIAACC_Audit {

	/** Libellés des types de pages. */
	public static function types() {
		return array( 'home' => 'Accueil', 'shop' => 'Boutique', 'category' => 'Catégorie', 'product' => 'Fiche produit', 'cart' => 'Panier', 'checkout' => 'Commande', 'account' => 'Mon compte', 'contact' => 'Contact', 'legal' => 'Mentions et conditions', 'page' => 'Page', 'post' => 'Article', 'search' => 'Résultats de recherche', 'custom' => 'Adresse ajoutée' );
	}

	/**
	 * Pages à analyser, par ordre d'importance (parcours d'achat d'abord).
	 *
	 * @return array Liste de url, type, label.
	 */
	public static function targets() {
		$max = MYIAACC_Plan::max_pages();
		$out = array();
		$add = function ( $url, $type, $label = '' ) use ( &$out ) {
			$url = trim( (string) $url );
			if ( '' === $url || isset( $out[ $url ] ) || ! self::same_site( $url ) ) {
				return;
			}
			$out[ $url ] = array( 'url' => $url, 'type' => $type, 'label' => $label );
		};
		$add( home_url( '/' ), 'home', 'Accueil' );
		if ( function_exists( 'wc_get_page_id' ) ) {
			foreach ( array( 'shop' => 'shop', 'cart' => 'cart', 'checkout' => 'checkout', 'myaccount' => 'account' ) as $p => $type ) {
				$id = (int) wc_get_page_id( $p );
				if ( $id > 0 && 'publish' === get_post_status( $id ) ) {
					$add( get_permalink( $id ), $type, get_the_title( $id ) );
				}
			}
			$products = get_posts( array( 'post_type' => 'product', 'post_status' => 'publish', 'numberposts' => MYIAACC_PRO ? 40 : 2, 'orderby' => 'date', 'order' => 'DESC', 'fields' => 'ids' ) );
			foreach ( $products as $pid ) {
				$add( get_permalink( $pid ), 'product', get_the_title( $pid ) );
			}
			$cats = get_terms( array( 'taxonomy' => 'product_cat', 'hide_empty' => true, 'number' => MYIAACC_PRO ? 10 : 1, 'orderby' => 'count', 'order' => 'DESC' ) );
			if ( ! is_wp_error( $cats ) ) {
				foreach ( $cats as $c ) {
					$link = get_term_link( $c );
					if ( ! is_wp_error( $link ) ) {
						$add( $link, 'category', $c->name );
					}
				}
			}
		}
		// Pages : contact et pages légales d'abord, puis les plus récentes.
		$pages = get_posts( array( 'post_type' => 'page', 'post_status' => 'publish', 'numberposts' => 200, 'orderby' => 'modified', 'order' => 'DESC' ) );
		usort( $pages, function ( $a, $b ) {
			return self::page_rank( $a ) - self::page_rank( $b );
		} );
		foreach ( $pages as $p ) {
			$rank = self::page_rank( $p );
			$add( get_permalink( $p ), 1 === $rank ? 'contact' : ( 2 === $rank ? 'legal' : 'page' ), $p->post_title );
		}
		foreach ( get_posts( array( 'post_type' => 'post', 'post_status' => 'publish', 'numberposts' => MYIAACC_PRO ? 30 : 1, 'fields' => 'ids' ) ) as $pid ) {
			$add( get_permalink( $pid ), 'post', get_the_title( $pid ) );
		}
		$add( add_query_arg( 's', 'a', home_url( '/' ) ), 'search', 'Recherche' );
		foreach ( preg_split( '/\r?\n/', (string) MYIAACC_Settings::get( 'extra_urls' ) ) as $u ) {
			$add( esc_url_raw( trim( $u ) ), 'custom', '' );
		}
		// Les adresses ajoutées à la main passent avant les pages ordinaires.
		$list = array_values( $out );
		usort( $list, function ( $a, $b ) {
			$w = array( 'home' => 0, 'cart' => 1, 'checkout' => 1, 'product' => 2, 'shop' => 2, 'custom' => 3, 'account' => 3, 'contact' => 4, 'category' => 5, 'legal' => 6, 'search' => 7, 'page' => 8, 'post' => 9 );
			return $w[ $a['type'] ] - $w[ $b['type'] ];
		} );
		return array_slice( $list, 0, $max );
	}

	private static function page_rank( $p ) {
		$s = strtolower( $p->post_name . ' ' . $p->post_title );
		if ( preg_match( '/contact/', $s ) ) {
			return 1;
		}
		if ( (int) get_option( 'wp_page_for_privacy_policy' ) === (int) $p->ID || preg_match( '/mentions|cgv|conditions|confidentialit|privacy|legal|retour|livraison|accessibilit/', $s ) ) {
			return 2;
		}
		return 3;
	}

	public static function same_site( $url ) {
		$h = wp_parse_url( $url, PHP_URL_HOST );
		$s = wp_parse_url( home_url(), PHP_URL_HOST );
		return $h && $s && preg_replace( '/^www\./', '', strtolower( $h ) ) === preg_replace( '/^www\./', '', strtolower( $s ) );
	}

	/** Jeton qui permet à l'audit de demander la page sans les corrections (pour mesurer leur effet). */
	public static function raw_token( $url ) {
		return substr( hash_hmac( 'sha256', (string) wp_parse_url( $url, PHP_URL_PATH ) . 'raw', MYIAACC_Settings::site_secret() ), 0, 20 );
	}

	/** Lit une page comme un visiteur non connecté. */
	public static function fetch( $url, $raw = false ) {
		if ( $raw ) {
			$url = add_query_arg( 'myiaacc_raw', self::raw_token( $url ), $url );
		}
		$res = wp_remote_get( $url, array(
			'timeout'     => 25,
			'redirection' => 3,
			'user-agent'  => 'Mozilla/5.0 (compatible; MyIAAccess/' . MYIAACC_VERSION . '; audit d’accessibilité)',
			'sslverify'   => (bool) apply_filters( 'myiaacc_sslverify', true ),
			'headers'     => array( 'Accept' => 'text/html', 'Cache-Control' => 'no-cache' ),
		) );
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		$code = (int) wp_remote_retrieve_response_code( $res );
		$body = (string) wp_remote_retrieve_body( $res );
		if ( $code >= 400 || '' === $body ) {
			return new WP_Error( 'myiaacc_http', 'La page répond ' . ( $code ? 'avec le code ' . $code : 'sans contenu' ) . '.', array( 'code' => $code ) );
		}
		return array( 'html' => $body, 'code' => $code );
	}

	/** Analyse une page et enregistre le résultat. */
	public static function run_page( $url, $type ) {
		$served = self::fetch( $url );
		if ( is_wp_error( $served ) ) {
			$d = $served->get_error_data();
			MYIAACC_DB::save( array( 'url' => $url, 'type' => $type, 'title' => '', 'score' => 0, 'raw_score' => 0, 'errors' => 0, 'warnings' => 0, 'issues' => array(), 'raw_issues' => array(), 'stats' => array(), 'overlays' => array(), 'http_code' => is_array( $d ) && isset( $d['code'] ) ? $d['code'] : 0, 'error' => $served->get_error_message() ) );
			return $served;
		}
		$r   = MYIAACC_Core_Checker::check( $served['html'] );
		$raw = $r;
		if ( MYIAACC_Fix::any() ) {
			$rh  = self::fetch( $url, true );
			$raw = is_wp_error( $rh ) ? $r : MYIAACC_Core_Checker::check( $rh['html'] );
		}
		$errors   = 0;
		$warnings = 0;
		foreach ( $r['issues'] as $rule => $i ) {
			$def = MYIAACC_Core_Rules::get( $rule );
			if ( $def && 'error' === $def['level'] ) {
				$errors += $i['count'];
			} else {
				$warnings += $i['count'];
			}
		}
		$row = array( 'url' => $url, 'type' => $type, 'title' => $r['title'], 'score' => $r['score'], 'raw_score' => $raw['score'], 'errors' => $errors, 'warnings' => $warnings, 'issues' => $r['issues'], 'raw_issues' => $raw['issues'], 'stats' => $r['stats'], 'overlays' => $r['overlays'], 'http_code' => $served['code'], 'error' => '' );
		MYIAACC_DB::save( $row );
		return $row;
	}

	/** Audit complet en une fois (tâche planifiée). */
	public static function run_all() {
		$targets = self::targets();
		MYIAACC_DB::keep_only( wp_list_pluck( $targets, 'url' ) );
		$start = time();
		foreach ( $targets as $t ) {
			if ( time() - $start > 240 ) {
				break;
			}
			self::run_page( $t['url'], $t['type'] );
		}
		return self::finish();
	}

	/** Fin d'audit : synthèse et historique. */
	public static function finish() {
		$s = self::summary();
		update_option( 'myiaacc_last_audit', time(), false );
		MYIAACC_DB::add_history( $s );
		return $s;
	}

	/**
	 * Synthèse de toutes les pages analysées.
	 *
	 * @return array pages, index (moyenne des pages, avec corrections), raw_index (sans), errors, warnings,
	 *               rules (règle => pages, count, raw_pages, samples, urls), overlays, failed.
	 */
	public static function summary() {
		$pages = MYIAACC_DB::pages();
		$ok    = array_filter( $pages, function ( $p ) {
			return '' === $p['error'];
		} );
		$rules = array();
		$over  = array();
		$e     = 0;
		$w     = 0;
		foreach ( $ok as $p ) {
			$e += (int) $p['errors'];
			$w += (int) $p['warnings'];
			foreach ( $p['issues'] as $rule => $i ) {
				if ( ! isset( $rules[ $rule ] ) ) {
					$rules[ $rule ] = array( 'pages' => 0, 'count' => 0, 'raw_pages' => 0, 'samples' => array(), 'urls' => array() );
				}
				$rules[ $rule ]['pages']++;
				$rules[ $rule ]['count'] += (int) $i['count'];
				$rules[ $rule ]['urls'][] = $p['url'];
				$rules[ $rule ]['samples'] = array_slice( array_merge( $rules[ $rule ]['samples'], (array) $i['samples'] ), 0, 6 );
			}
			foreach ( $p['raw_issues'] as $rule => $i ) {
				if ( ! isset( $rules[ $rule ] ) ) {
					$rules[ $rule ] = array( 'pages' => 0, 'count' => 0, 'raw_pages' => 0, 'samples' => array(), 'urls' => array() );
				}
				$rules[ $rule ]['raw_pages']++;
			}
			foreach ( $p['overlays'] as $o ) {
				$over[ $o ] = true;
			}
		}
		$n = count( $ok );
		return array(
			'pages'     => $n,
			'failed'    => count( $pages ) - $n,
			'index'     => $n ? (int) round( array_sum( wp_list_pluck( $ok, 'score' ) ) / $n ) : null,
			'raw_index' => $n ? (int) round( array_sum( wp_list_pluck( $ok, 'raw_score' ) ) / $n ) : null,
			'errors'    => $e,
			'warnings'  => $w,
			'rules'     => $rules,
			'overlays'  => array_keys( $over ),
			'last'      => (int) get_option( 'myiaacc_last_audit', 0 ),
		);
	}
}
