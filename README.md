# MyIAAccess

Accessibilité WordPress / WooCommerce sans widget : audit RGAA / WCAG, corrections côté serveur, textes alternatifs par l’IA, déclaration d’accessibilité.

- `core/` : cœur commun WordPress / PrestaShop (règles, analyse DOM, correcteur HTML, déclaration). Après toute modification : `python tools/sync_core.py`.
- Construction : `python tools/build.py` → `dist/myiaaccess-X.Y.Z.zip`.
- Publication : tag `vX.Y.Z` → GitHub Actions → serveur de licences (produit `myiaaccess`).
