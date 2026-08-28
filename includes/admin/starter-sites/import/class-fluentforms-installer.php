<?php
/**
 * Imports Fluent Forms from a starter demo package and remaps form IDs.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SaykoAI_Starter_FluentForms_Installer {

	public static function handle_import() {
		$demo  = SaykoAI_Starter_Demo_Session::get_installing_demo();
		$forms = self::get_forms_from_demo( $demo );

		// ====================================================================
		// SAYKOAI-DIAGNOSTIC (temporary - remove once fluentforms issue fixed)
		// Confirms whether fluentforms data survived through session
		// storage/retrieval by the time this import step runs.
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( sprintf(
			'SAYKOAI-DIAGNOSTIC fluentforms import: session demo.fluentforms present=%s, count=%d, session keys=%s, fluentform_available=%s',
			isset( $demo['demo']['fluentforms'] ) ? 'yes' : 'no',
			is_array( $forms ) ? count( $forms ) : -1,
			implode( ',', array_keys( $demo ) ),
			self::is_fluentform_available() ? 'yes' : 'no'
		) );
		// ====================================================================

		if ( empty( $forms ) ) {
			wp_send_json_success(
				array(
					'imported' => 0,
					'message'  => __( 'No Fluent Forms data in this demo.', 'saykoai-companion' ),
				)
			);
		}

		if ( ! self::is_fluentform_available() ) {
			wp_send_json_error(
				array(
					'message' => __( 'Fluent Forms must be installed and active to import forms from this demo.', 'saykoai-companion' ),
				)
			);
		}

		$id_map = self::import_forms( $forms );

		// ====================================================================
		// SAYKOAI-DIAGNOSTIC (temporary - remove once fluentforms issue fixed)
		// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		error_log( sprintf(
			'SAYKOAI-DIAGNOSTIC fluentforms import_forms result: is_wp_error=%s, %s',
			is_wp_error( $id_map ) ? 'yes' : 'no',
			is_wp_error( $id_map ) ? $id_map->get_error_message() : ( 'id_map=' . wp_json_encode( $id_map ) )
		) );
		// ====================================================================

		if ( is_wp_error( $id_map ) ) {
			wp_send_json_error( array( 'message' => $id_map->get_error_message() ) );
		}

		self::remap_form_ids( $id_map );

		wp_send_json_success(
			array(
				'imported' => count( $id_map ),
				'message'  => sprintf(
					/* translators: %d: number of imported forms */
					_n( '%d Fluent Form imported.', '%d Fluent Forms imported.', count( $id_map ), 'saykoai-companion' ),
					count( $id_map )
				),
			)
		);
	}

	public static function is_fluentform_available() {
		return defined( 'FLUENTFORM' ) && function_exists( 'wpFluent' );
	}

	/**
	 * @param array<string, mixed> $session Demo session data.
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_forms_from_demo( array $session ) {
		$demo = isset( $session['demo'] ) && is_array( $session['demo'] ) ? $session['demo'] : array();

		if ( ! empty( $demo['fluentforms'] ) && is_array( $demo['fluentforms'] ) ) {
			return $demo['fluentforms'];
		}

		if (
			! empty( $session['fluentforms_file'] )
			&& is_string( $session['fluentforms_file'] )
			&& file_exists( $session['fluentforms_file'] )
		) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$raw = file_get_contents( $session['fluentforms_file'] );

			if ( false !== $raw ) {
				$forms = json_decode( $raw, true );

				if ( JSON_ERROR_NONE === json_last_error() && is_array( $forms ) ) {
					return $forms;
				}
			}
		}

		return array();
	}

	/**
	 * @param array<int, array<string, mixed>> $forms Exported forms.
	 * @return array<int, int>|WP_Error
	 */
	public static function import_forms( array $forms ) {
		$id_map = array();

		foreach ( $forms as $form_item ) {
			if ( ! is_array( $form_item ) ) {
				continue;
			}

			$old_id = isset( $form_item['id'] ) ? (int) $form_item['id'] : 0;
			$result = self::import_single_form( $form_item );

			if ( is_wp_error( $result ) ) {
				return $result;
			}

			if ( $old_id && $result ) {
				$id_map[ $old_id ] = (int) $result;
			}
		}

		return $id_map;
	}

	/**
	 * @param array<string, mixed> $form_item Exported form payload.
	 * @return int|WP_Error
	 */
	private static function import_single_form( array $form_item ) {
		$form_fields = wp_json_encode( array() );

		if ( ! empty( $form_item['form'] ) ) {
			$form_fields = wp_json_encode( $form_item['form'] );
		} elseif ( isset( $form_item['form_fields'] ) ) {
			$form_fields = is_string( $form_item['form_fields'] )
				? $form_item['form_fields']
				: wp_json_encode( $form_item['form_fields'] );
		} else {
			return new WP_Error(
				'invalid_fluentform',
				__( 'A Fluent Forms export entry is missing form fields.', 'saykoai-companion' )
			);
		}

		$title = isset( $form_item['title'] ) ? sanitize_text_field( $form_item['title'] ) : '';

		$form = array(
			'title'       => $title ? $title : __( 'Blank Form', 'saykoai-companion' ),
			'form_fields' => $form_fields,
			'status'      => sanitize_text_field( $form_item['status'] ?? 'published' ),
			'has_payment' => sanitize_text_field( $form_item['has_payment'] ?? 0 ),
			'type'        => sanitize_text_field( $form_item['type'] ?? 'form' ),
			'created_by'  => get_current_user_id(),
		);

		if ( ! empty( $form_item['conditions'] ) ) {
			$form['conditions'] = $form_item['conditions'];
		}

		if ( isset( $form_item['appearance_settings'] ) ) {
			$form['appearance_settings'] = $form_item['appearance_settings'];
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$form_id = (int) wpFluent()->table( 'fluentform_forms' )->insertGetId( $form );

		if ( ! $form_id ) {
			return new WP_Error(
				'fluentform_import_failed',
				__( 'Could not import a Fluent Form.', 'saykoai-companion' )
			);
		}

		if ( ! empty( $form_item['metas'] ) && is_array( $form_item['metas'] ) ) {
			foreach ( $form_item['metas'] as $meta_data ) {
				if ( ! is_array( $meta_data ) || empty( $meta_data['meta_key'] ) ) {
					continue;
				}
				// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Fluent Forms table uses its own indexing; meta_key lookup is unavoidable for form meta import.
				$meta_key   = sanitize_text_field( $meta_data['meta_key'] );
				$meta_value = $meta_data['value'] ?? '';

				if ( 'ffc_form_settings_generated_css' === $meta_key || 'ffc_form_settings_meta' === $meta_key ) {
					$source_id = isset( $form_item['id'] ) ? (int) $form_item['id'] : 0;

					if ( $source_id && is_string( $meta_value ) ) {
						$meta_value = str_replace( 'ff_conv_app_' . $source_id, 'ff_conv_app_' . $form_id, $meta_value );
					}
				}

				$meta_value = self::sanitize_imported_meta_value( $meta_key, $meta_value );

				wpFluent()->table( 'fluentform_form_meta' )->insert(
					array(
						'form_id'  => $form_id,
						// phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- Fluent Forms table uses its own indexing; meta_key lookup is unavoidable for form meta import.
						'meta_key' => $meta_key,
						'value'    => $meta_value,
					)
				);
			}
		}
		// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Third-party Fluent Forms hook; not owned by this plugin.
		do_action( 'fluentform/form_imported', $form_id );

		return $form_id;
	}

	/**
	 * @param string $meta_key Meta key.
	 * @param mixed  $meta_value Meta value.
	 * @return mixed
	 */
	private static function sanitize_imported_meta_value( $meta_key, $meta_value ) {
		if ( class_exists( '\FluentForm\App\Services\Transfer\TransferService' ) ) {
			return \FluentForm\App\Services\Transfer\TransferService::sanitizeImportedMetaValue( $meta_key, $meta_value );
		}

		return is_string( $meta_value ) ? wp_kses_post( $meta_value ) : $meta_value;
	}

	/**
	 * @param array<int, int> $id_map Old form ID to new form ID map.
	 */
	public static function remap_form_ids( array $id_map ) {
		if ( empty( $id_map ) ) {
			return;
		}

		global $wpdb;

		uksort(
			$id_map,
			function ( $a, $b ) {
				$len = strlen( (string) $b ) <=> strlen( (string) $a );
				return 0 !== $len ? $len : ( (int) $b <=> (int) $a );
			}
		);

		foreach ( $id_map as $old_id => $new_id ) {
			$old_id = (int) $old_id;
			$new_id = (int) $new_id;

			if ( ! $old_id || ! $new_id || $old_id === $new_id ) {
				continue;
			}

			$replacements = array(
				'"formId":' . $old_id => '"formId":' . $new_id,
				'"formId": ' . $old_id => '"formId": ' . $new_id,
				'\\"formId\\":' . $old_id => '\\"formId\\":' . $new_id,
				'\\"formId\\": ' . $old_id => '\\"formId\\": ' . $new_id,
				'ff_guten_block-' . $old_id => 'ff_guten_block-' . $new_id,
				'fluentform-block-custom-styles-' . $old_id => 'fluentform-block-custom-styles-' . $new_id,
				'ff_conv_app_' . $old_id => 'ff_conv_app_' . $new_id,
				'id="' . $old_id . '"' => 'id="' . $new_id . '"',
				"id='" . $old_id . "'" => "id='" . $new_id . "'",
			);

			foreach ( $replacements as $from => $to ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->posts} SET post_content = REPLACE(post_content, %s, %s) WHERE post_content LIKE %s",
						$from,
						$to,
						'%' . $wpdb->esc_like( $from ) . '%'
					)
				);

				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$wpdb->query(
					$wpdb->prepare(
						"UPDATE {$wpdb->postmeta} SET meta_value = REPLACE(meta_value, %s, %s) WHERE meta_value LIKE %s",
						$from,
						$to,
						'%' . $wpdb->esc_like( $from ) . '%'
					)
				);
			}
		}
	}
}