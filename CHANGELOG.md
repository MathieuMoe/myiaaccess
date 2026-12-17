# Journal des modifications — MyIAAccess

## 0.3.1 — 17 décembre 2026

- MAM-COM IA passe par https://licences.mam-com.com/v1 (au lieu de myia.mam-com.com).

## 0.3.0 — 17 décembre 2026

- Nouvelle IA « MAM-COM IA (incluse) » : fonctionne sans aucune clé à créer (licence active, ou jeton gratuit du site obtenu automatiquement), via myia.mam-com.com qui relaie vers plusieurs IA et passe à la suivante en cas de quota ou de panne. Ajoutée une fois à l’ordre des IA : en premier si aucune autre IA n’a de clé, sinon en dernier recours. Les messages ne sont pas conservés par MAM-COM.

## 0.2.1 — 17 décembre 2026

- Erreurs d'IA mieux reconnues : « plus de crédit » (OpenAI) et « API non activée » (Mistral) mettent l'IA en pause 1 h avec un message clair ; une clé invalide est signalée comme telle ; une surcharge passagère (Z.ai gratuit) n'est plus prise pour un quota. Z.ai répond sans phase de réflexion, donc plus vite.

## 0.2.0 — 17 décembre 2026

- Nouvelle IA gratuite Z.ai (GLM-4.7-Flash, sans carte bancaire) ; OpenRouter utilise par défaut ses modèles gratuits (openrouter/free : DeepSeek, Qwen, GLM, Kimi…) ; Mistral n'est plus présenté comme gratuit (son API demande « API Pay-as-you-go »).

## 0.1.0 — 15 décembre 2026

Première version.

- **Audit** (`MYIAACC_Core_Checker`) : 27 règles automatisables reliées au RGAA 4.1.2 et aux WCAG 2.1 (images, liens, champs, boutons, titres, langue, zoom, cadres, médias, tableaux, lien d’évitement, ordre de tabulation, éléments masqués focalisables). Pages clés choisies automatiquement, dont panier et commande WooCommerce. Mesure avec et sans corrections (jeton signé).
- **Corrections côté serveur** (`MYIAACC_Core_Fixer`) : zoom, langue, titres des iframes, liens nouvelle fenêtre, aria-label des champs à texte d’exemple, lien « Aller au contenu », textes alternatifs depuis la médiathèque. Aucun script chez le visiteur.
- **Textes alternatifs** : propositions par une IA qui lit l’image (Gemini, Claude, OpenAI, Mistral, OpenRouter), images décoratives, enregistrement dans la médiathèque.
- **Vérifications manuelles** guidées (9 points).
- **Déclaration d’accessibilité** au format RGAA : « non conforme » sans audit complet ; page créée en brouillon ; mention `[myiaacc_mention]`.
- **Garde-fou** : affirmations « 100 % accessible », « conforme RGAA »… dans les contenus publiés ; détection des widgets superposés.
- Licence et mises à jour par licences.mam-com.com (produit `myiaaccess`), clés d’IA partagées avec les autres extensions MAM-COM.
