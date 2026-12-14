<script setup lang="ts">
import { loginSchema, type LoginInput } from '~/utils/validation'
import logoUrl from '~/assets/css/images/images/logo.png'

/* eslint-disable better-tailwindcss/no-unknown-classes */

definePageMeta({
  middleware: ['guest'],
  layout: false
})

useSeoMeta({
  title: 'Titip Kebaikan',
  description: 'Berbagi kebaikan untuk masa depan yang lebih baik.'
})

useHead({
  htmlAttrs: {
    lang: 'id'
  }
})

const auth = useAuthStore()
const state = reactive<LoginInput>({
  email: '',
  password: '',
  remember: false
})
const submitting = ref(false)
const formError = ref('')
const showPassword = ref(false)

function getErrorStatus(error: unknown): number | undefined {
  if (typeof error !== 'object' || error === null) {
    return undefined
  }

  if ('statusCode' in error && typeof error.statusCode === 'number') {
    return error.statusCode
  }

  if ('status' in error && typeof error.status === 'number') {
    return error.status
  }

  return undefined
}

async function submit(): Promise<void> {
  submitting.value = true
  formError.value = ''

  try {
    await auth.loginUser(state)
    await navigateTo('/dashboard')
  } catch (error: unknown) {
    const status = getErrorStatus(error)
    formError.value = status === 422
      ? 'Email atau password tidak valid.'
      : status === 419
        ? 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.'
        : 'Gagal masuk. Silakan coba beberapa saat lagi.'
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="login-page">
    <div
      class="login-decoration login-decoration--top"
      aria-hidden="true"
    />
    <div
      class="login-decoration login-decoration--bottom"
      aria-hidden="true"
    />

    <section
      class="login-card"
      aria-label="Selamat Datang di Titip Kebaikan"
    >
      <div class="login-brand">
        <div class="brand-content">
          <img
            class="brand-mark"
            :src="logoUrl"
            alt="Logo Yayasan At-Tarbiyah Pintu Air Jakarta"
          >

          <div class="brand-name">
            <span>Titip</span>
            <span>Kebaikan</span>
          </div>

          <svg
            class="brand-underline"
            viewBox="0 0 160 14"
            fill="none"
            aria-hidden="true"
          >
            <path
              d="M5 10C44 0 116 0 155 10"
              stroke="currentColor"
              stroke-linecap="round"
              stroke-width="7"
            />
          </svg>

          <p class="brand-tagline">
            Berbagi kebaikan,<br>
            untuk masa depan yang lebih baik
          </p>
        </div>
      </div>

      <div class="login-content">
        <div class="login-form-wrap">
          <header class="login-heading">
            <h1>Selamat Datang!</h1>
            <p class="login-subtitle">
              Mari bersama menghadirkan lebih banyak kebaikan.
            </p>
          </header>

          <UForm
            :schema="loginSchema"
            :state="state"
            class="login-form"
            @submit="submit"
          >
            <UFormField
              name="email"
              label="Email"
              class="login-field"
              :ui="{ label: 'sr-only' }"
            >
              <UInput
                v-model="state.email"
                type="email"
                autocomplete="username"
                placeholder="Email"
                size="xl"
                class="w-full"
              >
                <template #leading>
                  <UIcon
                    name="i-lucide-user-round"
                    class="size-5 text-neutral-500"
                  />
                </template>
              </UInput>
            </UFormField>

            <UFormField
              name="password"
              label="Password"
              class="login-field"
              :ui="{ label: 'sr-only' }"
            >
              <UInput
                v-model="state.password"
                :type="showPassword ? 'text' : 'password'"
                autocomplete="current-password"
                placeholder="Password"
                size="xl"
                class="w-full"
              >
                <template #leading>
                  <UIcon
                    name="i-lucide-lock-keyhole"
                    class="size-5 text-neutral-500"
                  />
                </template>
                <template #trailing>
                  <button
                    type="button"
                    class="password-toggle"
                    :aria-label="showPassword ? 'Sembunyikan password' : 'Tampilkan password'"
                    :aria-pressed="showPassword"
                    @click="showPassword = !showPassword"
                  >
                    <UIcon
                      :name="showPassword ? 'i-lucide-eye' : 'i-lucide-eye-off'"
                      class="size-5"
                    />
                  </button>
                </template>
              </UInput>
            </UFormField>

            <div class="login-options">
              <UCheckbox
                v-model="state.remember"
                label="Ingat saya"
                color="primary"
              />
            </div>

            <div
              v-if="formError"
              class="login-error"
              role="alert"
            >
              <UIcon
                name="i-lucide-circle-alert"
                class="login-error-icon"
                aria-hidden="true"
              />
              <div>
                <p class="login-error-title">
                  Tidak dapat masuk
                </p>
                <p class="login-error-description">
                  {{ formError }}
                </p>
              </div>
            </div>

            <UButton
              type="submit"
              block
              size="xl"
              :loading="submitting"
              class="login-submit"
            >
              <span>Masuk</span>
              <UIcon
                name="i-lucide-arrow-right"
                class="size-5"
              />
            </UButton>
          </UForm>
        </div>
      </div>
    </section>

    <footer class="login-footer">
      <AppCopyright />
    </footer>
  </div>
</template>

<style scoped>
.login-page {
  --login-green: #08733d;
  --login-lime: #b7fa43;
  position: relative;
  display: grid;
  width: 100%;
  min-height: 100vh;
  grid-template-rows: 1fr auto;
  place-items: center;
  overflow: hidden;
  padding: 48px 24px;
  background:
    radial-gradient(ellipse at 50% 48%, rgb(255 255 255 / 96%) 0, rgb(250 255 244 / 92%) 48%, transparent 78%),
    #fbfef8;
  font-family: var(--font-sans);
}

.login-decoration {
  position: absolute;
  z-index: 0;
  pointer-events: none;
  background: linear-gradient(135deg, #d5ff90, #b9f74d);
  opacity: 0.24;
}

.login-decoration--top {
  top: -110px;
  left: -100px;
  width: 420px;
  height: 270px;
  border-radius: 0 0 75% 0;
  transform: rotate(-12deg);
}

.login-decoration--bottom {
  right: -100px;
  bottom: -155px;
  width: 540px;
  height: 280px;
  border-radius: 80% 0 0;
  transform: rotate(-11deg);
}

.login-card {
  position: relative;
  z-index: 1;
  grid-row: 1;
  display: grid;
  width: min(100%, 1120px);
  min-height: 500px;
  grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
  overflow: hidden;
  border: 1px solid rgb(255 255 255 / 85%);
  border-radius: 22px;
  background: rgb(255 255 255 / 88%);
  box-shadow: 0 24px 70px rgb(52 94 38 / 10%);
  backdrop-filter: blur(12px);
}

.login-footer {
  z-index: 1;
  grid-row: 2;
  width: 100%;
  padding-top: 20px;
  text-align: center;
}

.login-footer :deep(p) {
  color: #788378;
}

.login-brand {
  position: relative;
  display: grid;
  overflow: hidden;
  place-items: center;
  padding: 52px 32px;
  background:
    radial-gradient(ellipse at 13% 98%, rgb(193 252 92 / 88%) 0 16%, transparent 16.2%),
    radial-gradient(ellipse at 0% 0%, rgb(201 255 131 / 75%) 0 25%, transparent 25.2%),
    linear-gradient(145deg, #f3ffe5, #f8fff2 75%);
}

.login-brand::before,
.login-brand::after {
  position: absolute;
  width: 180px;
  height: 180px;
  border: 1px solid rgb(117 199 44 / 13%);
  border-radius: 50%;
  content: "";
}

.login-brand::before {
  top: -105px;
  right: -70px;
}

.login-brand::after {
  bottom: -125px;
  left: -100px;
  width: 250px;
  height: 250px;
}

.brand-content {
  position: relative;
  z-index: 1;
  display: flex;
  align-items: center;
  flex-direction: column;
  text-align: center;
}

.brand-mark {
  width: 148px;
  height: 142px;
  margin-bottom: 15px;
  object-fit: contain;
}

.brand-name {
  display: flex;
  flex-direction: column;
  color: #086c39;
  font-size: clamp(2.4rem, 4vw, 3.15rem);
  font-weight: 800;
  letter-spacing: -0.055em;
  line-height: 0.98;
}

.brand-underline {
  width: 136px;
  margin-top: 7px;
  color: #a9ed43;
}

.brand-tagline {
  margin: 20px 0 0;
  color: #4c6c56;
  font-size: 0.98rem;
  font-weight: 500;
  line-height: 1.5;
}

.login-content {
  display: grid;
  align-items: center;
  padding: 64px clamp(36px, 7vw, 88px);
}

.login-form-wrap {
  width: 100%;
  max-width: 430px;
  margin-inline: auto;
}

.login-heading {
  margin-bottom: 32px;
}

.login-heading h1 {
  margin: 0;
  color: #086c39;
  font-size: clamp(2rem, 3.2vw, 2.45rem);
  font-weight: 800;
  letter-spacing: -0.045em;
  line-height: 1.15;
}

.login-subtitle {
  margin: 9px 0 0;
  color: #6b7280;
  font-size: 1.08rem;
}

.login-form {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.login-field :deep(input) {
  min-height: 52px;
  border-color: #e2e5e7 !important;
  border-radius: 12px;
  background-color: #fff !important;
  color: #3f454b !important;
  color-scheme: light;
  font-size: 0.98rem;
}

.login-field :deep(input::placeholder) {
  color: #85898e;
  opacity: 1;
}

.login-options :deep(label) {
  color: #40464d;
}

.password-toggle {
  display: grid;
  padding: 4px;
  place-items: center;
  border-radius: 6px;
  color: #73777d;
}

.password-toggle:hover {
  color: #1f2937;
}

.password-toggle:focus-visible {
  outline: 2px solid var(--login-green);
  outline-offset: 2px;
}

.login-options {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-top: -2px;
  color: #40464d;
  font-size: 0.9rem;
}

.login-error {
  display: grid;
  grid-template-columns: 20px 1fr;
  align-items: start;
  gap: 0 10px;
  padding: 12px 14px;
  border: 1px solid #f3c6c7;
  border-radius: 12px;
  background: #fff5f5;
  color: #8b2c2c;
}

.login-error-icon {
  width: 20px;
  height: 20px;
  margin-top: 1px;
  color: #c2413b;
}

.login-error-title,
.login-error-description {
  margin: 0;
  font-size: 0.88rem;
  line-height: 1.4;
}

.login-error-title {
  font-weight: 700;
}

.login-error-description {
  margin-top: 2px;
  color: #794646;
}

.login-submit {
  min-height: 56px;
  justify-content: center;
  gap: 10px;
  border: 0;
  border-radius: 15px;
  background: linear-gradient(100deg, #b4f63d, #a9f331);
  color: #075d32;
  font-size: 1.08rem;
  font-weight: 750;
  box-shadow: 0 8px 18px rgb(145 212 36 / 16%);
  transition: filter 160ms ease, transform 160ms ease;
}

.login-submit:hover {
  filter: brightness(0.97);
  transform: translateY(-1px);
}

@media (max-width: 700px) {
  .login-page {
    min-height: 100vh;
    padding: 24px 16px;
  }

  .login-decoration--top {
    top: -160px;
    left: -160px;
  }

  .login-decoration--bottom {
    right: -230px;
    bottom: -180px;
  }

  .login-card {
    max-width: 480px;
    grid-template-columns: 1fr;
    border-radius: 20px;
  }

  .login-brand {
    min-height: 220px;
    padding: 28px 20px 24px;
  }

  .brand-mark {
    width: 100px;
    height: 96px;
    margin-bottom: 15px;
  }

  .brand-name {
    flex-direction: row;
    gap: 8px;
    font-size: 1.8rem;
  }

  .brand-underline,
  .brand-tagline {
    display: none;
  }

  .login-content {
    padding: 32px 26px 36px;
  }

  .login-heading {
    margin-bottom: 24px;
  }

  .login-heading h1 {
    font-size: 1.9rem;
  }

  .login-subtitle {
    font-size: 0.98rem;
  }
}

@media (prefers-reduced-motion: reduce) {
  .login-submit {
    transition: none;
  }
}
</style>
