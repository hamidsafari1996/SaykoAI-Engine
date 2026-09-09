<?php
/**
 * Starter site license helpers for Pro demos.
 *
 * Pro demo gating in the admin UI is handled in JavaScript (upsell modal),
 * matching the Blocksy Companion pattern for WordPress.org compliance.
 * License keys are validated by the remote demo host when fetching packages.
 *
 * @package SaykoAI
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SaykoAI_Starter_License {
	const OPTION_LICENSE_KEY = 'saykoai_license_key';

	/**
	 * Whether a demo requires an active license before import.
	 *
	 * @param array<string, mixed> $demo Demo catalog or package data.
	 * @return bool
	 */
	public static function demo_requires_license( $demo ) {
		return ! empty( $demo['pro'] );
	}

	/**
	 * Manual license key stored on this site.
	 *
	 * @return string
	 */
	public static function get_manual_license_key() {
		$key = get_option( self::OPTION_LICENSE_KEY, '' );
		$key = is_string( $key ) ? trim( $key ) : '';

		/**
		 * Filter the manual license key used for Pro starter site imports.
		 *
		 * @param string $key Stored license key.
		 */
		return apply_filters( 'saykoai_starter_license_key', $key );
	}

	/**
	 * License key to append to the remote demo package request, if any.
	 *
	 * @return string
	 */
	public static function get_request_license_key() {
		if ( self::has_valid_license() ) {
			$key = self::get_freemius_license_key();

			if ( '' !== $key ) {
				return $key;
			}
		}

		return self::get_manual_license_key();
	}

	/**
	 * Whether the current site has a valid SaykoAI license via SaykoAI Blocks.
	 *
	 * @return bool
	 */
	public static function has_valid_license() {
		if ( ! function_exists( 'saykoai_blocks_fs' ) ) {
			return false;
		}

		try {
			$fs = saykoai_blocks_fs();

			if ( ! is_object( $fs ) ) {
				return false;
			}

			// Match the Useful Plugins tab: premium-only Freemius products expose
			// can_use_premium_code__premium_only() as the authoritative license check.
			if ( method_exists( $fs, 'can_use_premium_code__premium_only' ) ) {
				return (bool) $fs->can_use_premium_code__premium_only();
			}

			if ( method_exists( $fs, 'can_use_premium_code' ) ) {
				return (bool) $fs->can_use_premium_code();
			}

			return false;
		} catch ( \Throwable $e ) {
			return false;
		}
	}

	/**
	 * @return string
	 */
	private static function get_freemius_license_key() {
		if ( ! function_exists( 'saykoai_blocks_fs' ) ) {
			return '';
		}

		try {
			$fs = saykoai_blocks_fs();

			if ( ! is_object( $fs ) || ! method_exists( $fs, '_get_license' ) ) {
				return '';
			}

			$license = $fs->_get_license();

			if ( ! is_object( $license ) || empty( $license->secret_key ) || ! is_string( $license->secret_key ) ) {
				return '';
			}

			return trim( $license->secret_key );
		} catch ( \Throwable $e ) {
			return '';
		}
	}
}
