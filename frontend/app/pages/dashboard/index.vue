<script setup lang="ts">
definePageMeta({
  middleware: ['auth'],
  layout: 'dashboard'
})

useSeoMeta({
  title: 'Dashboard | Titip Kebaikan',
  description: 'Ringkasan ruang kerja Titip Kebaikan.'
})

useHead({
  htmlAttrs: {
    lang: 'id'
  }
})

const auth = useAuthStore()

const summaryCards = [{
  title: 'Kampanye aktif',
  icon: 'i-lucide-heart',
  note: 'Data kampanye akan tampil di sini.'
}, {
  title: 'Donasi terkumpul',
  icon: 'i-lucide-wallet',
  note: 'Ringkasan donasi akan tampil di sini.'
}, {
  title: 'Donatur',
  icon: 'i-lucide-users',
  note: 'Ringkasan donatur akan tampil di sini.'
}]
</script>

<template>
  <div class="flex flex-col gap-6">
    <section class="relative isolate overflow-hidden rounded-2xl bg-primary-700 px-6 py-7 text-white shadow-sm sm:px-8 sm:py-9">
      <div
        class="absolute -end-12 -top-20 -z-10 size-64 rounded-full bg-primary-500/30 blur-2xl"
        aria-hidden="true"
      />
      <p class="text-sm font-medium text-primary-100">
        Titip Kebaikan
      </p>
      <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">
        Selamat datang<span v-if="auth.user">, {{ auth.user.name }}</span>!
      </h1>
      <p class="mt-3 max-w-2xl text-sm leading-6 text-primary-50 sm:text-base">
        Ruang kerja untuk mengelola kegiatan kebaikan. Ringkasan akan muncul setelah data tersedia.
      </p>
    </section>

    <section class="flex flex-col gap-4">
      <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
          <h2 class="text-lg font-semibold text-highlighted">
            Ringkasan
          </h2>
          <p class="mt-1 text-sm text-muted">
            Data akan terhubung saat API dashboard tersedia.
          </p>
        </div>
        <UBadge
          label="Menunggu API"
          color="neutral"
          variant="subtle"
        />
      </div>

      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <UCard
          v-for="card in summaryCards"
          :key="card.title"
          :ui="{ root: 'bg-default shadow-sm ring-1 ring-default', header: 'pb-0' }"
        >
          <template #header>
            <div class="flex items-center justify-between gap-3">
              <span class="text-sm font-medium text-muted">{{ card.title }}</span>
              <span class="grid size-10 place-items-center rounded-xl bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300">
                <UIcon
                  :name="card.icon"
                  class="size-5"
                  aria-hidden="true"
                />
              </span>
            </div>
          </template>

          <div class="flex items-center justify-between gap-3">
            <span class="text-3xl font-semibold tracking-tight text-highlighted">—</span>
            <UBadge
              label="Belum tersedia"
              color="neutral"
              variant="subtle"
            />
          </div>
          <p class="mt-3 text-sm text-dimmed">
            {{ card.note }}
          </p>
        </UCard>
      </div>
    </section>

    <UCard :ui="{ root: 'bg-default shadow-sm ring-1 ring-default' }">
      <template #header>
        <div>
          <h2 class="font-semibold text-highlighted">
            Aktivitas terbaru
          </h2>
          <p class="mt-1 text-sm text-muted">
            Perubahan penting akan ditampilkan di bagian ini.
          </p>
        </div>
      </template>

      <div class="flex flex-col items-center gap-3 py-8 text-center">
        <span class="grid size-12 place-items-center rounded-full bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300">
          <UIcon
            name="i-lucide-activity"
            class="size-5"
            aria-hidden="true"
          />
        </span>
        <p class="font-medium text-highlighted">
          Belum ada data aktivitas
        </p>
        <p class="max-w-md text-sm leading-6 text-muted">
          Bagian ini akan menampilkan aktivitas setelah API dashboard tersedia.
        </p>
      </div>
    </UCard>
  </div>
</template>
