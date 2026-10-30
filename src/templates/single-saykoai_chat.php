<?php
/**
 * Single template for saykoai_chat post type
 * Loaded from saykoai-companion plugin
 * Preserves Customizer settings and Gutenberg block rendering
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

get_header();
?>

<?php
$saykoai_show_title = (bool) get_theme_mod( 'llm_single_chat_show_title', true );
$saykoai_title_color = (string) get_theme_mod( 'llm_single_chat_title_color', '#1f2937' );

$saykoai_layout_selected = function_exists( 'saykoai_get_llm_single_chat_layout' )
    ? saykoai_get_llm_single_chat_layout()
    : 'wide';

$saykoai_active_layout_id = get_theme_mod( 'saykoai_active_single_chat_layout', '' );
$saykoai_active_layout_id = is_numeric( $saykoai_active_layout_id ) ? intval( $saykoai_active_layout_id ) : 0;
?>

<div class="single-chat-wrapper layout-<?php echo esc_attr( $saykoai_layout_selected ); ?>">
    <main id="sa-main-content" class="site-main sa-site-main content-area" tabindex="-1">
        <div class="sa-container">
            <?php while ( have_posts() ) : the_post(); ?>

                <?php if ( $saykoai_show_title ) : ?>
                    <h1 class="saykoai-chat-title" style="color:<?php echo esc_attr( $saykoai_title_color ); ?>;">
                        <?php the_title(); ?>
                    </h1>
                <?php endif; ?>

                <div class="saykoai-chat-content saykoai-chat-blocks entry-content">
                    <?php
                    if ( $saykoai_active_layout_id > 0 ) {
                        $saykoai_layout_post = get_post( $saykoai_active_layout_id );
                        if ( $saykoai_layout_post && in_array( $saykoai_layout_post->post_status, [ 'publish', 'draft' ], true ) ) {
                            // Output block HTML without wp_kses_post so data-* attributes (data-multi-model,
                            // data-model, etc.) are preserved. Without them the prompt-box model dropdown and
                            // other block behavior break. Block save() output is already safe.
                            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- do_blocks outputs block HTML; escaping would corrupt layout
                            echo do_blocks( $saykoai_layout_post->post_content );
                        } else {
                            the_content();
                        }
                    } else {
                        the_content();
                    }
                    ?>
                </div>

            <?php endwhile; ?>
        </div>
    </main>
</div>

<?php get_footer(); ?>