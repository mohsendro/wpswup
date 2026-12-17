import { defineConfig } from 'vite';

export default defineConfig({
	build: {
		outDir: 'assets/dist',
		emptyOutDir: true,
		lib: {
			entry: 'src/js/index.js',
			formats: ['iife'],
			name: 'WPSwupBundle',
			fileName: () => 'wpswup.js',
		},
		rollupOptions: {
			output: {
				inlineDynamicImports: true,
			},
		},
		target: 'es2018',
		minify: 'esbuild',
		sourcemap: false,
	},
});
