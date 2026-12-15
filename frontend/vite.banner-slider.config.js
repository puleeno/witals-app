import { defineConfig } from 'vite';
import solid from 'vite-plugin-solid';

// Builds the banner-slider workspace (source ported from
// ../slider-builder/src) as a standalone IIFE bundle consumed by
// resources/views/banner-slider/edit.stempler.php via AssetManager:
//
//   public/js/banner-slider-builder.js
//   public/css/banner-slider-builder.css
export default defineConfig({
  plugins: [solid()],
  publicDir: false,
  build: {
    outDir: '../public',
    emptyOutDir: false,
    target: 'es2020',
    lib: {
      entry: 'src/banner-slider/main.jsx',
      formats: ['iife'],
      name: 'BannerSliderBuilder',
      fileName: () => 'js/banner-slider-builder.js',
    },
    rollupOptions: {
      output: {
        inlineDynamicImports: true,
        // Never let the CSS bundle fall back to Rollup's default `[name]`
        // (which resolves to `style.css` and would clobber the site stylesheet).
        assetFileNames: (assetInfo) => {
          const name = assetInfo?.name || assetInfo?.names?.[0] || '';
          return name.endsWith('.css')
            ? 'css/banner-slider-builder[extname]'
            : 'css/[name][extname]';
        },
      },
    },
  },
});
