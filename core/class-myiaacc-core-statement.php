<?php
/**
 * Cœur commun MyIAAccess — déclaration d'accessibilité (modèle français, RGAA 4.1.2) et garde-fou
 * contre les affirmations non prouvées (« 100 % accessible », « conforme RGAA »…).
 *
 * Règle d'honnêteté : l'état de conformité vient d'un audit complet des critères du RGAA, réalisé par
 * une personne. Sans cet audit, la déclaration indique « non conforme ». Un contrôle automatique
 * (comme celui de MyIAAccess) ne couvre qu'une partie des critères : il ne suffit jamais à déclarer
 * un site conforme.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( '_PS_VERSION_' ) ) {
	exit;
}

class MYIAACC_Core_Statement {

	/** État de conformité d'après le taux de l'audit complet (null = pas d'audit). */
	public static function status( $rate ) {
		if ( null === $rate || '' === $rate ) {
			return 'non';
		}
		$r = (float) $rate;
		return $r >= 100 ? 'totale' : ( $r >= 50 ? 'partielle' : 'non' );
	}

	public static function status_label( $s ) {
		$l = array( 'totale' => 'totalement conforme', 'partielle' => 'partiellement conforme', 'non' => 'non conforme' );
		return isset( $l[ $s ] ) ? $l[ $s ] : $l['non'];
	}

	/** Mention courte pour le pied de page : « Accessibilité : non conforme ». */
	public static function mention( $status ) {
		return 'Accessibilité : ' . self::status_label( $status );
	}

	/**
	 * Déclaration complète en HTML.
	 *
	 * @param array $d entity, url, rate (null si pas d'audit), audit_date, auditor, auto_date, auto_pages (liste d'URL),
	 *                 auto_index, nonconform (lignes), derogations (lignes), exempt (lignes), technologies (liste),
	 *                 environment, tools (liste), email, contact_url, date, plan_url.
	 */
	public static function html( array $d ) {
		$h      = function ( $s ) {
			return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' );
		};
		$list   = function ( $items ) use ( $h ) {
			$items = array_values( array_filter( array_map( 'trim', (array) $items ) ) );
			return $items ? '<ul><li>' . implode( '</li><li>', array_map( $h, $items ) ) . '</li></ul>' : '';
		};
		$rate   = isset( $d['rate'] ) && '' !== $d['rate'] && null !== $d['rate'] ? (float) $d['rate'] : null;
		$status = self::status( $rate );
		$entity = '' !== trim( (string) $d['entity'] ) ? $d['entity'] : 'Le responsable du site';
		$out    = array();
		$out[]  = '<p>' . $h( $entity ) . ' s’engage à rendre son site internet accessible à toutes et à tous, y compris aux personnes handicapées.</p>';
		$out[]  = '<p>Cette déclaration d’accessibilité s’applique au site <a href="' . $h( $d['url'] ) . '">' . $h( preg_replace( '#^https?://#', '', rtrim( (string) $d['url'], '/' ) ) ) . '</a>.</p>';
		if ( ! empty( $d['plan_url'] ) ) {
			$out[] = '<p>Pour en savoir plus sur notre démarche, consultez notre <a href="' . $h( $d['plan_url'] ) . '">plan d’amélioration de l’accessibilité</a>.</p>';
		}
		$out[] = '<h2>État de conformité</h2>';
		$out[] = '<p>Le site ' . $h( preg_replace( '#^https?://#', '', rtrim( (string) $d['url'], '/' ) ) ) . ' est <strong>' . $h( self::status_label( $status ) ) . '</strong> avec le référentiel général d’amélioration de l’accessibilité (RGAA), version 4.1.2' . ( null === $rate ? ', en l’absence d’audit complet de conformité' : '' ) . '.</p>';
		$out[] = '<h2>Résultats des tests</h2>';
		if ( null !== $rate ) {
			$out[] = '<p>L’audit de conformité réalisé ' . ( ! empty( $d['audit_date'] ) ? 'le ' . $h( $d['audit_date'] ) . ' ' : '' ) . ( ! empty( $d['auditor'] ) ? 'par ' . $h( $d['auditor'] ) . ' ' : '' ) . 'révèle que <strong>' . $h( rtrim( rtrim( number_format( $rate, 1, ',', '' ), '0' ), ',' ) ) . ' %</strong> des critères du RGAA version 4.1.2 sont respectés.</p>';
		} else {
			$out[] = '<p>Aucun audit complet de conformité n’a encore été réalisé.</p>';
		}
		if ( ! empty( $d['auto_date'] ) ) {
			$out[] = '<p>Un contrôle automatique a été réalisé le ' . $h( $d['auto_date'] ) . ' sur ' . (int) count( (array) $d['auto_pages'] ) . ' page(s). Il ne couvre qu’une partie des critères du RGAA et ne remplace pas un audit complet.</p>';
		}
		$out[] = '<h2>Contenus non accessibles</h2>';
		$out[] = '<h3>Non-conformités</h3>';
		$nc    = $list( isset( $d['nonconform'] ) ? $d['nonconform'] : array() );
		$out[] = '' !== $nc ? '<p>Les contenus listés ci-dessous ne sont pas accessibles pour les raisons suivantes :</p>' . $nc : '<p>Aucune non-conformité n’a été relevée à ce jour par les contrôles effectués.</p>';
		$dr    = $list( isset( $d['derogations'] ) ? $d['derogations'] : array() );
		$out[] = '<h3>Dérogations pour charge disproportionnée</h3>' . ( '' !== $dr ? $dr : '<p>Aucune.</p>' );
		$ex    = $list( isset( $d['exempt'] ) ? $d['exempt'] : array() );
		$out[] = '<h3>Contenus non soumis à l’obligation d’accessibilité</h3>' . ( '' !== $ex ? $ex : '<p>Aucun.</p>' );
		$out[] = '<h2>Établissement de cette déclaration d’accessibilité</h2>';
		$out[] = '<p>Cette déclaration a été établie le ' . $h( $d['date'] ) . '.</p>';
		$tech  = $list( isset( $d['technologies'] ) ? $d['technologies'] : array() );
		if ( '' !== $tech ) {
			$out[] = '<h3>Technologies utilisées pour la réalisation du site</h3>' . $tech;
		}
		if ( ! empty( $d['environment'] ) ) {
			$out[] = '<h3>Environnement de test</h3><p>' . nl2br( $h( $d['environment'] ) ) . '</p>';
		}
		$tools = $list( isset( $d['tools'] ) ? $d['tools'] : array() );
		if ( '' !== $tools ) {
			$out[] = '<h3>Outils pour évaluer l’accessibilité</h3>' . $tools;
		}
		$pages = $list( isset( $d['auto_pages'] ) ? $d['auto_pages'] : array() );
		if ( '' !== $pages ) {
			$out[] = '<h3>Pages du site ayant fait l’objet de la vérification</h3>' . $pages;
		}
		$out[] = '<h2>Retour d’information et contact</h2>';
		$out[] = '<p>Si vous n’arrivez pas à accéder à un contenu ou à un service, vous pouvez nous contacter pour être orienté vers une alternative accessible ou obtenir le contenu sous une autre forme.</p>';
		$c     = array();
		if ( ! empty( $d['email'] ) ) {
			$c[] = 'Par e-mail : <a href="mailto:' . $h( $d['email'] ) . '">' . $h( $d['email'] ) . '</a>';
		}
		if ( ! empty( $d['contact_url'] ) ) {
			$c[] = 'Par notre <a href="' . $h( $d['contact_url'] ) . '">formulaire de contact</a>';
		}
		if ( $c ) {
			$out[] = '<ul><li>' . implode( '</li><li>', $c ) . '</li></ul>';
		}
		$out[] = '<h2>Voies de recours</h2>';
		$out[] = '<p>Si vous constatez un défaut d’accessibilité vous empêchant d’accéder à un contenu ou à une fonctionnalité du site, que vous nous le signalez et que vous ne parvenez pas à obtenir une réponse de notre part, vous êtes en droit de faire parvenir vos doléances ou une demande de saisine au Défenseur des droits :</p>';
		$out[] = '<ul><li>en écrivant un message au Défenseur des droits (<a href="https://formulaire.defenseurdesdroits.fr/">formulaire en ligne</a>) ;</li><li>en contactant le délégué du Défenseur des droits dans votre région ;</li><li>en envoyant un courrier par la poste (gratuit, ne pas mettre de timbre) : Défenseur des droits, Libre réponse 71120, 75342 Paris CEDEX 07.</li></ul>';
		return implode( "\n", $out );
	}

	/* --- Garde-fou ------------------------------------------------------------ */

	/** Affirmations d'accessibilité à vérifier dans un texte. */
	public static function claims( $text ) {
		$t   = ' ' . preg_replace( '/\s+/u', ' ', strip_tags( (string) $text ) ) . ' ';
		$pat = array(
			'/100\s?%\s?(accessible|accessibles|conforme|conformes|accesible|compliant)/iu',
			'/(totalement|entièrement|enti[eè]rement|parfaitement|pleinement)\s+(accessible|conforme)/iu',
			'/(site|boutique|plateforme)\s+(est\s+)?(accessible\s+à\s+tous|conforme\s+(au\s+|à\s+l[ae’\']\s*)?(rgaa|wcag|ada|accessibilit))/iu',
			'/\bconforme\s+(au\s+|aux\s+)?(rgaa|wcag|normes?\s+d[’\']accessibilit[eé]|en\s?301\s?549)/iu',
			'/\b(fully|100%)\s+(accessible|compliant)|\b(ada|wcag)[\s\-](compliant|conformant)/iu',
			'/\b(totalmente|completamente)\s+accesible|\bcumple\s+(con\s+)?(las\s+)?wcag/iu',
		);
		$out = array();
		foreach ( $pat as $p ) {
			if ( preg_match_all( $p, $t, $m, PREG_OFFSET_CAPTURE ) ) {
				foreach ( $m[0] as $hit ) {
					$start = max( 0, $hit[1] - 50 );
					$out[] = array( 'phrase' => trim( $hit[0] ), 'context' => trim( substr( $t, $start, strlen( $hit[0] ) + 100 ) ) );
				}
			}
		}
		return $out;
	}

	/** Une affirmation est-elle justifiée par l'état de conformité déclaré ? */
	public static function claim_ok( $phrase, $status ) {
		return 'totale' === $status;
	}
}
