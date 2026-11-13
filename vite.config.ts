import { defineConfig } from 'vite'
import laravel from 'laravel-vite-plugin'
import vue from '@vitejs/plugin-vue'
import tailwindcss from '@tailwindcss/vite'
import { fileURLToPath, URL } from 'node:url'

export default defineConfig({
  plugins: [
    laravel({
      input: ['resources/css/app.css', 'resources/js/app.ts'],
      refresh: true,
    }),
    vue({
      template: {
        transformAssetUrls: {
          // Let Vite resolve <img src> in SFCs, but never rewrite the model
          // URLs the API supplies — those are runtime data, not build assets.
          base: null,
          includeAbsolute: false,
        },
      },
    }),
    tailwindcss(),
  ],
  server: {
    watch: {
      // Runtime output, not source. Every request writes a session/cache file
      // under storage/, and watching it turns each page load into a full
      // reload — an endless loop in the browser.
      ignored: [
        '**/storage/**',
        '**/bootstrap/cache/**',
        '**/vendor/**',
        '**/database/*.sqlite*',
        '**/scripts/qa/out/**',
        '**/test-results/**',
        '**/public/build/**',
      ],
    },
  },
  resolve: {
    alias: {
      '@': fileURLToPath(new URL('./resources/js', import.meta.url)),
    },
  },
  build: {
    // three.js core is ~600 KB minified on its own and is split out on
    // purpose; the warning would fire on every build and say nothing new.
    chunkSizeWarningLimit: 700,
    rollupOptions: {
      output: {
        manualChunks: vendorChunk,
      },
    },
  },
})

/**
 * Stable, cache-friendly vendor chunks (docs/architecture.md §15.1).
 *
 * Library code changes far less often than app code, so it gets chunks of its
 * own whose hashes survive an app-only deploy:
 *
 * - `vendor`       vue, @inertiajs, axios and their dependencies. Loaded by the
 *                  entry, so every page pays it once and repeat visits reuse it.
 * - `three`        three.js core. Shared by the organ viewer (anatomy/) and the
 *                  body atlas (anatomy/atlas/) — one chunk, never two copies.
 * - `three-addons` the three/examples modules both viewers import statically
 *                  (OrbitControls, BufferGeometryUtils).
 * - `gsap`         camera tweens; only the viewers use it.
 *
 * Deliberately *not* assigned: the glTF/KTX2 loaders, the meshopt decoder and
 * the Basis transcoder. They stay behind the dynamic imports in
 * anatomy/AssetManager.ts and anatomy/gltfLoader.ts, so they download only
 * when a model is actually loaded (and KTX2 only when a model uses it).
 * Grouping them here would hoist them into the static graph of every viewer.
 */
function vendorChunk(id: string): string | undefined {
  const path = id.replace(/\\/g, '/')

  if (!path.includes('/node_modules/')) return undefined

  if (/\/node_modules\/three\/(build|src)\//.test(path)) return 'three'

  if (/\/node_modules\/three\/examples\/jsm\/(controls|utils)\//.test(path)) return 'three-addons'

  if (path.includes('/node_modules/gsap/')) return 'gsap'

  // Everything else under three/ (loaders, decoders) is split by its dynamic
  // import boundary, not grouped.
  if (path.includes('/node_modules/three/')) return undefined

  return 'vendor'
}
