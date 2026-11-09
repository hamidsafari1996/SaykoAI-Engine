<?php
/**
 * Import demo WXR content via SSE.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SaykoAI_Starter_Content_Installer {

	private $content_started_at = 0;

	public static function handle_import() {
		$installer = new self();
		$installer->import();
	}

	public function import() {
		try {
			$this->run_import();
		} catch ( Throwable $exception ) {
			if ( ! headers_sent() ) {
				$this->setup_sse_headers();
			}
			$this->send_sse_error( $exception->getMessage() );
		}
	}

	private function run_import() {
		$accept_header = isset( $_SERVER['HTTP_ACCEPT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT'] ) ) : '';

		if ( strpos( $accept_header, 'text/event-stream' ) === false ) {
			wp_send_json_error( array( 'message' => __( 'Invalid request. SSE Accept header required.', 'saykoai-companion' ) ) );
		}

		$this->setup_sse_headers();

		add_filter( 'option_uploads_use_yearmonth_folders', '__return_true', 100 );

		$this->remove_conflicting_import_filters();
		$this->register_import_tracking_filters();
		$this->register_media_download_filters();

		$demo = SaykoAI_Starter_Demo_Session::get_installing_demo();

		if ( empty( $demo['demo']['content'] ) ) {
			$this->send_sse_error( __( 'No demo content found. Try installing the package again.', 'saykoai-companion' ) );
		}

		$demo_content = $demo['demo']['content'];

		require_once saykoai_companion_admin_path( 'starter-sites/import/class-wp-importer.php' );

		$wp_import              = new SaykoAI_WP_Import();
		$wp_import->silent_mode = true;

		if ( ! empty( $demo['site_url'] ) ) {
			$wp_import->source_site_url = $demo['site_url'];
		} elseif ( ! empty( $demo['demo']['site_url'] ) ) {
			$wp_import->source_site_url = $demo['demo']['site_url'];
		}

		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
		$GLOBALS['wp_import'] = $wp_import;

		$import_data = $wp_import->parse( $demo_content );

		if ( is_wp_error( $import_data ) ) {
			$this->send_sse_error( $import_data->get_error_message() );
		}

		$wp_import->get_authors_from_import( $import_data );
		unset( $import_data );

		$author_in = array();

		foreach ( $wp_import->authors as $wxr_author ) {
			$author_in[] = $wxr_author['author_login'];
		}

		wp_cache_flush();
		wp_suspend_cache_invalidation( true );

		$wp_import->fetch_attachments = true;

		$_GET['import']             = 'wordpress';
		$_GET['step']               = 2;
		$_POST['imported_authors']  = $author_in;
		$_POST['user_map']          = array_fill( 0, count( $author_in ), get_current_user_id() );
		$_POST['fetch_attachments'] = $wp_import->fetch_attachments;

		$is_first_import_request = true;
		$raw_body                = file_get_contents( 'php://input' );
		$body                    = $this->sanitize_resume_payload( $raw_body );

		if ( ! empty( $body['importer_data'] ) ) {
			$is_first_import_request = false;
			$importer_data           = $body['importer_data'];

			$wp_import->processed_authors    = $importer_data['processed_authors'];
			$wp_import->author_mapping       = $importer_data['author_mapping'];
			$wp_import->processed_terms      = $importer_data['processed_terms'];
			$wp_import->processed_posts      = $importer_data['processed_posts'];
			$wp_import->post_orphans         = $importer_data['post_orphans'];
			$wp_import->processed_menu_items = $importer_data['processed_menu_items'];
			$wp_import->menu_item_orphans    = $importer_data['menu_item_orphans'];
			$wp_import->missing_menu_items   = $importer_data['missing_menu_items'];
			$wp_import->url_remap            = $importer_data['url_remap'];
			$wp_import->featured_images      = $importer_data['featured_images'];
		}

		$this->content_started_at = microtime( true );
		$content_import_timeout   = isset( $body['duration'] ) ? absint( $body['duration'] ) : 600;

		if ( 0 === $content_import_timeout ) {
			$content_import_timeout = 600;
		}

		add_filter(
			'wp_import_post_data_raw',
			function ( $post ) use ( $wp_import, $content_import_timeout ) {
				$time = microtime( true ) - $this->content_started_at;

				$this->send_sse_status(
					sprintf(
						/* translators: 1: post type, 2: post title */
						__( 'Importing %1$s: %2$s', 'saykoai-companion' ),
						sanitize_key( $post['post_type'] ),
						sanitize_text_field( $post['post_title'] )
					)
				);

				if ( $time > $content_import_timeout ) {
					wp_suspend_cache_invalidation( false );

					$this->send_sse_complete(
						array(
							'status'        => 'content_import_timeout_reached',
							'importer_data' => $this->get_importer_state( $wp_import ),
						)
					);
				}

				return $post;
			}
		);

		ob_start();

		try {
			if ( $is_first_import_request ) {
				$wp_import->import( $demo_content );
			} else {
				$wp_import->import_partial( $demo_content );
			}
		} catch ( Throwable $exception ) {
			ob_end_clean();
			wp_suspend_cache_invalidation( false );
			$this->send_sse_error( $exception->getMessage() );
		}

		ob_end_clean();
		wp_suspend_cache_invalidation( false );

		update_option(
			SaykoAI_Starter_Demo_Session::OPTION_LAST,
			array(
				'processed_posts' => $wp_import->processed_posts,
				'processed_terms' => $wp_import->processed_terms,
				'site_url'        => isset( $demo['site_url'] ) ? $demo['site_url'] : '',
			)
		);

		$this->send_sse_complete(
			array(
				'status'          => 'complete',
				'processed_posts' => $wp_import->processed_posts,
				'processed_terms' => $wp_import->processed_terms,
			)
		);
	}

	private function remove_conflicting_import_filters() {
		if ( class_exists( 'Astra_Sites' ) ) {
			$astra_sites_instance = Astra_Sites::get_instance();
			remove_filter( 'wp_import_post_data_processed', array( $astra_sites_instance, 'wp_slash_after_xml_import' ), 99 );
		}

		if ( class_exists( 'Elementor\Compatibility' ) ) {
			remove_filter( 'wp_import_post_meta', array( 'Elementor\Compatibility', 'on_wp_import_post_meta' ) );
		}
	}

	private function register_import_tracking_filters() {
		add_filter(
			'wp_import_post_meta',
			function ( $meta ) {
				foreach ( $meta as &$m ) {
					if ( '_elementor_data' === $m['key'] ) {
						$m['value'] = wp_slash( $m['value'] );
						break;
					}
				}
				return $meta;
			},
			10,
			1
		);

		add_action(
			'saykoai_starter_wp_import_insert_term',
			function ( $term_id ) {
				update_term_meta( $term_id, 'saykoai_starter_imported_term', true );
			}
		);

		add_action(
			'wp_import_insert_term',
			function ( $t ) {
				update_term_meta( $t['term_id'], 'saykoai_starter_imported_term', true );
			}
		);

		add_filter(
			'wp_import_post_meta',
			function ( $meta, $post_id ) {
				update_post_meta( $post_id, 'saykoai_starter_imported_post', true );
				return $meta;
			},
			10,
			2
		);

		add_action(
			'saykoai_starter_attachment_downloaded',
			function ( $filename ) {
				$this->send_sse_status(
					sprintf(
						/* translators: %s: file name */
						__( 'Downloaded image: %s', 'saykoai-companion' ),
						sanitize_file_name( $filename )
					)
				);
			}
		);

		add_action(
			'saykoai_starter_attachment_failed',
			function ( $filename, $error_message ) {
				$this->send_sse_status(
					sprintf(
						/* translators: 1: file name, 2: error message */
						__( 'Failed: %1$s (%2$s)', 'saykoai-companion' ),
						sanitize_file_name( $filename ),
						sanitize_text_field( $error_message )
					)
				);
			},
			10,
			2
		);
	}

	private function register_media_download_filters() {
		add_filter( 'http_request_host_is_external', '__return_true', 999 );
		add_filter( 'http_request_reject_unsafe_urls', '__return_false', 999 );
		add_filter( 'https_ssl_verify', '__return_false', 999 );
		add_filter(
			'http_request_timeout',
			function () {
				return 300;
			},
			999
		);
	}

	private function get_importer_state( $wp_import ) {
		return array(
			'processed_authors'    => $wp_import->processed_authors,
			'author_mapping'       => $wp_import->author_mapping,
			'processed_terms'      => $wp_import->processed_terms,
			'processed_posts'      => $wp_import->processed_posts,
			'post_orphans'         => $wp_import->post_orphans,
			'processed_menu_items' => $wp_import->processed_menu_items,
			'menu_item_orphans'    => $wp_import->menu_item_orphans,
			'missing_menu_items'   => $wp_import->missing_menu_items,
			'url_remap'            => $wp_import->url_remap,
			'featured_images'      => $wp_import->featured_images,
		);
	}

	/**
	 * Decode and sanitize the SSE resume payload from php://input.
	 *
	 * @param mixed $raw_body Raw request body.
	 * @return array{importer_data?: array<string, mixed>, duration?: int}
	 */
	private function sanitize_resume_payload( $raw_body ) {
		if ( ! is_string( $raw_body ) || '' === $raw_body ) {
			return array();
		}

		$decoded = json_decode( $raw_body, true );

		if ( ! is_array( $decoded ) ) {
			return array();
		}

		$payload = array();

		if ( isset( $decoded['duration'] ) ) {
			$payload['duration'] = absint( $decoded['duration'] );
		}

		if ( isset( $decoded['importer_data'] ) && is_array( $decoded['importer_data'] ) ) {
			$payload['importer_data'] = $this->sanitize_importer_resume_data( $decoded['importer_data'] );
		}

		return $payload;
	}

	/**
	 * Keep only expected importer resume keys with sanitized values.
	 *
	 * @param array<string, mixed> $data Raw importer state.
	 * @return array<string, mixed>
	 */
	private function sanitize_importer_resume_data( $data ) {
		$int_maps = array(
			'processed_authors',
			'processed_terms',
			'processed_posts',
			'post_orphans',
			'processed_menu_items',
			'menu_item_orphans',
			'featured_images',
		);

		$sanitized = array();

		foreach ( $int_maps as $key ) {
			$sanitized[ $key ] = $this->sanitize_int_map( isset( $data[ $key ] ) ? $data[ $key ] : array() );
		}

		$sanitized['author_mapping']     = $this->sanitize_author_mapping( isset( $data['author_mapping'] ) ? $data['author_mapping'] : array() );
		$sanitized['url_remap']          = $this->sanitize_url_map( isset( $data['url_remap'] ) ? $data['url_remap'] : array() );
		$sanitized['missing_menu_items'] = $this->sanitize_missing_menu_items( isset( $data['missing_menu_items'] ) ? $data['missing_menu_items'] : array() );

		return $sanitized;
	}

	/**
	 * @param mixed $map Raw map.
	 * @return array<int, int>
	 */
	private function sanitize_int_map( $map ) {
		if ( ! is_array( $map ) ) {
			return array();
		}

		$out = array();

		foreach ( $map as $key => $value ) {
			$out[ absint( $key ) ] = absint( $value );
		}

		return $out;
	}

	/**
	 * @param mixed $map Raw author mapping.
	 * @return array<string, int>
	 */
	private function sanitize_author_mapping( $map ) {
		if ( ! is_array( $map ) ) {
			return array();
		}

		$out = array();

		foreach ( $map as $login => $user_id ) {
			$login = sanitize_user( (string) $login, true );

			if ( '' === $login ) {
				continue;
			}

			$out[ $login ] = absint( $user_id );
		}

		return $out;
	}

	/**
	 * @param mixed $map Raw URL remap.
	 * @return array<string, string>
	 */
	private function sanitize_url_map( $map ) {
		if ( ! is_array( $map ) ) {
			return array();
		}

		$out = array();

		foreach ( $map as $from => $to ) {
			$from_url = esc_url_raw( (string) $from );
			$to_url   = esc_url_raw( (string) $to );

			if ( $from_url && $to_url ) {
				$out[ $from_url ] = $to_url;
			}
		}

		return $out;
	}

	/**
	 * @param mixed $items Raw missing menu items.
	 * @return array<int, array<string, mixed>>
	 */
	private function sanitize_missing_menu_items( $items ) {
		if ( ! is_array( $items ) ) {
			return array();
		}

		$out = array();

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}

			$clean = array();

			foreach ( $item as $key => $value ) {
				$key = sanitize_key( (string) $key );

				if ( '' === $key ) {
					continue;
				}

				if ( is_int( $value ) || is_float( $value ) || ( is_string( $value ) && is_numeric( $value ) ) ) {
					$clean[ $key ] = absint( $value );
				} elseif ( is_string( $value ) ) {
					$clean[ $key ] = sanitize_text_field( $value );
				}
			}

			if ( ! empty( $clean ) ) {
				$out[] = $clean;
			}
		}

		return $out;
	}

	private function setup_sse_headers() {
		while ( ob_get_level() ) {
			ob_end_clean();
		}

		header( 'Content-Type: text/event-stream' );
		header( 'Cache-Control: no-cache' );
		header( 'Connection: keep-alive' );
		header( 'X-Accel-Buffering: no' );

		// phpcs:ignore Squiz.PHP.DiscouragedFunctions.Discouraged
		set_time_limit( 0 );

		$this->send_sse_event( 'connected', array( 'message' => 'SSE connection established' ) );
	}

	private function send_sse_event( $event, $data ) {
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo "event: {$event}\n";
		echo 'data: ' . wp_json_encode( $data ) . "\n\n";

		if ( ob_get_level() ) {
			ob_flush();
		}
		flush();
	}

	private function send_sse_status( $message ) {
		$this->send_sse_event( 'status', array( 'message' => $message ) );
	}

	private function send_sse_complete( $data ) {
		$this->send_sse_event( 'complete', $data );
		exit;
	}

	private function send_sse_error( $message ) {
		$this->send_sse_event( 'error', array( 'message' => $message ) );
		exit;
	}
}