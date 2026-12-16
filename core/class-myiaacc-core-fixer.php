<?php
/**
 * Cœur commun MyIAAccess — corrections appliquées au HTML envoyé aux visiteurs.
 *
 * Ce n'est pas un widget superposé : le code de la page est corrigé côté serveur avant d'être envoyé,
 * de la même façon pour tous les visiteurs et tous les lecteurs d'écran. Chaque correction est
 * prudente (elle n'ajoute que ce qui manque, ne retire rien du contenu) et peut être désactivée.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( '_PS_VERSION_' ) ) {
	exit;
}

class MYIAACC_Core_Fixer {

	/**
	 * @param string $html Page complète.
	 * @param array  $o    zoom (bool), lang (code ou ''), iframe (bool), newwin (bool), skip (bool),
	 *                     labels (bool), alt (callable( int $attachment_id, string $src ) : ?string, null pour ne rien faire).
	 * @param array  $log  Nombre de corrections par type (rempli).
	 */
	public static function apply( $html, array $o, array &$log = array() ) {
		$html = (string) $html;
		if ( '' === $html || false === stripos( $html, '<html' ) ) {
			return $html;
		}
		$log = array();
		if ( ! empty( $o['zoom'] ) ) {
			$html = self::zoom( $html, $log );
		}
		if ( ! empty( $o['lang'] ) ) {
			$html = self::lang( $html, (string) $o['lang'], $log );
		}
		if ( ! empty( $o['alt'] ) && is_callable( $o['alt'] ) ) {
			$html = self::alt( $html, $o['alt'], $log );
		}
		if ( ! empty( $o['iframe'] ) ) {
			$html = self::iframes( $html, $log );
		}
		if ( ! empty( $o['newwin'] ) ) {
			$html = self::newwin( $html, $log );
		}
		if ( ! empty( $o['labels'] ) ) {
			$html = self::labels( $html, $log );
		}
		if ( ! empty( $o['skip'] ) ) {
			$html = self::skip( $html, $log );
		}
		return $html;
	}

	/** Zoom : retire user-scalable=no et maximum-scale de la balise viewport. */
	public static function zoom( $html, array &$log ) {
		return preg_replace_callback( '/<meta\b[^>]*name\s*=\s*["\']viewport["\'][^>]*>/i', function ( $m ) use ( &$log ) {
			$tag = preg_replace_callback( '/content\s*=\s*(["\'])(.*?)\1/i', function ( $c ) {
				$parts = array_filter( array_map( 'trim', explode( ',', $c[2] ) ), function ( $p ) {
					return '' !== $p && ! preg_match( '/^(user-scalable|maximum-scale)\s*=/i', $p );
				} );
				return 'content=' . $c[1] . implode( ', ', $parts ) . $c[1];
			}, $m[0] );
			if ( $tag !== $m[0] ) {
				$log['zoom'] = 1;
			}
			return $tag;
		}, $html, 1 );
	}

	/** Langue de la page, si le thème l'a oubliée. */
	public static function lang( $html, $lang, array &$log ) {
		$lang = preg_replace( '/[^A-Za-z\-]/', '', str_replace( '_', '-', $lang ) );
		if ( '' === $lang ) {
			return $html;
		}
		return preg_replace_callback( '/<html\b([^>]*)>/i', function ( $m ) use ( $lang, &$log ) {
			if ( preg_match( '/\slang\s*=\s*["\'][^"\']+["\']/i', $m[1] ) ) {
				return $m[0];
			}
			$log['lang'] = 1;
			return '<html lang="' . $lang . '"' . preg_replace( '/\slang\s*=\s*["\']\s*["\']/i', '', $m[1] ) . '>';
		}, $html, 1 );
	}

	/** Textes alternatifs : ajoutés depuis la médiathèque quand l'image n'en a pas (ou un alt vide hérité). */
	public static function alt( $html, $lookup, array &$log ) {
		return preg_replace_callback( '/<img\b[^>]*>/i', function ( $m ) use ( $lookup, &$log ) {
			$tag = $m[0];
			if ( preg_match( '/\saria-hidden\s*=\s*["\']true["\']|\srole\s*=\s*["\'](presentation|none)["\']/i', $tag ) ) {
				return $tag;
			}
			$has = preg_match( '/\salt\s*=\s*(["\'])(.*?)\1/is', $tag, $am );
			if ( $has && '' !== trim( $am[2] ) && ! MYIAACC_Core_Checker::filename_like( html_entity_decode( $am[2], ENT_QUOTES, 'UTF-8' ) ) ) {
				return $tag; // Déjà décrite.
			}
			$id  = preg_match( '/class\s*=\s*["\'][^"\']*\bwp-image-(\d+)\b/i', $tag, $im ) ? (int) $im[1] : 0;
			$src = preg_match( '/\ssrc\s*=\s*["\']([^"\']+)["\']/i', $tag, $sm ) ? $sm[1] : '';
			$alt = call_user_func( $lookup, $id, $src );
			if ( null === $alt ) {
				// Aucune information : sans alt du tout, l'image est au moins marquée comme à décrire (rien n'est inventé).
				return $tag;
			}
			$alt = htmlspecialchars( (string) $alt, ENT_QUOTES, 'UTF-8' );
			$log['alt'] = isset( $log['alt'] ) ? $log['alt'] + 1 : 1;
			if ( $has ) {
				return preg_replace( '/\salt\s*=\s*(["\']).*?\1/is', ' alt="' . $alt . '"', $tag, 1 );
			}
			return preg_replace( '/^<img\b/i', '<img alt="' . $alt . '"', $tag );
		}, $html );
	}

	/** Titre des cadres intégrés (vidéos, cartes, réservations…). */
	public static function iframes( $html, array &$log ) {
		return preg_replace_callback( '/<iframe\b[^>]*>/i', function ( $m ) use ( &$log ) {
			$tag = $m[0];
			if ( preg_match( '/\s(title|aria-label)\s*=\s*["\']\s*[^"\'\s]/i', $tag ) || preg_match( '/\saria-hidden\s*=\s*["\']true/i', $tag ) ) {
				return $tag;
			}
			$src   = preg_match( '/\ssrc\s*=\s*["\']([^"\']+)["\']/i', $tag, $sm ) ? $sm[1] : '';
			$title = self::iframe_title( $src );
			$log['iframe'] = isset( $log['iframe'] ) ? $log['iframe'] + 1 : 1;
			$tag = preg_replace( '/\stitle\s*=\s*["\']\s*["\']/i', '', $tag );
			return preg_replace( '/^<iframe\b/i', '<iframe title="' . htmlspecialchars( $title, ENT_QUOTES, 'UTF-8' ) . '"', $tag );
		}, $html );
	}

	public static function iframe_title( $src ) {
		$h   = MYIAACC_Core_Checker::host( $src );
		$map = array( 'youtube.com' => 'Vidéo YouTube', 'youtube-nocookie.com' => 'Vidéo YouTube', 'youtu.be' => 'Vidéo YouTube', 'vimeo.com' => 'Vidéo Vimeo', 'dailymotion.com' => 'Vidéo Dailymotion', 'google.com/maps' => 'Carte Google Maps', 'maps.google' => 'Carte Google Maps', 'openstreetmap.org' => 'Carte OpenStreetMap', 'spotify.com' => 'Lecteur Spotify', 'soundcloud.com' => 'Lecteur SoundCloud', 'deezer.com' => 'Lecteur Deezer', 'calendly.com' => 'Prise de rendez-vous Calendly', 'instagram.com' => 'Publication Instagram', 'facebook.com' => 'Contenu Facebook', 'twitter.com' => 'Publication X (Twitter)', 'x.com' => 'Publication X (Twitter)', 'tiktok.com' => 'Vidéo TikTok', 'docs.google.com' => 'Document Google', 'typeform.com' => 'Formulaire', 'trustpilot.com' => 'Avis Trustpilot' );
		foreach ( $map as $k => $v ) {
			if ( false !== strpos( $h . parse_url( (string) $src, PHP_URL_PATH ), $k ) ) { // phpcs:ignore
				return $v;
			}
		}
		return '' !== $h ? 'Contenu intégré (' . $h . ')' : 'Contenu intégré';
	}

	/** Liens qui ouvrent une nouvelle fenêtre : précision ajoutée pour les lecteurs d'écran. */
	public static function newwin( $html, array &$log ) {
		return preg_replace_callback( '/<a\b([^>]*\btarget\s*=\s*["\']_blank["\'][^>]*)>(.*?)<\/a>/is', function ( $m ) use ( &$log ) {
			$attrs = $m[1];
			$inner = $m[2];
			if ( preg_match( '/nouvelle fen[eê]tre|nouvel onglet|new (window|tab)|nueva ventana/iu', $attrs . ' ' . strip_tags( $inner ) ) ) {
				return $m[0];
			}
			$log['newwin'] = isset( $log['newwin'] ) ? $log['newwin'] + 1 : 1;
			if ( preg_match( '/\saria-label\s*=\s*(["\'])(.*?)\1/is', $attrs, $al ) ) {
				$attrs = str_replace( $al[0], ' aria-label=' . $al[1] . rtrim( $al[2] ) . ' (nouvelle fenêtre)' . $al[1], $attrs );
				return '<a' . $attrs . '>' . $inner . '</a>';
			}
			return '<a' . $attrs . '>' . $inner . '<span class="myiaacc-sr"> (nouvelle fenêtre)</span></a>';
		}, $html );
	}

	/** Champs sans étiquette mais avec un texte d'exemple : le texte devient leur nom accessible (aria-label). */
	public static function labels( $html, array &$log ) {
		preg_match_all( '/<label\b[^>]*\bfor\s*=\s*["\']([^"\']+)["\']/i', $html, $lm );
		$for = array_flip( $lm[1] );
		// Bouton du bloc Recherche de WordPress : son nom n'est posé qu'en JavaScript.
		$html = preg_replace_callback( '/<button\b(?=[^>]*class\s*=\s*["\'][^"\']*wp-block-search__button)(?![^>]*\saria-label\s*=)[^>]*>(?=\s*<svg)/i', function ( $m ) use ( &$log ) {
			$log['labels'] = isset( $log['labels'] ) ? $log['labels'] + 1 : 1;
			return preg_replace( '/^<button\b/i', '<button aria-label="Rechercher"', $m[0] );
		}, $html );
		return preg_replace_callback( '/<(input|textarea|select)\b[^>]*>/i', function ( $m ) use ( $for, $html, &$log ) {
			$tag = $m[0];
			if ( preg_match( '/\stype\s*=\s*["\'](hidden|submit|button|reset|image)["\']/i', $tag ) || preg_match( '/\s(aria-label|aria-labelledby|title)\s*=\s*["\']\s*[^"\'\s]/i', $tag ) ) {
				return $tag;
			}
			if ( preg_match( '/\sid\s*=\s*["\']([^"\']+)["\']/i', $tag, $im ) && isset( $for[ $im[1] ] ) ) {
				return $tag;
			}
			if ( ! preg_match( '/\splaceholder\s*=\s*(["\'])(.+?)\1/is', $tag, $pm ) ) {
				return $tag;
			}
			// Champ placé dans un <label> : déjà nommé.
			$pos  = strpos( $html, $tag );
			$open = false !== $pos ? strripos( substr( $html, 0, $pos ), '<label' ) : false;
			if ( false !== $open && false === stripos( substr( $html, $open, $pos - $open ), '</label>' ) ) {
				return $tag;
			}
			$log['labels'] = isset( $log['labels'] ) ? $log['labels'] + 1 : 1;
			return preg_replace( '/^<(input|textarea|select)\b/i', '<$1 aria-label="' . $pm[2] . '"', $tag );
		}, $html );
	}

	/** Lien d'évitement « Aller au contenu », visible quand il reçoit le focus. */
	public static function skip( $html, array &$log, $text = 'Aller au contenu' ) {
		// Le thème en a déjà un parmi les premiers liens ?
		$body = stripos( $html, '<body' );
		if ( false === $body ) {
			return $html;
		}
		preg_match_all( '/<a\b[^>]*href\s*=\s*["\']#([^"\']+)["\']/i', substr( $html, $body, 20000 ), $sm );
		foreach ( array_slice( $sm[1], 0, 3 ) as $target ) {
			if ( preg_match( '/\sid\s*=\s*["\']' . preg_quote( $target, '/' ) . '["\']/i', $html ) ) {
				return $html;
			}
		}
		// Cible : <main>, sinon un conteneur classique des thèmes.
		$id = '';
		if ( preg_match( '/<main\b[^>]*>/i', $html, $mm ) ) {
			if ( preg_match( '/\sid\s*=\s*["\']([^"\']+)["\']/i', $mm[0], $idm ) ) {
				$id = $idm[1];
			} else {
				$id   = 'myiaacc-main';
				$html = preg_replace( '/<main\b/i', '<main id="myiaacc-main"', $html, 1 );
			}
		} else {
			foreach ( array( 'main', 'content', 'primary', 'site-content', 'main-content', 'wrapper' ) as $c ) {
				if ( preg_match( '/\sid\s*=\s*["\']' . $c . '["\']/i', $html ) ) {
					$id = $c;
					break;
				}
			}
		}
		if ( '' === $id ) {
			return $html;
		}
		$link = '<a class="myiaacc-skip" href="#' . $id . '">' . htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' ) . '</a>';
		$log['skip'] = 1;
		return preg_replace( '/(<body\b[^>]*>)/i', '$1' . $link, $html, 1 );
	}

	/** Styles des ajouts (texte réservé aux lecteurs d'écran, lien d'évitement). */
	public static function css() {
		return '.myiaacc-sr{position:absolute!important;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}'
			. '.myiaacc-skip{position:absolute;left:8px;top:-100px;z-index:100000;background:#fff;color:#111;padding:10px 16px;border:2px solid #111;border-radius:6px;font:600 16px/1.2 system-ui,sans-serif;text-decoration:underline}'
			. '.myiaacc-skip:focus{top:8px}';
	}
}
