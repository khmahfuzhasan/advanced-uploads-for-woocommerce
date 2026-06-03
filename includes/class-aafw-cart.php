<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class AAFW_Cart {
	private static $instance = null;
	public static function instance(){ return null === self::$instance ? self::$instance = new self() : self::$instance; }
	private function __construct(){
		add_filter( 'woocommerce_add_to_cart_validation', array( $this, 'validate_product_upload' ), 10, 3 );
		add_filter( 'woocommerce_add_cart_item_data', array( $this, 'add_cart_item_data' ), 10, 3 );
		add_filter( 'woocommerce_get_cart_item_from_session', array( $this, 'restore_cart_item_from_session' ), 10, 2 );
		// Avoid duplicate output in themes like Porto by defaulting to our polished inline renderer.
		// Developers can opt back into WooCommerce meta rendering with: add_filter( 'aafw_use_woocommerce_item_meta_display', '__return_true' );
		if ( apply_filters( 'aafw_use_woocommerce_item_meta_display', false ) ) {
			add_filter( 'woocommerce_get_item_data', array( $this, 'display_cart_item_data' ), 10, 2 );
		}
		add_action( 'woocommerce_after_cart_item_name', array( $this, 'fallback_cart_display' ), 20, 2 );
		add_filter( 'woocommerce_cart_item_name', array( $this, 'append_checkout_display_to_name' ), 20, 3 );
		add_action( 'wp_ajax_aafw_remove_cart_file', array( $this, 'ajax_remove_cart_file' ) );
		add_action( 'wp_ajax_nopriv_aafw_remove_cart_file', array( $this, 'ajax_remove_cart_file' ) );
	}

	public function validate_product_upload( $passed, $product_id, $quantity ){
		if ( 'yes' === aafw_get_option( 'required_upload', 'no' ) && empty( $_FILES['aafw_uploads_product']['name'][0] ) && empty( $_POST['aafw_uploaded_files_product'] ) ) {
			wc_add_notice( __( 'Please upload the required file before adding this product to cart.', 'advanced-uploads-for-woocommerce' ), 'error' );
			return false;
		}
		return $passed;
	}

	public function add_cart_item_data( $cart_item_data, $product_id, $variation_id ){
		$files = array();
		if ( ! empty( $_POST['aafw_uploaded_files_product'] ) && 'yes' === aafw_get_option( 'ajax_uploads', 'yes' ) ) {
			$files = AAFW_Uploader::instance()->sanitize_uploaded_file_payload( $_POST['aafw_uploaded_files_product'] );
		} elseif ( ! empty( $_FILES['aafw_uploads_product']['name'][0] ) ) {
			$files = AAFW_Uploader::instance()->handle_files( $_FILES['aafw_uploads_product'], 'product' );
		}
		if ( ! empty( $files ) ) {
			$cart_item_data['_aafw_uploaded_files'] = $files;
			$cart_item_data['aafw_unique'] = md5( wp_json_encode( wp_list_pluck( $files, 'id' ) ) . microtime() . wp_rand() );
		}
		return $cart_item_data;
	}

	public function restore_cart_item_from_session( $cart_item, $values ){
		if ( isset( $values['_aafw_uploaded_files'] ) && is_array( $values['_aafw_uploaded_files'] ) ) {
			$cart_item['_aafw_uploaded_files'] = $values['_aafw_uploaded_files'];
		}
		if ( isset( $values['aafw_unique'] ) ) {
			$cart_item['aafw_unique'] = $values['aafw_unique'];
		}
		return $cart_item;
	}

	public function display_cart_item_data( $item_data, $cart_item ){
		if ( 'yes' !== aafw_get_option( 'show_in_cart', 'yes' ) && ! is_checkout() ) { return $item_data; }
		if ( 'yes' !== aafw_get_option( 'show_in_checkout', 'yes' ) && is_checkout() ) { return $item_data; }
		if ( empty( $cart_item['_aafw_uploaded_files'] ) || ! is_array( $cart_item['_aafw_uploaded_files'] ) ) { return $item_data; }

		$item_data[] = array(
			'key'     => aafw_get_option( 'uploaded_files_label', __( 'Uploaded Files', 'advanced-uploads-for-woocommerce' ) ),
			'value'   => '',
			'display' => $this->render_uploaded_files( $cart_item['_aafw_uploaded_files'] ),
		);
		return $item_data;
	}


	public function fallback_cart_display( $cart_item, $cart_item_key ){
		if ( 'yes' !== aafw_get_option( 'show_in_cart', 'yes' ) || empty( $cart_item['_aafw_uploaded_files'] ) || ! is_array( $cart_item['_aafw_uploaded_files'] ) ) { return; }
		echo wp_kses_post( $this->render_uploaded_files_card( $cart_item['_aafw_uploaded_files'], 'cart', $cart_item_key ) );
	}

	public function append_checkout_display_to_name( $product_name, $cart_item, $cart_item_key ){
		if ( ! is_checkout() || is_order_received_page() ) { return $product_name; }
		if ( 'yes' !== aafw_get_option( 'show_in_checkout', 'yes' ) || empty( $cart_item['_aafw_uploaded_files'] ) || ! is_array( $cart_item['_aafw_uploaded_files'] ) ) { return $product_name; }
		return $product_name . wp_kses_post( $this->render_uploaded_files_card( $cart_item['_aafw_uploaded_files'], 'checkout', $cart_item_key ) );
	}

	private function render_uploaded_files( $files ){
		return $this->render_uploaded_files_list( $files );
	}

	private function render_uploaded_files_card( $files, $context = 'cart', $cart_item_key = '' ){
		$label = aafw_get_option( 'uploaded_files_label', __( 'Uploaded Files', 'advanced-uploads-for-woocommerce' ) );
		$count = is_array( $files ) ? count( $files ) : 0;
		$html  = '<div class="aafw-upload-summary aafw-upload-summary-' . esc_attr( $context ) . '">';
		$html .= '<div class="aafw-upload-summary-head"><span class="aafw-upload-summary-icon" aria-hidden="true">📎</span><span class="aafw-upload-summary-title">' . esc_html( $label ) . '</span><span class="aafw-upload-summary-count">' . esc_html( sprintf( _n( '%d file', '%d files', $count, 'advanced-uploads-for-woocommerce' ), $count ) ) . '</span></div>';
		$html .= $this->render_uploaded_files_list( $files, $cart_item_key, $context );
		$html .= '</div>';
		return $html;
	}

	private function render_uploaded_files_list( $files, $cart_item_key = '', $context = 'cart' ){
		$html = '<div class="aafw-cart-files" role="list">';
		foreach ( $files as $file ) {
			$name = isset( $file['name'] ) ? $file['name'] : '';
			$url  = isset( $file['url'] ) ? $file['url'] : '';
			$type = isset( $file['type'] ) ? $file['type'] : '';
			$is_image = ( 0 === strpos( $type, 'image/' ) ) || preg_match( '/\.(jpg|jpeg|png|gif|webp)$/i', $name );
			$title = $this->format_display_file_name( $name );
			$html .= '<div class="aafw-cart-file" role="listitem">';
			if ( $url ) {
				$lightbox = $is_image ? ' data-aafw-lightbox="1"' : '';
				$html .= '<a href="' . esc_url( $url ) . '" class="aafw-cart-preview"' . $lightbox . ' target="_blank" rel="noopener" aria-label="' . esc_attr( sprintf( __( 'Preview %s', 'advanced-uploads-for-woocommerce' ), $name ) ) . '">';
				if ( $is_image ) {
					$html .= '<img src="' . esc_url( $url ) . '" alt="' . esc_attr( $name ) . '" />';
				} else {
					$html .= '<span class="aafw-file-icon" aria-hidden="true">📄</span>';
				}
				$html .= '<span class="aafw-file-tooltip">' . esc_html( $title ) . '</span></a>';
			} else {
				$html .= '<span class="aafw-cart-preview"><span class="aafw-file-icon" aria-hidden="true">📄</span><span class="aafw-file-tooltip">' . esc_html( $title ) . '</span></span>';
			}
			if ( in_array( $context, array( 'cart', 'checkout' ), true ) && $cart_item_key ) {
				$html .= '<button type="button" class="aafw-cart-remove" data-cart-key="' . esc_attr( $cart_item_key ) . '" data-file-id="' . esc_attr( $file['id'] ?? '' ) . '" data-file="' . esc_attr( $file['file'] ?? '' ) . '" aria-label="' . esc_attr__( 'Remove attachment', 'advanced-uploads-for-woocommerce' ) . '">×</button>';
			}
			$html .= '</div>';
		}
		$html .= '</div>';
		return $html;
	}

	public function ajax_remove_cart_file(){
		check_ajax_referer( 'aafw_upload_nonce', 'nonce' );
		if ( ! function_exists( 'WC' ) || ! WC()->cart ) { wp_send_json_error( array( 'message' => __( 'Cart is unavailable.', 'advanced-uploads-for-woocommerce' ) ), 400 ); }
		$cart_key = isset( $_POST['cart_key'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_key'] ) ) : '';
		$file_id  = isset( $_POST['file_id'] ) ? sanitize_text_field( wp_unslash( $_POST['file_id'] ) ) : '';
		$file_name = isset( $_POST['file'] ) ? sanitize_file_name( wp_unslash( $_POST['file'] ) ) : '';
		$cart = WC()->cart->get_cart();
		if ( empty( $cart_key ) || empty( $cart[ $cart_key ]['_aafw_uploaded_files'] ) ) { wp_send_json_error( array( 'message' => __( 'Attachment was not found.', 'advanced-uploads-for-woocommerce' ) ), 404 ); }
		$files = $cart[ $cart_key ]['_aafw_uploaded_files'];
		$kept = array();
		$removed = null;
		foreach ( $files as $file ) {
			$matches_id = $file_id && isset( $file['id'] ) && hash_equals( (string) $file['id'], (string) $file_id );
			$matches_file = $file_name && isset( $file['file'] ) && hash_equals( (string) $file['file'], (string) $file_name );
			if ( ! $removed && ( $matches_id || $matches_file ) ) { $removed = $file; continue; }
			$kept[] = $file;
		}
		WC()->cart->cart_contents[ $cart_key ]['_aafw_uploaded_files'] = $kept;
		WC()->cart->set_session();
		if ( $removed && ! empty( $removed['file'] ) ) {
			$path = AAFW_Uploader::instance()->resolve_temp_path( $removed['file'] );
			if ( $path && file_exists( $path ) ) { @unlink( $path ); }
		}
		wp_send_json_success( array( 'removed' => true, 'remaining' => count( $kept ) ) );
	}

	private function format_display_file_name( $name ){
		$name = sanitize_text_field( wp_basename( $name ) );
		$name = preg_replace( '/[-_]+/', ' ', $name );
		$ext  = pathinfo( $name, PATHINFO_EXTENSION );
		$base = $ext ? preg_replace( '/\.' . preg_quote( $ext, '/' ) . '$/i', '', $name ) : $name;
		$base = trim( $base );
		if ( function_exists( 'mb_strlen' ) && mb_strlen( $base ) > 34 ) {
			$base = mb_substr( $base, 0, 31 ) . '...';
		} elseif ( strlen( $base ) > 34 ) {
			$base = substr( $base, 0, 31 ) . '...';
		}
		return $ext ? $base . '.' . strtolower( $ext ) : $base;
	}
}
