<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import type { Donor, DonationRecord, DonationStatus, DonationType } from '~/types/donations'
import { fetchDonor, fetchDonations } from '~/services/donations'
import { hasUiPermission } from '~/utils/permissions'

const route = useRoute()
const auth = useAuthStore()
const toast = useToast()

const donorId = computed(() => Number(route.params.id))
const isValidId = computed(() => Number.isSafeInteger(donorId.value) && donorId.value > 0)

const donor = ref<Donor | null>(null)
const donations = ref<DonationRecord[]>([])
const donationsPage = ref(1)
const donationsLastPage = ref(1)
const donationsTotal = ref(0)
const loading = ref(false)

const canViewDonors = computed(() => hasUiPermission(auth.user, 'donors.view'))
const canViewDonations = computed(() => hasUiPermission(auth.user, 'donations.view'))

const columns: TableColumn<DonationRecord>[] = [
  {
    id: 'number',
    header: 'No.',
    enableHiding: false,
    meta: { class: { th: 'w-14 text-center', td: 'text-center text-muted' } }
  },
  { accessorKey: 'order_id', header: 'Order ID' },
  { accessorKey: 'campaign', header: 'Kampanye' },
  { accessorKey: 'amount', header: 'Nominal' },
  { accessorKey: 'type', header: 'Jenis' },
  { accessorKey: 'status', header: 'Status' },
  { accessorKey: 'created_at', header: 'Tanggal' },
  {
    id: 'actions',
    header: 'Aksi',
    enableHiding: false,
    meta: { class: { th: 'text-center', td: 'text-center' } }
  }
]

const moneyFormatter = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0
})

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
  timeStyle: 'short',
  timeZone: 'Asia/Jakarta'
})

function formatAmount(value: string): string {
  const n = Number(value)
  return Number.isFinite(n) ? moneyFormatter.format(n) : '—'
}

function formatDate(value: string): string {
  const d = new Date(value)
  return Number.isNaN(d.getTime()) ? '—' : dateFormatter.format(d)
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
  if (status === 404) return 'Donatur tidak ditemukan.'
  return fallback
}

async function loadDetails(): Promise<void> {
  if (!isValidId.value || !canViewDonors.value) {
    return
  }

  loading.value = true
  try {
    const [donorResult, donationsResult] = await Promise.all([
      fetchDonor(donorId.value),
      canViewDonations.value
        ? fetchDonations({ page: donationsPage.value, per_page: 15, donor_id: donorId.value })
        : Promise.resolve(null)
    ])

    donor.value = donorResult
    if (donationsResult) {
      donations.value = donationsResult.data
      donationsPage.value = donationsResult.meta.current_page
      donationsLastPage.value = donationsResult.meta.last_page
      donationsTotal.value = donationsResult.meta.total
    }
  } catch (error: unknown) {
    toast.add({ title: 'Gagal memuat donatur', description: getErrorMessage(error, 'Silakan coba lagi.'), color: 'error' })
  } finally {
    loading.value = false
  }
}

async function onDonationsPageChange(page: number): Promise<void> {
  if (page === donationsPage.value) return
  donationsPage.value = page
  await loadDetails()
}

onMounted(() => {
  void loadDetails()
})
</script>

<template>
  <div
    v-if="auth.user && canViewDonors"
    class="space-y-4"
  >
    <div class="flex items-center gap-3">
      <UButton
        to="/dashboard/donors"
        icon="i-lucide-arrow-left"
        color="neutral"
        variant="ghost"
        aria-label="Kembali ke daftar donatur"
      />
      <div>
        <h1 class="text-xl font-semibold text-highlighted">
          {{ donor?.name ?? 'Detail donatur' }}
        </h1>
        <p class="text-sm text-muted">
          Profil dan riwayat donasi donatur.
        </p>
      </div>
    </div>

    <DashboardTableSkeleton
      v-if="loading && !donor"
      :columns="3"
    />

    <template v-else-if="donor">
      <UCard>
        <template #header>
          <h2 class="font-semibold text-highlighted">
            Profil donatur
          </h2>
        </template>
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <div>
            <dt class="text-sm text-muted">
              Nama
            </dt>
            <dd class="mt-1 text-sm text-highlighted">
              {{ donor.name }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-muted">
              Email
            </dt>
            <dd class="mt-1 text-sm text-highlighted">
              {{ donor.email ?? '—' }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-muted">
              Telepon
            </dt>
            <dd class="mt-1 text-sm text-highlighted">
              {{ donor.phone ?? '—' }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-muted">
              Terdaftar sejak
            </dt>
            <dd class="mt-1 text-sm text-highlighted">
              {{ formatDate(donor.created_at) }}
            </dd>
          </div>
        </dl>
      </UCard>

      <UCard v-if="donor.stats">
        <template #header>
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-highlighted">
              Ringkasan donasi
            </h2>
            <UBadge
              v-if="donor.stats.has_monthly"
              label="Punya bulanan"
              color="primary"
              variant="subtle"
            />
          </div>
        </template>
        <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
          <div>
            <dt class="text-sm text-muted">
              Total kali donasi
            </dt>
            <dd class="mt-1 text-sm font-medium text-highlighted">
              {{ donor.stats.donations_count }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-muted">
              Donasi berhasil
            </dt>
            <dd class="mt-1 text-sm font-medium text-highlighted">
              {{ donor.stats.completed_donations_count }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-muted">
              Total nominal berhasil
            </dt>
            <dd class="mt-1 text-sm font-medium text-highlighted">
              {{ formatAmount(donor.stats.completed_amount_total) }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-muted">
              Sekali
            </dt>
            <dd class="mt-1 text-sm text-highlighted">
              {{ donor.stats.one_time_donations_count }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-muted">
              Bulanan
            </dt>
            <dd class="mt-1 text-sm text-highlighted">
              {{ donor.stats.monthly_donations_count }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-muted">
              Kampanye paling sering
            </dt>
            <dd class="mt-1 text-sm text-highlighted">
              <template v-if="donor.stats.top_campaign">
                <NuxtLink
                  :to="`/dashboard/campaigns/${donor.stats.top_campaign.id}`"
                  class="font-medium text-primary hover:underline"
                >
                  {{ donor.stats.top_campaign.name }}
                </NuxtLink>
                <span class="text-muted">
                  · {{ donor.stats.top_campaign.donations_count }} kali
                </span>
              </template>
              <template v-else>
                —
              </template>
            </dd>
          </div>
          <div class="sm:col-span-2 lg:col-span-3">
            <dt class="text-sm text-muted">
              Donasi terakhir
            </dt>
            <dd class="mt-1 text-sm text-highlighted">
              <template v-if="donor.stats.last_donation">
                <span class="font-medium">{{ formatAmount(donor.stats.last_donation.amount) }}</span>
                <span class="text-muted">
                  · {{ typeLabel(donor.stats.last_donation.type) }}
                  · {{ statusLabel(donor.stats.last_donation.status) }}
                  · {{ formatDate(donor.stats.last_donation.created_at) }}
                </span>
                <span
                  v-if="donor.stats.last_donation.campaign"
                  class="text-muted"
                >
                  · {{ donor.stats.last_donation.campaign.name }}
                </span>
                <NuxtLink
                  :to="`/dashboard/donations/${donor.stats.last_donation.id}`"
                  class="ml-2 text-primary hover:underline"
                >
                  Lihat
                </NuxtLink>
              </template>
              <template v-else>
                —
              </template>
            </dd>
          </div>
        </dl>
      </UCard>

      <UCard>
        <template #header>
          <h2 class="font-semibold text-highlighted">
            Riwayat donasi
          </h2>
        </template>

        <template v-if="canViewDonations">
          <DashboardTableSkeleton
            v-if="loading && donations.length === 0"
            :columns="7"
          />
          <div
            v-else
            class="overflow-x-auto"
          >
            <UTable
              :data="donations"
              :columns="columns"
            >
              <template #empty>
                <DashboardEmpty
                  icon="i-lucide-hand-coins"
                  title="Belum ada donasi"
                  description="Donasi dari donatur ini akan muncul di sini."
                />
              </template>
              <template #number-cell="{ row }">
                {{ (donationsPage - 1) * 15 + row.index + 1 }}
              </template>
              <template #order_id-cell="{ row }">
                <span class="font-mono text-xs text-highlighted">{{ row.original.order_id }}</span>
              </template>
              <template #campaign-cell="{ row }">
                <span class="text-sm text-highlighted">{{ row.original.campaign.name }}</span>
              </template>
              <template #amount-cell="{ row }">
                <span class="whitespace-nowrap font-medium text-highlighted">{{ formatAmount(row.original.amount) }}</span>
              </template>
              <template #type-cell="{ row }">
                <UBadge
                  :label="typeLabel(row.original.type)"
                  :color="row.original.type === 'monthly' ? 'primary' : 'neutral'"
                  variant="subtle"
                />
              </template>
              <template #status-cell="{ row }">
                <UBadge
                  :label="statusLabel(row.original.status)"
                  :color="statusColor(row.original.status)"
                  variant="subtle"
                />
              </template>
              <template #created_at-cell="{ row }">
                <span class="whitespace-nowrap text-muted">{{ formatDate(row.original.created_at) }}</span>
              </template>
              <template #actions-cell="{ row }">
                <div class="flex justify-center">
                  <UTooltip text="Lihat detail donasi">
                    <UButton
                      :to="`/dashboard/donations/${row.original.id}`"
                      icon="i-lucide-eye"
                      color="neutral"
                      variant="ghost"
                      size="xs"
                      :aria-label="`Lihat donasi ${row.original.order_id}`"
                    />
                  </UTooltip>
                </div>
              </template>
            </UTable>
          </div>

          <div
            v-if="donationsTotal > 0"
            class="mt-4 flex flex-wrap items-center justify-between gap-3"
          >
            <p class="text-sm text-muted">
              {{ donationsTotal }} donasi
            </p>
            <UPagination
              v-if="donationsLastPage > 1"
              :page="donationsPage"
              :total="donationsTotal"
              :items-per-page="15"
              :sibling-count="1"
              show-edges
              @update:page="onDonationsPageChange"
            />
          </div>
        </template>
        <DashboardEmpty
          v-else
          icon="i-lucide-lock-keyhole"
          title="Riwayat dibatasi"
          description="Anda tidak memiliki izin untuk melihat riwayat donasi donatur ini."
        />
      </UCard>
    </template>

    <DashboardEmpty
      v-else
      icon="i-lucide-users-round"
      title="Detail donatur tidak tersedia"
      description="Periksa kembali donatur atau coba muat ulang halaman."
    />
  </div>

  <UAlert
    v-else-if="auth.user"
    color="error"
    title="Akses tidak tersedia"
    description="Akun Anda tidak memiliki izin untuk melihat detail donatur."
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
