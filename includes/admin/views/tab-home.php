<?php
/**
 * Home Tab Content - Blocksy Style Design
 *
 * @package SaykoAI
 */

// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>

<div class="max-w-6xl mx-auto py-8 px-6 border-x-[.5px] border-stone-300">

	<!-- Main Content Grid -->
	<div class="grid grid-cols-1 lg:grid-cols-1">
		<!-- Left Column - Customizer Shortcuts -->
		<div class="lg:col-span-3 pb-4">
			<h2 class="text-xl font-semibold text-gray-900 mb-6"><?php esc_html_e( 'Customizer Shortcuts', 'saykoai-companion' ); ?></h2>
			
			<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
				<!-- Color Options -->
				<div class="border border-stone-300 p-6 bg-gray-50">
					<h3 class="text-lg font-semibold text-gray-900 mb-3"><?php esc_html_e( 'Color Options', 'saykoai-companion' ); ?></h3>
					<p class="text-gray-600 text-sm mb-4 leading-relaxed">
						<?php esc_html_e( 'Manage the colour palette, as well as setting colours for different elements of the website.', 'saykoai-companion' ); ?>
					</p>
					<div class="flex gap-3">
						<a href="https://saykoai.site/document/7-how-can-i-create-global-color-settings/" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-book-alt text-base mr-1"></span>
							<?php esc_html_e( 'Documentation', 'saykoai-companion' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=colors' ) ); ?>" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-admin-customizer text-base mr-1"></span>
							<?php esc_html_e( 'Customize', 'saykoai-companion' ); ?>
						</a>
					</div>
				</div>

				<!-- Typography Options -->
				<div class=" border border-stone-300 p-6 bg-gray-50">
					<h3 class="text-lg font-semibold text-gray-900 mb-3"><?php esc_html_e( 'Typography Options', 'saykoai-companion' ); ?></h3>
					<p class="text-gray-600 text-sm mb-4 leading-relaxed">
						<?php esc_html_e( 'Set the footer type, number of columns, spacing and colors.', 'saykoai-companion' ); ?>
					</p>
					<div class="flex gap-3">
						<a href="https://saykoai.site/document/9-how-can-i-apply-global-typography-settings/" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-book-alt text-base mr-1"></span>
							<?php esc_html_e( 'Documentation', 'saykoai-companion' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=typography' ) ); ?>" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-admin-customizer text-base mr-1"></span>
							<?php esc_html_e( 'Customize', 'saykoai-companion' ); ?>
						</a>
					</div>
				</div>

				<!-- Header Options -->
				<div class=" border border-stone-300 p-6 bg-gray-50">
					<h3 class="text-lg font-semibold text-gray-900 mb-3"><?php esc_html_e( 'Header Options', 'saykoai-companion' ); ?></h3>
					<p class="text-gray-600 text-sm mb-4 leading-relaxed">
						<?php esc_html_e( 'Configure the header to your liking with an easy to use drag and drop builder.', 'saykoai-companion' ); ?>
					</p>
					<div class="flex gap-3">
						<a href="https://saykoai.site/document/how-to-create-a-header/" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-book-alt text-base mr-1"></span>
							<?php esc_html_e( 'Documentation', 'saykoai-companion' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[panel]=header_panel' ) ); ?>" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-admin-customizer text-base mr-1"></span>
							<?php esc_html_e( 'Customize', 'saykoai-companion' ); ?>
						</a>
					</div>
				</div>

				<!-- Footer Options -->
				<div class=" border border-stone-300 p-6 bg-gray-50">
					<h3 class="text-lg font-semibold text-gray-900 mb-3"><?php esc_html_e( 'Footer Options', 'saykoai-companion' ); ?></h3>
					<p class="text-gray-600 text-sm mb-4 leading-relaxed">
						<?php esc_html_e( 'Arrange your footer in a way that actually makes sense with our drag and drop builder.', 'saykoai-companion' ); ?>
					</p>
					<div class="flex gap-3">
						<a href="https://saykoai.site/document/how-to-create-and-customize-a-footer/" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-book-alt text-base mr-1"></span>
							<?php esc_html_e( 'Documentation', 'saykoai-companion' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[panel]=footer_panel' ) ); ?>" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-admin-customizer text-base mr-1"></span>
							<?php esc_html_e( 'Customize', 'saykoai-companion' ); ?>
						</a>
					</div>
				</div>

				<!-- Blog Options -->
				<div class=" border border-stone-300 p-6 bg-gray-50">
					<h3 class="text-lg font-semibold text-gray-900 mb-3"><?php esc_html_e( 'Blog Options', 'saykoai-companion' ); ?></h3>
					<p class="text-gray-600 text-sm mb-4 leading-relaxed">
						<?php esc_html_e( 'Adjust your blog roll options in a single place and make it stand out in the crowd.', 'saykoai-companion' ); ?>
					</p>
					<div class="flex gap-3">
						<a href="https://saykoai.site/document/how-can-i-set-one-page-as-the-homepage-and-another-page-for-blog-posts/" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-book-alt text-base mr-1"></span>
							<?php esc_html_e( 'Documentation', 'saykoai-companion' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=blog_options' ) ); ?>" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-admin-customizer text-base mr-1"></span>
							<?php esc_html_e( 'Customize', 'saykoai-companion' ); ?>
						</a>
					</div>
				</div>

				<!-- Posts Options -->
				<div class=" border border-stone-300 p-6 bg-gray-50">
					<h3 class="text-lg font-semibold text-gray-900 mb-3"><?php esc_html_e( 'Posts Options', 'saykoai-companion' ); ?></h3>
					<p class="text-gray-600 text-sm mb-4 leading-relaxed">
						<?php esc_html_e( 'Set the footer type, number of columns, spacing and colors.', 'saykoai-companion' ); ?>
					</p>
					<div class="flex gap-3">
						<a href="https://saykoai.site/document/how-to-create-and-customize-a-single-post-page/" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-book-alt text-base mr-1"></span>
							<?php esc_html_e( 'Documentation', 'saykoai-companion' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=single_post' ) ); ?>" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-admin-customizer text-base mr-1"></span>
							<?php esc_html_e( 'Customize', 'saykoai-companion' ); ?>
						</a>
					</div>
				</div>

				<!-- Page Options -->
				<div class=" border border-stone-300 p-6 bg-gray-50">
					<h3 class="text-lg font-semibold text-gray-900 mb-3"><?php esc_html_e( 'Page Options', 'saykoai-companion' ); ?></h3>
					<p class="text-gray-600 text-sm mb-4 leading-relaxed">
						<?php esc_html_e( 'Set the page container width, spacing, sidebar and more.', 'saykoai-companion' ); ?>
					</p>
					<div class="flex gap-3">
						<a href="https://saykoai.site/document/category/blog-and-page-settings/" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-book-alt text-base mr-1"></span>
							<?php esc_html_e( 'Documentation', 'saykoai-companion' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=page_options' ) ); ?>" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-admin-customizer text-base mr-1"></span>
							<?php esc_html_e( 'Customize', 'saykoai-companion' ); ?>
						</a>
					</div>
				</div>

				<!-- Sidebar Options -->
				<div class=" border border-stone-300 p-6 bg-gray-50">
					<h3 class="text-lg font-semibold text-gray-900 mb-3"><?php esc_html_e( 'Sidebar Options', 'saykoai-companion' ); ?></h3>
					<p class="text-gray-600 text-sm mb-4 leading-relaxed">
						<?php esc_html_e( 'Change the sidebar behaviour and style with a nice set of options that come in handy.', 'saykoai-companion' ); ?>
					</p>
					<div class="flex gap-3">
						<a href="https://saykoai.site/document/how-to-create-and-customize-a-sidebar/" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-book-alt text-base mr-1"></span>
							<?php esc_html_e( 'Documentation', 'saykoai-companion' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=sidebar_options' ) ); ?>" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-admin-customizer text-base mr-1"></span>
							<?php esc_html_e( 'Customize', 'saykoai-companion' ); ?>
						</a>
					</div>
				</div>
				<!-- LLM Options -->
				<div class=" border border-stone-300 p-6 bg-gray-50">
					<h3 class="text-lg font-semibold text-gray-900 mb-3"><?php esc_html_e( 'LLM Options', 'saykoai-companion' ); ?></h3>
					<p class="text-gray-600 text-sm mb-4 leading-relaxed">
						<?php esc_html_e( 'Change the LLM behaviour and style with a nice set of options that come in handy.', 'saykoai-companion' ); ?>
					</p>
					<div class="flex gap-3">
						<a href="https://saykoai.site/document/category/llm-ai-integration/" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-book-alt text-base mr-1"></span>
							<?php esc_html_e( 'Documentation', 'saykoai-companion' ); ?>
						</a>
						<a href="<?php echo esc_url( admin_url( 'customize.php?autofocus[section]=sidebar_options' ) ); ?>" class="inline-flex items-center text-sm text-gray-600 hover:text-primary-600 transition-colors">
							<span class="dashicons dashicons-admin-customizer text-base mr-1"></span>
							<?php esc_html_e( 'Customize', 'saykoai-companion' ); ?>
						</a>
					</div>
				</div>
			</div>
		</div>

		<!-- Right Column - Help and Support -->
		<div class="space-y-8 border border-stone-300 p-6 bg-gray-50 p-6 w-full">
			<!-- Need help or advice? -->
			<div>
				<h3 class="text-lg font-semibold text-gray-900 mb-6"><?php esc_html_e( 'Need help or advice?', 'saykoai-companion' ); ?></h3>
				<!-- Video Tutorials -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                    <!-- Knowledge Base -->
                    <div class="p-6">
                        <div class="flex items-start">
						<svg xmlns="http://www.w3.org/2000/svg" height="48px" viewBox="0 -960 960 960" width="48px" fill="#e3e3e3"><path d="M260-80q-24 0-42-18t-18-42v-680q0-24 18-42t42-18h274q12.29 0 23.42 4.43Q568.55-871.13 577-863l165 164q8 8 13 19.28 5 11.28 5 23.72v516q0 24-18 42t-42 18H260Zm190-740H260v680h440v-433H563q-47.08 0-80.04-32.96Q450-638.92 450-686v-134Zm60 0v134q0 22.53 15.24 37.76Q540.47-633 563-633h137v-23L534-820h-24ZM380-228q-12.75 0-21.37-8.68-8.63-8.67-8.63-21.5 0-12.82 8.63-21.32 8.62-8.5 21.37-8.5h117q12.75 0 21.38 8.68 8.62 8.67 8.62 21.5 0 12.82-8.62 21.32-8.63 8.5-21.38 8.5H380Zm0-140q-12.75 0-21.37-8.68-8.63-8.67-8.63-21.5 0-12.82 8.63-21.32 8.62-8.5 21.37-8.5h200q12.75 0 21.38 8.68 8.62 8.67 8.62 21.5 0 12.82-8.62 21.32-8.63 8.5-21.38 8.5H380Z"/></svg>
                            <div class="flex-1">
                                <h4 class="font-semibold text-gray-900 mb-2"><?php esc_html_e( 'Knowledge Base', 'saykoai-companion' ); ?></h4>
                                <p class="text-gray-600 text-sm mb-4">
                                    <?php esc_html_e( 'Dive in deeper with our documentation and learn advanced tips and tricks about SaykoAI and its components.', 'saykoai-companion' ); ?>
                                </p>
                                <a href="https://saykoai.site/document/" class="text-sm text-blue-600 hover:text-blue-700 font-medium" target="_blank">
                                    <?php esc_html_e( 'View Documentation', 'saykoai-companion' ); ?>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Support -->
                    <div class="p-6">
                        <div class="flex items-start">
							<svg xmlns="http://www.w3.org/2000/svg" height="48px" viewBox="0 -960 960 960" width="48px" fill="#e3e3e3"><path d="M324-111.5Q251-143 197-197t-85.5-127Q80-397 80-480t31.5-156Q143-709 197-763t127-85.5Q397-880 480-880t156 31.5Q709-817 763-763t85.5 127Q880-563 880-480t-31.5 156Q817-251 763-197t-127 85.5Q563-80 480-80t-156-31.5Zm35-48.5 63-150q-38-13-67.5-41.5T310-421l-150 60q31 71 82 123t117 78Zm-50-378q16-41 45-70t67-42l-60-150q-75 31-127 83.5T160-598l149 60Zm256 143q35-35 35-85t-35-85q-35-35-85-35t-85 35q-35 35-35 85t35 85q35 35 85 35t85-35Zm36 235q69-28 120-79.5T800-359l-150-62q-15 42-44.5 70.5T538-310l63 150Zm49-379 150-62q-28-68-79.5-119.5T601-800l-61 150q38 13 66 41.5t44 69.5Z"/></svg>
                            <div class="flex-1">
                                <h4 class="font-semibold text-gray-900 mb-2"><?php esc_html_e( 'Support', 'saykoai-companion' ); ?></h4>
                                <p class="text-gray-600 text-sm mb-4">
                                    <?php esc_html_e( 'If your questions that have not been answered by our documentation or video tutorials, just drop us a line.', 'saykoai-companion' ); ?>
                                </p>
                                <a href="tg://resolve?domain=SaykoAI_support" class="text-sm text-blue-600 hover:text-blue-700 font-medium" target="_blank">
                                    <?php esc_html_e( 'Submit a Ticket', 'saykoai-companion' ); ?>
                                </a>
                            </div>
                        </div>
                    </div>
			    </div>
		    </div>
	    </div>
</div>
