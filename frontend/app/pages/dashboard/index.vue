<script setup lang="ts">
import type { DashboardSummary } from '~/types/dashboard'
import { fetchDashboardSummary } from '~/services/dashboard'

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
const toast = useToast()
const summary = ref<DashboardSummary | null>(null)
const loading = ref(false)
const loadError = ref(false)

const moneyFormatter = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0
})

const monthFormatter = new Intl.DateTimeFormat('id-ID', {
  month: 'short',
  timeZone: 'UTC'
})

const summaryCards = computed(() => {
  const cards = []

  if (summary.value?.campaigns) {
    cards.push({
      title: 'Kampanye aktif',
      icon: 'i-lucide-heart',
      value: String(summary.value.campaigns.active_count),
      note: `Dari ${summary.value.campaigns.total_count} kampanye`
    })
  }

  if (summary.value?.donations) {
    cards.push({
      title: 'Donasi terkumpul',
      icon: 'i-lucide-wallet',
      value: formatAmount(summary.value.donations.completed_amount),
      note: `${summary.value.donations.pending_count} donasi menunggu · ${formatAmount(summary.value.donations.pending_amount)}`
    })
  }

  if (summary.value?.donors) {
    cards.push({
      title: 'Donatur aktif',
      icon: 'i-lucide-users',
      value: String(summary.value.donors.completed_donors_count),
      note: `${summary.value.donors.registered_count} donatur terdaftar`
    })
  }

  return cards
})

const monthlyDonations = computed(() => summary.value?.donations?.monthly_completed_amounts ?? [])
const maxMonthlyAmount = computed(() =>
  Math.max(0, ...monthlyDonations.value.map(item => Number(item.amount)))
)

function formatAmount(value: string): string {
  const amount = Number(value)
  return Number.isFinite(amount) ? moneyFormatter.format(amount) : '—'
}

function monthLabel(month: number): string {
  return monthFormatter.format(new Date(Date.UTC(2020, month - 1, 1)))
}

function monthlyBarHeight(value: string): string {
  const amount = Number(value)
  if (amount <= 0 || maxMonthlyAmount.value <= 0) return '0%'

  return `${Math.max(4, (amount / maxMonthlyAmount.value) * 100)}%`
}

function errorDescription(error: unknown): string {
  const status = typeof error === 'object' && error !== null && 'statusCode' in error
    ? (error as { statusCode: number }).statusCode
    : undefined

  if (status === 401) return 'Sesi berakhir. Silakan masuk kembali.'
  if (status === 403) return 'Akun Anda tidak memiliki izin.'
  return 'Silakan coba lagi.'
}

async function loadSummary(): Promise<void> {
  loading.value = true
  loadError.value = false

  try {
    summary.value = await fetchDashboardSummary()
  } catch (error: unknown) {
    summary.value = null
    loadError.value = true
    toast.add({
      title: 'Gagal memuat ringkasan dashboard',
      description: errorDescription(error),
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void loadSummary()
})
</script>

<template>
  <div class="space-y-6">
    <section class="space-y-1">
      <h1 class="text-2xl font-semibold tracking-tight text-highlighted">
        Selamat datang<span v-if="auth.user">, {{ auth.user.name }}</span>
      </h1>
      <p class="text-muted">
        Ringkasan operasional Titip Kebaikan berdasarkan data yang dapat Anda akses.
      </p>
    </section>

    <section class="space-y-3">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h2 class="font-semibold text-highlighted">
          Ringkasan
        </h2>
        <UBadge
          :label="loading ? 'Memuat' : 'Data terbaru'"
          :color="loading ? 'neutral' : 'success'"
          variant="subtle"
        />
      </div>

      <div
        v-if="loading"
        class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
      >
        <UCard
          v-for="index in 3"
          :key="index"
          :ui="{ root: 'bg-default shadow-sm ring-1 ring-default', body: 'space-y-3' }"
        >
          <USkeleton class="h-5 w-32" />
          <USkeleton class="h-9 w-40" />
          <USkeleton class="h-4 w-48" />
        </UCard>
      </div>

      <div
        v-else-if="loadError"
        class="space-y-3"
      >
        <UAlert
          title="Ringkasan tidak dapat dimuat"
          description="Data dashboard gagal diambil."
          color="error"
          icon="i-lucide-circle-alert"
        />
        <UButton
          label="Coba lagi"
          icon="i-lucide-refresh-cw"
          variant="soft"
          @click="loadSummary"
        />
      </div>

      <DashboardEmpty
        v-else-if="summaryCards.length === 0"
        icon="i-lucide-chart-no-axes-column-increasing"
        title="Metrik belum tersedia"
        description="Akun Anda belum memiliki izin untuk melihat ringkasan metrik."
      />

      <div
        v-else
        class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3"
      >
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
            {{ card.value }}
          </p>
          <p class="text-muted">
            {{ card.note }}
          </p>
        </UCard>
      </div>
    </section>

    <UCard
      v-if="summary?.donations"
      :ui="{ root: 'bg-default shadow-sm ring-1 ring-default' }"
    >
      <template #header>
        <div>
          <h2 class="font-semibold text-highlighted">
            Tren donasi {{ summary.year }}
          </h2>
          <p class="mt-1 text-muted">
            Total donasi berhasil per bulan.
          </p>
        </div>
      </template>

      <div
        class="grid h-56 grid-cols-6 items-end gap-3 sm:grid-cols-12"
        role="img"
        :aria-label="`Tren donasi berhasil per bulan pada tahun ${summary.year}`"
      >
        <div
          v-for="item in monthlyDonations"
          :key="item.month"
          class="flex h-full flex-col items-center justify-end gap-2"
          :title="`${monthLabel(item.month)}: ${formatAmount(item.amount)}`"
        >
          <div class="flex h-40 w-full items-end rounded-t bg-elevated">
            <div
              class="w-full rounded-t bg-primary"
              :style="{ height: monthlyBarHeight(item.amount) }"
              aria-hidden="true"
            />
          </div>
          <span class="text-xs text-muted">{{ monthLabel(item.month) }}</span>
        </div>
      </div>
    </UCard>

    <UCard :ui="{ root: 'bg-default shadow-sm ring-1 ring-default' }">
      <template #header>
        <div>
          <h2 class="font-semibold text-highlighted">
            Aktivitas terbaru
          </h2>
          <p class="mt-1 text-muted">
            Riwayat aktivitas akan dihubungkan pada tahap berikutnya.
          </p>
        </div>
      </template>

      <DashboardEmpty
        icon="i-lucide-activity"
        title="Aktivitas belum terhubung"
        description="Notifikasi dan riwayat aktivitas belum menjadi bagian dari ringkasan dashboard."
      />
    </UCard>
  </div>
</template>
