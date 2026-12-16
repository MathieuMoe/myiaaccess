<?php
/**
 * Cœur commun MyIAAccess — analyse automatique d'une page HTML.
 *
 * Lit la page comme un lecteur d'écran la reçoit (DOM), applique les règles de MYIAACC_Core_Rules
 * et retourne les problèmes trouvés avec des exemples. Aucune fonction propre à WordPress ou PrestaShop.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( '_PS_VERSION_' ) ) {
	exit;
}

class MYIAACC_Core_Checker {

	/** @var DOMXPath */
	private $x;
	/** @var array */
	private $issues = array();
	/** @var array Identifiants référencés par label[for]. */
	private $label_for = array();

	/**
	 * @return array issues (règle => count, samples, extra), stats, applicable (règles applicables), score (0-100),
	 *               title, lang, overlays (widgets superposés détectés).
	 */
	public static function check( $html ) {
		$c = new self();
		return $c->run( (string) $html );
	}

	private function run( $html ) {
		$dom  = new DOMDocument();
		$prev = libxml_use_internal_errors( true );
		$dom->loadHTML( '<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_COMPACT );
		libxml_clear_errors();
		libxml_use_internal_errors( $prev );
		$this->x = new DOMXPath( $dom );
		foreach ( $this->q( '//label[@for]' ) as $l ) {
			$this->label_for[ $l->getAttribute( 'for' ) ] = true;
		}
		$stats = array();
		$this->document( $stats );
		$this->images( $stats );
		$this->links( $stats );
		$this->forms( $stats );
		$this->structure( $stats );
		$this->navigation( $stats );
		$this->media( $stats );

		$applicable = $this->applicable( $stats );
		$passed     = 0.0;
		foreach ( $applicable as $rule ) {
			if ( empty( $this->issues[ $rule ] ) ) {
				$passed += 1;
			} elseif ( 'warning' === MYIAACC_Core_Rules::get( $rule )['level'] ) {
				$passed += 0.5;
			}
		}
		$title = $this->q( '//title' );
		return array(
			'issues'     => $this->issues,
			'stats'      => $stats,
			'applicable' => $applicable,
			'score'      => $applicable ? (int) round( 100 * $passed / count( $applicable ) ) : 100,
			'title'      => $title->length ? trim( $title->item( 0 )->textContent ) : '',
			'lang'       => $this->q( '//html' )->length ? (string) $this->q( '//html' )->item( 0 )->getAttribute( 'lang' ) : '',
			'overlays'   => self::overlays( $html ),
		);
	}

	/* --- Règles ------------------------------------------------------------ */

	private function document( array &$stats ) {
		$html = $this->q( '//html' )->item( 0 );
		if ( ! $html || '' === trim( $html->getAttribute( 'lang' ) ) ) {
			$this->add( 'html-lang', null, '<html> sans attribut lang' );
		}
		$t = $this->q( '//head/title' );
		if ( ! $t->length || '' === trim( $t->item( 0 )->textContent ) ) {
			$this->add( 'title', null, '<title> absent ou vide' );
		}
		foreach ( $this->q( '//meta[@name="viewport"]' ) as $m ) {
			$c = strtolower( preg_replace( '/\s+/', '', $m->getAttribute( 'content' ) ) );
			if ( preg_match( '/user-scalable=(no|0)/', $c ) || ( preg_match( '/maximum-scale=([\d.]+)/', $c, $mm ) && (float) $mm[1] < 2 ) ) {
				$this->add( 'zoom', $m );
			}
		}
		foreach ( $this->q( '//meta[translate(@http-equiv,"REFSH","refsh")="refresh"]' ) as $m ) {
			$this->add( 'meta-refresh', $m );
		}
		$ids = array();
		foreach ( $this->q( '//body//*[@id]' ) as $e ) {
			$id = $e->getAttribute( 'id' );
			if ( '' !== $id ) {
				$ids[ $id ] = isset( $ids[ $id ] ) ? $ids[ $id ] + 1 : 1;
			}
		}
		foreach ( $ids as $id => $n ) {
			if ( $n > 1 ) {
				$this->add( 'dup-id', null, 'id="' . $id . '" × ' . $n );
			}
		}
	}

	private function images( array &$stats ) {
		$imgs           = $this->q( '//img' );
		$stats['images'] = $imgs->length;
		foreach ( $imgs as $img ) {
			if ( $this->hidden( $img ) || in_array( strtolower( $img->getAttribute( 'role' ) ), array( 'presentation', 'none' ), true ) ) {
				continue;
			}
			if ( ! $img->hasAttribute( 'alt' ) ) {
				if ( '' === trim( $img->getAttribute( 'aria-label' ) ) && '' === trim( $img->getAttribute( 'aria-labelledby' ) ) ) {
					$this->add( 'img-alt', $img, '', array( 'src' => $img->getAttribute( 'src' ), 'id' => self::attachment_id( $img->getAttribute( 'class' ) ) ) );
				}
			} elseif ( self::filename_like( $img->getAttribute( 'alt' ) ) ) {
				$this->add( 'img-alt-file', $img, 'alt="' . $img->getAttribute( 'alt' ) . '"', array( 'src' => $img->getAttribute( 'src' ), 'id' => self::attachment_id( $img->getAttribute( 'class' ) ) ) );
			}
		}
		foreach ( $this->q( '//input[translate(@type,"IMAGE","image")="image"]' ) as $in ) {
			if ( '' === trim( $in->getAttribute( 'alt' ) ) && '' === $this->name( $in ) ) {
				$this->add( 'img-input-alt', $in );
			}
		}
		foreach ( $this->q( '//*[local-name()="svg"][@role="img"]' ) as $svg ) {
			if ( ! $this->hidden( $svg ) && '' === $this->name( $svg ) ) {
				$this->add( 'svg-name', $svg );
			}
		}
	}

	private function links( array &$stats ) {
		$links          = $this->q( '//a[@href]' );
		$stats['links'] = $links->length;
		$vague          = array( 'cliquez ici', 'cliquer ici', 'ici', 'en savoir plus', 'savoir plus', 'lire la suite', 'la suite', 'suite', 'plus', 'voir', 'voir plus', 'lien', 'découvrir', 'decouvrir', 'click here', 'here', 'read more', 'more', 'learn more', 'see more', 'leer más', 'leer mas', 'más', 'mas', 'aquí', 'aqui', 'haga clic aquí', 'ver más', 'ver mas', '>', '»', '→' );
		foreach ( $links as $a ) {
			if ( $this->hidden( $a ) ) {
				continue;
			}
			$name = $this->name( $a );
			if ( '' === $name ) {
				$this->add( 'link-empty', $a );
				continue;
			}
			// La mention « (nouvelle fenêtre) » ajoutée par le correcteur ne rend pas un lien explicite.
			$fold = self::fold( preg_replace( '/\s*\((nouvelle fen[eê]tre|nouvel onglet|new (window|tab)|nueva (ventana|pestaña))\)\s*$/iu', '', $name ) );
			if ( in_array( trim( $fold, " .…:!" ), array_map( array( __CLASS__, 'fold' ), $vague ), true ) && '' === trim( $a->getAttribute( 'title' ) ) && '' === trim( $a->getAttribute( 'aria-describedby' ) ) ) {
				$this->add( 'link-vague', $a, '« ' . $name . ' »' );
			}
			if ( '_blank' === strtolower( $a->getAttribute( 'target' ) ) && ! preg_match( '/nouvelle fen[eê]tre|nouvel onglet|new (window|tab)|nueva (ventana|pestaña)|externe/iu', $name . ' ' . $a->getAttribute( 'title' ) ) ) {
				$this->add( 'link-newwin', $a, '« ' . self::cut( $name, 60 ) . ' »' );
			}
		}
	}

	private function forms( array &$stats ) {
		$fields          = $this->q( '//input[not(@type) or not(contains(" hidden submit button reset image ", concat(" ", translate(@type,"ABCDEFGHIJKLMNOPQRSTUVWXYZ","abcdefghijklmnopqrstuvwxyz"), " ")))] | //select | //textarea' );
		$stats['fields'] = $fields->length;
		foreach ( $fields as $f ) {
			if ( $this->hidden( $f ) || 'none' === strtolower( $this->style_display( $f ) ) ) {
				continue;
			}
			$named = $this->field_named( $f );
			if ( ! $named ) {
				if ( '' !== trim( $f->getAttribute( 'placeholder' ) ) ) {
					$this->add( 'field-placeholder', $f, 'placeholder « ' . $f->getAttribute( 'placeholder' ) . ' »' );
				} else {
					$this->add( 'field-label', $f );
				}
			}
			$type = strtolower( $f->getAttribute( 'type' ) );
			$hint = strtolower( $f->getAttribute( 'name' ) . ' ' . $f->getAttribute( 'id' ) );
			if ( 'input' === $f->nodeName && 'search' !== $type && ! $f->hasAttribute( 'autocomplete' ) && ( in_array( $type, array( 'email', 'tel' ), true ) || preg_match( '/(e-?mail|phone|t[eé]l[eé]phone|\btel\b|first_?name|last_?name|prenom|postcode|postal|zip|address_1|adresse|\bcity\b|ville)/', $hint ) ) ) {
				$this->add( 'field-autocomplete', $f );
			}
		}
		$btns = $this->q( '//button | //*[@role="button"] | //input[translate(@type,"BUTON","buton")="button"]' );
		$stats['buttons'] = $btns->length;
		foreach ( $btns as $b ) {
			if ( $this->hidden( $b ) ) {
				continue;
			}
			$name = 'input' === $b->nodeName ? trim( $b->getAttribute( 'value' ) . $b->getAttribute( 'aria-label' ) ) : $this->name( $b );
			if ( '' === $name ) {
				$this->add( 'button-empty', $b );
			}
		}
	}

	private function structure( array &$stats ) {
		$hs              = $this->q( '//h1 | //h2 | //h3 | //h4 | //h5 | //h6 | //*[@role="heading"]' );
		$stats['headings'] = $hs->length;
		$h1   = 0;
		$prev = 0;
		foreach ( $hs as $h ) {
			if ( $this->hidden( $h ) ) {
				continue;
			}
			$lvl = 'heading' === $h->getAttribute( 'role' ) ? (int) $h->getAttribute( 'aria-level' ) : (int) substr( $h->nodeName, 1 );
			$lvl = max( 1, min( 6, $lvl ? $lvl : 2 ) );
			$h1 += 1 === $lvl ? 1 : 0;
			if ( '' === $this->name( $h ) ) {
				$this->add( 'heading-empty', $h );
			}
			if ( $prev && $lvl > $prev + 1 ) {
				$this->add( 'heading-skip', $h, 'h' . $prev . ' puis h' . $lvl );
			}
			$prev = $lvl;
		}
		if ( 0 === $h1 ) {
			$this->add( 'h1', null, 'aucun h1' );
		}
		foreach ( $this->q( '//table[not(@role="presentation") and not(@role="none")]' ) as $t ) {
			$rows = $this->x->query( './/tr', $t )->length;
			$cols = 0;
			foreach ( $this->x->query( './/tr[1]/*', $t ) as $cell ) {
				$cols += max( 1, (int) $cell->getAttribute( 'colspan' ) );
			}
			if ( $rows >= 2 && $cols >= 2 && 0 === $this->x->query( './/th', $t )->length ) {
				$this->add( 'table-header', $t );
			}
		}
	}

	private function navigation( array &$stats ) {
		$main = $this->q( '//main | //*[@role="main"]' );
		if ( ! $main->length ) {
			$this->add( 'main', null, 'aucun <main>' );
		}
		// Lien d'évitement : parmi les 5 premiers liens, un lien interne vers une cible existante.
		$ok = false;
		$i  = 0;
		foreach ( $this->q( '//body//a[@href]' ) as $a ) {
			if ( ++$i > 5 ) {
				break;
			}
			$href = $a->getAttribute( 'href' );
			if ( '#' === substr( $href, 0, 1 ) && strlen( $href ) > 1 && $this->q( '//*[@id="' . self::xq( substr( $href, 1 ) ) . '"]' )->length ) {
				$ok = true;
				break;
			}
		}
		if ( ! $ok ) {
			$this->add( 'skip-link', null, 'aucun lien « Aller au contenu » en début de page' );
		}
		foreach ( $this->q( '//*[@tabindex]' ) as $e ) {
			if ( (int) $e->getAttribute( 'tabindex' ) > 0 ) {
				$this->add( 'tabindex', $e, 'tabindex="' . $e->getAttribute( 'tabindex' ) . '"' );
			}
		}
		foreach ( $this->q( '//*[@aria-hidden="true"]//a[@href] | //*[@aria-hidden="true"]//button | //*[@aria-hidden="true"]//input | //a[@href][@aria-hidden="true"] | //button[@aria-hidden="true"]' ) as $e ) {
			if ( '-1' !== $e->getAttribute( 'tabindex' ) && ! $e->hasAttribute( 'disabled' ) && 'hidden' !== strtolower( $e->getAttribute( 'type' ) ) && ! $this->inert( $e ) ) {
				$this->add( 'hidden-focus', $e );
			}
		}
	}

	private function media( array &$stats ) {
		$frames = $this->q( '//iframe' );
		$stats['iframes'] = $frames->length;
		foreach ( $frames as $f ) {
			if ( ! $this->hidden( $f ) && '' === trim( $f->getAttribute( 'title' ) ) && '' === trim( $f->getAttribute( 'aria-label' ) ) ) {
				$this->add( 'iframe-title', $f, self::host( $f->getAttribute( 'src' ) ) );
			}
		}
		foreach ( $this->q( '//video[@autoplay] | //audio[@autoplay]' ) as $m ) {
			if ( 'video' === $m->nodeName && $m->hasAttribute( 'muted' ) ) {
				continue;
			}
			$this->add( 'media-autoplay', $m );
		}
		$videos = $this->q( '//video' );
		$stats['videos'] = $videos->length;
		foreach ( $videos as $v ) {
			if ( ! $this->x->query( './/track[@kind="captions" or @kind="subtitles"]', $v )->length && ! $v->hasAttribute( 'muted' ) ) {
				$this->add( 'video-captions', $v );
			}
		}
	}

	/** Règles applicables à la page (selon les éléments présents). */
	private function applicable( array $s ) {
		$r = array( 'html-lang', 'title', 'zoom', 'meta-refresh', 'dup-id', 'h1', 'heading-skip', 'heading-empty', 'main', 'skip-link', 'tabindex', 'hidden-focus', 'table-header' );
		if ( ! empty( $s['images'] ) ) {
			array_push( $r, 'img-alt', 'img-alt-file' );
		}
		if ( ! empty( $s['links'] ) ) {
			array_push( $r, 'link-empty', 'link-vague', 'link-newwin' );
		}
		if ( ! empty( $s['fields'] ) ) {
			array_push( $r, 'field-label', 'field-placeholder', 'field-autocomplete' );
		}
		if ( ! empty( $s['buttons'] ) ) {
			$r[] = 'button-empty';
		}
		if ( ! empty( $s['iframes'] ) ) {
			$r[] = 'iframe-title';
		}
		if ( ! empty( $s['videos'] ) ) {
			array_push( $r, 'media-autoplay', 'video-captions' );
		}
		foreach ( array( 'img-input-alt', 'svg-name' ) as $x ) {
			if ( ! empty( $this->issues[ $x ] ) ) {
				$r[] = $x;
			}
		}
		return $r;
	}

	/* --- Outils DOM ----------------------------------------------------------- */

	private function q( $xpath ) {
		$r = $this->x->query( $xpath );
		return $r ? $r : new DOMNodeList();
	}

	private function add( $rule, $node = null, $note = '', array $extra = array() ) {
		if ( ! isset( $this->issues[ $rule ] ) ) {
			$this->issues[ $rule ] = array( 'count' => 0, 'samples' => array(), 'extra' => array() );
		}
		$this->issues[ $rule ]['count']++;
		if ( count( $this->issues[ $rule ]['samples'] ) < 5 ) {
			$this->issues[ $rule ]['samples'][] = trim( ( $node ? self::snippet( $node ) : '' ) . ( $note ? ( $node ? ' — ' : '' ) . $note : '' ) );
		}
		if ( $extra && count( $this->issues[ $rule ]['extra'] ) < 200 ) {
			$this->issues[ $rule ]['extra'][] = $extra;
		}
	}

	/** Nom accessible simplifié (aria-labelledby, aria-label, texte, alt des images, title). */
	private function name( DOMNode $n ) {
		if ( $n instanceof DOMElement ) {
			$lb = trim( $n->getAttribute( 'aria-labelledby' ) );
			if ( '' !== $lb ) {
				$t = '';
				foreach ( preg_split( '/\s+/', $lb ) as $id ) {
					$e = $this->q( '//*[@id="' . self::xq( $id ) . '"]' );
					$t .= $e->length ? ' ' . $e->item( 0 )->textContent : '';
				}
				if ( '' !== trim( $t ) ) {
					return self::clean( $t );
				}
			}
			$al = trim( $n->getAttribute( 'aria-label' ) );
			if ( '' !== $al ) {
				return self::clean( $al );
			}
		}
		$t = $this->text( $n );
		if ( '' !== $t ) {
			return $t;
		}
		if ( $n instanceof DOMElement ) {
			if ( 'svg' === $n->localName ) {
				foreach ( $n->childNodes as $c ) {
					if ( 'title' === $c->localName && '' !== trim( $c->textContent ) ) {
						return self::clean( $c->textContent );
					}
				}
			}
			return self::clean( $n->getAttribute( 'title' ) );
		}
		return '';
	}

	/** Texte lisible d'un élément, en comptant le alt des images et les noms des SVG, sans les parties masquées. */
	private function text( DOMNode $n ) {
		$out = '';
		foreach ( $n->childNodes as $c ) {
			if ( XML_TEXT_NODE === $c->nodeType ) {
				$out .= ' ' . $c->nodeValue;
			} elseif ( $c instanceof DOMElement ) {
				if ( 'true' === $c->getAttribute( 'aria-hidden' ) || in_array( $c->nodeName, array( 'script', 'style', 'template' ), true ) ) {
					continue;
				}
				if ( 'img' === $c->nodeName ) {
					$out .= ' ' . $c->getAttribute( 'alt' ) . ' ' . $c->getAttribute( 'aria-label' );
				} elseif ( 'svg' === $c->localName ) {
					$out .= ' ' . $this->name( $c );
				} elseif ( '' !== trim( $c->getAttribute( 'aria-label' ) ) ) {
					$out .= ' ' . $c->getAttribute( 'aria-label' );
				} else {
					$out .= ' ' . $this->text( $c );
				}
			}
		}
		return self::clean( $out );
	}

	private function field_named( DOMElement $f ) {
		if ( '' !== trim( $f->getAttribute( 'aria-label' ) ) || '' !== trim( $f->getAttribute( 'title' ) ) ) {
			return true;
		}
		if ( '' !== trim( $f->getAttribute( 'aria-labelledby' ) ) && '' !== $this->name( $f ) ) {
			return true;
		}
		$id = $f->getAttribute( 'id' );
		if ( '' !== $id && isset( $this->label_for[ $id ] ) ) {
			foreach ( $this->q( '//label[@for="' . self::xq( $id ) . '"]' ) as $l ) {
				if ( '' !== $this->text( $l ) ) {
					return true;
				}
			}
		}
		for ( $p = $f->parentNode; $p && $p instanceof DOMElement; $p = $p->parentNode ) {
			if ( 'label' === $p->nodeName ) {
				return '' !== $this->text( $p );
			}
		}
		return false;
	}

	/** L'élément ou un parent est masqué aux technologies d'assistance (aria-hidden, hidden, display:none en ligne). */
	private function hidden( DOMNode $n ) {
		for ( $p = $n; $p && $p instanceof DOMElement; $p = $p->parentNode ) {
			if ( 'true' === $p->getAttribute( 'aria-hidden' ) || $p->hasAttribute( 'hidden' ) || 'none' === $this->style_display( $p ) || 'noscript' === $p->nodeName ) {
				return true;
			}
		}
		return false;
	}

	/** Parent inert (non focalisable) ? */
	private function inert( DOMElement $n ) {
		for ( $p = $n; $p && $p instanceof DOMElement; $p = $p->parentNode ) {
			if ( $p->hasAttribute( 'inert' ) || 'none' === $this->style_display( $p ) || $p->hasAttribute( 'hidden' ) ) {
				return true;
			}
		}
		return false;
	}

	private function style_display( DOMElement $e ) {
		return preg_match( '/display\s*:\s*none/i', $e->getAttribute( 'style' ) ) ? 'none' : '';
	}

	/* --- Outils ------------------------------------------------------------- */

	/** Identifiant de pièce jointe WordPress (classe wp-image-123). */
	public static function attachment_id( $class ) {
		return preg_match( '/\bwp-image-(\d+)\b/', (string) $class, $m ) ? (int) $m[1] : 0;
	}

	/** « IMG_2041.jpg », « DSC0042 », « image-3 », « photo »… */
	public static function filename_like( $alt ) {
		$a = trim( (string) $alt );
		if ( '' === $a ) {
			return false;
		}
		return (bool) preg_match( '/\.(jpe?g|png|gif|webp|avif|svg|bmp|tiff?)$/i', $a )
			|| (bool) preg_match( '/^(img|dsc|dscn|dcim|image|photo|pic|screenshot|capture|wp|pxl|mvimg)[\s_\-]?\d*[a-z]?$/i', $a )
			|| (bool) preg_match( '/^[\w\-]*\d{4,}[\w\-]*$/', $a ) && ! preg_match( '/\s/', $a );
	}

	/** Widgets d'accessibilité superposés (overlays) repérés dans la page. */
	public static function overlays( $html ) {
		$known = array( 'accessibe' => 'accessiBe', 'acsbapp' => 'accessiBe', 'userway' => 'UserWay', 'equalweb' => 'EqualWeb', 'nagich' => 'EqualWeb', 'audioeye' => 'AudioEye', 'eye-able' => 'Eye-Able', 'facil-iti' => 'FACIL’iti', 'facil_iti' => 'FACIL’iti', 'maxaccess' => 'Max Access', 'accessibilityplugin' => 'widget d’accessibilité', 'one-click-accessibility' => 'One Click Accessibility', 'pojo-a11y' => 'One Click Accessibility', 'readspeaker-' => 'ReadSpeaker', 'recite.me' => 'Recite Me' );
		$out   = array();
		foreach ( $known as $needle => $name ) {
			if ( false !== stripos( (string) $html, $needle ) ) {
				$out[ $name ] = true;
			}
		}
		return array_keys( $out );
	}

	public static function host( $url ) {
		$h = parse_url( (string) $url, PHP_URL_HOST ); // phpcs:ignore WordPress.WP.AlternativeFunctions.parse_url_parse_url
		return $h ? preg_replace( '/^www\./', '', strtolower( $h ) ) : '';
	}

	private static function snippet( DOMNode $n ) {
		$html = $n->ownerDocument->saveHTML( $n );
		$p    = strpos( $html, '>' );
		$open = false !== $p ? substr( $html, 0, $p + 1 ) : $html;
		$open = preg_replace( '/\s(srcset|sizes|style|data-[\w\-]+|class)="[^"]*"/i', '', $open );
		return self::cut( preg_replace( '/\s+/', ' ', $open ), 160 );
	}

	private static function clean( $s ) {
		return trim( preg_replace( '/\s+/u', ' ', html_entity_decode( (string) $s, ENT_QUOTES, 'UTF-8' ) ) );
	}

	public static function fold( $s ) {
		$s = function_exists( 'mb_strtolower' ) ? mb_strtolower( (string) $s, 'UTF-8' ) : strtolower( (string) $s );
		return trim( preg_replace( '/\s+/u', ' ', $s ) );
	}

	private static function cut( $s, $n ) {
		$s = (string) $s;
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $s, 'UTF-8' ) > $n ) {
			return mb_substr( $s, 0, $n - 1, 'UTF-8' ) . '…';
		}
		return $s;
	}

	/** Valeur sûre dans une expression XPath entre guillemets. */
	private static function xq( $s ) {
		return str_replace( '"', '', (string) $s );
	}
}
