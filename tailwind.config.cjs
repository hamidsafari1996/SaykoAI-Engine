/** @type {import('tailwindcss').Config} */
module.exports = {
	content: [
		'./includes/admin/**/*.php',
		'./resources/admin/js/**/*.js',
	],
	theme: {
		extend: {
			colors: {
				'saykoai-green': '#66c71c',
				'saykoai-dark-green': '#10c272',
				'saykoai-dark-gray': '#4d4e51',
				'saykoai-dark-gray-2': '#2e2f31',
				'saykoai-dark-gray-3': '#7e7f82',
			},
		},
	},
	plugins: [],
};
