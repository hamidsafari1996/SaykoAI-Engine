/**
 * SaykoAI Theme Installer
 * Handles installation and activation of the SaykoAI theme via AJAX.
 */
(function($) {
	'use strict';

	$(document).ready(function() {
		var $box = $('#saykoai-theme-installer');

		if (!$box.length) {
			return;
		}

		$box.on('click', '.saykoai-install-theme, .saykoai-activate-theme', function(e) {
			e.preventDefault();

			var $button = $(this);
			var $buttonText = $button.find('.button-text');
			var $buttonSpinner = $button.find('.button-spinner');
			var action = $button.data('action');
			var originalText = $buttonText.text();

			$button.prop('disabled', true);
			var loadingText = action === 'install'
				? saykoaiThemeInstaller.i18n.installing
				: saykoaiThemeInstaller.i18n.activating;
			$buttonText.text(loadingText).show();
			$buttonSpinner.show();

			if (action === 'install') {
				installTheme($button, $buttonText, $buttonSpinner, originalText);
			} else if (action === 'activate') {
				activateTheme($button, $buttonText, $buttonSpinner, originalText);
			}
		});

		function installTheme($button, $buttonText, $buttonSpinner, originalText) {
			$.ajax({
				url: saykoaiThemeInstaller.ajax_url,
				type: 'POST',
				data: {
					action: 'saykoai_install_theme',
					nonce: saykoaiThemeInstaller.nonce
				},
				success: function(response) {
					if (response.success && response.data && response.data.installed) {
						$button.removeClass('saykoai-install-theme').addClass('saykoai-activate-theme');
						$button.data('action', 'activate');
						$buttonText.text(saykoaiThemeInstaller.i18n.activating).show();
						activateTheme($button, $buttonText, $buttonSpinner, originalText);
					} else if (response.success) {
						showSuccess($button, $buttonText, $buttonSpinner, saykoaiThemeInstaller.i18n.success);
						reloadDashboard();
					} else {
						var message = response.data && response.data.coming_soon
							? saykoaiThemeInstaller.i18n.coming_soon
							: (response.data && response.data.message
								? response.data.message
								: saykoaiThemeInstaller.i18n.error_install);
						showError($button, $buttonText, $buttonSpinner, originalText, message);
					}
				},
				error: function() {
					showError($button, $buttonText, $buttonSpinner, originalText, saykoaiThemeInstaller.i18n.error_install);
				}
			});
		}

		function activateTheme($button, $buttonText, $buttonSpinner, originalText) {
			$.ajax({
				url: saykoaiThemeInstaller.ajax_url,
				type: 'POST',
				data: {
					action: 'saykoai_activate_theme',
					nonce: saykoaiThemeInstaller.nonce
				},
				success: function(response) {
					if (response.success) {
						showSuccess($button, $buttonText, $buttonSpinner, saykoaiThemeInstaller.i18n.success);
						reloadDashboard();
					} else {
						showError(
							$button,
							$buttonText,
							$buttonSpinner,
							originalText,
							response.data && response.data.message
								? response.data.message
								: saykoaiThemeInstaller.i18n.error_activate
						);
					}
				},
				error: function() {
					showError($button, $buttonText, $buttonSpinner, originalText, saykoaiThemeInstaller.i18n.error_activate);
				}
			});
		}

		function showSuccess($button, $buttonText, $buttonSpinner, message) {
			$button.removeClass('button-primary').addClass('button-secondary');
			$buttonText.text(message).show();
			$buttonSpinner.hide();
			$button.prop('disabled', true);
		}

		function showError($button, $buttonText, $buttonSpinner, originalText, message) {
			$buttonText.text(originalText).show();
			$buttonSpinner.hide();
			$button.prop('disabled', false);

			var $errorMsg = $('<p class="error-message saykoai-notice-error-message">' + message + '</p>');
			$box.find('.error-message').remove();
			$button.closest('.saykoai-notice-actions').after($errorMsg);

			setTimeout(function() {
				$errorMsg.fadeOut(300, function() {
					$(this).remove();
				});
			}, 5000);
		}

		function reloadDashboard() {
			setTimeout(function() {
				window.location.href = saykoaiThemeInstaller.redirect_url;
			}, 1500);
		}
	});
})(jQuery);