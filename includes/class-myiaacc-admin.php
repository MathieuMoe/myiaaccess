<?php
/**
 * Administration de MyIAAccess.
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MYIAACC_Admin {

	public static function pages() {
		return array(
			'dashboard' => array( 'Tableau de bord', 'dashicons-chart-bar', 'Mesurer' ),
			'pages'     => array( 'Pages analysées', 'dashicons-admin-page', 'Mesurer' ),
			'issues'    => array( 'Problèmes', 'dashicons-warning', 'Mesurer' ),
			'alt'       => array( 'Textes alternatifs', 'dashicons-format-image', 'Corriger' ),
			'fixes'     => array( 'Corrections automatiques', 'dashicons-admin-tools', 'Corriger' ),
			'manual'    => array( 'Vérifications manuelles', 'dashicons-yes-alt', 'Corriger' ),
			'statement' => array( 'Déclaration', 'dashicons-media-document', 'Prouver' ),
			'claims'    => array( 'Garde-fou', 'dashicons-shield', 'Prouver' ),
			'settings'  => array( 'Réglages', 'dashicons-admin-generic', 'Configurer' ),
			'license'   => array( 'Licence', 'dashicons-admin-network', 'Configurer' ),
			'method'    => array( 'Méthode et limites', 'dashicons-book', 'Configurer' ),
		);
	}

	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		foreach ( array( 'save', 'fixes', 'manual', 'statement', 'license' ) as $a ) {
			add_action( 'admin_post_myiaacc_' . $a, array( __CLASS__, 'post_' . $a ) );
		}
		foreach ( array( 'audit_start', 'audit_page', 'audit_finish', 'alt_suggest', 'alt_save', 'ai_test' ) as $a ) {
			add_action( 'wp_ajax_myiaacc_' . $a, array( __CLASS__, 'ajax_' . $a ) );
		}
		add_filter( 'plugin_action_links_' . plugin_basename( MYIAACC_FILE ), function ( $l ) {
			array_unshift( $l, '<a href="' . esc_url( self::url() ) . '">Tableau de bord</a>' );
			return $l;
		} );
	}

	public static function slug( $page ) {
		return 'dashboard' === $page ? 'myiaaccess' : 'myiaaccess-' . $page;
	}

	public static function url( $page = 'dashboard', array $args = array() ) {
		return add_query_arg( $args, admin_url( 'admin.php?page=' . self::slug( $page ) ) );
	}

	public static function current() {
		$p = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore
		foreach ( array_keys( self::pages() ) as $k ) {
			if ( self::slug( $k ) === $p ) {
				return $k;
			}
		}
		return 'dashboard';
	}

	public static function menu() {
		$icon = 'data:image/svg+xml;base64,' . base64_encode( '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20"><path fill="#a7aaad" d="M10 1.5a2 2 0 1 1 0 4 2 2 0 0 1 0-4zM3 6.5h14v2h-5v3l2.4 6.5-1.9.7L10 12.5l-2.5 6.2-1.9-.7L8 11.5v-3H3z"/></svg>' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		add_menu_page( 'MyIAAccess', 'MyIAAccess', 'manage_options', 'myiaaccess', array( __CLASS__, 'render' ), $icon, 58 );
		foreach ( self::pages() as $k => $p ) {
			add_submenu_page( 'myiaaccess', $p[0] . ' — MyIAAccess', $p[0], 'manage_options', self::slug( $k ), array( __CLASS__, 'render' ) );
		}
	}

	public static function assets( $hook ) {
		if ( false === strpos( (string) $hook, 'myiaaccess' ) ) {
			return;
		}
		wp_enqueue_style( 'myiaacc-admin', MYIAACC_URL . 'assets/admin.css', array(), MYIAACC_VERSION );
		wp_enqueue_script( 'myiaacc-admin', MYIAACC_URL . 'assets/admin.js', array(), MYIAACC_VERSION, true );
		wp_localize_script( 'myiaacc-admin', 'MYIAACC', array( 'ajax' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'myiaacc' ), 'pro' => MYIAACC_PRO ) );
	}

	public static function check_ajax() {
		check_ajax_referer( 'myiaacc', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'Accès refusé.' ), 403 );
		}
	}

	/* ------------------------------------------------------------------ */
	/* Mise en page                                                        */
	/* ------------------------------------------------------------------ */

	public static function render() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$page  = self::current();
		$pages = self::pages();
		echo '<div class="wrap myiaacc-wrap"><div class="myiaacc-app">';
		self::side( $page );
		echo '<main class="myiaacc-main"><header class="myiaacc-head"><div><h2><span class="dashicons ' . esc_attr( $pages[ $page ][1] ) . '"></span>' . esc_html( $pages[ $page ][0] ) . '</h2></div>';
		if ( in_array( $page, array( 'dashboard', 'pages', 'issues' ), true ) ) {
			echo '<div class="myiaacc-head-actions"><button type="button" class="button button-primary myiaacc-cta" data-audit>Lancer l’audit</button></div>';
		}
		echo '</header>';
		if ( in_array( $page, array( 'dashboard', 'pages', 'issues' ), true ) ) {
			echo '<div class="myiaacc-progress" hidden><div class="myiaacc-progress-bar"><b></b></div><p class="myiaacc-progress-text" aria-live="polite"></p></div>';
		}
		if ( isset( $_GET['saved'] ) ) { // phpcs:ignore
			echo '<div class="myiaacc-notice">Enregistré.</div>';
		}
		if ( isset( $_GET['msg'] ) ) { // phpcs:ignore
			echo '<div class="myiaacc-notice is-warn">' . esc_html( sanitize_text_field( wp_unslash( $_GET['msg'] ) ) ) . '</div>'; // phpcs:ignore
		}
		call_user_func( array( __CLASS__, 'page_' . $page ) );
		echo '</main></div></div>';
	}

	private static function side( $current ) {
		$groups = array();
		foreach ( self::pages() as $k => $p ) {
			$groups[ $p[2] ][ $k ] = $p;
		}
		$s = MYIAACC_Audit::summary();
		echo '<aside class="myiaacc-side"><div class="myiaacc-brand"><span class="myiaacc-logo" aria-hidden="true">♿</span><div><b>MyIAAccess</b><small>Formule ' . esc_html( MYIAACC_License::tier_label() ) . ' · ' . esc_html( MYIAACC_VERSION ) . '</small></div></div>';
		echo '<div class="myiaacc-pills">';
		echo MYIAACC_AI::chain( true ) ? '<span class="myiaacc-pill is-ok">IA prête</span>' : '<a class="myiaacc-pill is-warn" href="' . esc_url( self::url( 'settings' ) ) . '#ia">IA à connecter</a>';
		echo null !== $s['index'] ? '<span class="myiaacc-pill">Indice ' . (int) $s['index'] . ' / 100</span>' : '<span class="myiaacc-pill is-warn">Pas encore d’audit</span>';
		echo '<span class="myiaacc-pill">' . esc_html( ucfirst( MYIAACC_Core_Statement::status_label( MYIAACC_Statement::status() ) ) ) . '</span>';
		echo '</div>';
		foreach ( $groups as $name => $items ) {
			echo '<div class="myiaacc-nav-group">' . esc_html( $name ) . '</div>';
			foreach ( $items as $k => $p ) {
				echo '<a class="myiaacc-nav-item' . ( $k === $current ? ' is-on' : '' ) . '" href="' . esc_url( self::url( $k ) ) . '"' . ( $k === $current ? ' aria-current="page"' : '' ) . '><span class="dashicons ' . esc_attr( $p[1] ) . '" aria-hidden="true"></span>' . esc_html( $p[0] ) . '</a>';
			}
		}
		echo '</aside>';
	}

	public static function kpi( $label, $value, $hint = '', $cls = '' ) {
		echo '<div class="myiaacc-kpi ' . esc_attr( $cls ) . '"><span>' . esc_html( $label ) . '</span><b>' . wp_kses_post( $value ) . '</b>' . ( $hint ? '<small>' . esc_html( $hint ) . '</small>' : '' ) . '</div>';
	}

	public static function lock( $text ) {
		echo '<div class="myiaacc-lock"><span class="myiaacc-lock-ico" aria-hidden="true">★</span><div><strong>Formule Pro</strong><p>' . esc_html( $text ) . '</p><a class="button" href="' . esc_url( self::url( 'license' ) ) . '">Activer une licence</a> <a class="button-link" href="https://mam-com.com/fr/myiaaccess/" target="_blank" rel="noopener">Voir les formules<span class="screen-reader-text"> (nouvelle fenêtre)</span> ↗</a></div></div>';
	}

	private static function level_tag( $level ) {
		return 'error' === $level ? '<span class="myiaacc-tag is-bad">bloquant</span>' : '<span class="myiaacc-tag is-mid">à vérifier</span>';
	}

	private static function gauge( $value, $label ) {
		$v   = null === $value ? 0 : (int) $value;
		$cls = null === $value ? '' : ( $v >= 85 ? 'is-good' : ( $v >= 60 ? 'is-mid' : 'is-bad' ) );
		return '<div class="myiaacc-gauge ' . $cls . '" role="img" aria-label="' . esc_attr( $label . ' : ' . ( null === $value ? 'non mesuré' : $v . ' sur 100' ) ) . '"><svg viewBox="0 0 36 36" aria-hidden="true"><path class="bg" d="M18 2.5a15.5 15.5 0 1 1 0 31a15.5 15.5 0 1 1 0-31"/><path class="fg" stroke-dasharray="' . $v . ',100" d="M18 2.5a15.5 15.5 0 1 1 0 31a15.5 15.5 0 1 1 0-31"/></svg><b>' . ( null === $value ? '—' : $v ) . '</b><span>' . esc_html( $label ) . '</span></div>';
	}

	/* ------------------------------------------------------------------ */
	/* Tableau de bord                                                     */
	/* ------------------------------------------------------------------ */

	private static function page_dashboard() {
		$s   = MYIAACC_Audit::summary();
		$alt = MYIAACC_Alt::counts();
		$st  = MYIAACC_Statement::status();
		$steps = array(
			array( MYIAACC_AI::chain( true ), 'Connecter une IA (textes alternatifs)', self::url( 'settings' ) . '#ia' ),
			array( null !== $s['index'], 'Lancer un premier audit', '#audit' ),
			array( 0 === $alt['missing'] && $alt['all'] > 0, 'Décrire les images de la médiathèque', self::url( 'alt' ) ),
			array( (bool) MYIAACC_Statement::page_url(), 'Publier la déclaration d’accessibilité', self::url( 'statement' ) ),
		);
		$todo = count( array_filter( $steps, function ( $x ) {
			return ! $x[0];
		} ) );
		if ( $todo ) {
			echo '<div class="myiaacc-card"><div class="myiaacc-card-head"><h3>Mise en route</h3><span class="myiaacc-muted">' . esc_html( ( 4 - $todo ) . ' / 4' ) . '</span></div><ul class="myiaacc-steps">';
			foreach ( $steps as $x ) {
				echo '<li class="' . ( $x[0] ? 'is-done' : '' ) . '"><a href="' . esc_url( $x[2] ) . '"' . ( '#audit' === $x[2] ? ' data-audit' : '' ) . '>' . esc_html( $x[1] ) . '</a></li>';
			}
			echo '</ul></div>';
		}
		if ( null === $s['index'] ) {
			echo '<div class="myiaacc-card myiaacc-empty"><p><b>Aucun audit pour le moment.</b></p><p class="myiaacc-muted">L’audit analyse ' . (int) MYIAACC_Plan::max_pages() . ' pages clés (accueil, ' . ( class_exists( 'WooCommerce' ) ? 'boutique, fiches produits, panier, commande, ' : '' ) . 'contact, pages légales) telles qu’un visiteur les reçoit. Comptez quelques secondes par page.</p><p><button type="button" class="button button-primary myiaacc-cta" data-audit>Lancer l’audit</button></p></div>';
		} else {
			echo '<div class="myiaacc-hero"><div class="myiaacc-gauges">' . self::gauge( $s['index'], 'avec les corrections' ) . ( MYIAACC_Fix::any() && $s['raw_index'] !== $s['index'] ? self::gauge( $s['raw_index'], 'sans les corrections' ) : '' ) . '</div><div><h3>Indice MyIAAccess : ' . (int) $s['index'] . ' / 100</h3>'; // phpcs:ignore WordPress.Security.EscapeOutput
			if ( MYIAACC_Fix::any() && $s['raw_index'] < $s['index'] ) {
				echo '<p>Les corrections automatiques font gagner <b>' . (int) ( $s['index'] - $s['raw_index'] ) . ' points</b> à vos pages.</p>';
			}
			echo '<p class="myiaacc-muted">Part des règles automatiques respectées sur ' . (int) $s['pages'] . ' page(s), le ' . esc_html( wp_date( 'j F Y à H:i', $s['last'] ) ) . '. Cet indice n’est pas un taux de conformité RGAA : il ne couvre que ce qu’un outil peut vérifier.</p></div></div>';
			echo '<div class="myiaacc-kpis">';
			self::kpi( 'Problèmes bloquants', (string) (int) $s['errors'], 'occurrences sur toutes les pages', $s['errors'] ? 'is-bad' : 'is-good' );
			self::kpi( 'À vérifier', (string) (int) $s['warnings'] );
			self::kpi( 'Images à décrire', (string) (int) $alt['missing'], 'dans la médiathèque', $alt['missing'] ? 'is-accent' : '' );
			self::kpi( 'Déclaration', esc_html( MYIAACC_Core_Statement::status_label( $st ) ), MYIAACC_Statement::page_url() ? 'publiée' : 'pas encore publiée' );
			echo '</div>';
			if ( $s['overlays'] ) {
				echo '<div class="myiaacc-notice is-warn"><b>Widget d’accessibilité détecté : ' . esc_html( implode( ', ', $s['overlays'] ) ) . '.</b> Ces surcouches ne rendent pas un site conforme et gênent souvent les utilisateurs de lecteurs d’écran. Les corrections de MyIAAccess agissent directement dans le code des pages ; envisagez de retirer le widget.</div>';
			}
			echo '<div class="myiaacc-grid2"><div class="myiaacc-card"><div class="myiaacc-card-head"><h3>Les problèmes les plus répandus</h3><a href="' . esc_url( self::url( 'issues' ) ) . '">Tout voir</a></div>';
			$rules = $s['rules'];
			uasort( $rules, function ( $a, $b ) {
				return $b['pages'] - $a['pages'];
			} );
			$rules = array_filter( $rules, function ( $r ) {
				return $r['pages'] > 0;
			} );
			if ( ! $rules ) {
				echo '<p class="myiaacc-muted">Aucun problème détecté par les tests automatiques. Pensez aux vérifications manuelles.</p>';
			} else {
				echo '<ul class="myiaacc-list">';
				foreach ( array_slice( $rules, 0, 6, true ) as $rule => $r ) {
					$def = MYIAACC_Core_Rules::get( $rule );
					echo '<li>' . self::level_tag( $def['level'] ) . ' <a href="' . esc_url( self::url( 'issues' ) . '#r-' . $rule ) . '">' . esc_html( $def['title'] ) . '</a><small>' . esc_html( $r['pages'] . ' page(s) · RGAA ' . $def['rgaa'] ) . '</small></li>'; // phpcs:ignore WordPress.Security.EscapeOutput
				}
				echo '</ul>';
			}
			echo '</div><div class="myiaacc-card"><h3>Pages les plus fragiles</h3><ul class="myiaacc-list">';
			$types = MYIAACC_Audit::types();
			foreach ( array_slice( MYIAACC_DB::pages(), 0, 6 ) as $p ) {
				echo '<li><span class="myiaacc-score ' . esc_attr( $p['score'] >= 85 ? 'is-good' : ( $p['score'] >= 60 ? 'is-mid' : 'is-bad' ) ) . '">' . ( '' === $p['error'] ? (int) $p['score'] : '!' ) . '</span> <a href="' . esc_url( self::url( 'pages', array( 'id' => $p['id'] ) ) ) . '">' . esc_html( $p['title'] ? MYIAACC_Core_Format::excerpt( $p['title'], 50 ) : $p['url'] ) . '</a><small>' . esc_html( isset( $types[ $p['type'] ] ) ? $types[ $p['type'] ] : $p['type'] ) . '</small></li>';
			}
			echo '</ul></div></div>';
			if ( MYIAACC_Plan::can( 'history' ) ) {
				self::history_chart();
			}
		}
		echo '<div class="myiaacc-card myiaacc-quiet"><p><b>Ce que l’audit automatique ne peut pas vérifier</b> : contrastes réels, navigation complète au clavier, compréhension des contenus, sous-titres des vidéos… Ces points sont dans <a href="' . esc_url( self::url( 'manual' ) ) . '">Vérifications manuelles</a>. Seul un audit complet permet de déclarer un taux de conformité.</p></div>';
	}

	private static function history_chart() {
		$h = MYIAACC_DB::history();
		if ( count( $h ) < 2 ) {
			return;
		}
		$h   = array_slice( $h, -26 );
		$w   = 600;
		$ht  = 140;
		$n   = count( $h );
		$pts = array();
		foreach ( $h as $i => $p ) {
			$pts[] = round( 30 + ( $w - 40 ) * $i / max( 1, $n - 1 ), 1 ) . ',' . round( 10 + ( $ht - 30 ) * ( 1 - (int) $p['index'] / 100 ), 1 );
		}
		echo '<div class="myiaacc-card"><h3>Évolution de l’indice</h3><svg class="myiaacc-chart" viewBox="0 0 ' . (int) $w . ' ' . (int) $ht . '" role="img" aria-label="' . esc_attr( 'Indice de ' . (int) $h[0]['index'] . ' à ' . (int) end( $h )['index'] . ' sur ' . $n . ' audits' ) . '"><line x1="30" x2="' . (int) ( $w - 10 ) . '" y1="' . (int) ( $ht - 20 ) . '" y2="' . (int) ( $ht - 20 ) . '" class="axis"/><polyline points="' . esc_attr( implode( ' ', $pts ) ) . '"/>';
		foreach ( $pts as $i => $pt ) {
			list( $x, $y ) = explode( ',', $pt );
			echo '<circle cx="' . esc_attr( $x ) . '" cy="' . esc_attr( $y ) . '" r="3"><title>' . esc_html( wp_date( 'j M', $h[ $i ]['t'] ) . ' : ' . (int) $h[ $i ]['index'] ) . '</title></circle>';
		}
		echo '</svg></div>';
	}

	/* ------------------------------------------------------------------ */
	/* Pages analysées                                                     */
	/* ------------------------------------------------------------------ */

	private static function page_pages() {
		$id = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0; // phpcs:ignore
		if ( $id ) {
			self::page_detail( $id );
			return;
		}
		$pages = MYIAACC_DB::pages();
		if ( ! $pages ) {
			echo '<div class="myiaacc-card myiaacc-empty"><p>Aucune page analysée. Lancez l’audit.</p></div>';
			return;
		}
		$types = MYIAACC_Audit::types();
		echo '<table class="widefat myiaacc-table"><caption class="screen-reader-text">Pages analysées, de la plus fragile à la plus solide</caption><thead><tr><th scope="col">Indice</th><th scope="col">Page</th><th scope="col">Type</th><th scope="col">Bloquants</th><th scope="col">À vérifier</th><th scope="col">Sans corrections</th></tr></thead><tbody>';
		foreach ( $pages as $p ) {
			echo '<tr><td><span class="myiaacc-score ' . esc_attr( '' !== $p['error'] ? 'is-bad' : ( $p['score'] >= 85 ? 'is-good' : ( $p['score'] >= 60 ? 'is-mid' : 'is-bad' ) ) ) . '">' . ( '' === $p['error'] ? (int) $p['score'] : '!' ) . '</span></td>';
			echo '<td><a href="' . esc_url( self::url( 'pages', array( 'id' => $p['id'] ) ) ) . '"><b>' . esc_html( $p['title'] ? MYIAACC_Core_Format::excerpt( $p['title'], 60 ) : '(sans titre)' ) . '</b></a><br><small class="myiaacc-muted">' . esc_html( $p['url'] ) . '</small>' . ( '' !== $p['error'] ? '<br><small class="is-bad">' . esc_html( $p['error'] ) . '</small>' : '' ) . '</td>';
			echo '<td>' . esc_html( isset( $types[ $p['type'] ] ) ? $types[ $p['type'] ] : $p['type'] ) . '</td><td>' . (int) $p['errors'] . '</td><td>' . (int) $p['warnings'] . '</td><td>' . ( '' === $p['error'] ? (int) $p['raw_score'] : '—' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	private static function page_detail( $id ) {
		$p = MYIAACC_DB::page( $id );
		if ( ! $p ) {
			echo '<div class="myiaacc-card"><p>Page introuvable.</p></div>';
			return;
		}
		echo '<p><a href="' . esc_url( self::url( 'pages' ) ) . '">← Toutes les pages</a></p>';
		echo '<div class="myiaacc-hero">' . self::gauge( '' === $p['error'] ? (int) $p['score'] : null, 'indice' ) . '<div><h3>' . esc_html( $p['title'] ? $p['title'] : $p['url'] ) . '</h3><p><a href="' . esc_url( $p['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $p['url'] ) . '<span class="screen-reader-text"> (nouvelle fenêtre)</span></a></p><p class="myiaacc-muted">Analysée ' . esc_html( MYIAACC_Core_Format::ago( strtotime( $p['checked_at'] . ' UTC' ) ) ) . ' · ' . (int) ( isset( $p['stats']['images'] ) ? $p['stats']['images'] : 0 ) . ' images, ' . (int) ( isset( $p['stats']['links'] ) ? $p['stats']['links'] : 0 ) . ' liens, ' . (int) ( isset( $p['stats']['fields'] ) ? $p['stats']['fields'] : 0 ) . ' champs</p></div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( '' !== $p['error'] ) {
			echo '<div class="myiaacc-notice is-warn">' . esc_html( $p['error'] ) . '</div>';
			return;
		}
		self::rules_table( $p['issues'], array( $p['url'] ), $p['raw_issues'] );
	}

	/* ------------------------------------------------------------------ */
	/* Problèmes                                                           */
	/* ------------------------------------------------------------------ */

	private static function page_issues() {
		$s = MYIAACC_Audit::summary();
		if ( null === $s['index'] ) {
			echo '<div class="myiaacc-card myiaacc-empty"><p>Lancez un audit pour voir les problèmes.</p></div>';
			return;
		}
		$issues = array();
		$raw    = array();
		foreach ( $s['rules'] as $rule => $r ) {
			if ( $r['pages'] ) {
				$issues[ $rule ] = array( 'count' => $r['count'], 'samples' => $r['samples'], 'pages' => $r['pages'], 'urls' => $r['urls'] );
			}
			if ( $r['raw_pages'] && ! $r['pages'] ) {
				$raw[ $rule ] = $r['raw_pages'];
			}
		}
		if ( $raw ) {
			echo '<div class="myiaacc-card myiaacc-good"><h3>Corrigé automatiquement</h3><ul class="myiaacc-list">';
			foreach ( $raw as $rule => $n ) {
				$def = MYIAACC_Core_Rules::get( $rule );
				echo '<li><span class="myiaacc-tag is-good">corrigé</span> ' . esc_html( $def['title'] ) . ' <small>' . esc_html( $n . ' page(s) concernée(s), corrigé à l’envoi des pages' ) . '</small></li>';
			}
			echo '</ul></div>';
		}
		self::rules_table( $issues, array(), array() );
	}

	/** Problèmes groupés par thème, avec explication, exemples et correction. */
	private static function rules_table( array $issues, array $urls, array $raw ) {
		if ( ! $issues ) {
			echo '<div class="myiaacc-card myiaacc-good"><p><b>Aucun problème détecté par les tests automatiques.</b> Les vérifications manuelles restent nécessaires.</p></div>';
			return;
		}
		$fixed = MYIAACC_Fix::fixed_rules();
		$by    = array();
		foreach ( $issues as $rule => $i ) {
			$def = MYIAACC_Core_Rules::get( $rule );
			if ( $def ) {
				$by[ $def['theme'] ][ $rule ] = $i;
			}
		}
		foreach ( MYIAACC_Core_Rules::themes() as $theme => $label ) {
			if ( empty( $by[ $theme ] ) ) {
				continue;
			}
			uksort( $by[ $theme ], function ( $a, $b ) {
				return ( 'error' === MYIAACC_Core_Rules::get( $a )['level'] ? 0 : 1 ) - ( 'error' === MYIAACC_Core_Rules::get( $b )['level'] ? 0 : 1 );
			} );
			echo '<div class="myiaacc-card"><h3>' . esc_html( $label ) . '</h3>';
			foreach ( $by[ $theme ] as $rule => $i ) {
				$def = MYIAACC_Core_Rules::get( $rule );
				echo '<details class="myiaacc-rule" id="r-' . esc_attr( $rule ) . '"><summary>' . self::level_tag( $def['level'] ) . ' <b>' . esc_html( $def['title'] ) . '</b> <span class="myiaacc-muted">' . esc_html( ( isset( $i['pages'] ) ? $i['pages'] . ' page(s), ' : '' ) . $i['count'] . ' occurrence(s) · RGAA ' . $def['rgaa'] . ' · WCAG ' . $def['wcag'] ) . '</span></summary>'; // phpcs:ignore WordPress.Security.EscapeOutput
				echo '<div class="myiaacc-rule-body"><p><b>Qui est gêné :</b> ' . esc_html( $def['who'] ) . '</p><p><b>Comment corriger :</b> ' . esc_html( $def['how'] ) . '</p>';
				if ( $def['fix'] ) {
					if ( 'alt' === $def['fix'] ) {
						echo '<p><a class="button" href="' . esc_url( self::url( 'alt' ) ) . '">Décrire les images avec l’IA</a> ' . ( in_array( $rule, $fixed, true ) ? '<span class="myiaacc-muted">Les descriptions de la médiathèque sont ensuite ajoutées automatiquement aux pages.</span>' : '' ) . '</p>';
					} elseif ( ! in_array( $rule, $fixed, true ) ) {
						echo '<p><a class="button" href="' . esc_url( self::url( 'fixes' ) ) . '">Activer la correction automatique</a></p>';
					} else {
						echo '<p class="myiaacc-muted">La correction automatique est active mais n’a pas pu s’appliquer ici (élément produit par un script, ou cas particulier) : corrigez dans le thème ou l’extension concernée.</p>';
					}
				}
				if ( ! empty( $i['samples'] ) ) {
					echo '<p><b>Exemples :</b></p><ul class="myiaacc-samples">';
					foreach ( $i['samples'] as $smp ) {
						echo '<li><code>' . esc_html( $smp ) . '</code></li>';
					}
					echo '</ul>';
				}
				if ( ! empty( $i['urls'] ) ) {
					echo '<p class="myiaacc-small"><b>Pages :</b> ' . implode( ' · ', array_map( function ( $u ) {
						return '<a href="' . esc_url( $u ) . '" target="_blank" rel="noopener">' . esc_html( MYIAACC_Core_Format::excerpt( preg_replace( '#^https?://[^/]+#', '', $u ), 40 ) ) . '</a>';
					}, array_slice( array_unique( $i['urls'] ), 0, 12 ) ) ) . '</p>';
				}
				echo '</div></details>';
			}
			echo '</div>';
		}
	}

	/* ------------------------------------------------------------------ */
	/* Textes alternatifs                                                  */
	/* ------------------------------------------------------------------ */

	private static function page_alt() {
		$f      = isset( $_GET['f'] ) ? sanitize_key( wp_unslash( $_GET['f'] ) ) : 'missing'; // phpcs:ignore
		$f      = in_array( $f, array( 'missing', 'done', 'deco', 'all' ), true ) ? $f : 'missing';
		$paged  = isset( $_GET['paged'] ) ? max( 1, (int) $_GET['paged'] ) : 1; // phpcs:ignore
		$c      = MYIAACC_Alt::counts();
		$list   = MYIAACC_Alt::images( $f, $paged, 24 );
		$left   = MYIAACC_Plan::quota_left();
		$vision = (bool) MYIAACC_AI::vision_chain();
		echo '<p class="myiaacc-muted">Un texte alternatif dit ce que l’image apporte, pour les personnes qui ne la voient pas. Il est enregistré dans la médiathèque : il s’applique partout où l’image est utilisée (fiches produits, articles, galeries).</p>';
		if ( MYIAACC_AI::chain( true ) && ! $vision ) {
			echo '<div class="myiaacc-notice is-warn">Vos IA actuelles ne lisent pas les images : les propositions se fondent seulement sur le contexte (nom du produit, légende). Google Gemini (gratuit), Claude, ChatGPT ou Mistral regardent l’image elle-même.</div>';
		}
		echo '<div class="myiaacc-tabs">';
		foreach ( array( 'missing' => array( 'À décrire', $c['missing'] ), 'done' => array( 'Décrites', max( 0, $c['all'] - $c['missing'] - $c['deco'] ) ), 'deco' => array( 'Décoratives', $c['deco'] ), 'all' => array( 'Toutes', $c['all'] ) ) as $k => $t ) {
			echo '<a class="' . ( $k === $f ? 'is-on' : '' ) . '" href="' . esc_url( self::url( 'alt', array( 'f' => $k ) ) ) . '"' . ( $k === $f ? ' aria-current="page"' : '' ) . '>' . esc_html( $t[0] ) . ' <em>' . (int) $t[1] . '</em></a>';
		}
		echo '</div>';
		echo '<div class="myiaacc-alt-bar"><span class="myiaacc-muted">' . ( -1 === $left ? 'Propositions IA illimitées (Pro).' : esc_html( sprintf( '%d proposition(s) IA restante(s) ce mois-ci.', $left ) ) ) . '</span>';
		if ( 'missing' === $f && $list['items'] ) {
			echo MYIAACC_Plan::can( 'bulk' ) ? ' <button type="button" class="button button-primary myiaacc-cta" data-alt-bulk>✨ Proposer pour toutes les images de la page</button>' : ' <span class="myiaacc-tag is-pro">Pro : propositions en série</span>';
		}
		echo ' <span class="myiaacc-bulk-msg" aria-live="polite"></span></div>';
		if ( ! $list['items'] ) {
			echo '<div class="myiaacc-card myiaacc-empty"><p>' . ( 'missing' === $f ? '<b>Toutes les images ont une description.</b> 🎉' : 'Aucune image ici.' ) . '</p></div>';
			return;
		}
		echo '<div class="myiaacc-alt-grid">';
		foreach ( $list['items'] as $it ) {
			$field = 'myiaacc-alt-' . (int) $it['id'];
			echo '<div class="myiaacc-alt-card" data-id="' . (int) $it['id'] . '">';
			echo '<div class="myiaacc-alt-img">' . ( $it['thumb'] ? '<img src="' . esc_url( $it['thumb'] ) . '" alt="" loading="lazy">' : '' ) . '</div>';
			echo '<div class="myiaacc-alt-body"><p class="myiaacc-alt-file" title="' . esc_attr( $it['file'] ) . '">' . esc_html( MYIAACC_Core_Format::excerpt( $it['file'], 40 ) ) . '</p>';
			if ( $it['context'] ) {
				echo '<p class="myiaacc-small myiaacc-muted">' . esc_html( implode( ' · ', $it['context'] ) ) . '</p>';
			}
			echo '<label for="' . esc_attr( $field ) . '" class="screen-reader-text">Texte alternatif de ' . esc_html( $it['file'] ) . '</label><textarea id="' . esc_attr( $field ) . '" rows="2" maxlength="250" placeholder="Décrivez ce que l’image apporte…"' . ( $it['deco'] ? ' disabled' : '' ) . '>' . esc_textarea( $it['alt'] ) . '</textarea>';
			echo '<label class="myiaacc-small"><input type="checkbox" class="myiaacc-deco"' . checked( $it['deco'], true, false ) . '> Image décorative (alt vide)</label>';
			echo '<div class="myiaacc-alt-actions"><button type="button" class="button" data-alt-suggest>✨ Proposer</button> <button type="button" class="button button-primary" data-alt-save>Enregistrer</button> <span class="myiaacc-alt-msg" aria-live="polite"></span></div></div></div>';
		}
		echo '</div>';
		$pages = (int) ceil( $list['total'] / 24 );
		if ( $pages > 1 ) {
			echo '<p class="myiaacc-pager">';
			for ( $i = 1; $i <= $pages; $i++ ) {
				echo $i === $paged ? '<b>' . (int) $i . '</b> ' : '<a href="' . esc_url( self::url( 'alt', array( 'f' => $f, 'paged' => $i ) ) ) . '">' . (int) $i . '</a> ';
			}
			echo '</p>';
		}
	}

	/* ------------------------------------------------------------------ */
	/* Corrections automatiques                                            */
	/* ------------------------------------------------------------------ */

	private static function page_fixes() {
		$s = MYIAACC_Audit::summary();
		echo '<p class="myiaacc-muted">Ces corrections modifient le code des pages <b>avant</b> leur envoi, côté serveur : aucun script ni bouton n’est ajouté chez le visiteur, et elles fonctionnent avec tous les lecteurs d’écran. Elles n’ajoutent que ce qui manque ; décochez-en une pour revenir au code d’origine. L’idéal reste de corriger le thème : l’audit compare les deux versions.</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="myiaacc_fixes">';
		wp_nonce_field( 'myiaacc_fixes' );
		echo '<div class="myiaacc-fixes">';
		foreach ( MYIAACC_Fix::catalog() as $k => $c ) {
			$raw = 0;
			foreach ( $c[1] as $rule ) {
				$raw = max( $raw, isset( $s['rules'][ $rule ] ) ? (int) $s['rules'][ $rule ]['raw_pages'] : 0 );
			}
			$on = MYIAACC_Fix::enabled( $k );
			echo '<label class="myiaacc-fix' . ( $on ? ' is-on' : '' ) . '"><input type="checkbox" name="fix[' . esc_attr( $k ) . ']" value="1"' . checked( $on, true, false ) . '><span><b>' . esc_html( $c[0] ) . '</b><small>' . esc_html( $c[2] ) . '</small>' . ( null !== $s['index'] ? '<em>' . esc_html( $raw ? 'Concerne ' . $raw . ' page(s) d’après le dernier audit' : 'Rien à corriger d’après le dernier audit' ) . '</em>' : '' ) . '</span></label>';
		}
		echo '</div><p class="myiaacc-savebar"><button class="button button-primary myiaacc-cta">Enregistrer</button> <span class="myiaacc-muted">Relancez l’audit pour mesurer l’effet.</span></p></form>';
	}

	public static function post_fixes() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'myiaacc_fixes' ) ) {
			wp_die( 'Accès refusé.' );
		}
		$in = isset( $_POST['fix'] ) ? (array) wp_unslash( $_POST['fix'] ) : array(); // phpcs:ignore
		$v  = array();
		foreach ( array_keys( MYIAACC_Fix::catalog() ) as $k ) {
			$v[ 'fix_' . $k ] = empty( $in[ $k ] ) ? 0 : 1;
		}
		MYIAACC_Settings::update( $v );
		wp_safe_redirect( self::url( 'fixes', array( 'saved' => 1 ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Vérifications manuelles                                             */
	/* ------------------------------------------------------------------ */

	private static function page_manual() {
		$saved = (array) MYIAACC_Settings::get( 'manual', array() );
		echo '<p class="myiaacc-muted">Aucun outil automatique ne peut trancher ces points : quelques minutes de test suffisent pour chacun. Vos réponses alimentent la déclaration d’accessibilité (un point « non respecté » y apparaît comme non-conformité).</p>';
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="myiaacc_manual">';
		wp_nonce_field( 'myiaacc_manual' );
		foreach ( MYIAACC_Core_Rules::manual() as $k => $m ) {
			$st = isset( $saved[ $k ]['state'] ) ? $saved[ $k ]['state'] : '';
			echo '<fieldset class="myiaacc-card myiaacc-manual"><legend><b>' . esc_html( $m['title'] ) . '</b> <span class="myiaacc-muted">RGAA ' . esc_html( $m['rgaa'] ) . '</span></legend><p>' . esc_html( $m['how'] ) . '</p><p class="myiaacc-radios">';
			foreach ( array( '' => 'Pas encore vérifié', 'ok' => 'Respecté', 'ko' => 'Non respecté' ) as $v => $l ) {
				echo '<label><input type="radio" name="m[' . esc_attr( $k ) . '][state]" value="' . esc_attr( $v ) . '"' . checked( $st, $v, false ) . '> ' . esc_html( $l ) . '</label> ';
			}
			echo '</p><label class="myiaacc-block">Note (facultatif)<input type="text" name="m[' . esc_attr( $k ) . '][note]" value="' . esc_attr( isset( $saved[ $k ]['note'] ) ? $saved[ $k ]['note'] : '' ) . '"></label>';
			if ( ! empty( $saved[ $k ]['date'] ) ) {
				echo '<p class="myiaacc-small myiaacc-muted">Mis à jour le ' . esc_html( MYIAACC_Core_Format::date_fr( (int) $saved[ $k ]['date'] ) ) . '</p>';
			}
			echo '</fieldset>';
		}
		echo '<p class="myiaacc-savebar"><button class="button button-primary myiaacc-cta">Enregistrer</button></p></form>';
	}

	public static function post_manual() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'myiaacc_manual' ) ) {
			wp_die( 'Accès refusé.' );
		}
		$in  = isset( $_POST['m'] ) ? (array) wp_unslash( $_POST['m'] ) : array(); // phpcs:ignore
		$old = (array) MYIAACC_Settings::get( 'manual', array() );
		$out = array();
		foreach ( array_keys( MYIAACC_Core_Rules::manual() ) as $k ) {
			$st = isset( $in[ $k ]['state'] ) && in_array( $in[ $k ]['state'], array( 'ok', 'ko' ), true ) ? $in[ $k ]['state'] : '';
			if ( '' === $st ) {
				continue;
			}
			$note      = sanitize_text_field( isset( $in[ $k ]['note'] ) ? $in[ $k ]['note'] : '' );
			$changed   = ! isset( $old[ $k ] ) || $old[ $k ]['state'] !== $st || $old[ $k ]['note'] !== $note;
			$out[ $k ] = array( 'state' => $st, 'note' => $note, 'date' => $changed ? time() : (int) $old[ $k ]['date'] );
		}
		MYIAACC_Settings::update( array( 'manual' => $out ) );
		wp_safe_redirect( self::url( 'manual', array( 'saved' => 1 ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Déclaration                                                         */
	/* ------------------------------------------------------------------ */

	private static function page_statement() {
		$g    = function ( $k ) {
			return (string) MYIAACC_Settings::get( $k );
		};
		$rate = MYIAACC_Statement::rate();
		$st   = MYIAACC_Statement::status();
		$pid  = (int) MYIAACC_Settings::get( 'st_page_id' );
		echo '<div class="myiaacc-card"><p>État de conformité déclaré : <b class="myiaacc-status is-' . esc_attr( $st ) . '">' . esc_html( MYIAACC_Core_Statement::status_label( $st ) ) . '</b></p>';
		echo '<p class="myiaacc-muted">' . ( null === $rate ? 'Sans audit complet de conformité (réalisé par une personne sur l’ensemble des critères du RGAA), la déclaration indique « non conforme », même si l’indice automatique est bon. C’est la règle du modèle officiel : l’honnêteté protège la boutique.' : 'Calculé d’après le taux de l’audit complet que vous avez saisi : 100 % = totalement, 50 % ou plus = partiellement, moins de 50 % = non conforme.' ) . '</p>';
		if ( $pid && get_post( $pid ) ) {
			echo '<p>Page : <a href="' . esc_url( get_permalink( $pid ) ) . '" target="_blank" rel="noopener">' . esc_html( get_the_title( $pid ) ) . '<span class="screen-reader-text"> (nouvelle fenêtre)</span></a> — ' . ( 'publish' === get_post_status( $pid ) ? 'publiée' : 'brouillon' ) . ' · <a href="' . esc_url( get_edit_post_link( $pid ) ) . '">modifier</a></p>';
		}
		echo '<p>Mention pour le pied de page : <code>[myiaacc_mention]</code> → « ' . esc_html( MYIAACC_Core_Statement::mention( $st ) ) . ' », avec un lien vers la déclaration.</p></div>';

		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="myiaacc_statement">';
		wp_nonce_field( 'myiaacc_statement' );
		echo '<div class="myiaacc-card"><h3>Informations</h3><table class="form-table">';
		$row = function ( $label, $name, $ph = '', $type = 'text', $help = '' ) use ( $g ) {
			echo '<tr><th><label for="myiaacc-' . esc_attr( $name ) . '">' . esc_html( $label ) . '</label></th><td><input id="myiaacc-' . esc_attr( $name ) . '" type="' . esc_attr( $type ) . '" class="regular-text" name="' . esc_attr( $name ) . '" value="' . esc_attr( $g( $name ) ) . '" placeholder="' . esc_attr( $ph ) . '">' . ( $help ? '<p class="description">' . esc_html( $help ) . '</p>' : '' ) . '</td></tr>';
		};
		$row( 'Entité responsable', 'st_entity', wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		$row( 'E-mail de contact', 'st_email', (string) get_option( 'admin_email' ), 'email' );
		$row( 'Page de contact', 'st_contact_url', home_url( '/contact/' ), 'url' );
		$row( 'Taux de l’audit complet (%)', 'st_rate', 'vide si aucun audit complet', 'text', 'Uniquement le résultat d’un audit RGAA complet (par un auditeur ou votre équipe formée). Laissez vide sinon.' );
		$row( 'Date de cet audit', 'st_audit_date', 'ex. : 3 novembre 2026' );
		$row( 'Réalisé par', 'st_auditor', 'ex. : nom de l’auditeur ou de la société' );
		$row( 'Plan d’amélioration (lien)', 'st_plan_url', '', 'url' );
		echo '<tr><th><label for="myiaacc-env">Environnement de test</label></th><td><textarea id="myiaacc-env" name="st_environment" rows="3" class="large-text" placeholder="ex. : NVDA 2026.1 et Firefox sous Windows ; VoiceOver et Safari sous iOS">' . esc_textarea( $g( 'st_environment' ) ) . '</textarea></td></tr>';
		echo '<tr><th><label for="myiaacc-nc">Autres non-conformités</label></th><td><textarea id="myiaacc-nc" name="st_extra_nc" rows="3" class="large-text" placeholder="Une par ligne. Les problèmes de l’audit automatique et des vérifications manuelles sont ajoutés d’eux-mêmes.">' . esc_textarea( $g( 'st_extra_nc' ) ) . '</textarea></td></tr>';
		echo '<tr><th><label for="myiaacc-der">Dérogations pour charge disproportionnée</label></th><td><textarea id="myiaacc-der" name="st_derogations" rows="2" class="large-text">' . esc_textarea( $g( 'st_derogations' ) ) . '</textarea></td></tr>';
		echo '<tr><th><label for="myiaacc-ex">Contenus non soumis</label></th><td><textarea id="myiaacc-ex" name="st_exempt" rows="2" class="large-text" placeholder="ex. : cartes interactives, contenus de tiers non financés ni contrôlés">' . esc_textarea( $g( 'st_exempt' ) ) . '</textarea></td></tr>';
		echo '</table></div>';
		echo '<p class="myiaacc-savebar"><button class="button" name="do" value="save">Enregistrer</button> <button class="button button-primary myiaacc-cta" name="do" value="draft">' . ( $pid ? 'Mettre à jour la page' : 'Créer la page (brouillon)' ) . '</button> <button class="button" name="do" value="publish">Publier la page</button></p></form>';
		echo '<div class="myiaacc-card myiaacc-preview"><h3>Aperçu</h3><div class="myiaacc-statement">' . wp_kses_post( MYIAACC_Core_Statement::html( MYIAACC_Statement::data() ) ) . '</div></div>';
	}

	public static function post_statement() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'myiaacc_statement' ) ) {
			wp_die( 'Accès refusé.' );
		}
		$p    = wp_unslash( $_POST ); // phpcs:ignore
		$rate = isset( $p['st_rate'] ) ? trim( str_replace( array( '%', ',' ), array( '', '.' ), (string) $p['st_rate'] ) ) : '';
		MYIAACC_Settings::update( array(
			'st_entity'      => sanitize_text_field( isset( $p['st_entity'] ) ? $p['st_entity'] : '' ),
			'st_email'       => sanitize_email( isset( $p['st_email'] ) ? $p['st_email'] : '' ),
			'st_contact_url' => esc_url_raw( isset( $p['st_contact_url'] ) ? $p['st_contact_url'] : '' ),
			'st_rate'        => '' === $rate || ! is_numeric( $rate ) ? '' : (string) max( 0, min( 100, (float) $rate ) ),
			'st_audit_date'  => sanitize_text_field( isset( $p['st_audit_date'] ) ? $p['st_audit_date'] : '' ),
			'st_auditor'     => sanitize_text_field( isset( $p['st_auditor'] ) ? $p['st_auditor'] : '' ),
			'st_plan_url'    => esc_url_raw( isset( $p['st_plan_url'] ) ? $p['st_plan_url'] : '' ),
			'st_environment' => sanitize_textarea_field( isset( $p['st_environment'] ) ? $p['st_environment'] : '' ),
			'st_extra_nc'    => sanitize_textarea_field( isset( $p['st_extra_nc'] ) ? $p['st_extra_nc'] : '' ),
			'st_derogations' => sanitize_textarea_field( isset( $p['st_derogations'] ) ? $p['st_derogations'] : '' ),
			'st_exempt'      => sanitize_textarea_field( isset( $p['st_exempt'] ) ? $p['st_exempt'] : '' ),
		) );
		$do  = isset( $p['do'] ) ? sanitize_key( $p['do'] ) : 'save';
		$msg = '';
		if ( in_array( $do, array( 'draft', 'publish' ), true ) ) {
			$r   = MYIAACC_Statement::save_page( 'publish' === $do );
			$msg = is_wp_error( $r ) ? $r->get_error_message() : ( 'publish' === $do ? 'Déclaration publiée.' : 'Page de déclaration enregistrée en brouillon.' );
		}
		wp_safe_redirect( self::url( 'statement', $msg ? array( 'msg' => rawurlencode( $msg ) ) : array( 'saved' => 1 ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Garde-fou                                                           */
	/* ------------------------------------------------------------------ */

	private static function page_claims() {
		$st     = MYIAACC_Statement::status();
		$claims = MYIAACC_Statement::claims();
		$s      = MYIAACC_Audit::summary();
		echo '<p class="myiaacc-muted">Affirmer qu’un site est « 100 % accessible » ou « conforme RGAA » sans audit complet expose la boutique (pratique commerciale trompeuse) et déçoit les personnes concernées. Le garde-fou relit vos pages, articles et produits publiés.</p>';
		if ( $s['overlays'] ) {
			echo '<div class="myiaacc-notice is-warn"><b>Widget superposé détecté : ' . esc_html( implode( ', ', $s['overlays'] ) ) . '.</b> Un widget ne rend pas un site conforme ; ne le présentez pas comme une mise en conformité.</div>';
		}
		if ( ! $claims ) {
			echo '<div class="myiaacc-card myiaacc-good"><p><b>Aucune affirmation d’accessibilité trouvée dans vos contenus.</b></p><p class="myiaacc-muted">Pour parler d’accessibilité sans risque : « Nous travaillons à rendre notre site accessible ; consultez notre déclaration d’accessibilité. »</p></div>';
			return;
		}
		echo '<table class="widefat myiaacc-table"><thead><tr><th scope="col">Contenu</th><th scope="col">Affirmation</th><th scope="col">Verdict</th></tr></thead><tbody>';
		foreach ( $claims as $c ) {
			echo '<tr><td><a href="' . esc_url( get_edit_post_link( $c['post_id'] ) ) . '"><b>' . esc_html( $c['title'] ) . '</b></a><br><small class="myiaacc-muted">' . esc_html( $c['type'] ) . '</small></td><td><mark>' . esc_html( $c['phrase'] ) . '</mark><br><small class="myiaacc-muted">… ' . esc_html( $c['context'] ) . ' …</small></td><td>' . ( $c['ok'] ? '<span class="myiaacc-tag is-good">justifié par l’audit</span>' : '<span class="myiaacc-tag is-bad">à corriger</span><br><small>Votre déclaration indique : ' . esc_html( MYIAACC_Core_Statement::status_label( $st ) ) . '</small>' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	/* ------------------------------------------------------------------ */
	/* Réglages                                                            */
	/* ------------------------------------------------------------------ */

	private static function page_settings() {
		$g = function ( $k ) {
			return MYIAACC_Settings::get( $k );
		};
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '" autocomplete="off"><input type="hidden" name="action" value="myiaacc_save">';
		wp_nonce_field( 'myiaacc_save' );
		echo '<nav class="myiaacc-subnav" aria-label="Sections des réglages"><a href="#ia">IA</a><a href="#audit">Audit</a><a href="#alt">Textes alternatifs</a></nav>';
		self::ai_section();
		echo '<div class="myiaacc-card" id="audit"><h3>Audit</h3><table class="form-table">';
		echo '<tr><th>Pages analysées</th><td><p>' . (int) MYIAACC_Plan::max_pages() . ' pages au plus, choisies automatiquement : accueil, parcours d’achat, contact, pages légales, puis les plus récentes.</p></td></tr>';
		echo '<tr><th><label for="myiaacc-extra">Adresses à ajouter</label></th><td><textarea id="myiaacc-extra" name="extra_urls" rows="4" class="large-text" placeholder="Une adresse par ligne (de ce site)">' . esc_textarea( (string) $g( 'extra_urls' ) ) . '</textarea></td></tr>';
		echo '<tr><th>Audit chaque semaine</th><td>' . ( MYIAACC_PRO ? '' : '<span class="myiaacc-tag is-pro">Pro</span> ' ) . '<label><input type="checkbox" name="weekly" value="1"' . checked( MYIAACC_PRO && $g( 'weekly' ), true, false ) . disabled( ! MYIAACC_PRO, true, false ) . '> Relancer l’audit chaque semaine et envoyer un rapport à</label> <input type="email" name="report_email" value="' . esc_attr( (string) $g( 'report_email' ) ) . '" placeholder="' . esc_attr( (string) get_option( 'admin_email' ) ) . '"' . disabled( ! MYIAACC_PRO, true, false ) . '></td></tr>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</table></div>';
		echo '<div class="myiaacc-card" id="alt"><h3>Textes alternatifs</h3><table class="form-table"><tr><th><label for="myiaacc-altlang">Langue</label></th><td><select id="myiaacc-altlang" name="alt_lang"><option value="">Langue du site (' . esc_html( get_locale() ) . ')</option>';
		foreach ( array( 'fr' => 'Français', 'en' => 'Anglais', 'es' => 'Espagnol', 'de' => 'Allemand', 'it' => 'Italien', 'pt' => 'Portugais' ) as $k => $l ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $g( 'alt_lang' ), $k, false ) . '>' . esc_html( $l ) . '</option>';
		}
		echo '</select></td></tr></table></div>';
		echo '<p class="myiaacc-savebar"><button class="button button-primary myiaacc-cta">Enregistrer les réglages</button></p></form>';
	}

	private static function ai_section() {
		$all   = MYIAACC_AI::providers();
		$chain = array_values( array_intersect( (array) MYIAACC_Settings::get( 'provider_chain', array() ), array_keys( $all ) ) );
		$mode  = 'single' === MYIAACC_Settings::get( 'ai_mode', 'chain' ) ? 'single' : 'chain';
		$ids   = array_merge( $chain, array_values( array_diff( array_keys( $all ), $chain ) ) );
		$see   = array( 'gemini', 'anthropic', 'openai', 'mistral', 'openrouter' );
		echo '<div class="myiaacc-card" id="ia"><div class="myiaacc-card-head"><h3>Intelligence artificielle</h3><span class="myiaacc-muted">' . esc_html( count( MYIAACC_AI::chain( true ) ) . ' IA prête(s)' ) . '</span></div>';
		echo '<p class="myiaacc-muted">L’IA rédige les textes alternatifs en regardant l’image. Elle ne reçoit que l’image réduite et son contexte (nom du produit, légende). Les clés sont chiffrées.</p>';
		MYIAACC_Keyring::render();
		echo '<div class="myiaacc-ai-mode">';
		echo '<label class="myiaacc-choice' . ( 'chain' === $mode ? ' is-on' : '' ) . '"><input type="radio" name="ai_mode" value="chain"' . checked( $mode, 'chain', false ) . '><b>Plusieurs IA, par ordre de préférence</b><small>Si la première atteint son quota, la suivante prend le relais.</small></label>';
		echo '<label class="myiaacc-choice' . ( 'single' === $mode ? ' is-on' : '' ) . '"><input type="radio" name="ai_mode" value="single"' . checked( $mode, 'single', false ) . '><b>Une seule IA</b><small>Toujours la même.</small></label>';
		echo '</div><p class="myiaacc-ai-help">Cochez les IA à utiliser et rangez-les avec les flèches. Google Gemini (offre gratuite) lit les images.</p><ol class="myiaacc-ai-list" data-mode="' . esc_attr( $mode ) . '">';
		foreach ( $ids as $id ) {
			$pr    = $all[ $id ];
			$pos   = array_search( $id, $chain, true );
			$on    = false !== $pos && ( 'chain' === $mode || 0 === $pos );
			$key   = in_array( $pr['type'], array( 'wpai', 'mamcom' ), true ) ? '' : MYIAACC_AI::key( $id );
			$todo  = in_array( $pr['type'], array( 'wpai', 'mamcom' ), true ) ? 'à configurer dans Réglages → Connecteurs' : ( 'custom' === $id ? 'adresse à saisir' : 'clé à saisir' );
			$state = MYIAACC_AI::ready( $id ) ? '<span class="myiaacc-tag is-good">prête</span>' : '<span class="myiaacc-tag">' . esc_html( $todo ) . '</span>';
			echo '<li class="myiaacc-ai' . ( $on ? ' is-on' : '' ) . '" data-id="' . esc_attr( $id ) . '"><div class="myiaacc-ai-head"><span class="myiaacc-ai-rank" aria-hidden="true"></span><label class="myiaacc-ai-name"><input type="checkbox" class="myiaacc-ai-use" name="ai_use[]" value="' . esc_attr( $id ) . '"' . checked( $on, true, false ) . '> <b>' . esc_html( $pr['label'] ) . '</b></label>' . ( ! empty( $pr['free'] ) ? '<span class="myiaacc-tag is-good">offre gratuite</span>' : '<span class="myiaacc-tag">payant à l’usage</span>' ) . ( in_array( $id, $see, true ) ? '<span class="myiaacc-tag is-accent">lit les images</span>' : '' ) . $state; // phpcs:ignore WordPress.Security.EscapeOutput
			echo '<span class="myiaacc-ai-move"><button type="button" class="button-link" data-move="-1" aria-label="Monter ' . esc_attr( $pr['label'] ) . '">▲</button><button type="button" class="button-link" data-move="1" aria-label="Descendre ' . esc_attr( $pr['label'] ) . '">▼</button></span><input type="hidden" class="myiaacc-ai-order" name="ai_order[' . esc_attr( $id ) . ']" value="' . esc_attr( false === $pos ? '99' : (string) ( $pos + 1 ) ) . '"></div><div class="myiaacc-ai-body">';
			if ( ! in_array( $pr['type'], array( 'wpai', 'mamcom' ), true ) ) {
				if ( 'custom' === $id ) {
					echo '<label>Adresse de l’API<input type="url" name="custom_base" value="' . esc_attr( (string) MYIAACC_Settings::get( 'custom_base', '' ) ) . '" placeholder="http://localhost:11434/v1"></label>';
				}
				echo '<label>Clé d’API<input type="password" name="' . esc_attr( $id ) . '_key" value="" autocomplete="new-password" placeholder="' . esc_attr( $key ? 'enregistrée ••••' . substr( $key, -4 ) . ' — laisser vide pour la garder' : 'collez votre clé' ) . '"></label>';
				echo '<label>Modèle<input type="text" name="' . esc_attr( $id ) . '_model" value="' . esc_attr( (string) MYIAACC_Settings::get( $id . '_model', '' ) ) . '" placeholder="' . esc_attr( $pr['model'] ) . '"></label>';
			}
			echo '<div class="myiaacc-ai-actions"><button type="button" class="button" data-ai-test="' . esc_attr( $id ) . '">Tester</button>' . ( $pr['key_url'] ? ' <a href="' . esc_url( $pr['key_url'] ) . '" target="_blank" rel="noopener">Obtenir une clé<span class="screen-reader-text"> (nouvelle fenêtre)</span> ↗</a>' : '' ) . ( $key ? ' <label class="myiaacc-del"><input type="checkbox" name="' . esc_attr( $id ) . '_key_delete" value="1"> supprimer la clé</label>' : '' ) . ' <span class="myiaacc-ai-test-msg" aria-live="polite"></span></div><small>' . esc_html( $pr['note'] ) . '</small></div></li>';
		}
		echo '</ol></div>';
	}

	public static function post_save() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'myiaacc_save' ) ) {
			wp_die( 'Accès refusé.' );
		}
		$p    = wp_unslash( $_POST ); // phpcs:ignore
		$urls = array();
		foreach ( preg_split( '/\r?\n/', isset( $p['extra_urls'] ) ? (string) $p['extra_urls'] : '' ) as $u ) {
			$u = esc_url_raw( trim( $u ) );
			if ( $u && MYIAACC_Audit::same_site( $u ) ) {
				$urls[] = $u;
			}
		}
		$v = array(
			'extra_urls'  => implode( "\n", array_slice( array_unique( $urls ), 0, 50 ) ),
			'alt_lang'    => in_array( isset( $p['alt_lang'] ) ? $p['alt_lang'] : '', array( 'fr', 'en', 'es', 'de', 'it', 'pt' ), true ) ? $p['alt_lang'] : '',
			'custom_base' => esc_url_raw( isset( $p['custom_base'] ) ? $p['custom_base'] : '' ),
		);
		if ( MYIAACC_PRO ) {
			$v['weekly']       = empty( $p['weekly'] ) ? 0 : 1;
			$v['report_email'] = sanitize_email( isset( $p['report_email'] ) ? $p['report_email'] : '' );
		}
		$all   = MYIAACC_AI::providers();
		$use   = isset( $p['ai_use'] ) ? array_map( 'sanitize_key', (array) $p['ai_use'] ) : array();
		$order = isset( $p['ai_order'] ) ? array_map( 'intval', (array) $p['ai_order'] ) : array();
		usort( $use, function ( $a, $b ) use ( $order ) {
			return ( isset( $order[ $a ] ) ? $order[ $a ] : 99 ) - ( isset( $order[ $b ] ) ? $order[ $b ] : 99 );
		} );
		$v['ai_mode']        = 'single' === ( isset( $p['ai_mode'] ) ? $p['ai_mode'] : '' ) ? 'single' : 'chain';
		$v['provider_chain'] = array_values( array_intersect( $use, array_keys( $all ) ) );
		if ( 'single' === $v['ai_mode'] ) {
			$v['provider_chain'] = array_slice( $v['provider_chain'], 0, 1 );
		}
		foreach ( $all as $id => $info ) {
			if ( ! empty( $p[ $id . '_key_delete' ] ) ) {
				$v[ $id . '_key' ] = '';
			} elseif ( isset( $p[ $id . '_key' ] ) && '' !== trim( (string) $p[ $id . '_key' ] ) ) {
				$v[ $id . '_key' ] = trim( sanitize_text_field( (string) $p[ $id . '_key' ] ) );
			}
			if ( isset( $p[ $id . '_model' ] ) ) {
				$v[ $id . '_model' ] = sanitize_text_field( (string) $p[ $id . '_model' ] );
			}
		}
		MYIAACC_Settings::update( $v );
		wp_safe_redirect( self::url( 'settings', array( 'saved' => 1 ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ */
	/* Licence et méthode                                                  */
	/* ------------------------------------------------------------------ */

	private static function page_license() {
		$s = MYIAACC_License::state();
		echo '<div class="myiaacc-card"><h3>Formule actuelle : ' . esc_html( MYIAACC_License::tier_label() ) . '</h3><table class="widefat striped myiaacc-table myiaacc-plans"><thead><tr><th scope="col"><span class="screen-reader-text">Fonction</span></th><th scope="col">Gratuite</th><th scope="col">Pro</th></tr></thead><tbody>';
		$rows = array(
			array( 'Audit automatique RGAA / WCAG (pages clés, panier, commande)', '10 pages', '200 pages' ),
			array( 'Corrections côté serveur (zoom, langue, cadres, liens, champs, lien d’évitement)', '✓', '✓' ),
			array( 'Textes alternatifs proposés par l’IA (votre clé)', '30 par mois', 'illimités, en série' ),
			array( 'Vérifications manuelles guidées', '✓', '✓' ),
			array( 'Déclaration d’accessibilité au format RGAA + mention de pied de page', '✓', '✓' ),
			array( 'Garde-fou contre « 100 % accessible »', '✓', '✓' ),
			array( 'Audit chaque semaine et rapport par e-mail', '—', '✓' ),
			array( 'Évolution de l’indice', '—', '✓' ),
			array( 'Widget superposé', 'jamais', 'jamais' ),
		);
		foreach ( $rows as $r ) {
			echo '<tr><th scope="row">' . esc_html( $r[0] ) . '</th><td>' . esc_html( $r[1] ) . '</td><td>' . esc_html( $r[2] ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
		echo '<form class="myiaacc-card" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="myiaacc_license">';
		wp_nonce_field( 'myiaacc_license' );
		if ( MYIAACC_License::key() ) {
			echo '<p>Clé : <code>' . esc_html( MYIAACC_License::masked() ) . '</code> — ' . ( MYIAACC_License::is_valid() ? '<strong class="is-ok">active</strong>' : '<strong class="is-bad">' . esc_html( ! empty( $s['message'] ) ? $s['message'] : 'non valide' ) . '</strong>' ) . '</p>';
			if ( ! empty( $s['expires_at'] ) ) {
				echo '<p class="myiaacc-muted">Valable jusqu’au ' . esc_html( MYIAACC_Core_Format::date_fr( strtotime( (string) $s['expires_at'] ) ) ) . '</p>';
			} elseif ( MYIAACC_License::is_valid() ) {
				echo '<p class="myiaacc-muted">Sans date de fin.</p>';
			}
			echo '<p><button class="button" name="do" value="check">Vérifier maintenant</button> <button class="button" name="do" value="deactivate">Libérer la licence de ce site</button></p>';
		} else {
			echo '<p><label for="myiaacc-key">Clé de licence</label><br><input id="myiaacc-key" type="text" class="regular-text" name="key" placeholder="MYIA-XXXXX-XXXXX-XXXXX-XXXXX" autocomplete="off"></p><p><button class="button button-primary myiaacc-cta" name="do" value="activate">Activer la licence</button></p>';
		}
		echo '</form>';
	}

	public static function post_license() {
		if ( ! current_user_can( 'manage_options' ) || ! check_admin_referer( 'myiaacc_license' ) ) {
			wp_die( 'Accès refusé.' );
		}
		$do  = isset( $_POST['do'] ) ? sanitize_key( $_POST['do'] ) : ''; // phpcs:ignore
		$msg = '';
		if ( 'activate' === $do ) {
			$r   = MYIAACC_License::activate( isset( $_POST['key'] ) ? sanitize_text_field( wp_unslash( $_POST['key'] ) ) : '' ); // phpcs:ignore
			$msg = is_wp_error( $r ) ? $r->get_error_message() : 'Licence activée : formule ' . MYIAACC_License::tier_label( true ) . '.';
		} elseif ( 'deactivate' === $do ) {
			MYIAACC_License::deactivate();
			$msg = 'Licence libérée.';
		} elseif ( 'check' === $do ) {
			MYIAACC_License::check();
			$s   = MYIAACC_License::state();
			$msg = MYIAACC_License::is_valid() ? 'Licence valide.' : ( ! empty( $s['message'] ) ? $s['message'] : 'Licence non valide.' );
		}
		wp_safe_redirect( self::url( 'license', array( 'msg' => rawurlencode( $msg ) ) ) );
		exit;
	}

	private static function page_method() {
		echo '<div class="myiaacc-card"><h3>Ce que fait MyIAAccess</h3><ol class="myiaacc-flow">';
		echo '<li><b>Mesurer</b> — chaque page clé est lue comme un visiteur la reçoit, et analysée sur ' . (int) count( MYIAACC_Core_Rules::all() ) . ' règles automatisables reliées au RGAA 4.1.2 et aux WCAG 2.1. La même page est aussi lue sans les corrections, pour mesurer ce qu’elles apportent.</li>';
		echo '<li><b>Corriger</b> — dans le code envoyé au visiteur (côté serveur), pas par un widget : ce qui manque est ajouté, rien n’est retiré. Les textes alternatifs sont rédigés avec l’IA, validés par vous et enregistrés dans la médiathèque.</li>';
		echo '<li><b>Prouver</b> — la déclaration d’accessibilité suit le modèle RGAA et n’affirme que ce qu’un audit a démontré ; le garde-fou repère les affirmations excessives dans vos contenus.</li>';
		echo '</ol></div>';
		echo '<div class="myiaacc-card"><h3>Les limites, en toute transparence</h3><ul class="myiaacc-rules-preview">';
		echo '<li>Un outil automatique ne vérifie qu’une partie des critères du RGAA (environ un tiers). L’indice MyIAAccess n’est donc <b>pas</b> un taux de conformité.</li>';
		echo '<li>Les contenus produits par des scripts après le chargement (certains sliders, avis, chats) ne sont pas toujours visibles par l’audit.</li>';
		echo '<li>Les contrastes, la navigation au clavier, la pertinence des textes et les sous-titres demandent un regard humain : voir « Vérifications manuelles ».</li>';
		echo '<li>Pour déclarer un site « partiellement » ou « totalement conforme », il faut un audit complet. MyIAAccess vous aide à le préparer et à corriger, il ne le remplace pas.</li>';
		echo '</ul></div>';
		echo '<div class="myiaacc-card"><h3>Règles vérifiées</h3><table class="widefat striped myiaacc-table"><thead><tr><th scope="col">Règle</th><th scope="col">RGAA</th><th scope="col">WCAG</th><th scope="col">Niveau</th></tr></thead><tbody>';
		foreach ( MYIAACC_Core_Rules::all() as $r ) {
			echo '<tr><th scope="row">' . esc_html( $r['title'] ) . '</th><td>' . esc_html( $r['rgaa'] ) . '</td><td>' . esc_html( $r['wcag'] ) . '</td><td>' . ( 'error' === $r['level'] ? 'bloquant' : 'à vérifier' ) . '</td></tr>';
		}
		echo '</tbody></table></div>';
	}

	/* ------------------------------------------------------------------ */
	/* AJAX                                                                */
	/* ------------------------------------------------------------------ */

	public static function ajax_audit_start() {
		self::check_ajax();
		$t = MYIAACC_Audit::targets();
		MYIAACC_DB::keep_only( wp_list_pluck( $t, 'url' ) );
		wp_send_json_success( array( 'targets' => $t ) );
	}

	public static function ajax_audit_page() {
		self::check_ajax();
		$url  = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : ''; // phpcs:ignore
		$type = isset( $_POST['type'] ) ? sanitize_key( wp_unslash( $_POST['type'] ) ) : 'page'; // phpcs:ignore
		if ( ! $url || ! MYIAACC_Audit::same_site( $url ) ) {
			wp_send_json_error( array( 'message' => 'Adresse refusée.' ) );
		}
		$r = MYIAACC_Audit::run_page( $url, $type );
		if ( is_wp_error( $r ) ) {
			wp_send_json_success( array( 'error' => $r->get_error_message() ) );
		}
		wp_send_json_success( array( 'score' => $r['score'], 'errors' => $r['errors'] ) );
	}

	public static function ajax_audit_finish() {
		self::check_ajax();
		$s = MYIAACC_Audit::finish();
		wp_send_json_success( array( 'index' => $s['index'], 'pages' => $s['pages'] ) );
	}

	public static function ajax_alt_suggest() {
		self::check_ajax();
		$id = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore
		if ( 'attachment' !== get_post_type( $id ) ) {
			wp_send_json_error( array( 'message' => 'Image introuvable.' ) );
		}
		$r = MYIAACC_Alt::suggest( $id );
		if ( is_wp_error( $r ) ) {
			wp_send_json_error( array( 'message' => $r->get_error_message() ) );
		}
		wp_send_json_success( $r + array( 'left' => MYIAACC_Plan::quota_left() ) );
	}

	public static function ajax_alt_save() {
		self::check_ajax();
		$id   = isset( $_POST['id'] ) ? (int) $_POST['id'] : 0; // phpcs:ignore
		$alt  = isset( $_POST['alt'] ) ? sanitize_text_field( wp_unslash( $_POST['alt'] ) ) : ''; // phpcs:ignore
		$deco = ! empty( $_POST['deco'] ); // phpcs:ignore
		if ( ! $deco && '' === trim( $alt ) ) {
			wp_send_json_error( array( 'message' => 'Écrivez une description, ou cochez « décorative ».' ) );
		}
		if ( ! $deco && MYIAACC_Core_Checker::filename_like( $alt ) ) {
			wp_send_json_error( array( 'message' => 'Cela ressemble à un nom de fichier : décrivez plutôt l’image.' ) );
		}
		if ( ! MYIAACC_Alt::save( $id, $alt, $deco ) ) {
			wp_send_json_error( array( 'message' => 'Image introuvable.' ) );
		}
		wp_send_json_success( array( 'message' => 'Enregistré.' ) );
	}

	public static function ajax_ai_test() {
		self::check_ajax();
		$id   = isset( $_POST['id'] ) ? sanitize_key( wp_unslash( $_POST['id'] ) ) : ''; // phpcs:ignore
		$info = MYIAACC_AI::info( $id );
		if ( ! $info ) {
			wp_send_json_error( array( 'message' => 'IA inconnue.' ) );
		}
		if ( ! MYIAACC_AI::ready( $id ) ) {
			wp_send_json_error( array( 'message' => 'Enregistrez d’abord la clé (ou l’adresse), puis testez.' ) );
		}
		$t = microtime( true );
		$r = MYIAACC_AI::call( $id, 'Tu réponds en un mot.', array( array( 'role' => 'user', 'content' => 'Réponds uniquement : OK' ) ) );
		if ( is_wp_error( $r ) ) {
			wp_send_json_error( array( 'message' => $r->get_error_message() ) );
		}
		wp_send_json_success( array( 'message' => sprintf( 'Fonctionne (%s, %s s).', MYIAACC_AI::model( $id ) ? MYIAACC_AI::model( $id ) : $info['label'], number_format_i18n( microtime( true ) - $t, 1 ) ) ) );
	}
}
