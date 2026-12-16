WPshop 2 - E-Commerce
Contributors: Eoxia
Tags: boutique, catalog, catalogue, commerce, e-commerce, ecommerce, m-commerce, mcommerce, produits,  shop, shopping cart, wp shop, wordpress ecommerce, wordpress shop, WPShop, wp-shop, french payment gateway, 
Donate link: https://www.wpshop.fr/
Requires at least: 4.4
Tested up to: 6.8
Requires PHP: 7.4.33
Stable tag: 2.6.3
License: GPLv3 or later
License URI: https://spdx.org/licenses/GPL-3.0-or-later.html

== Description ==

Simple and powerfull ECommerce plugin for WordPress

= WPShop 2 Turn your WordPress into e-commerce =

Simple, fast, efficient it will transform your WordPress into an internet sales site  with Stripe, Paypal [wpshop.fr](https://www.wpshop.fr/ "extension wordpress e-commerce")
Natively connect to your Dolibarr ERP, you just have to have coffee...[dolibarr.com](https://www.dolibarr.com/

= Nos "french plugins" =

Developed in France, we can provide support and production of additional modules for bank payments. Stripe and Paypal are included.
French documentation
https://wpshop.fr/documentation/

= Nos thèmes "ready for eCommerce" =
WPshop vous propose également des [thèmes wordpress eCommerce](https://shop.eoxia.com/ecommerce/beflex/ "themes pour wpshop")</a> optimisés et web responsives pour tablettes et mobiles.

== Installation ==

Consultez notre [documentation en ligne](http://www.wpshop.fr/documentation/ "documentation wpshop").
L'installation du plugin peut se faire de 2 façons :

* Méthode 1

1. Téléchargez le fichier zip depuis le site de wordpress
2. Envoyez le dossier `wpshop` dans le répertoire `/wp-content/plugins/`
3. Activer le plugin dans le menu `Extensions` de Wordpress

* Méthode 2

1. Rechercher le plugin "WPSHOP 2" à partir du menu "Extension" de Wordpress
2. Lancer l'installation du plugin

Commandez du temps d'[assistance pour votre site WordPress](https://shop.eoxia.com/ecommerce/assistance-1-heure-wordpress/ "assistance wordpress et wpshop"), du dépannage ou de la formation.

== Frequently Asked Questions ==
= Peux t'on passer de WPshop 1.X.X à WPshop 2.X.X =

Il n'est pas possible de migrer les données vers la version WPShop 2.X.X.


== Screenshots ==

1. Dashboard
2. Proposals
3. Orders
4. Setting
5. Products
6. My account
7. Product front-end
8. Basket
9. Check-Out

== Changelog ==

= Version 2.6.3 =

* Fix - Fatal error under PHP 8 on the page of a product that has similar products (#359).

= Version 2.6.2 =

* Fix - REST API returning HTTP 500 under PHP 8: register_routes was hooked on classes that do not define it.

= Version 2.6.1 =

* Fix - API security issue (CVE-2025-3853).
* Fix - Rest class security issue (CVE-2025-3852).

= Version 2.6.0 =

* Fix - remove unused features for prepare Dolibarr feature.

= Version 2.5.0 =

* Add - Content email editable.
* Add - Rework payment functionnality and online payment feature.
* Add - Automatic workflow on order/invoice.
* Add - Increased WPshop category limit displayed.
* Add - Translate product title/description with WPML.

* Fix - Disable display wishlist in my account if option is unchecked.

= Version 2.4.0 =

* Add - Sync Média with Rest API Dolibarr documents/get/download.
* Add - Custom menu for WPshop.
* Add - Minimun price per product option.
* Add - Delete sha_documents to simplify the documents functionality.

* Fix - Stripe checkout process error.
* Fix - Fast pay useless value.
* Fix - Invoice date problem.
* Fix - Split product conflict with quantity.

= Version 2.3.3 =

* Add - Change on Statut for Proposals, orders and invoices.
* Add - Change on payment method paypal/stripe -> credit card.
* Add - Invoice link on single page order.
* Add - Translate.
* Add - Edit Dolibarr product configuration on single page.

* Fix - First name doesn't appear on Dolibarr tiers.
* Fix - Invoice module appear on WPshop without Dolibarr.

= Version 2.3.2 =

* Add - Add stock to product synchronisation.

* Fix - Stripe API request error.
* Fix - Media.

= Version 2.3.1 =

* Add - Mode debug.
* Add - Renommer catégories en catégories WPshop.

* Fix - ajout des média dans la gallerie si le média existe déjà.
* Fix - suppression de média non souhaité.
* Fix - champ crypté clé API.
* Fix - Synchronisation des catégories et média.
* Fix - Association des catégories de produits.

= Version 2.3.0 =

* Add - Amélioration visuelle sur la synchronisation Dolibarr - WPshop.
* Add - Ajout des informations des contacts/adresses Dolibarr sur les tiers.

* Fix - Synchronisation des catégories.
* Fix - Page facture.
* Fix - Element Js notification connexion ERP + Activation méthode de paiement.

= Version 2.2.0 =

* Fix - Synchronisation des catégories.
* Fix - Page des catégories.
* Fix - Synchronisation des produits avec les médias et les catégories.

= Version 2.1.0 =

= IMPROVEMENT =

Synchronisation des catégories Dolibarr avec ceux de WordPress.
Synchronisation des médias Dolibarr avec ceux de WordPress.

= Version 2.0.0 =

* First Released

== Upgrade Notice ==

Back up your data, check your backups and update 

== Contactez l'auteur ==

technique@eoxia.com
