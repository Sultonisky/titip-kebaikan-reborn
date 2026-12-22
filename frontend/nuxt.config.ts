// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  modules: [
    '@nuxt/eslint',
    '@nuxt/ui',
    '@pinia/nuxt',
    '@vueuse/nuxt',
    '@nuxt/test-utils/module'
  ],

  devtools: {
    enabled: process.env.NUXT_DISABLE_DEVTOOLS !== 'true'
  },

  css: ['~/assets/css/main.css'],

  ui: {
    eslint: {
      rules: {
        'no-unknown-classes': 'error',
        'no-conflicting-classes': 'error',
        'no-palette-colors': 'error'
      }
    }
  },

  // Overridden by NUXT_PUBLIC_API_BASE_URL when set.
  runtimeConfig: {
    public: {
      apiBaseUrl: 'http://localhost:8000/api/v1',
      // Midtrans Core API client key for optional card tokenization (not Snap).
      // Override via NUXT_PUBLIC_MIDTRANS_CLIENT_KEY.
      midtransClientKey: ''
    }
  },

  routeRules: {
    '/': { prerender: true },
    // Sanctum cookies are on the API origin; dashboard auth restore is client-only.
    '/dashboard': { ssr: false },
    '/dashboard/**': { ssr: false },
    '/login': { ssr: false }
  },

  compatibilityDate: '2026-06-30',

  eslint: {
    config: {
      stylistic: {
        commaDangle: 'never',
        braceStyle: '1tbs'
      }
    }
  }
})
