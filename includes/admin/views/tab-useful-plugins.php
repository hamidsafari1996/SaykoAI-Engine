<?php
/**
 * Useful Plugins Tab Content
 *
 * @package SaykoAI
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template file included within a function scope; variables are local, not global.

$recommended_plugins = SaykoAI_Useful_Plugins::get_recommended_plugins();

// Only SaykoAI Blocks is gated behind a license here — everything else on this
// tab (Stackable, Greenshift, Fluent Forms, PMPro, SaykoAI Companion) stays free
// to install/activate as before.
$blocks_available = function_exists( 'saykoai_blocks_fs' );
$blocks_licensed   = $blocks_available && saykoai_blocks_fs()->can_use_premium_code__premium_only();
$blocks_upgrade_url = $blocks_available ? 'https://saykoai.site/#Pricing' : '';
?>

<div class="saykoai-tab-content saykoai-useful-plugins-tab max-w-6xl mx-auto py-8 px-6 border-x-[.5px] border-stone-300 h-full">
	<div class="plugins-grid grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
		<?php foreach ( $recommended_plugins as $plugin_key => $plugin ) :
			// Gate only the saykoai-blocks card when the license isn't active.
			$is_gated_blocks_card = ( 'saykoai-blocks' === $plugin_key && ! $blocks_licensed );
			?>
		<div class="saykoai-useful-plugin-card p-6 border border-stone-300 w-full m-0 flex flex-col bg-gray-50" data-slug="<?php echo esc_attr( $plugin_key ); ?>">
			<h3 class="text-xl font-medium mb-2"><?php echo esc_html( $plugin['name'] ); ?></h3>

			<div class="plugin-description mb-6">
				<p class="text-gray-600"><?php echo esc_html( $plugin['description'] ); ?></p>
				<?php if ( ! empty( $plugin['download_note'] ) ) : ?>
					<p class="text-gray-600 mt-3 text-sm"><?php echo esc_html( $plugin['download_note'] ); ?></p>
				<?php endif; ?>
			</div>

			<div class="plugin-actions mt-auto">
				<?php if ( $is_gated_blocks_card ) : ?>
					<!-- Unlicensed SaykoAI Blocks: open the purchase modal instead of the normal install/activate AJAX flow. -->
					<button
						type="button"
						class="saykoai-useful-plugin-action-locked py-2 px-4 bg-blue-50 text-blue-700 rounded hover:bg-blue-100 transition-colors button"
						data-slug="<?php echo esc_attr( $plugin_key ); ?>"
						data-requires-license="1"
					>
						<?php esc_html_e( 'Unlock', 'saykoai-companion' ); ?>
					</button>
				<?php elseif ( 'coming_soon' === $plugin['action'] ) : ?>
					<p class="saykoai-notice-coming-soon text-sm text-gray-600 m-0">
						<?php echo esc_html( ! empty( $plugin['coming_soon_message'] ) ? $plugin['coming_soon_message'] : SaykoAI_Useful_Plugins::get_org_unavailable_message() ); ?>
					</p>
				<?php elseif ( ! empty( $plugin['manageable'] ) ) : ?>
					<button
						type="button"
						class="saykoai-useful-plugin-action <?php echo esc_attr( 'deactivate' === $plugin['action'] ? 'py-2 px-4 bg-gray-100 text-gray-700 rounded hover:bg-gray-200 transition-colors' : 'py-2 px-4 bg-blue-50 text-blue-700 rounded hover:bg-blue-100 transition-colors' ); ?> button"
						data-slug="<?php echo esc_attr( $plugin_key ); ?>"
						data-action="<?php echo esc_attr( $plugin['action'] ); ?>"
					>
						<span class="saykoai-useful-plugin-action-label"><?php echo esc_html( SaykoAI_Useful_Plugins::get_action_label( $plugin['action'] ) ); ?></span>
						<span class="saykoai-useful-plugin-spinner hidden ml-2 align-middle" aria-hidden="true">
							<span class="spinner is-active" style="float:none;margin:0;"></span>
						</span>
					</button>
				<?php elseif ( 'external_download' === $plugin['action'] && ! empty( $plugin['download_url'] ) ) : ?>
					<a
						href="<?php echo esc_url( $plugin['download_url'] ); ?>"
						class="button py-2 px-4 bg-blue-50 text-blue-700 rounded hover:bg-blue-100 transition-colors inline-block"
						target="_blank"
						rel="noopener noreferrer"
					>
						<?php esc_html_e( 'Download', 'saykoai-companion' ); ?>
					</a>
				<?php elseif ( 'deactivate' === $plugin['action'] ) : ?>
					<button type="button" class="button py-2 px-4 bg-gray-100 text-gray-700 rounded hover:bg-gray-200 transition-colors" disabled>
						<?php esc_html_e( 'Deactivate', 'saykoai-companion' ); ?>
					</button>
				<?php elseif ( 'download' === $plugin['action'] ) : ?>
					<button type="button" class="button py-2 px-4 bg-blue-50 text-blue-700 rounded hover:bg-blue-100 transition-colors" disabled>
						<?php esc_html_e( 'Download', 'saykoai-companion' ); ?>
					</button>
				<?php else : ?>
					<button type="button" class="button py-2 px-4 bg-blue-50 text-blue-700 rounded hover:bg-blue-100 transition-colors" disabled>
						<?php esc_html_e( 'Install', 'saykoai-companion' ); ?>
					</button>
				<?php endif; ?>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
</div>

<?php if ( ! $blocks_licensed ) : ?>

	<!-- Purchase License Modal (Useful Plugins tab). Uses its own IDs so it can
	     coexist in the DOM with the Starter Sites tab's identical modal. -->
	<div id="saykoai-useful-plugins-purchase-modal" class="fixed inset-0 z-[100000] hidden items-center justify-center" aria-hidden="true">
		<div class="saykoai-useful-plugins-modal-backdrop absolute inset-0 bg-slate-900/60"></div>
		<div class="relative w-full max-w-[560px] max-h-[calc(100vh-48px)] mx-4 bg-white rounded-lg shadow-2xl flex flex-col overflow-hidden" role="dialog" aria-modal="true" aria-labelledby="saykoai-useful-plugins-purchase-title">
			<button type="button" class="saykoai-useful-plugins-purchase-cancel absolute top-3 right-3 z-[2] w-8 h-8 border-0 bg-transparent text-2xl leading-none text-gray-400 hover:text-gray-700 cursor-pointer" aria-label="<?php esc_attr_e( 'Close', 'saykoai-companion' ); ?>">&times;</button>

			<div class="px-8 pt-10 pb-6 overflow-y-auto text-center">
				<div class="flex items-center justify-center mb-4">
					<svg width="55" height="55" viewBox="0 0 40.5 48.3"><path fill="#2d82c8" d="M33.4 29.4l7.1 12.3-7.4.6-4 6-7.3-12.9"></path><path d="M33.5 29.6L26 42.7l-4.2-7.3 11.6-6 .1.2zM0 41.7l7.5.6 3.9 6 7.2-12.4-11-7.3L0 41.7z" fill="#2271b1"></path><path d="M39.5 18.7c0 1.6-2.4 2.8-2.7 4.3-.4 1.5 1 3.8.2 5.1-.8 1.3-3.4 1.2-4.5 2.3-1.1 1.1-1 3.7-2.3 4.5-1.3.8-3.6-.6-5.1-.2-1.5.4-2.7 2.7-4.3 2.7S18 35 16.5 34.7c-1.5-.4-3.8 1-5.1.2s-1.2-3.4-2.3-4.5-3.7-1-4.5-2.3.6-3.6.2-5.1-2.7-2.7-2.7-4.3 2.4-2.8 2.7-4.3c.4-1.5-1-3.8-.2-5.1C5.4 8 8.1 8.1 9.1 7c1.1-1.1 1-3.7 2.3-4.5s3.6.6 5.1.2C18 2.4 19.2 0 20.8 0c1.6 0 2.8 2.4 4.3 2.7 1.5.4 3.8-1 5.1-.2 1.3.8 1.2 3.4 2.3 4.5 1.1 1.1 3.7 1 4.5 2.3s-.6 3.6-.2 5.1c.3 1.5 2.7 2.7 2.7 4.3z" fill="#599fd9"></path><path d="M23.6 7c-6.4-1.5-12.9 2.5-14.4 8.9-.7 3.1-.2 6.3 1.5 9.1 1.7 2.7 4.3 4.6 7.4 5.4.9.2 1.9.3 2.8.3 2.2 0 4.4-.6 6.3-1.8 2.7-1.7 4.6-4.3 5.4-7.5C34 15 30 8.5 23.6 7zm7 14c-.6 2.6-2.2 4.8-4.5 6.2-2.3 1.4-5 1.8-7.6 1.2-2.6-.6-4.8-2.2-6.2-4.5-1.4-2.3-1.8-5-1.2-7.6.6-2.6 2.2-4.8 4.5-6.2 1.6-1 3.4-1.5 5.2-1.5.8 0 1.5.1 2.3.3 5.4 1.3 8.7 6.7 7.5 12.1zm-8.2-4.5l3.7.5-2.7 2.7.7 3.7-3.4-1.8-3.3 1.8.6-3.7-2.7-2.7 3.8-.5 1.6-3.4 1.7 3.4z" fill="#fff"></path></svg>
				</div>
				<h2 id="saykoai-useful-plugins-purchase-title" class="text-[22px] font-semibold my-4 mb-2 text-gray-900">
					<?php esc_html_e( 'Unlock SaykoAI Blocks', 'saykoai-companion' ); ?>
				</h2>
				<p class="text-gray-600 text-sm leading-relaxed mb-6">
					<?php esc_html_e( 'A SaykoAI Blocks license is required to install or activate this plugin.', 'saykoai-companion' ); ?>
				</p>

				<div class="bg-blue-50 border border-blue-200 rounded-none p-4 mb-6 text-left">
					<p class="text-sm text-blue-900 font-medium mb-2"><?php esc_html_e( 'What you get:', 'saykoai-companion' ); ?></p>
					<ul class="text-sm text-blue-800 space-y-1">
						<li><?php esc_html_e( '✓ Pre-designed demo layouts', 'saykoai-companion' ); ?></li>
						<li><?php esc_html_e( '✓ Sample content & configurations', 'saykoai-companion' ); ?></li>
						<li><?php esc_html_e( '✓ One-click import process', 'saykoai-companion' ); ?></li>
						<li><?php esc_html_e( '✓ Full access to AI Gutenberg blocks', 'saykoai-companion' ); ?></li>
					</ul>
				</div>
			</div>

			<div class="flex items-center justify-center px-6 py-4 border-t border-gray-200 bg-gray-50 gap-3">
				<button type="button" class="button py-2 px-4 bg-white text-gray-700 rounded border border-gray-200 hover:bg-gray-50 transition-colors saykoai-useful-plugins-purchase-cancel">
					<?php esc_html_e( 'Cancel', 'saykoai-companion' ); ?>
				</button>
				<a href="https://saykoai.site/#Pricing" class="inline-flex items-center justify-center rounded-sm px-4 py-2 text-sm font-medium bg-saykoai-green text-white hover:text-white hover:bg-saykoai-dark-green transition-colors cursor-pointer border-0" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e( 'Get SaykoAI Blocks', 'saykoai-companion' ); ?>
				</a>
			</div>
		</div>
	</div>

	<script>
	document.addEventListener( 'DOMContentLoaded', function () {
		var modal    = document.getElementById( 'saykoai-useful-plugins-purchase-modal' );
		var cancels  = document.querySelectorAll( '.saykoai-useful-plugins-purchase-cancel' );

		function openModal() {
			modal.classList.remove( 'hidden' );
			modal.classList.add( 'flex' );
			modal.setAttribute( 'aria-hidden', 'false' );
		}

		function closeModal() {
			modal.classList.add( 'hidden' );
			modal.classList.remove( 'flex' );
			modal.setAttribute( 'aria-hidden', 'true' );
		}

		cancels.forEach( function ( btn ) {
			btn.addEventListener( 'click', closeModal );
		} );

		var backdrop = modal.querySelector( '.saykoai-useful-plugins-modal-backdrop' );
		if ( backdrop ) {
			backdrop.addEventListener( 'click', closeModal );
		}

		// Capture-phase listener: intercepts the click BEFORE it reaches the
		// button and before any bubble-phase AJAX handler (bound elsewhere,
		// outside this template) gets a chance to run. This is the only
		// reliable way to override that handler without touching its file
		// or depending on script load order.
		document.addEventListener(
			'click',
			function ( event ) {
				var trigger = event.target.closest( '[data-requires-license="1"]' );

				if ( ! trigger ) {
					return;
				}

				event.preventDefault();
				event.stopPropagation();
				openModal();
			},
			true
		);
	} );
	</script>

<?php endif; ?>

<?php // phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>