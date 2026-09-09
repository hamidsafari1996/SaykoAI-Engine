import { defineConfig } from 'vite';
import { transform } from 'esbuild';
import { resolve } from 'node:path';
import { readFileSync, writeFileSync, mkdirSync } from 'node:fs';

const rootDir = resolve(__dirname);
const resourcesDir = resolve(rootDir, 'resources/admin');
const outputDir = resolve(rootDir, 'assets/admin');

const adminScripts = [
	'admin-dashboard.js',
	'admin-plugin-installer.js',
	'admin-theme-installer.js',
	'starter-sites.js',
	'useful-plugins.js',
];

function minifyAdminScripts(minify) {
	return {
		name: 'saykoai-minify-admin-scripts',
		apply: 'build',
		async closeBundle() {
			const jsOutputDir = resolve(outputDir, 'js');
			mkdirSync(jsOutputDir, { recursive: true });

			for (const file of adminScripts) {
				const sourcePath = resolve(resourcesDir, 'js', file);
				const targetPath = resolve(jsOutputDir, file);
				const source = readFileSync(sourcePath, 'utf8');
				const { code } = await transform(source, {
					minify,
					target: 'es2015',
					legalComments: 'none',
				});

				writeFileSync(targetPath, code);
			}
		},
	};
}

export default defineConfig(({ mode }) => ({
	plugins: [minifyAdminScripts(mode === 'production')],
	build: {
		outDir: outputDir,
		emptyOutDir: false,
		cssMinify: mode === 'production',
		rollupOptions: {
			input: {
				'css/admin-min': resolve(resourcesDir, 'css/admin.css'),
			},
			output: {
				assetFileNames: (assetInfo) => {
					if (assetInfo.name && assetInfo.name.endsWith('.css')) {
						return 'css/admin-min.css';
					}

					return 'assets/[name][extname]';
				},
			},
		},
	},
}));
