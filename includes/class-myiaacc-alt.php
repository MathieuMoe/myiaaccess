<?php
/**
 * Textes alternatifs des images de la médiathèque : repérage des images sans description,
 * proposition par une IA qui regarde l'image (et son contexte : produit, article, légende),
 * validation par l'équipe, enregistrement dans la médiathèque (donc partout où l'image est utilisée).
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class MYIAACC_Alt {

	const DECO = '_myiaacc_decorative';

	/**
	 * Images de la médiathèque.
	 *
	 * @param string $filter missing (sans texte ou nom de fichier) | done (décrites) | deco (décoratives) | all.
	 * @return array items (id, title, file, alt, thumb, context, deco), total.
	 */
	public static function images( $filter = 'missing', $page = 1, $per = 24 ) {
		global $wpdb;
		$base  = "FROM {$wpdb->posts} p LEFT JOIN {$wpdb->postmeta} a ON a.post_id = p.ID AND a.meta_key = '_wp_attachment_image_alt' LEFT JOIN {$wpdb->postmeta} d ON d.post_id = p.ID AND d.meta_key = '" . self::DECO . "' WHERE p.post_type = 'attachment' AND p.post_mime_type LIKE 'image/%'";
		$where = '';
		if ( 'missing' === $filter ) {
			$where = " AND d.meta_value IS NULL AND ( a.meta_value IS NULL OR a.meta_value = '' OR a.meta_value LIKE '%.jpg' OR a.meta_value LIKE '%.jpeg' OR a.meta_value LIKE '%.png' OR a.meta_value LIKE '%.webp' OR a.meta_value LIKE '%.gif' OR a.meta_value LIKE 'IMG\\_%' OR a.meta_value LIKE 'DSC%' )";
		} elseif ( 'done' === $filter ) {
			$where = " AND d.meta_value IS NULL AND a.meta_value IS NOT NULL AND a.meta_value <> ''";
		} elseif ( 'deco' === $filter ) {
			$where = ' AND d.meta_value IS NOT NULL';
		}
		$total = (int) $wpdb->get_var( 'SELECT COUNT(DISTINCT p.ID) ' . $base . $where ); // phpcs:ignore
		// Requête sans valeur externe (filtre choisi dans une liste, nombres forcés en entiers) : pas de prepare(), qui altérerait les % des LIKE.
		$ids   = $wpdb->get_col( 'SELECT DISTINCT p.ID ' . $base . $where . ' ORDER BY p.post_parent > 0 DESC, p.ID DESC LIMIT ' . (int) $per . ' OFFSET ' . (int) max( 0, ( $page - 1 ) * $per ) ); // phpcs:ignore
		$items = array();
		foreach ( (array) $ids as $id ) {
			$items[] = self::item( (int) $id );
		}
		return array( 'items' => $items, 'total' => $total );
	}

	/** Compteurs pour le tableau de bord. */
	public static function counts() {
		$m = self::images( 'missing', 1, 1 );
		$a = self::images( 'all', 1, 1 );
		$d = self::images( 'deco', 1, 1 );
		return array( 'missing' => $m['total'], 'all' => $a['total'], 'deco' => $d['total'] );
	}

	public static function item( $id ) {
		$thumb = wp_get_attachment_image_src( $id, 'medium' );
		return array(
			'id'      => $id,
			'title'   => get_the_title( $id ),
			'file'    => wp_basename( (string) get_attached_file( $id ) ),
			'alt'     => (string) get_post_meta( $id, '_wp_attachment_image_alt', true ),
			'thumb'   => $thumb ? $thumb[0] : '',
			'context' => self::context( $id ),
			'deco'    => (bool) get_post_meta( $id, self::DECO, true ),
			'edit'    => get_edit_post_link( $id, 'raw' ),
		);
	}

	/** Où l'image est utilisée : produit, article, page (pour aider l'IA et l'équipe). */
	public static function context( $id ) {
		$out    = array();
		$parent = (int) wp_get_post_parent_id( $id );
		if ( $parent ) {
			$type  = get_post_type( $parent );
			$label = 'product' === $type ? 'Produit' : ( 'page' === $type ? 'Page' : 'Article' );
			$out[] = $label . ' : « ' . get_the_title( $parent ) . ' »';
		}
		if ( function_exists( 'wc_get_product' ) ) {
			global $wpdb;
			$pid = (int) $wpdb->get_var( $wpdb->prepare( "SELECT post_id FROM {$wpdb->postmeta} WHERE meta_key = '_thumbnail_id' AND meta_value = %d LIMIT 1", $id ) ); // phpcs:ignore
			if ( $pid && $pid !== $parent && 'product' === get_post_type( $pid ) ) {
				$out[] = 'Image principale du produit « ' . get_the_title( $pid ) . ' »';
			}
		}
		$cap = wp_get_attachment_caption( $id );
		if ( $cap ) {
			$out[] = 'Légende : « ' . wp_strip_all_tags( $cap ) . ' »';
		}
		return $out;
	}

	public static function save( $id, $alt, $deco = false ) {
		$id = (int) $id;
		if ( 'attachment' !== get_post_type( $id ) ) {
			return false;
		}
		if ( $deco ) {
			update_post_meta( $id, self::DECO, 1 );
			update_post_meta( $id, '_wp_attachment_image_alt', '' );
		} else {
			delete_post_meta( $id, self::DECO );
			update_post_meta( $id, '_wp_attachment_image_alt', sanitize_text_field( $alt ) );
		}
		wp_cache_delete( 'myiaacc_alt_map', 'myiaacc' );
		return true;
	}

	/**
	 * Proposition de texte alternatif par l'IA.
	 *
	 * @return array|WP_Error alt (texte, ou '' si décorative), decorative, source (image | contexte).
	 */
	public static function suggest( $id ) {
		$id = (int) $id;
		if ( ! MYIAACC_Plan::quota() ) {
			return new WP_Error( 'myiaacc_quota', 'Vous avez utilisé vos ' . MYIAACC_Plan::alts_per_month() . ' propositions IA de ce mois (formule gratuite). Vous pouvez toujours écrire les textes vous-même ; la formule Pro est illimitée.' );
		}
		if ( ! MYIAACC_AI::chain( true ) ) {
			return new WP_Error( 'myiaacc_no_ai', 'Aucune IA n’est connectée : ajoutez une clé dans Réglages → IA (Google Gemini a une offre gratuite et lit les images).' );
		}
		$lang = (string) MYIAACC_Settings::get( 'alt_lang' );
		$lang = '' !== $lang ? $lang : substr( get_locale(), 0, 2 );
		$names = array( 'fr' => 'français', 'en' => 'anglais', 'es' => 'espagnol', 'de' => 'allemand', 'it' => 'italien', 'pt' => 'portugais' );
		$ctx    = self::context( $id );
		$title  = get_the_title( $id );
		$system = 'Tu écris des textes alternatifs (attribut alt) pour l’accessibilité d’un site web, lus par les lecteurs d’écran des personnes aveugles. Règles : en ' . ( isset( $names[ $lang ] ) ? $names[ $lang ] : 'français' ) . ' ; 125 caractères au plus ; une phrase nominale, sans « image de », « photo de » ni guillemets ; décris ce qui est utile dans le contexte (pour un produit : type, couleur, matière, forme, détail visible) ; n’invente rien que tu ne vois pas ; pas de texte promotionnel. Si l’image est purement décorative (fond, motif, séparateur), réponds exactement : DECORATIVE. Réponds uniquement avec le texte alternatif.';
		$prompt = 'Contexte de l’image :' . "\n- Titre du fichier : " . $title . ( $ctx ? "\n- " . implode( "\n- ", $ctx ) : '' ) . "\nTexte alternatif :";
		$img    = self::image_data( $id );
		$source = 'image';
		if ( $img && MYIAACC_AI::vision_chain() ) {
			$res = MYIAACC_AI::chat_with( MYIAACC_AI::vision_chain(), $system, array( array( 'role' => 'user', 'content' => $prompt, 'images' => array( $img ) ) ) );
		} else {
			// Sans IA capable de voir l'image : proposition prudente d'après le contexte seulement.
			$source = 'contexte';
			$res    = MYIAACC_AI::chat( $system . ' Tu ne vois pas l’image : appuie-toi seulement sur le contexte, et reste général.', array( array( 'role' => 'user', 'content' => $prompt ) ) );
		}
		if ( is_wp_error( $res ) ) {
			return $res;
		}
		MYIAACC_Plan::quota( true );
		$alt = trim( (string) ( isset( $res['text'] ) ? $res['text'] : '' ) );
		$alt = trim( preg_replace( '/^(texte alternatif|alt)\s*:\s*/iu', '', $alt ), " \t\n\"'«»“”" );
		$alt = preg_replace( '/^(image|photo|illustration) (de|d’|d\')\s*/iu', '', $alt );
		if ( 'DECORATIVE' === strtoupper( $alt ) ) {
			return array( 'alt' => '', 'decorative' => true, 'source' => $source );
		}
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $alt, 'UTF-8' ) > 150 ) {
			$alt = rtrim( mb_substr( $alt, 0, 149, 'UTF-8' ) ) . '…';
		}
		return array( 'alt' => function_exists( 'mb_strtoupper' ) ? mb_strtoupper( mb_substr( $alt, 0, 1, 'UTF-8' ), 'UTF-8' ) . mb_substr( $alt, 1, null, 'UTF-8' ) : ucfirst( $alt ), 'decorative' => false, 'source' => $source );
	}

	/** Image réduite en base64 (taille « medium_large » ou « medium »), formats lus par les IA. */
	private static function image_data( $id ) {
		$mime = (string) get_post_mime_type( $id );
		if ( ! in_array( $mime, array( 'image/jpeg', 'image/png', 'image/gif', 'image/webp' ), true ) ) {
			return null;
		}
		$file = get_attached_file( $id );
		foreach ( array( 'medium_large', 'medium', 'large' ) as $size ) {
			$i = image_get_intermediate_size( $id, $size );
			if ( $i && ! empty( $i['path'] ) ) {
				$up   = wp_get_upload_dir();
				$cand = trailingslashit( $up['basedir'] ) . $i['path'];
				if ( is_readable( $cand ) ) {
					$file = $cand;
					break;
				}
			}
		}
		if ( ! $file || ! is_readable( $file ) || filesize( $file ) > 4 * 1024 * 1024 ) {
			return null;
		}
		return array( 'mime' => $mime, 'data' => base64_encode( (string) file_get_contents( $file ) ) ); // phpcs:ignore
	}

	/* --- Pour les corrections côté serveur ------------------------------------ */

	/**
	 * Texte alternatif à mettre sur une image de la page : depuis la médiathèque (identifiant wp-image-N
	 * ou adresse du fichier). '' pour une image décorative ; null si rien n'est connu.
	 */
	public static function lookup( $id, $src ) {
		static $cache = array();
		$id = (int) $id;
		if ( ! $id && $src ) {
			$key = md5( (string) $src );
			if ( ! array_key_exists( $key, $cache ) ) {
				$up          = wp_get_upload_dir();
				$cache[ $key ] = ( false !== strpos( (string) $src, (string) wp_parse_url( $up['baseurl'], PHP_URL_PATH ) ) && count( $cache ) < 80 ) ? (int) attachment_url_to_postid( preg_replace( '/-\d+x\d+(?=\.[a-z]+$)/i', '', strtok( (string) $src, '?' ) ) ) : 0;
			}
			$id = $cache[ $key ];
		}
		if ( ! $id ) {
			return null;
		}
		if ( get_post_meta( $id, self::DECO, true ) ) {
			return '';
		}
		$alt = trim( (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) );
		return '' !== $alt && ! MYIAACC_Core_Checker::filename_like( $alt ) ? $alt : null;
	}
}
