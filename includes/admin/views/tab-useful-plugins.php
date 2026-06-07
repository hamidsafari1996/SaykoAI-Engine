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

$recommended_plugins = SaykoAI_Useful_Plugins::get_recommended_plugins(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>

<div class="saykoai-tab-content saykoai-useful-plugins-tab max-w-6xl mx-auto py-8 px-6 border-x-[.5px] border-stone-300 h-full">
	<div class="plugins-grid grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">
		<?php foreach ( $recommended_plugins as $plugin_key => $plugin ) : // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound ?>
		<div class="saykoai-useful-plugin-card p-6 border border-stone-300 w-full m-0 flex flex-col bg-gray-50" data-slug="<?php echo esc_attr( $plugin_key ); ?>">
			<h3 class="text-xl font-medium mb-2"><?php echo esc_html( $plugin['name'] ); ?></h3>

			<div class="plugin-description mb-6">
				<p class="text-gray-600"><?php echo esc_html( $plugin['description'] ); ?></p>
				<?php if ( ! empty( $plugin['download_note'] ) ) : ?>
					<p class="text-gray-600 mt-3 text-sm"><?php echo esc_html( $plugin['download_note'] ); ?></p>
				<?php endif; ?>
			</div>

			<div class="plugin-actions mt-auto">
				<?php if ( ! empty( $plugin['manageable'] ) ) : ?>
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
						<?php esc_html_e( 'Download', 'saykoai-engine' ); ?>
					</a>
				<?php elseif ( 'deactivate' === $plugin['action'] ) : ?>
					<button type="button" class="button py-2 px-4 bg-gray-100 text-gray-700 rounded hover:bg-gray-200 transition-colors" disabled>
						<?php esc_html_e( 'Deactivate', 'saykoai-engine' ); ?>
					</button>
				<?php elseif ( 'download' === $plugin['action'] ) : ?>
					<button type="button" class="button py-2 px-4 bg-blue-50 text-blue-700 rounded hover:bg-blue-100 transition-colors" disabled>
						<?php esc_html_e( 'Download', 'saykoai-engine' ); ?>
					</button>
				<?php else : ?>
					<button type="button" class="button py-2 px-4 bg-blue-50 text-blue-700 rounded hover:bg-blue-100 transition-colors" disabled>
						<?php esc_html_e( 'Install', 'saykoai-engine' ); ?>
					</button>
				<?php endif; ?>
			</div>
		</div>
		<?php endforeach; ?>
	</div>
</div>
