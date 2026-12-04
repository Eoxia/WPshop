<?php
/**
 * La classe gérant les fonctions principales des produits de Dolibarr.
 *
 * @package   WPshop
 * @author    Eoxia <technique@eoxia.com>
 * @copyright (c) 2011-2022 Eoxia <technique@eoxia.com>.
 * @since     2.0.0
 * @version   2.0.0
 */

namespace wpshop;

use eoxia\Singleton_Util;
use stdClass;

defined( 'ABSPATH' ) || exit;

/**
 * Doli Product Class.
 */
class Doli_Products extends Singleton_Util {

	/**
	 * Le constructeur.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 */
	protected function construct() {}

	/**
	 * Synchronise de Dolibarr vers WP.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 *
	 * @param  stdClass $doli_product Les données d'un produit Dolibarr.
	 * @param  Product  $wp_product   Les données d'un produit WordPress.
	 * @param  boolean  $save         Enregistres les données sinon renvoies l'objet remplit sans l'enregistrer en base de donnée.
	 * @param  array    $notices      Gestion des erreurs et informations de l'évolution de la méthode.
	 *
	 * @return Product                Les données d'un produit Wordpress avec ceux de Dolibarr.
	 */
	public function doli_to_wp( $doli_product, $wp_product, $save = true, &$notices = array(
		'errors'   => array(),
		'messages' => array(),
	) ) {

			$wp_product->data['external_id']       = (int) $doli_product->id;
			$wp_product->data['fk_product_parent'] = isset( $doli_product->fk_product_parent ) ? (int) $doli_product->fk_product_parent : 0;
			$wp_product->data['ref']               = $doli_product->ref;
			$wp_product->data['title']             = $doli_product->label;
			$wp_product->data['content']           = $doli_product->description;
			$wp_product->data['price']             = $doli_product->price;
			$wp_product->data['price_ttc']         = $doli_product->price_ttc;
			$wp_product->data['tva_amount']        = $doli_product->price_ttc - $doli_product->price;
			$wp_product->data['tva_tx']            = $doli_product->tva_tx;
			$wp_product->data['stock']             = (int) $doli_product->stock_reel ?? 0;
			$wp_product->data['barcode']           = $doli_product->barcode;
			$wp_product->data['fk_product_type']   = (int) $doli_product->type; // Product 0 or Service 1.

			// Un produit sans statut WPshop explicite est considéré publié (c'est la valeur par défaut
			// de l'extrafield "_wps_status" côté Dolibarr). Sans ce repli, un statut NULL faisait basculer
			// le produit en brouillon et le faisait disparaître de la boutique (fausse désynchro).
			// Normalisation IDENTIQUE à celle de Doli_Sync_Filter::build_sha_product : toute autre valeur
			// (ex. l'extrafield à 1) stockée brute divergerait du SHA recalculé à la vérification,
			// produisant un "désynchronisé" permanent impossible à résorber par une re-synchro.
			$wps_status                            = isset( $doli_product->array_options->options__wps_status ) ? $doli_product->array_options->options__wps_status : '';
			$wp_product->data['status']            = ( empty( $wps_status ) || $wps_status == 1 || $wps_status == 'publish' ) ? 'publish' : 'draft';

			$wp_product = Product::g()->update( $wp_product->data );

			if ( $save ) {
				$data_sha = array();

				$data_sha['doli_id']     = $doli_product->id;
				$data_sha['wp_id']       = $wp_product->data['id'];
				// Même SOURCE et même normalisation que Doli_Sync_Filter::build_sha_product : les champs
				// bruts Dolibarr passés par format_text. Ne surtout pas repartir de $wp_product->data :
				// Product::g()->update() relit le post après sauvegarde, donc titre/contenu ressortent
				// retraités par WordPress (kses, entités, blancs) et le SHA divergerait à la vérification.
				$data_sha['label']       = Doli_Sync::format_text( $doli_product->label );
				$data_sha['description'] = Doli_Sync::format_text( $doli_product->description );
				$data_sha['price']       = Doli_Sync::format_price( $doli_product->price );
				$data_sha['price_ttc']   = Doli_Sync::format_price( $doli_product->price_ttc );
				$data_sha['tva_tx']      = Doli_Sync::format_price( $doli_product->tva_tx );
				$data_sha['stock']       = $doli_product->stock_reel ?? 0;
				$data_sha['status']      = $wp_product->data['status'];

				$wp_product->data['sync_sha_256'] = hash( 'sha256', implode( ',', $data_sha ) );
				//@todo save_post utilisé ?

				remove_all_actions( 'save_post' );
				update_post_meta( $wp_product->data['id'], '_sync_sha_256', $wp_product->data['sync_sha_256'] );
				update_post_meta( $wp_product->data['id'], '_external_id', (int) $doli_product->id );
				update_post_meta( $wp_product->data['id'], '_sync_debug', wp_json_encode( $data_sha ) );

				// Écrit le lien retour (_wps_id) côté Dolibarr pour rendre la liaison bidirectionnelle.
				// Sans cela, check_status() voyait options__wps_id vide, jugeait le produit "non lié" et
				// supprimait _external_id : au sync suivant un nouveau produit était recréé (doublons).
				Request_Util::get( 'doliwpshop/associateProduct?wp_id=' . (int) $wp_product->data['id'] . '&doli_id=' . (int) $doli_product->id );

				// translators: Erase data for the product <strong>dolibarr</strong> data.
				$notices['messages'][] = sprintf( __( 'Erase data for the product <strong>%s</strong> with the <strong>dolibarr</strong> data', 'wpshop' ), $wp_product->data['title'] );
			}

			return $wp_product;
	}

	/**
	 * Files of a Dolibarr product or service, in the Dolibarr order.
	 *
	 * Uses doliwpshop/getProductFiles, which also reads the old photos folder (PRODUCT_USE_OLD_PATH_FOR_PHOTO)
	 * when the ref folder is empty; the core documents API never reads it. Falls back to the core API when
	 * doliwpshop is too old to have this route. Every entry has "filename" and "level1name".
	 *
	 * @since 2.6.3
	 *
	 * @param int $doli_id Dolibarr product ID.
	 *
	 * @return array[] Files (empty when none or on error).
	 */
	public function get_product_files( $doli_id ) {
		$files = Request_Util::get( 'doliwpshop/getProductFiles?doli_id=' . (int) $doli_id );

		if ( false === $files ) {
			// Older doliwpshop (route missing): core API, which only reads the ref folder.
			$files = Request_Util::get( 'documents?modulepart=product&id=' . (int) $doli_id );
		}

		if ( empty( $files ) || ! is_array( $files ) ) {
			return array();
		}

		$list = array();
		foreach ( $files as $file ) {
			$file = (array) $file;
			// The core API only sets "filename" on files indexed in the ECM table.
			if ( empty( $file['filename'] ) && ! empty( $file['name'] ) ) {
				$file['filename'] = $file['name'];
			}
			if ( ! empty( $file['filename'] ) ) {
				$list[] = $file;
			}
		}

		return $list;
	}

	/**
	 * First image of a Dolibarr product or service, the one the shop uses as featured image.
	 *
	 * @since 2.6.3
	 *
	 * @param int $doli_id Dolibarr product ID.
	 *
	 * @return array|null File entry (see get_product_files) or null.
	 */
	public function get_product_image( $doli_id ) {
		foreach ( $this->get_product_files( $doli_id ) as $file ) {
			if ( preg_match( '/\.(jpg|jpeg|png|gif|webp)$/i', $file['filename'] ) ) {
				return $file;
			}
		}

		return null;
	}

	/**
	 * Downloads a file of a Dolibarr product (entry from get_product_files).
	 *
	 * @since 2.6.3
	 *
	 * @param int   $doli_id Dolibarr product ID.
	 * @param array $file    File entry.
	 *
	 * @return string|false File content, false on error.
	 */
	public function download_product_file( $doli_id, $file ) {
		$result = Request_Util::get( 'doliwpshop/downloadProductFile?' . http_build_query( array(
			'doli_id'  => (int) $doli_id,
			'filename' => $file['filename'],
		) ) );

		if ( empty( $result->content ) && ! empty( $file['level1name'] ) ) {
			// Older doliwpshop: core API, ref folder only.
			$result = Request_Util::get( 'documents/download?modulepart=product&original_file=' . rawurlencode( $file['level1name'] . '/' . $file['filename'] ) );
		}

		if ( empty( $result->content ) ) {
			return false;
		}

		$content = base64_decode( $result->content, true );

		return ( false === $content || '' === $content ) ? false : $content;
	}

	public function update_post_image( $post_id, $doli_id ) {
		$file = $this->get_product_image( $doli_id );

		if ( empty( $file ) ) {
			return;
		}

		$filename = $file['filename'];

		// Check if an attachment with this filename already exists for this post
		$existing_attachment = get_posts(array(
			'post_type'      => 'attachment',
			'posts_per_page' => 1,
			'post_parent'    => $post_id,
			'title'          => sanitize_file_name($filename),
		));


		// If attachment exists and is set as featured image, don't recreate
		if (!empty($existing_attachment)) {
			$existing_id = $existing_attachment[0]->ID;
			$current_thumbnail_id = get_post_thumbnail_id($post_id);
			
			// If this attachment is already the featured image, exit
			if ($current_thumbnail_id == $existing_id) {
				return;
			}
			
			// If attachment exists but isn't set as featured image, just set it
			set_post_thumbnail($post_id, $existing_id);
			return;
		}

		$content = $this->download_product_file( $doli_id, $file );

		// Nothing downloaded: no empty file, no broken attachment.
		if ( false === $content ) {
			return;
		}

		// Prépare le nom du fichier
		$filename = basename(parse_url($filename, PHP_URL_PATH));

		// Détermine le chemin de destination personnalisé
		$upload_dir = wp_upload_dir();
		$custom_subdir = '/product/' . $post_id;
		$custom_dir = $upload_dir['basedir'] . $custom_subdir;

		// Crée le dossier s'il n'existe pas
		if (!file_exists($custom_dir)) {
			wp_mkdir_p($custom_dir);
		}

		// Écrit le fichier localement
		$file_path = $custom_dir . '/' . $filename;
		file_put_contents($file_path, $content);
		// URL de l'image
		$file_url = $upload_dir['baseurl'] . $custom_subdir . '/' . $filename;

		// Vérifie le type de fichier
		$filetype = wp_check_filetype($filename, null);

		// Crée la pièce jointe
		$attachment = array(
			'post_mime_type' => $filetype['type'],
			'post_title'     => sanitize_file_name($filename),
			'post_content'   => '',
			'post_status'    => 'inherit',
			'guid'           => $file_url
		);

		// Insère l'attachement dans la base
		$attach_id = wp_insert_attachment($attachment, $file_path, $post_id);

		// Génère les métadonnées
		require_once(ABSPATH . 'wp-admin/includes/image.php');
		$attach_data = wp_generate_attachment_metadata($attach_id, $file_path);
		wp_update_attachment_metadata($attach_id, $attach_data);

		// Définit comme image à la une du produit
		set_post_thumbnail($post_id, $attach_id);
	}

	/**
	 * Synchronisation légère (Prix et Stock uniquement).
	 * Utile pour les requêtes asynchrones côté Front-end afin de préserver les performances.
	 *
	 * @since   2.4.0
	 *
	 * @param  Product  $wp_product   Les données du produit WordPress.
	 * @param  \stdClass $doli_product L'objet produit brut de Dolibarr.
	 *
	 * @return Product                Le produit WordPress mis à jour.
	 */
	public function light_sync( $wp_product, $doli_product ) {
		$wp_id = (int) $wp_product->data['id'];

		// Mise à jour ciblée des méta-données cruciales (sans déclencher un full `Product::g()->update()`)
		update_post_meta( $wp_id, '_price', $doli_product->price );
		update_post_meta( $wp_id, '_price_ttc', $doli_product->price_ttc );
		update_post_meta( $wp_id, '_tva_amount', $doli_product->price_ttc - $doli_product->price );
		update_post_meta( $wp_id, '_tva_tx', $doli_product->tva_tx );
		
		$stock = isset( $doli_product->stock_reel ) ? (int) $doli_product->stock_reel : 0;
		update_post_meta( $wp_id, '_stock', $stock );

		// Met à jour la date de dernière synchronisation pour réinitialiser le TTL
		update_post_meta( $wp_id, '_date_last_synchro', current_time( 'mysql' ) );

		// Mise à jour de l'objet en mémoire pour la suite du flux
		$wp_product->data['price']      = $doli_product->price;
		$wp_product->data['price_ttc']  = $doli_product->price_ttc;
		$wp_product->data['tva_amount'] = $doli_product->price_ttc - $doli_product->price;
		$wp_product->data['tva_tx']     = $doli_product->tva_tx;
		$wp_product->data['stock']      = $stock;

		return $wp_product;
	}

	/**
	 * Récupère l'id d'un produit WordPress selon l'id d'un produit de Dolibarr.
	 *
	 * @since   2.0.0
	 * @version 2.0.0
	 *
	 * @param  integer $doli_id L'id d'un produit de Dolibarr.
	 *
	 * @return integer          L'id d'un produit de WordPress.
	 */
	public function get_wp_id_by_doli_id( $doli_id ) {
		$product = Product::g()->get( array(
			'meta_key'   => '_external_id',
			'meta_value' => $doli_id,
		), true );

		return $product->data['id'];
	}

	/**
	 * Existence of Dolibarr products, cached for the request: Dolibarr ID => true (exists) | false (gone) | null (Dolibarr did not answer).
	 *
	 * @var array
	 */
	private $doli_exists = array();

	/**
	 * Asks Dolibarr which of these products still exist, in batches (one request per 100 products).
	 *
	 * @param int[] $doli_ids Dolibarr product IDs.
	 */
	public function prefetch_existence( $doli_ids ) {
		$doli_ids = array_diff( array_unique( array_filter( array_map( 'intval', (array) $doli_ids ) ) ), array_keys( $this->doli_exists ) );

		foreach ( array_chunk( $doli_ids, 100 ) as $chunk ) {
			$response = Request_Util::get( 'products?ids_only=1&limit=0&sqlfilters=' . rawurlencode( '(t.rowid:in:' . implode( ',', $chunk ) . ')' ) );
			$found    = is_array( $response ) ? array_map( 'intval', $response ) : null;

			foreach ( $chunk as $doli_id ) {
				$this->doli_exists[ $doli_id ] = null === $found ? null : in_array( $doli_id, $found, true );
			}
		}
	}

	/**
	 * Link state of a shop product with Dolibarr.
	 *
	 * @param int $post_id Product post ID.
	 *
	 * @return string not_linked (no Dolibarr product), linked (exists in Dolibarr), missing (deleted from Dolibarr) or unknown (Dolibarr did not answer).
	 */
	public function get_dolibarr_state( $post_id ) {
		$doli_id = (int) get_post_meta( (int) $post_id, '_external_id', true );

		if ( empty( $doli_id ) ) {
			return 'not_linked';
		}

		$this->prefetch_existence( array( $doli_id ) );

		if ( null === $this->doli_exists[ $doli_id ] ) {
			return 'unknown';
		}

		$state = $this->doli_exists[ $doli_id ] ? 'linked' : 'missing';
		$this->remember_state( $post_id, $state );

		return $state;
	}

	/**
	 * Post meta set (timestamp) on a product whose Dolibarr product was deleted: hidden from the
	 * catalogues and not purchasable. Removed as soon as Dolibarr finds the product again.
	 *
	 * @since 2.7.0
	 */
	const MISSING_META = '_wps_dolibarr_missing';

	/**
	 * Transient prefix of the cached Dolibarr state of a product (linked or missing, 5 minutes).
	 *
	 * @since 2.7.0
	 */
	const STATE_CACHE_PREFIX = 'wps_doli_product_state_';

	/**
	 * Keeps the last known Dolibarr state of a product (an unknown state changes nothing).
	 *
	 * @since 2.7.0
	 *
	 * @param int    $post_id Product post ID.
	 * @param string $state   linked or missing.
	 */
	private function remember_state( $post_id, $state ) {
		// Every answer from Dolibarr (hourly check, admin list, cart) updates the cached state:
		// a cached "linked" must never hide a deletion found since.
		set_transient( self::STATE_CACHE_PREFIX . (int) $post_id, $state, 5 * MINUTE_IN_SECONDS );

		if ( 'missing' === $state && ! $this->is_missing( $post_id ) ) {
			update_post_meta( (int) $post_id, self::MISSING_META, time() );
		} elseif ( 'linked' === $state && $this->is_missing( $post_id ) ) {
			delete_post_meta( (int) $post_id, self::MISSING_META );
		}
	}

	/**
	 * Whether the product was found deleted from Dolibarr at the last check (no request).
	 *
	 * @since 2.7.0
	 *
	 * @param int $post_id Product post ID.
	 *
	 * @return bool
	 */
	public function is_missing( $post_id ) {
		return (bool) get_post_meta( (int) $post_id, self::MISSING_META, true );
	}

	/**
	 * Whether the product can be added to the cart and ordered: it must still exist in Dolibarr.
	 * Asks Dolibarr (answer cached 5 minutes, unless $fresh); when Dolibarr does not answer, the last
	 * known state is used.
	 *
	 * @since 2.7.0
	 *
	 * @param int  $post_id Product post ID.
	 * @param bool $fresh   Ask Dolibarr even if an answer is cached (checkout: right before ordering).
	 *
	 * @return bool
	 */
	public function is_purchasable( $post_id, $fresh = false ) {
		$post_id = (int) $post_id;
		$state   = $fresh ? false : get_transient( self::STATE_CACHE_PREFIX . $post_id );

		if ( false === $state ) {
			// Also refreshes the cache (remember_state()).
			$state = $this->get_dolibarr_state( $post_id );
		}

		if ( 'unknown' === $state ) {
			$purchasable = ! $this->is_missing( $post_id );
		} else {
			$purchasable = 'linked' === $state;
		}

		/**
		 * Filters whether a product can be added to the cart and ordered.
		 *
		 * @param bool   $purchasable Whether the product can be bought.
		 * @param int    $post_id     Product post ID.
		 * @param string $state       not_linked, linked, missing or unknown.
		 */
		return (bool) apply_filters( 'wps_product_is_purchasable', $purchasable, $post_id, $state );
	}

	/**
	 * Checks every linked product against Dolibarr (one request per 100 products) and updates
	 * the "deleted from Dolibarr" marks. Run hourly by WP-Cron.
	 *
	 * @since 2.7.0
	 */
	public function check_all_products() {
		if ( ! Settings::g()->dolibarr_is_active() ) {
			return;
		}

		$post_ids = get_posts( array(
			'post_type'      => 'wps-product',
			'post_status'    => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_external_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
			'no_found_rows'  => true,
		) );

		$doli_ids = array();
		foreach ( $post_ids as $post_id ) {
			$doli_ids[ $post_id ] = (int) get_post_meta( $post_id, '_external_id', true );
		}

		$this->prefetch_existence( array_values( $doli_ids ) );

		foreach ( array_keys( $doli_ids ) as $post_id ) {
			$this->get_dolibarr_state( $post_id );
		}
	}

	/**
	 * Whether a product can be deleted on the WordPress side: only when it is not (or no longer) in Dolibarr,
	 * otherwise it would come back at the next sync.
	 *
	 * @param int $post_id Product post ID.
	 *
	 * @return bool
	 */
	public function is_deletable( $post_id ) {
		return in_array( $this->get_dolibarr_state( $post_id ), array( 'not_linked', 'missing' ), true );
	}

	/**
	 * Forgets the cached answers (tests, or after a change in Dolibarr).
	 */
	public function reset_existence_cache() {
		$this->doli_exists = array();
	}
}

Doli_Products::g();
