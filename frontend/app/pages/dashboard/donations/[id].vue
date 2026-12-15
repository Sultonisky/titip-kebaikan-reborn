<script setup lang="ts">
import type { DonationRecord, DonationStatus, DonationType } from '~/types/donations'
import { fetchDonation } from '~/services/donations'
import { hasUiPermission } from '~/utils/permissions'

const route = useRoute()
const auth = useAuthStore()
const toast = useToast()

const donationId = computed(() => Number(route.params.id))
const isValidId = computed(() => Number.isSafeInteger(donationId.value) && donationId.value > 0)

const donation = ref<DonationRecord | null>(null)
const loading = ref(false)

const canView = computed(() => hasUiPermission(auth.user, 'donations.view'))

const moneyFormatter = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 2
})

const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
  timeStyle: 'short',
  timeZone: 'Asia/Jakarta'
})

function formatAmount(value: string): string {
  const n = Number(value)
  return Number.isFinite(n) ? moneyFormatter.format(n) : '—'
}

function formatDateTime(value: string | null): string {
  if (!value) return '—'
  const d = new Date(value)
  return Number.isNaN(d.getTime()) ? '—' : dateTimeFormatter.format(d)
}

function statusLabel(status: DonationStatus): string {
  return { pending: 'Menunggu', completed: 'Berhasil', failed: 'Gagal', expired: 'Kedaluwarsa' }[status]
}

function statusColor(status: DonationStatus): 'warning' | 'success' | 'error' | 'neutral' {
  return { pending: 'warning', completed: 'success', failed: 'error', expired: 'neutral' }[status] as 'warning' | 'success' | 'error' | 'neutral'
}

function typeLabel(type: DonationType): string {
  return type === 'one_time' ? 'Sekali' : 'Bulanan'
}

function getErrorMessage(error: unknown, fallback: string): string {
  const status = typeof error === 'object' && error !== null && 'statusCode' in error
    ? (error as { statusCode: number }).statusCode
    : undefined
  if (status === 401) return 'Sesi berakhir. Silakan masuk kembali.'
  if (status === 403) return 'Akun Anda tidak memiliki izin.'
  if (status === 404) return 'Donasi tidak ditemukan.'
  return fallback
}

async function loadDonation(): Promise<void> {
  if (!isValidId.value || !canView.value) {
    return
  }
  loading.value = true
  try {
    donation.value = await fetchDonation(donationId.value)
  } catch (error: unknown) {
    toast.add({ title: 'Gagal memuat donasi', description: getErrorMessage(error, 'Silakan coba lagi.'), color: 'error' })
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  void loadDonation()
})
</script>

<template>
  <div
    v-if="auth.user && canView"
    class="space-y-4"
  >
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <UButton
          to="/dashboard/donations"
          icon="i-lucide-arrow-left"
          color="neutral"
          variant="ghost"
          aria-label="Kembali ke daftar donasi"
        />
        <div>
          <h1 class="text-xl font-semibold text-highlighted">
            {{ donation?.order_id ?? 'Detail donasi' }}
          </h1>
          <p class="text-sm text-muted">
            Informasi lengkap donasi dan pembayaran.
          </p>
        </div>
      </div>
      <div
        v-if="donation"
        class="flex items-center gap-2"
      >
        <UBadge
          :label="statusLabel(donation.status)"
          :color="statusColor(donation.status)"
          variant="subtle"
        />
        <UBadge
          :label="typeLabel(donation.type)"
          :color="donation.type === 'monthly' ? 'primary' : 'neutral'"
          variant="subtle"
        />
      </div>
    </div>

    <DashboardTableSkeleton
      v-if="loading && !donation"
      :columns="3"
    />

    <template v-else-if="donation">
      <div class="grid gap-4 sm:grid-cols-3">
        <UCard>
          <p class="text-sm text-muted">
            Nominal
          </p>
          <p class="mt-1 text-lg font-semibold text-highlighted">
            {{ formatAmount(donation.amount) }}
          </p>
        </UCard>
        <UCard>
          <p class="text-sm text-muted">
            Tanggal donasi
          </p>
          <p class="mt-1 text-lg font-semibold text-highlighted">
            {{ formatDateTime(donation.created_at) }}
          </p>
        </UCard>
        <UCard>
          <p class="text-sm text-muted">
            Kampanye
          </p>
          <p class="mt-1 text-sm font-semibold text-highlighted">
            {{ donation.campaign.name }}
          </p>
          <p class="text-xs text-muted">
            {{ donation.campaign.category.name }}
          </p>
        </UCard>
      </div>

      <div class="grid gap-4 lg:grid-cols-2">
        <UCard>
          <template #header>
            <h2 class="font-semibold text-highlighted">
              Informasi donatur
            </h2>
          </template>
          <dl class="space-y-3">
            <div v-if="donation.is_anonymous">
              <dt class="text-sm text-muted">
                Nama
              </dt>
              <dd class="mt-1 text-sm italic text-muted">
                Hamba Allah (anonim)
              </dd>
            </div>
            <template v-else-if="donation.donor">
              <div>
                <dt class="text-sm text-muted">
                  Nama
                </dt>
                <dd class="mt-1 text-sm text-highlighted">
                  <NuxtLink
                    :to="`/dashboard/donors/${donation.donor.id}`"
                    class="text-primary hover:underline"
                  >
                    {{ donation.donor.name }}
                  </NuxtLink>
                </dd>
              </div>
              <div>
                <dt class="text-sm text-muted">
                  Email
                </dt>
                <dd class="mt-1 text-sm text-highlighted">
                  {{ donation.donor.email ?? '—' }}
                </dd>
              </div>
              <div>
                <dt class="text-sm text-muted">
                  Telepon
                </dt>
                <dd class="mt-1 text-sm text-highlighted">
                  {{ donation.donor.phone ?? '—' }}
                </dd>
              </div>
            </template>
            <div v-else>
              <dt class="text-sm text-muted">
                Donatur
              </dt>
              <dd class="mt-1 text-sm text-muted">
                —
              </dd>
            </div>
            <div>
              <dt class="text-sm text-muted">
                Setuju syarat &amp; ketentuan
              </dt>
              <dd class="mt-1 text-sm text-highlighted">
                {{ donation.agreement_accepted ? formatDateTime(donation.agreement_accepted_at) : 'Belum' }}
              </dd>
            </div>
            <div v-if="donation.message">
              <dt class="text-sm text-muted">
                Pesan
              </dt>
              <dd class="mt-1 whitespace-pre-wrap text-sm text-highlighted">
                {{ donation.message }}
              </dd>
            </div>
          </dl>
        </UCard>

        <UCard>
          <template #header>
            <h2 class="font-semibold text-highlighted">
              Informasi pembayaran
            </h2>
          </template>
          <dl
            v-if="donation.payment_detail"
            class="space-y-3"
          >
            <div>
              <dt class="text-sm text-muted">
                Metode
              </dt>
              <dd class="mt-1 text-sm text-highlighted">
                {{ donation.payment_detail.payment_type ?? '—' }}
                <span
                  v-if="donation.payment_detail.bank"
                  class="uppercase"
                >
                  · {{ donation.payment_detail.bank }}
                </span>
              </dd>
            </div>
            <div v-if="donation.payment_detail.va_number">
              <dt class="text-sm text-muted">
                Nomor VA
              </dt>
              <dd class="mt-1 font-mono text-sm text-highlighted">
                {{ donation.payment_detail.va_number }}
              </dd>
            </div>
            <div v-if="donation.payment_detail.qr_code_url">
              <dt class="text-sm text-muted">
                QRIS
              </dt>
              <dd class="mt-1">
                <a
                  :href="donation.payment_detail.qr_code_url"
                  target="_blank"
                  rel="noopener noreferrer"
                  class="text-sm text-primary hover:underline"
                >
                  Lihat kode QR
                </a>
              </dd>
            </div>
            <div>
              <dt class="text-sm text-muted">
                Kedaluwarsa
              </dt>
              <dd class="mt-1 text-sm text-highlighted">
                {{ formatDateTime(donation.payment_detail.expiry_time) }}
              </dd>
            </div>
            <div>
              <dt class="text-sm text-muted">
                Status gateway
              </dt>
              <dd class="mt-1 text-sm text-highlighted">
                {{ donation.payment_detail.transaction_status ?? '—' }}
              </dd>
            </div>
            <div>
              <dt class="text-sm text-muted">
                No. referensi
              </dt>
              <dd class="mt-1 font-mono text-sm text-highlighted">
                {{ donation.no_ref ?? '—' }}
              </dd>
            </div>
          </dl>
          <p
            v-else
            class="text-sm text-muted"
          >
            Informasi pembayaran belum tersedia.
          </p>
        </UCard>
      </div>
    </template>

    <DashboardEmpty
      v-else
      icon="i-lucide-hand-coins"
      title="Detail donasi tidak tersedia"
      description="Periksa kembali donasi atau coba muat ulang halaman."
    />
  </div>

  <UAlert
    v-else-if="auth.user"
    color="error"
    title="Akses tidak tersedia"
    description="Akun Anda tidak memiliki izin untuk melihat detail donasi."
  />
  <div
    v-else
    class="flex min-h-48 items-center justify-center gap-2 text-sm text-muted"
    role="status"
  >
    <UIcon
      name="i-lucide-loader-circle"
      class="size-4 animate-spin"
      aria-hidden="true"
    />
    Memeriksa sesi...
  </div>
</template>
