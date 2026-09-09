/**
 * Useful Plugins tab — install, activate, and deactivate repo plugins.
 */
(function ($) {
	'use strict';

	function getI18n(key, fallback) {
		if (window.saykoaiUsefulPlugins && window.saykoaiUsefulPlugins.i18n && window.saykoaiUsefulPlugins.i18n[key]) {
			return window.saykoaiUsefulPlugins.i18n[key];
		}

		return fallback;
	}

	function getLoadingLabel(action) {
		switch (action) {
			case 'deactivate':
				return getI18n('deactivating', 'Deactivating…');
			case 'activate':
				return getI18n('activating', 'Activating…');
			default:
				return getI18n('installing', 'Installing…');
		}
	}

	function getAjaxAction(action) {
		switch (action) {
			case 'deactivate':
				return 'saykoai_useful_plugin_deactivate';
			case 'activate':
				return 'saykoai_useful_plugin_activate';
			default:
				return 'saykoai_useful_plugin_install';
		}
	}

	function getButtonClasses(action) {
		if (action === 'deactivate') {
			return 'button py-2 px-4 bg-gray-100 text-gray-700 rounded hover:bg-gray-200 transition-colors';
		}

		return 'button py-2 px-4 bg-blue-50 text-blue-700 rounded hover:bg-blue-100 transition-colors';
	}

	function updateButton($button, action, label) {
		$button
			.data('action', action)
			.attr('data-action', action)
			.removeClass('bg-gray-100 text-gray-700 hover:bg-gray-200 bg-blue-50 text-blue-700 hover:bg-blue-100')
			.addClass(getButtonClasses(action))
			.find('.saykoai-useful-plugin-action-label')
			.text(label);
	}

	function showError($card, message) {
		var $error = $card.find('.saykoai-useful-plugin-error');

		if (!$error.length) {
			$error = $('<p class="saykoai-useful-plugin-error text-sm text-red-600 mt-2"></p>');
			$card.find('.plugin-actions').append($error);
		}

		$error.text(message).show();
	}

	function clearError($card) {
		$card.find('.saykoai-useful-plugin-error').remove();
	}

	function requestPluginAction(slug, action) {
		return $.ajax({
			url: window.saykoaiUsefulPlugins.ajax_url,
			type: 'POST',
			data: {
				action: getAjaxAction(action),
				nonce: window.saykoaiUsefulPlugins.nonce,
				slug: slug,
			},
		});
	}

	function runPluginAction($button) {
		var $card = $button.closest('.saykoai-useful-plugin-card');
		var slug = $button.data('slug');
		var action = $button.data('action');
		var originalLabel = $button.find('.saykoai-useful-plugin-action-label').text();
		var $spinner = $button.find('.saykoai-useful-plugin-spinner');

		clearError($card);
		$button.prop('disabled', true);
		$button.find('.saykoai-useful-plugin-action-label').text(getLoadingLabel(action));
		$spinner.show();

		requestPluginAction(slug, action)
			.done(function (response) {
				if (!response.success || !response.data) {
					var message = response.data && response.data.coming_soon
						? getI18n('coming_soon', 'This feature will soon be available through the official WordPress.org repository.')
						: (response.data && response.data.message
							? response.data.message
							: getI18n('generic_error', 'Something went wrong. Please try again.'));
					showError($card, message);
					updateButton($button, action, originalLabel);
					return;
				}

				updateButton($button, response.data.action, response.data.label);
			})
			.fail(function () {
				showError($card, getI18n('generic_error', 'Something went wrong. Please try again.'));
				updateButton($button, action, originalLabel);
			})
			.always(function () {
				$spinner.hide();
				$button.prop('disabled', false);
			});
	}

	$(document).ready(function () {
		var $tab = $('.saykoai-useful-plugins-tab');

		if (!$tab.length || !window.saykoaiUsefulPlugins) {
			return;
		}

		$tab.on('click', '.saykoai-useful-plugin-action', function (event) {
			event.preventDefault();
			runPluginAction($(this));
		});
	});
})(jQuery);
