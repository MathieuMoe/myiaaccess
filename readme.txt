=== MyIAAccess ===
Contributors: mathieumoe
Tags: accessibilité, rgaa, wcag, woocommerce, texte alternatif
Requires at least: 6.2
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 0.3.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

L’accessibilité réellement corrigée, sans widget : audit RGAA / WCAG, corrections dans le code des pages, textes alternatifs par l’IA, déclaration d’accessibilité honnête.

== Description ==

MyIAAccess aide les boutiques et les sites WordPress à devenir accessibles, et à le prouver sans exagérer.

**Mesurer**

* Audit automatique des pages clés (accueil, boutique, fiches produits, panier, commande, compte, contact, pages légales) : 27 règles reliées au RGAA 4.1.2 et aux WCAG 2.1.
* Chaque page est lue avec et sans les corrections de MyIAAccess, pour mesurer leur effet.
* Exemples précis, personnes gênées et façon de corriger pour chaque problème.

**Corriger (sans widget superposé)**

* Corrections dans le code envoyé aux visiteurs, côté serveur : zoom autorisé, langue de la page, titres des vidéos et cartes, liens vers une nouvelle fenêtre signalés, champs nommés, lien « Aller au contenu ». Chacune se désactive.
* Textes alternatifs des images rédigés par une IA qui regarde l’image (Gemini, Claude, ChatGPT, Mistral… avec votre clé), validés par vous, enregistrés dans la médiathèque : ils s’appliquent partout.
* Vérifications manuelles guidées (contrastes, clavier, focus, parcours d’achat au lecteur d’écran).

**Prouver**

* Déclaration d’accessibilité au format RGAA, mise à jour avec l’audit ; « non conforme » tant qu’aucun audit complet n’a été réalisé, comme le prévoit le modèle officiel.
* Mention de pied de page `[myiaacc_mention]`.
* Garde-fou : repère « 100 % accessible », « conforme RGAA »… dans vos contenus, et les widgets superposés.

**Formules** : gratuite (10 pages, 30 textes alternatifs IA par mois, toutes les corrections, déclaration, garde-fou) ; Pro avec une clé de licence (200 pages, textes alternatifs illimités et en série, audit chaque semaine avec rapport par e-mail, évolution de l’indice).

== Installation ==

1. Extensions → Ajouter → Téléverser `myiaaccess.zip`, puis activer.
2. MyIAAccess → Tableau de bord → « Lancer l’audit ».
3. MyIAAccess → Réglages : connectez une IA (Google Gemini a une offre gratuite et lit les images) pour les textes alternatifs.
4. MyIAAccess → Déclaration : complétez, créez la page, puis ajoutez `[myiaacc_mention]` dans votre pied de page.

== Frequently Asked Questions ==

= MyIAAccess rend-il mon site conforme ? =

Il corrige ce qui peut l’être automatiquement et vous guide pour le reste. Seul un audit complet permet de déclarer un taux de conformité ; MyIAAccess ne l’affirme jamais à votre place.

= Pourquoi pas de widget ? =

Les surcouches d’accessibilité ne corrigent pas le code des pages et gênent souvent les utilisateurs de lecteurs d’écran. MyIAAccess modifie directement le HTML envoyé.

== Services externes ==

* MAM-COM IA (licences.mam-com.com/v1), si elle est cochée dans les IA : les messages envoyés à l’IA, l’adresse du site et la clé de licence (ou un jeton propre au site). Les messages sont relayés au fournisseur d’IA de MAM-COM le temps de la réponse, sans être conservés ; seul un compteur de demandes par jour est gardé.

== Changelog ==

= 0.3.1 =
* MAM-COM IA passe par https://licences.mam-com.com/v1 (au lieu de myia.mam-com.com).

= 0.3.0 =
* Nouvelle IA « MAM-COM IA (incluse) » : fonctionne sans aucune clé à créer (licence active, ou jeton gratuit du site obtenu automatiquement), via myia.mam-com.com qui relaie vers plusieurs IA et passe à la suivante en cas de quota ou de panne. Ajoutée une fois à l’ordre des IA : en premier si aucune autre IA n’a de clé, sinon en dernier recours. Les messages ne sont pas conservés par MAM-COM.

= 0.2.1 =
* Erreurs d'IA mieux reconnues : « plus de crédit » (OpenAI) et « API non activée » (Mistral) mettent l'IA en pause 1 h avec un message clair ; une clé invalide est signalée comme telle ; une surcharge passagère (Z.ai gratuit) n'est plus prise pour un quota. Z.ai répond sans phase de réflexion, donc plus vite.

= 0.2.0 =
* Nouvelle IA gratuite Z.ai (GLM-4.7-Flash, sans carte bancaire) ; OpenRouter utilise par défaut ses modèles gratuits (openrouter/free) ; Mistral n'est plus présenté comme gratuit (son API demande « API Pay-as-you-go »).

= 0.1.0 =
* Première version : audit RGAA / WCAG avec et sans corrections, corrections côté serveur, textes alternatifs par l’IA, vérifications manuelles, déclaration d’accessibilité, garde-fou.
