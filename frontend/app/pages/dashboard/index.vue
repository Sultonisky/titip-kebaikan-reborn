<script setup lang="ts">
// Auth + dashboard layout come from pages/dashboard.vue

useSeoMeta({
  title: 'Ringkasan | Titip Kebaikan',
  description: 'Ringkasan ruang kerja Titip Kebaikan.'
})

useHead({
  htmlAttrs: {
    lang: 'id'
  }
})

const auth = useAuthStore()

const summaryCards = [
  {
    title: 'Kampanye aktif',
    icon: 'i-lucide-heart',
    note: 'Data kampanye akan tampil di sini.'
  },
  {
    title: 'Donasi terkumpul',
    icon: 'i-lucide-wallet',
    note: 'Ringkasan donasi akan tampil di sini.'
  },
  {
    title: 'Donatur',
    icon: 'i-lucide-users',
    note: 'Ringkasan donatur akan tampil di sini.'
  }
] as const
</script>

<template>
  <div class="space-y-6">
    <section class="space-y-1">
      <h1 class="text-2xl font-semibold tracking-tight text-highlighted">
        Selamat datang<span v-if="auth.user">, {{ auth.user.name }}</span>
      </h1>
      <p class="text-muted">
        Ringkasan ruang kerja Titip Kebaikan. Metrik akan terisi setelah API dashboard tersedia.
      </p>
    </section>

    <section class="space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-semibold text-highlighted">
          Ringkasan
        </h2>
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
          :ui="{ root: 'bg-default shadow-sm ring-1 ring-default', body: 'space-y-3' }"
        >
          <div class="flex items-center justify-between gap-3">
            <span class="font-medium text-muted">{{ card.title }}</span>
            <span class="grid size-9 place-items-center rounded-lg bg-elevated text-muted">
              <UIcon
                :name="card.icon"
                class="size-4"
                aria-hidden="true"
              />
            </span>
          </div>
          <p class="text-3xl font-semibold tracking-tight text-highlighted">
            —
          </p>
          <p class="text-muted">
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
          <p class="mt-1 text-muted">
            Perubahan penting akan ditampilkan di bagian ini.
          </p>
        </div>
      </template>

      <DashboardEmpty
        icon="i-lucide-activity"
        title="Belum ada aktivitas"
        description="Bagian ini akan menampilkan aktivitas setelah API dashboard tersedia."
      />
    </UCard>
  </div>
</template>
