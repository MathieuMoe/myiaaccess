<?php
/**
 * Cœur commun MyIAAccess (WordPress / PrestaShop) — catalogue des règles.
 *
 * Chaque règle automatisable est reliée à un critère du RGAA 4.1.2 et au critère de succès WCAG 2.1
 * correspondant, avec son niveau, les personnes gênées, la façon de corriger, et la correction que
 * l'extension peut appliquer elle-même (« fix »). Les critères qui demandent un regard humain sont
 * listés à part (vérifications manuelles) : un outil automatique ne couvre qu'une partie du RGAA.
 */
if ( ! defined( 'ABSPATH' ) && ! defined( '_PS_VERSION_' ) ) {
	exit;
}

class MYIAACC_Core_Rules {

	/**
	 * Règles vérifiées automatiquement.
	 * level : error (bloquant pour certains utilisateurs) | warning (probable problème, à vérifier).
	 * theme : images | links | forms | structure | navigation | media | document.
	 */
	public static function all() {
		return array(
			'img-alt'        => array( 'title' => 'Image sans alternative textuelle', 'rgaa' => '1.1', 'wcag' => '1.1.1 (A)', 'level' => 'error', 'theme' => 'images', 'who' => 'Personnes aveugles (lecteur d’écran) : l’image est annoncée par son nom de fichier ou ignorée.', 'how' => 'Ajoutez un texte alternatif qui dit ce que l’image apporte (ou alt="" si elle est décorative).', 'fix' => 'alt' ),
			'img-alt-file'   => array( 'title' => 'Texte alternatif qui ressemble à un nom de fichier', 'rgaa' => '1.3', 'wcag' => '1.1.1 (A)', 'level' => 'warning', 'theme' => 'images', 'who' => 'Personnes aveugles : « IMG_2041.jpg » ne décrit rien.', 'how' => 'Remplacez-le par une vraie description.', 'fix' => 'alt' ),
			'img-input-alt'  => array( 'title' => 'Bouton image sans alternative', 'rgaa' => '1.1', 'wcag' => '1.1.1 (A)', 'level' => 'error', 'theme' => 'images', 'who' => 'Personnes aveugles : le bouton n’a pas de nom.', 'how' => 'Ajoutez un attribut alt qui décrit l’action (« Rechercher »).', 'fix' => '' ),
			'svg-name'       => array( 'title' => 'Image SVG porteuse d’information sans nom', 'rgaa' => '1.1', 'wcag' => '1.1.1 (A)', 'level' => 'warning', 'theme' => 'images', 'who' => 'Personnes aveugles.', 'how' => 'Ajoutez aria-label ou un élément <title>, ou aria-hidden="true" si le SVG est décoratif.', 'fix' => '' ),
			'link-empty'     => array( 'title' => 'Lien sans intitulé', 'rgaa' => '6.2', 'wcag' => '2.4.4 (A)', 'level' => 'error', 'theme' => 'links', 'who' => 'Personnes aveugles : le lien est annoncé « lien » sans destination.', 'how' => 'Donnez un texte au lien (ou un aria-label, ou un alt à l’image qu’il contient).', 'fix' => '' ),
			'link-vague'     => array( 'title' => 'Intitulé de lien peu explicite', 'rgaa' => '6.1', 'wcag' => '2.4.4 (A)', 'level' => 'warning', 'theme' => 'links', 'who' => 'Personnes qui naviguent de lien en lien : « en savoir plus » ne dit pas où il mène.', 'how' => 'Précisez la destination (« En savoir plus sur la livraison »), ou complétez avec un texte masqué.', 'fix' => '' ),
			'link-newwin'    => array( 'title' => 'Lien qui ouvre une nouvelle fenêtre sans prévenir', 'rgaa' => '13.2', 'wcag' => '3.2.5 (AAA)', 'level' => 'warning', 'theme' => 'links', 'who' => 'Personnes aveugles ou avec des troubles cognitifs : le bouton « retour » ne marche plus.', 'how' => 'Signalez-le dans l’intitulé (« (nouvelle fenêtre) »).', 'fix' => 'newwin' ),
			'button-empty'   => array( 'title' => 'Bouton sans intitulé', 'rgaa' => '11.9', 'wcag' => '4.1.2 (A)', 'level' => 'error', 'theme' => 'forms', 'who' => 'Personnes aveugles : le bouton est annoncé « bouton » sans action.', 'how' => 'Ajoutez un texte ou un aria-label (« Fermer », « Ajouter au panier »).', 'fix' => '' ),
			'field-label'    => array( 'title' => 'Champ de formulaire sans étiquette', 'rgaa' => '11.1', 'wcag' => '1.3.1 / 4.1.2 (A)', 'level' => 'error', 'theme' => 'forms', 'who' => 'Personnes aveugles et personnes qui utilisent la commande vocale : le champ n’a pas de nom.', 'how' => 'Associez un <label for="…"> au champ (ou un aria-label).', 'fix' => 'labels' ),
			'field-placeholder' => array( 'title' => 'Champ étiqueté seulement par son texte d’exemple', 'rgaa' => '11.2', 'wcag' => '3.3.2 (A)', 'level' => 'warning', 'theme' => 'forms', 'who' => 'Personnes avec des troubles de mémoire ou de vision : l’indication disparaît dès la saisie.', 'how' => 'Affichez une vraie étiquette visible au-dessus du champ.', 'fix' => 'labels' ),
			'field-autocomplete' => array( 'title' => 'Champ de donnée personnelle sans autocomplétion', 'rgaa' => '11.13', 'wcag' => '1.3.5 (AA)', 'level' => 'warning', 'theme' => 'forms', 'who' => 'Personnes avec des troubles moteurs ou cognitifs : elles doivent tout retaper.', 'how' => 'Ajoutez autocomplete="email", "name", "tel", "postal-code"…', 'fix' => '' ),
			'html-lang'      => array( 'title' => 'Langue de la page non indiquée', 'rgaa' => '8.3', 'wcag' => '3.1.1 (A)', 'level' => 'error', 'theme' => 'document', 'who' => 'Personnes aveugles : le lecteur d’écran lit avec le mauvais accent.', 'how' => 'Ajoutez lang="fr" sur la balise <html>.', 'fix' => 'lang' ),
			'title'          => array( 'title' => 'Page sans titre', 'rgaa' => '8.5', 'wcag' => '2.4.2 (A)', 'level' => 'error', 'theme' => 'document', 'who' => 'Tous : l’onglet et le lecteur d’écran n’annoncent rien.', 'how' => 'Donnez un <title> qui décrit la page.', 'fix' => '' ),
			'zoom'           => array( 'title' => 'Zoom bloqué sur mobile', 'rgaa' => '10.4', 'wcag' => '1.4.4 (AA)', 'level' => 'error', 'theme' => 'document', 'who' => 'Personnes malvoyantes : impossible d’agrandir le texte.', 'how' => 'Retirez user-scalable=no et maximum-scale de la balise viewport.', 'fix' => 'zoom' ),
			'dup-id'         => array( 'title' => 'Identifiants en double', 'rgaa' => '8.2', 'wcag' => '4.1.1', 'level' => 'warning', 'theme' => 'document', 'who' => 'Personnes aveugles : une étiquette peut viser le mauvais champ.', 'how' => 'Chaque id doit être unique dans la page.', 'fix' => '' ),
			'h1'             => array( 'title' => 'Pas de titre principal (h1)', 'rgaa' => '9.1', 'wcag' => '1.3.1 (A)', 'level' => 'warning', 'theme' => 'structure', 'who' => 'Personnes aveugles : elles naviguent par les titres.', 'how' => 'Donnez un titre h1 à la page.', 'fix' => '' ),
			'heading-skip'   => array( 'title' => 'Niveau de titre sauté', 'rgaa' => '9.1', 'wcag' => '1.3.1 (A)', 'level' => 'warning', 'theme' => 'structure', 'who' => 'Personnes aveugles : la structure est trompeuse (h2 puis h4).', 'how' => 'Respectez la hiérarchie (h2, puis h3…).', 'fix' => '' ),
			'heading-empty'  => array( 'title' => 'Titre vide', 'rgaa' => '9.1', 'wcag' => '1.3.1 (A)', 'level' => 'error', 'theme' => 'structure', 'who' => 'Personnes aveugles : un titre vide est annoncé.', 'how' => 'Supprimez le titre ou donnez-lui un texte.', 'fix' => '' ),
			'main'           => array( 'title' => 'Zone de contenu principal non indiquée', 'rgaa' => '12.6', 'wcag' => '1.3.1 (A)', 'level' => 'warning', 'theme' => 'navigation', 'who' => 'Personnes aveugles : impossible d’aller directement au contenu.', 'how' => 'Placez le contenu principal dans <main>.', 'fix' => '' ),
			'skip-link'      => array( 'title' => 'Pas de lien d’évitement « Aller au contenu »', 'rgaa' => '12.7', 'wcag' => '2.4.1 (A)', 'level' => 'warning', 'theme' => 'navigation', 'who' => 'Personnes qui naviguent au clavier : elles traversent tout le menu à chaque page.', 'how' => 'Ajoutez en début de page un lien vers le contenu principal.', 'fix' => 'skip' ),
			'tabindex'       => array( 'title' => 'Ordre de tabulation forcé (tabindex positif)', 'rgaa' => '12.8', 'wcag' => '2.4.3 (A)', 'level' => 'warning', 'theme' => 'navigation', 'who' => 'Personnes qui naviguent au clavier : l’ordre devient incohérent.', 'how' => 'Utilisez tabindex="0" ou "-1", jamais une valeur positive.', 'fix' => '' ),
			'hidden-focus'   => array( 'title' => 'Élément cliquable masqué aux lecteurs d’écran', 'rgaa' => '10.8', 'wcag' => '4.1.2 (A)', 'level' => 'error', 'theme' => 'navigation', 'who' => 'Personnes aveugles : elles atteignent au clavier un élément « invisible ».', 'how' => 'Ne mettez pas aria-hidden="true" sur un lien, un bouton ou un champ (ou sur leur parent).', 'fix' => '' ),
			'iframe-title'   => array( 'title' => 'Cadre (iframe) sans titre', 'rgaa' => '2.1', 'wcag' => '4.1.2 (A)', 'level' => 'error', 'theme' => 'media', 'who' => 'Personnes aveugles : la vidéo ou la carte intégrée n’est pas identifiable.', 'how' => 'Ajoutez title="Vidéo : …" sur l’iframe.', 'fix' => 'iframe' ),
			'media-autoplay' => array( 'title' => 'Média en lecture automatique', 'rgaa' => '4.10', 'wcag' => '1.4.2 (A)', 'level' => 'warning', 'theme' => 'media', 'who' => 'Personnes aveugles : le son couvre le lecteur d’écran.', 'how' => 'Retirez autoplay, ou coupez le son et proposez un bouton pause.', 'fix' => '' ),
			'video-captions' => array( 'title' => 'Vidéo sans sous-titres déclarés', 'rgaa' => '4.3', 'wcag' => '1.2.2 (A)', 'level' => 'warning', 'theme' => 'media', 'who' => 'Personnes sourdes ou malentendantes.', 'how' => 'Ajoutez une piste <track kind="captions"> (ou vérifiez les sous-titres de la plateforme).', 'fix' => '' ),
			'table-header'   => array( 'title' => 'Tableau de données sans en-têtes', 'rgaa' => '5.6', 'wcag' => '1.3.1 (A)', 'level' => 'warning', 'theme' => 'structure', 'who' => 'Personnes aveugles : les cellules sont lues sans leur colonne.', 'how' => 'Utilisez <th> pour les en-têtes de lignes ou de colonnes.', 'fix' => '' ),
			'meta-refresh'   => array( 'title' => 'Rechargement ou redirection automatique', 'rgaa' => '13.1', 'wcag' => '2.2.1 (A)', 'level' => 'error', 'theme' => 'document', 'who' => 'Personnes qui lisent lentement.', 'how' => 'Retirez la balise meta refresh.', 'fix' => '' ),
		);
	}

	public static function get( $id ) {
		$a = self::all();
		return isset( $a[ $id ] ) ? $a[ $id ] : null;
	}

	public static function themes() {
		return array( 'images' => 'Images', 'links' => 'Liens', 'forms' => 'Formulaires', 'structure' => 'Structure et titres', 'navigation' => 'Navigation au clavier', 'media' => 'Vidéos et cadres', 'document' => 'Page' );
	}

	/**
	 * Vérifications à faire à la main (aucun outil automatique ne peut les trancher).
	 * Le marchand coche ce qu'il a vérifié ; la déclaration en tient compte.
	 */
	public static function manual() {
		return array(
			'contrast'  => array( 'title' => 'Contrastes suffisants', 'rgaa' => '3.2', 'how' => 'Texte normal : contraste d’au moins 4,5:1 avec le fond ; grand texte : 3:1. Testez vos couleurs principales (boutons, prix, liens, texte gris clair) avec un vérificateur de contraste.' ),
			'color'     => array( 'title' => 'Information pas uniquement par la couleur', 'rgaa' => '3.1', 'how' => 'Un champ en erreur, un prix barré, un stock épuisé doivent aussi se comprendre sans la couleur (texte, icône).' ),
			'keyboard'  => array( 'title' => 'Tout est utilisable au clavier', 'rgaa' => '12.8 / 7.3', 'how' => 'Avec la touche Tab seule : menu, filtres, variantes de produit, panier, paiement. Rien ne doit bloquer.' ),
			'focus'     => array( 'title' => 'On voit où est le focus', 'rgaa' => '10.7', 'how' => 'En naviguant au clavier, l’élément actif doit être visiblement entouré ou souligné.' ),
			'zoom200'   => array( 'title' => 'Lisible à 200 % et sur petit écran', 'rgaa' => '10.4 / 10.11', 'how' => 'Agrandissez à 200 % : pas de texte coupé ni de défilement horizontal.' ),
			'errors'    => array( 'title' => 'Erreurs de formulaire explicites', 'rgaa' => '11.10 / 11.11', 'how' => 'En cas d’erreur au paiement ou au compte : le champ est désigné et la correction proposée.' ),
			'media'     => array( 'title' => 'Vidéos sous-titrées et transcrites', 'rgaa' => '4.1 / 4.3', 'how' => 'Les vidéos avec paroles ont des sous-titres ; les sons importants ont une transcription.' ),
			'checkout'  => array( 'title' => 'Parcours d’achat testé au lecteur d’écran', 'rgaa' => '7.1 / 11', 'how' => 'Ajout au panier, choix de livraison et paiement testés avec NVDA (Windows) ou VoiceOver (Mac, iPhone).' ),
			'documents' => array( 'title' => 'Documents téléchargeables accessibles', 'rgaa' => '13.3', 'how' => 'Conditions générales, notices, factures PDF : version accessible ou équivalent en page web.' ),
		);
	}
}
