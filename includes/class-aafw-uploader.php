<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }

class AAFW_Uploader {
	private static $instance = null;
	public static function instance(){ return null === self::$instance ? self::$instance = new self() : self::$instance; }
	private function __construct(){
		add_action( 'wp_ajax_aafw_upload_file', array( $this, 'ajax_upload_file' ) );
		add_action( 'wp_ajax_nopriv_aafw_upload_file', array( $this, 'ajax_upload_file' ) );
		add_action( 'wp_ajax_aafw_remove_file', array( $this, 'ajax_remove_file' ) );
		add_action( 'wp_ajax_nopriv_aafw_remove_file', array( $this, 'ajax_remove_file' ) );
	}

	public function handle_files( $files, $context = 'product' ) {
		if ( empty( $files['name'] ) ) { return array(); }
		$normalized = $this->normalize_files( $files );
		$uploaded = array();
		$max_files = absint( aafw_get_option( 'max_files', 5 ) );
		$max_size = absint( aafw_get_option( 'max_file_size', 10 ) ) * MB_IN_BYTES;
		$allowed = aafw_parse_allowed_types();
		$upload_dir = wp_upload_dir();
		$target_dir = trailingslashit( $upload_dir['basedir'] ) . 'advanced-uploads-for-woocommerce/temp';
		wp_mkdir_p( $target_dir );
		$this->protect_upload_directory( trailingslashit( $upload_dir['basedir'] ) . 'advanced-uploads-for-woocommerce' );
		$this->protect_upload_directory( $target_dir );

		if ( count( $normalized ) > $max_files ) { wc_add_notice( sprintf( __( 'You can upload a maximum of %d files.', 'advanced-uploads-for-woocommerce' ), $max_files ), 'error' ); return array(); }

		foreach ( $normalized as $file ) {
			if ( UPLOAD_ERR_OK !== (int) $file['error'] ) { wc_add_notice( __( 'File upload failed. Please try again.', 'advanced-uploads-for-woocommerce' ), 'error' ); continue; }
			$original_name = sanitize_file_name( $file['name'] );
			$ext = strtolower( pathinfo( $original_name, PATHINFO_EXTENSION ) );
			if ( $this->is_dangerous_extension( $ext ) ) { wc_add_notice( sprintf( __( '%s is blocked for security reasons.', 'advanced-uploads-for-woocommerce' ), esc_html( $original_name ) ), 'error' ); continue; }
			if ( ! in_array( $ext, $allowed, true ) ) { wc_add_notice( sprintf( __( '%s is not an allowed file type.', 'advanced-uploads-for-woocommerce' ), esc_html( $original_name ) ), 'error' ); continue; }
			if ( (int) $file['size'] > $max_size ) { wc_add_notice( sprintf( __( '%s exceeds the maximum file size.', 'advanced-uploads-for-woocommerce' ), esc_html( $original_name ) ), 'error' ); continue; }
			if ( ! $this->validate_file_signature( $file['tmp_name'], $original_name, $ext ) ) { wc_add_notice( sprintf( __( '%s could not be validated securely.', 'advanced-uploads-for-woocommerce' ), esc_html( $original_name ) ), 'error' ); continue; }
			$base = wp_generate_password( 24, false, false ) . '.' . $ext;
			$filename = wp_unique_filename( $target_dir, $base );
			$path = trailingslashit( $target_dir ) . $filename;
			if ( move_uploaded_file( $file['tmp_name'], $path ) ) {
				@chmod( $path, 0644 );
				$uploaded[] = array( 'id' => wp_generate_uuid4(), 'name' => $original_name, 'file' => $filename, 'path' => $path, 'url' => trailingslashit( $upload_dir['baseurl'] ) . 'advanced-uploads-for-woocommerce/temp/' . rawurlencode( $filename ), 'size' => absint( $file['size'] ), 'type' => sanitize_mime_type( $this->get_real_mime_type( $path, $file['type'] ) ), 'context' => sanitize_key( $context ), 'status' => 'temporary', 'uploaded_at' => time(), 'session_hash' => $this->get_session_hash() );
			}
		}
		return $uploaded;
	}

	public function ajax_upload_file() {
		check_ajax_referer( 'aafw_upload_nonce', 'nonce' );
		if ( 'yes' !== aafw_get_option( 'enabled', 'yes' ) || 'yes' !== aafw_get_option( 'ajax_uploads', 'yes' ) ) {
			wp_send_json_error( array( 'message' => __( 'Uploads are disabled.', 'advanced-uploads-for-woocommerce' ) ), 403 );
		}
		if ( empty( $_FILES['file'] ) ) { wp_send_json_error( array( 'message' => __( 'No file was received.', 'advanced-uploads-for-woocommerce' ) ), 400 ); }
		$context = isset( $_POST['context'] ) ? sanitize_key( wp_unslash( $_POST['context'] ) ) : 'product';
		$files = $this->handle_files( $_FILES['file'], $context );
		if ( empty( $files ) ) { wp_send_json_error( array( 'message' => __( 'The file could not be uploaded. Please check type and size limits.', 'advanced-uploads-for-woocommerce' ) ), 400 ); }
		wp_send_json_success( $files[0] );
	}

	public function ajax_remove_file() {
		check_ajax_referer( 'aafw_upload_nonce', 'nonce' );
		$file = isset( $_POST['file'] ) ? wp_unslash( $_POST['file'] ) : '';
		$name = isset( $_POST['name'] ) ? sanitize_file_name( wp_unslash( $_POST['name'] ) ) : '';
		$path = $this->resolve_temp_path( $file );
		if ( ! $path ) { wp_send_json_success( array( 'removed' => false ) ); }
		// Only delete files that still live in temp storage. Ordered files should not be removed by customers.
		if ( file_exists( $path ) && is_file( $path ) ) { @unlink( $path ); }
		wp_send_json_success( array( 'removed' => true, 'name' => $name ) );
	}

	public function sanitize_uploaded_file_payload( $json ) {
		$decoded = json_decode( wp_unslash( $json ), true );
		if ( ! is_array( $decoded ) ) { return array(); }
		$clean = array();
		foreach ( $decoded as $file ) {
			$real = $this->resolve_temp_path( $file['file'] ?? ( $file['path'] ?? '' ) );
			if ( ! $real || ! file_exists( $real ) ) { continue; }
			$name = sanitize_file_name( $file['name'] ?? wp_basename( $real ) );
			$ext = strtolower( pathinfo( $name, PATHINFO_EXTENSION ) );
			if ( $this->is_dangerous_extension( $ext ) ) { continue; }
			$clean[] = array(
				'id' => sanitize_text_field( $file['id'] ?? wp_generate_uuid4() ),
				'name' => $name,
				'file' => sanitize_file_name( $file['file'] ?? basename( $real ) ),
				'path' => $real,
				'url' => $this->path_to_url( $real ),
				'size' => absint( $file['size'] ?? filesize( $real ) ),
				'type' => sanitize_mime_type( $file['type'] ?? $this->get_real_mime_type( $real, '' ) ),
				'context' => sanitize_key( $file['context'] ?? 'product' ),
				'status' => 'cart',
				'uploaded_at' => absint( $file['uploaded_at'] ?? time() ),
				'session_hash' => sanitize_text_field( $file['session_hash'] ?? $this->get_session_hash() ),
			);
		}
		return $clean;
	}

	public function resolve_temp_path( $file ) {
		$upload_dir = wp_upload_dir();
		$base = trailingslashit( realpath( trailingslashit( $upload_dir['basedir'] ) . 'advanced-uploads-for-woocommerce/temp' ) );
		if ( ! $base ) { return false; }
		$file = is_string( $file ) ? $file : '';
		$file = sanitize_file_name( wp_basename( $file ) );
		if ( '' === $file ) { return false; }
		$path = realpath( $base . $file );
		if ( ! $path || 0 !== strpos( $path, $base ) ) { return false; }
		return $path;
	}

	private function normalize_files( $files ) {
		$normalized = array();
		if ( is_array( $files['name'] ) ) {
			foreach ( $files['name'] as $i => $name ) { if ( '' !== $name ) { $normalized[] = array( 'name' => $name, 'type' => $files['type'][ $i ], 'tmp_name' => $files['tmp_name'][ $i ], 'error' => $files['error'][ $i ], 'size' => $files['size'][ $i ] ); } }
		} elseif ( '' !== $files['name'] ) { $normalized[] = $files; }
		return $normalized;
	}

	private function validate_file_signature( $tmp_name, $name, $ext ) {
		$check = wp_check_filetype_and_ext( $tmp_name, $name );
		if ( ! empty( $check['ext'] ) && ! empty( $check['type'] ) ) { return true; }
		// Design source files and archives can be hard for wp_check_filetype_and_ext to validate on some hosts.
		$soft_allowed = array( 'ai', 'eps', 'psd', 'zip' );
		if ( in_array( $ext, $soft_allowed, true ) ) { return $this->file_does_not_contain_php( $tmp_name ); }
		return false;
	}

	private function file_does_not_contain_php( $path ) {
		$sample = @file_get_contents( $path, false, null, 0, 4096 );
		if ( false === $sample ) { return false; }
		return ! preg_match( '/<\?(php|=)?|<script\b|eval\s*\(|base64_decode\s*\(/i', $sample );
	}

	private function is_dangerous_extension( $ext ) {
		$blocked = array( 'php','php3','php4','php5','php7','phtml','phar','js','mjs','html','htm','xhtml','svg','py','pl','cgi','exe','sh','bash','bat','cmd','com','scr','jar','jsp','asp','aspx','dll','so','bin' );
		return in_array( strtolower( $ext ), $blocked, true );
	}

	private function get_real_mime_type( $path, $fallback = '' ) {
		if ( function_exists( 'finfo_open' ) ) {
			$finfo = finfo_open( FILEINFO_MIME_TYPE );
			if ( $finfo ) { $mime = finfo_file( $finfo, $path ); finfo_close( $finfo ); if ( $mime ) { return $mime; } }
		}
		return $fallback;
	}

	private function path_to_url( $path ) {
		$upload_dir = wp_upload_dir();
		$basedir = trailingslashit( wp_normalize_path( $upload_dir['basedir'] ) );
		$baseurl = trailingslashit( $upload_dir['baseurl'] );
		$path = wp_normalize_path( $path );
		if ( 0 === strpos( $path, $basedir ) ) { return $baseurl . str_replace( '%2F', '/', rawurlencode( ltrim( substr( $path, strlen( $basedir ) ), '/' ) ) ); }
		return '';
	}

	private function get_session_hash() {
		if ( function_exists( 'WC' ) && WC()->session ) { return wp_hash( WC()->session->get_customer_id() ); }
		return wp_hash( wp_get_session_token() );
	}

	private function protect_upload_directory( $dir ) {
		wp_mkdir_p( $dir );
		$htaccess = trailingslashit( $dir ) . '.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			@file_put_contents( $htaccess, "Options -Indexes\n<FilesMatch \"\\.(php|php[0-9]|phtml|phar|pl|py|cgi|asp|aspx|jsp|sh|bash)$\">\nRequire all denied\n</FilesMatch>\n<IfModule mod_php.c>\nphp_flag engine off\n</IfModule>\n" );
		}
		$index = trailingslashit( $dir ) . 'index.html';
		if ( ! file_exists( $index ) ) { @file_put_contents( $index, '' ); }
	}
}
