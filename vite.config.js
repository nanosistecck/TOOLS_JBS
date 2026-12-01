import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import { VitePWA } from 'vite-plugin-pwa';

export default defineConfig({
  plugins: [
    laravel({
      input: 'resources/js/config/app.js',
      refresh: true,
    }),
    vue({
      template: {
        transformAssetUrls: {
          base: null,
          includeAbsolute: false,
        },
      },
    }),
    VitePWA({
      registerType: 'autoUpdate',
      includeAssets: ['icons/tools-forms.svg', 'robots.txt', 'icons/tools-forms-180.png'],
      manifest: {
        name: 'Tools Forms',
        short_name: 'Tools Forms',
        description: 'Formulários, modelos Word e documentos para serviços administrativos',
        theme_color: '#4a90e2',
        background_color: '#ffffff',
        display: 'standalone',
        lang: 'pt-BR',
        categories: ['business', 'productivity'],
        start_url: '/',
        icons: [
          {
            src: '/icons/tools-forms-192.png',
            sizes: '192x192',
            type: 'image/png'
          },
          {
            src: '/icons/tools-forms-512.png',
            sizes: '512x512',
            type: 'image/png'
          }
        ]
      },
      workbox: {
        globPatterns: ['**/*.{js,css,html,ico,png,svg}'],
        runtimeCaching: [
          {
            urlPattern: ({ request }) =>
              request.destination === 'document' ||
              request.destination === 'script' ||
              request.destination === 'style',
            handler: 'StaleWhileRevalidate',
            options: {
              cacheName: 'app-cache',
              expiration: {
                maxEntries: 200,
                maxAgeSeconds: 60 * 60 * 24 * 30, // 30 dias
              },
            },
          },
          {
            urlPattern: ({ url }) => url.origin === self.origin,
            handler: 'NetworkFirst',
            options: {
              cacheName: 'local-resources',
            },
          },
        ],
      }
    })
  ],
  css: {
    preprocessorOptions: {
      scss: {
        api: 'modern',
        silenceDeprecations: ['legacy-js-api'],
      },
    },
  },
  resolve: {
    alias: {
      '@PagesVuejs': 'resources/PagesVuejs',
      '@resources': 'resources',
    },
  },
  server: {
    watch: true,
  },
});
