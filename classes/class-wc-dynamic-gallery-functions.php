<?php
/**
 * WC Dynamic Gallery Functions
 *
 * Table Of Contents
 *
 * reset_products_galleries_activate()
 * add_google_fonts()
 * html2rgb()
 * a3_wp_admin()
 * wc_dynamic_gallery_extension()
 * plugin_extra_links()
 */

namespace A3Rev\WCDynamicGallery;

class Functions
{

	public static function reset_products_galleries_activate() {
		global $wpdb;
		$wpdb->query( "DELETE FROM ".$wpdb->postmeta." WHERE meta_key='_actived_d_gallery' " );
	}

	public static function reset_auto_feature_image_activate() {
		global $wpdb;
		$wpdb->query( "DELETE FROM ".$wpdb->postmeta." WHERE meta_key='_wc_dgallery_auto_feature_image' " );
	}

	public static function reset_image_source() {
		global $wpdb;
		$wpdb->query( "DELETE FROM ".$wpdb->postmeta." WHERE meta_key='_wc_dgallery_image_source' " );
	}

	public static function reset_thumbnails_activate() {
		global $wpdb;
		$wpdb->query( "DELETE FROM ".$wpdb->postmeta." WHERE meta_key='_wc_dgallery_enable_gallery_thumb' " );
	}

	public static function add_google_fonts() {
		$caption_font = get_option( WOO_DYNAMIC_GALLERY_PREFIX.'caption_font' );

		$navbar_font = get_option( WOO_DYNAMIC_GALLERY_PREFIX.'navbar_font' );

		$google_fonts = array( $caption_font['face'], $navbar_font['face'] );
		$GLOBALS[WOO_DYNAMIC_GALLERY_PREFIX.'fonts_face']->generate_google_webfonts( $google_fonts );
	}

	public static function get_no_image_uri() {
		$no_image_uri = apply_filters( 'wc_dg_no_image_uri', WOO_DYNAMIC_GALLERY_JS_URL . '/mygallery/no-image.png' );

		return $no_image_uri;
	}

	public static function get_current_product_id( $product_id = 0 ) {
		if ( empty( $product_id ) ) {
	    	global $product;

	    	if ( $product && is_a( $product, 'WC_Product' ) ) {
	    		$product_id = $product->get_id();
	    	}
	    }

	    // Get current product ID from Query Loop block of WP Predictive Search
		if ( empty( $product_id ) ) {
			global $psobject;
			if ( $psobject ) {
				$product_id = $psobject->id;
			}
		}

	    if ( empty( $product_id ) && is_product() ) {
			global $post;
			if ( $post ) {
				$product_id = $post->ID;
			}
		}

		return absint( $product_id );
	}

	// Published products, or any product the user can read. A variation follows its product
	public static function can_view_product( $product_id ) {
		if ( 'product_variation' === get_post_type( $product_id ) ) {
			$product_id = wp_get_post_parent_id( $product_id );
		}
		if ( empty( $product_id ) || 'product' !== get_post_type( $product_id ) ) return false;

		if ( post_password_required( $product_id ) ) {
			return current_user_can( 'edit_post', $product_id );
		}

		return is_post_publicly_viewable( $product_id ) || current_user_can( 'read_post', $product_id );
	}

	public static function get_gallery_ids( $post_id = 0 ) {
		$a3_dynamic_gallery_db_version = get_option( 'a3_dynamic_gallery_db_version', '1.0.0' );
		if ( $post_id < 1 ) return array();

		$post_type = get_post_type( $post_id );
		if ( false === $post_type ) {
			return array();
		}

		if ( 'product' != $post_type ) {
			return array();
		}

		// Back Compatibility for DB version less than 2.1.0
		if ( version_compare( $a3_dynamic_gallery_db_version, '2.1.0', '<' ) ) {
			return self::get_gallery_ids_back_compatibility( $post_id );
		}

		$default_image_source = get_option( WOO_DYNAMIC_GALLERY_PREFIX.'image_source' );
		$image_source         = get_post_meta($post_id, '_wc_dgallery_image_source',true);
		if ( empty( $image_source ) ) {
			$image_source = $default_image_source;
		}
		if ( empty( $image_source ) ) {
			$image_source = 'wc_gallery' ;
		}

		$default_auto_feature_image = get_option( WOO_DYNAMIC_GALLERY_PREFIX.'auto_feature_image', 'yes' );
		$auto_feature_image = get_post_meta( $post_id, '_wc_dgallery_auto_feature_image', true );
		if ( $auto_feature_image == '' ) {
			$auto_feature_image = $default_auto_feature_image;
		}
		if ( $auto_feature_image == 1 || $auto_feature_image == 'yes' ) {
			$auto_feature_image = 'yes';
		}

		$have_featured_image = false;
		$dgallery_ids        = array();

		$featured_img_id = (int) get_post_meta( $post_id, '_thumbnail_id', true );
		if ( ! empty( $featured_img_id ) && $featured_img_id > 0 ) {
			$have_featured_image = true;
		}

		if ( 'attached' != $image_source ) {

			// Use the WooCommerce Default Gallery
			$dgallery_ids = get_post_meta( $post_id, '_product_image_gallery', true );
			if ( ! empty( $dgallery_ids ) && '' != trim( $dgallery_ids ) ) {
				$dgallery_ids = explode( ',', $dgallery_ids );
			}

			if ( is_array( $dgallery_ids ) && count( $dgallery_ids ) > 0 ) {

				foreach ( $dgallery_ids as $img_id ) {
					// Remove image id if it is not image
					if ( ! wp_attachment_is_image( $img_id ) ) {
						$dgallery_ids = array_diff( $dgallery_ids, array( $img_id ) );
					}
				}

			}

			if ( 'yes' == $auto_feature_image && $have_featured_image && is_array( $dgallery_ids ) && ! in_array( $featured_img_id, $dgallery_ids ) ) {
				$dgallery_ids = array_merge( array( $featured_img_id ), $dgallery_ids );
			} elseif( 'yes' == $auto_feature_image && $have_featured_image && empty( $dgallery_ids ) ) {
				$dgallery_ids = array( $featured_img_id );
			}

		} else {			

			if ( 'yes' == $auto_feature_image && $have_featured_image ) {
				$dgallery_ids[] = $featured_img_id;
			}

			$attached_images = (array) get_posts( array(
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'numberposts'    => -1,
				'post_status'    => null,
				'post_parent'    => $post_id,
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
				'exclude'        => array( $featured_img_id ),
			) );

			if ( is_array( $attached_images ) && count( $attached_images ) > 0 ) {
				foreach ( $attached_images as $item_thumb ) {
					$is_excluded   = get_post_meta( $item_thumb->ID, '_woocommerce_exclude_image', true );

					// Don't get if this image is excluded on main gallery
					if ( 1 == $is_excluded ) continue;

					$dgallery_ids[]    = $item_thumb->ID;
				}
			}

		}

		return $dgallery_ids;
	}

	public static function get_gallery_ids_back_compatibility( $post_id = 0 ) {

		if ( $post_id < 1 ) return array();

		$have_gallery_ids = false;

		// 1.6.1: a3 gallery custom field for Product support for sort and new UI uploader
		$dgallery_ids = get_post_meta( $post_id, '_a3_dgallery', true );
		if ( ! empty( $dgallery_ids ) && '' != trim( $dgallery_ids ) ) {
			$dgallery_ids = explode( ',', $dgallery_ids );
			if ( count( $dgallery_ids ) > 0 ) {
				$have_gallery_ids = true;
			}
		}

		// Use the WooCommerce Default Gallery if don't have a3 dynamic gallery
		if ( ! $have_gallery_ids ) {

			$dgallery_ids = get_post_meta( $post_id, '_product_image_gallery', true );
			if ( ! empty( $dgallery_ids ) && '' != trim( $dgallery_ids ) ) {
				$dgallery_ids = explode( ',', $dgallery_ids );

				if ( count( $dgallery_ids ) > 0 ) {
					$have_gallery_ids = true;
				}
			}

		}

		if ( $have_gallery_ids ) {

			foreach ( $dgallery_ids as $img_id ) {
				// Remove image id if it is not image
				if ( ! wp_attachment_is_image( $img_id ) ) {
					$dgallery_ids = array_diff( $dgallery_ids, array( $img_id ) );
				}
			}

			if ( count( $dgallery_ids ) > 0 ) {
				return $dgallery_ids;
			}

		}

		// set dgallery_ids to empty array if don't have gallery above
		$dgallery_ids = array();

		$featured_img_id = (int) get_post_meta( $post_id, '_thumbnail_id', true );
		if ( ! empty( $featured_img_id ) && $featured_img_id > 0 ) {
			$dgallery_ids[] = $featured_img_id;
		}

		$attached_images = (array) get_posts( array(
			'post_type'      => 'attachment',
			'post_mime_type' => 'image',
			'numberposts'    => -1,
			'post_status'    => null,
			'post_parent'    => $post_id,
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
			'exclude'        => array( $featured_img_id ),
		) );

		if ( is_array( $attached_images ) && count( $attached_images ) > 0 ) {
			foreach ( $attached_images as $item_thumb ) {
				$is_excluded   = get_post_meta( $item_thumb->ID, '_woocommerce_exclude_image', true );

				// Don't get if this image is excluded on main gallery
				if ( 1 == $is_excluded ) continue;

				$dgallery_ids[]    = $item_thumb->ID;
			}
		}

		return $dgallery_ids;
	}

	public static function filter_image_url( $image_url, $args = array(), $apply_href = false ) {
		$filter_list = array( 'post_thumbnail_html' );
		$filter_list = apply_filters( 'wc_dynamic_gallery_image_url_filter_list', $filter_list );

		if ( empty( $filter_list ) ) return $image_url;

		if ( $apply_href && stristr( $image_url, 'href' ) !== false ) {
			$image_url = str_replace( 'href', 'src', $image_url );
		} else {
			$apply_href = false;
		}

		foreach ( $filter_list as $filter_tag ) {
			$image_url = apply_filters( $filter_tag, $image_url, ...$args );
		}

		if ( $apply_href ) {
			$image_url = str_replace( 'src', 'href', $image_url );
		}

		return $image_url;
	}

	public static function a3_wp_admin() {
		wp_enqueue_style( 'a3rev-wp-admin-style', WOO_DYNAMIC_GALLERY_CSS_URL . '/a3_wp_admin.css' );
	}

	public static function plugin_extra_links($links, $plugin_name) {
		if ( $plugin_name != WOO_DYNAMIC_GALLERY_NAME) {
			return $links;
		}
		$links[] = '<a href="http://docs.a3rev.com/user-guides/woocommerce/woo-dynamic-gallery/" target="_blank">'.__('Documentation', 'woocommerce-dynamic-gallery' ).'</a>';
		$links[] = '<a href="http://wordpress.org/support/plugin/woocommerce-dynamic-gallery/" target="_blank">'.__('Support', 'woocommerce-dynamic-gallery' ).'</a>';
		return $links;
	}

	public static function settings_plugin_links($actions) {
		$actions = array_merge( array( 'settings' => '<a href="admin.php?page=woo-dynamic-gallery">' . __( 'Settings', 'woocommerce-dynamic-gallery' ) . '</a>' ), $actions );

		return $actions;
	}

	public static function plugin_extension_box( $boxes = array() ) {

		$support_box = '<a href="'.$GLOBALS[WOO_DYNAMIC_GALLERY_PREFIX.'admin_init']->support_url.'" target="_blank" alt="'.__('Go to Support Forum', 'woocommerce-dynamic-gallery' ).'"><img src="'.WOO_DYNAMIC_GALLERY_IMAGES_URL.'/go-to-support-forum.png" /></a>';

		$boxes[] = array(
			'content' => $support_box,
			'css' => 'border: none; padding: 0; background: none;'
		);

		$review_box = '<div style="margin-bottom: 5px; font-size: 12px;"><strong>' . __('Is this plugin is just what you needed? If so', 'woocommerce-dynamic-gallery' ) . '</strong></div>';
        $review_box .= '<a href="https://wordpress.org/support/view/plugin-reviews/woocommerce-dynamic-gallery#postform" target="_blank" alt="'.__('Submit Review for Plugin on WordPress', 'woocommerce-dynamic-gallery' ).'"><img src="'.WOO_DYNAMIC_GALLERY_IMAGES_URL.'/a-5-star-rating-would-be-appreciated.png" /></a>';

        $boxes[] = array(
            'content' => $review_box,
            'css' => 'border: none; padding: 0; background: none;'
        );

		$pro_box = '<a href="'.$GLOBALS[WOO_DYNAMIC_GALLERY_PREFIX.'admin_init']->pro_plugin_page_url.'" target="_blank" alt="'.__('Product Dynamic Gallery Pro', 'woocommerce-dynamic-gallery' ).'"><img src="'.WOO_DYNAMIC_GALLERY_IMAGES_URL.'/pro-version.jpg" /></a>';

		$boxes[] = array(
			'content' => $pro_box,
			'css' => 'border: none; padding: 0; background: none;'
		);

		$free_woocommerce_box = '<a href="https://profiles.wordpress.org/a3rev/#content-plugins" target="_blank" alt="'.__('Free WooCommerce Plugins', 'woocommerce-dynamic-gallery' ).'"><img src="'.WOO_DYNAMIC_GALLERY_IMAGES_URL.'/free-woocommerce-plugins.jpg" /></a>';

		$boxes[] = array(
			'content' => $free_woocommerce_box,
			'css' => 'border: none; padding: 0; background: none;'
		);

		$free_wordpress_box = '<a href="https://profiles.wordpress.org/a3rev/#content-plugins" target="_blank" alt="'.__('Free WordPress Plugins', 'woocommerce-dynamic-gallery' ).'"><img src="'.WOO_DYNAMIC_GALLERY_IMAGES_URL.'/free-wordpress-plugins.png" /></a>';

		$boxes[] = array(
			'content' => $free_wordpress_box,
			'css' => 'border: none; padding: 0; background: none;'
		);

		$connect_box = '<div style="margin-bottom: 5px;">' . __('Connect with us via','woocommerce-dynamic-gallery' ) . '</div>';
		$connect_box .= '<a href="https://www.facebook.com/a3rev" target="_blank" alt="'.__('a3rev Facebook', 'woocommerce-dynamic-gallery' ).'" style="margin-right: 5px;"><img src="'.WOO_DYNAMIC_GALLERY_IMAGES_URL.'/follow-facebook.png" /></a> ';
		$connect_box .= '<a href="https://twitter.com/a3rev" target="_blank" alt="'.__('a3rev Twitter', 'woocommerce-dynamic-gallery' ).'"><img src="'.WOO_DYNAMIC_GALLERY_IMAGES_URL.'/follow-twitter.png" /></a>';

		$boxes[] = array(
			'content' => $connect_box,
			'css' => 'border-color: #3a5795;'
		);

		return $boxes;
	}
}
