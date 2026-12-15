<script setup lang="ts">
import type { TableColumn, TabsItem } from '@nuxt/ui'
import { useDebounceFn } from '@vueuse/core'
import type { DonationRecord, DonationStatus, DonationType } from '~/types/donations'
import { fetchDonations, buildDonationsExportUrl, buildDonationExportUrl } from '~/services/donations'
import { createSortableHeader } from '~/utils/dataTable'
import { hasUiPermission } from '~/utils/permissions'
import { createRequestSequence } from '~/utils/request-sequence'
import { tableRowNumber } from '~/utils/tableRowNumber'

useSeoMeta({
  title: 'Donasi | Titip Kebaikan',
  description: 'Kelola data donasi Titip Kebaikan.'
})

const auth = useAuthStore()
const toast = useToast()
const donationRequests = createRequestSequence()

const donations = ref<DonationRecord[]>([])
const currentPage = ref(1)
const lastPage = ref(1)
const perPage = ref(15)
const totalDonations = ref(0)
const activeStatus = ref<DonationStatus | 'all'>('all')
const activeType = ref<DonationType | 'all'>('all')
const search = ref('')
const appliedSearch = ref('')
const dateFrom = ref('')
const dateTo = ref('')
const loading = ref(false)
const sort = reactive({
  sort_by: 'number',
  sort_direction: 'asc' as 'asc' | 'desc'
})

const canView = computed(() => hasUiPermission(auth.user, 'donations.view'))
const canExport = computed(() => hasUiPermission(auth.user, 'donations.export'))

const { sorting } = useDataTableSort(sort, () => {
  currentPage.value = 1
  void loadDonations()
})

const statusTabs: TabsItem[] = [
  { label: 'Semua', value: 'all', icon: 'i-lucide-layers' },
  { label: 'Menunggu', value: 'pending', icon: 'i-lucide-clock' },
  { label: 'Berhasil', value: 'completed', icon: 'i-lucide-circle-check' },
  { label: 'Gagal', value: 'failed', icon: 'i-lucide-circle-x' },
  { label: 'Kedaluwarsa', value: 'expired', icon: 'i-lucide-timer-off' }
]

const typeTabs: TabsItem[] = [
  { label: 'Semua jenis', value: 'all', icon: 'i-lucide-layers' },
  { label: 'Sekali', value: 'one_time', icon: 'i-lucide-circle-dot' },
  { label: 'Bulanan', value: 'monthly', icon: 'i-lucide-repeat' }
]

const columns = computed<TableColumn<DonationRecord>[]>(() => [
  {
    id: 'number',
    accessorFn: row => row.id,
    header: ({ column }) => createSortableHeader(column, 'No.'),
    enableSorting: true,
    enableHiding: false,
    meta: { class: { th: 'w-14 text-center', td: 'text-center text-muted' } }
  },
  {
    accessorKey: 'order_id',
    header: ({ column }) => createSortableHeader(column, 'Order ID')
  },
  {
    accessorKey: 'campaign',
    header: 'Kampanye',
    enableSorting: false
  },
  {
    accessorKey: 'donor',
    header: 'Donatur',
    enableSorting: false
  },
  {
    accessorKey: 'amount',
    header: ({ column }) => createSortableHeader(column, 'Nominal')
  },
  {
    accessorKey: 'type',
    header: ({ column }) => createSortableHeader(column, 'Jenis')
  },
  {
    accessorKey: 'status',
    header: ({ column }) => createSortableHeader(column, 'Status')
  },
  {
    accessorKey: 'created_at',
    header: ({ column }) => createSortableHeader(column, 'Tanggal')
  },
  {
    id: 'actions',
    header: 'Aksi',
    enableSorting: false,
    enableHiding: false,
    meta: { class: { th: 'text-center', td: 'text-center' } }
  }
])

function exportAllDonations(): void {
  if (!canExport.value) return

  const url = buildDonationsExportUrl({
    status: activeStatus.value === 'all' ? undefined : activeStatus.value,
    type: activeType.value === 'all' ? undefined : activeType.value,
    search: appliedSearch.value || undefined,
    date_from: dateFrom.value || undefined,
    date_to: dateTo.value || undefined,
    sort_by: sort.sort_by,
    sort_direction: sort.sort_direction
  })

  window.location.href = url
}

function exportDonation(id: number): void {
  if (!canExport.value) return
  window.location.href = buildDonationExportUrl(id)
}

const hasActiveFilters = computed(
  () => Boolean(search.value.trim())
    || Boolean(appliedSearch.value)
    || activeStatus.value !== 'all'
    || activeType.value !== 'all'
    || Boolean(dateFrom.value)
    || Boolean(dateTo.value)
)

const rangeStart = computed(() =>
  totalDonations.value === 0 || donations.value.length === 0
    ? 0
    : (currentPage.value - 1) * perPage.value + 1
)

const rangeEnd = computed(() =>
  totalDonations.value === 0 || donations.value.length === 0
    ? 0
    : Math.min(currentPage.value * perPage.value, totalDonations.value)
)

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
  return fallback
}

async function loadDonations(): Promise<void> {
  const requestId = donationRequests.next()

  if (!canView.value) {
    donations.value = []
    loading.value = false
    return
  }

  loading.value = true
  try {
    const response = await fetchDonations({
      page: currentPage.value,
      per_page: perPage.value,
      status: activeStatus.value === 'all' ? undefined : activeStatus.value,
      type: activeType.value === 'all' ? undefined : activeType.value,
      search: appliedSearch.value || undefined,
      date_from: dateFrom.value || undefined,
      date_to: dateTo.value || undefined,
      sort_by: sort.sort_by,
      sort_direction: sort.sort_direction
    })

    if (!donationRequests.isCurrent(requestId)) return

    donations.value = response.data
    currentPage.value = response.meta.current_page
    lastPage.value = response.meta.last_page
    perPage.value = response.meta.per_page
    totalDonations.value = response.meta.total
  } catch (error: unknown) {
    if (!donationRequests.isCurrent(requestId)) return
    donations.value = []
    toast.add({ title: 'Gagal memuat donasi', description: getErrorMessage(error, 'Silakan coba lagi.'), color: 'error' })
  } finally {
    if (donationRequests.isCurrent(requestId)) loading.value = false
  }
}

const applySearch = useDebounceFn(async () => {
  const next = search.value.trim()
  if (next === appliedSearch.value) return
  appliedSearch.value = next
  currentPage.value = 1
  await loadDonations()
}, 300)

watch(search, () => {
  void applySearch()
})

watch([dateFrom, dateTo], async () => {
  currentPage.value = 1
  await loadDonations()
})

async function onStatusChange(value: string | number): Promise<void> {
  activeStatus.value = value as DonationStatus | 'all'
  currentPage.value = 1
  await loadDonations()
}

async function onTypeChange(value: string | number): Promise<void> {
  activeType.value = value as DonationType | 'all'
  currentPage.value = 1
  await loadDonations()
}

async function resetFilters(): Promise<void> {
  const changed = hasActiveFilters.value
  search.value = ''
  appliedSearch.value = ''
  activeStatus.value = 'all'
  activeType.value = 'all'
  dateFrom.value = ''
  dateTo.value = ''
  currentPage.value = 1
  if (changed) await loadDonations()
}

async function onPageChange(page: number): Promise<void> {
  if (page === currentPage.value) return
  currentPage.value = page
  await loadDonations()
}

onMounted(() => {
  void loadDonations()
})
</script>

<template>
  <div
    v-if="auth.user && canView"
    class="space-y-4"
  >
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <p class="text-muted">
          Riwayat donasi · <span class="font-semibold text-highlighted">{{ totalDonations }} donasi</span>
        </p>
        <p class="mt-1 text-xs text-muted">
          Donasi dibuat dari alur publik. Pembuatan donasi manual tidak tersedia.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <UInput
          v-model="search"
          icon="i-lucide-search"
          placeholder="Cari order ID, no ref, donatur..."
          class="w-full sm:w-72"
          aria-label="Cari donasi"
        />
        <DashboardDateRangeFilter
          v-model:date-from="dateFrom"
          v-model:date-to="dateTo"
          compact
        />
        <DashboardFilterResetButton
          :disabled="!hasActiveFilters"
          @click="resetFilters"
        />
        <UTooltip
          v-if="canExport"
          text="Export ke Excel"
        >
          <UButton
            icon="i-lucide-download"
            color="success"
            variant="soft"
            aria-label="Export semua donasi"
            @click="exportAllDonations"
          >
            Export
          </UButton>
        </UTooltip>
      </div>
    </div>

    <UTabs
      :model-value="activeStatus"
      :items="statusTabs"
      :content="false"
      aria-label="Filter donasi berdasarkan status"
      @update:model-value="onStatusChange"
    />

    <UTabs
      :model-value="activeType"
      :items="typeTabs"
      :content="false"
      aria-label="Filter donasi berdasarkan jenis"
      @update:model-value="onTypeChange"
    />

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <DashboardTableSkeleton
        v-if="loading"
        :columns="9"
      />
      <div
        v-else
        class="overflow-x-auto"
      >
        <UTable
          v-model:sorting="sorting"
          :data="donations"
          :columns="columns"
          manual-sorting
        >
          <template #empty>
            <DashboardEmpty
              icon="i-lucide-hand-coins"
              title="Tidak ada donasi"
              description="Coba ubah pencarian atau filter yang dipilih."
            />
          </template>
          <template #number-cell="{ row }">
            {{ tableRowNumber({
              index: row.index,
              page: currentPage,
              perPage,
              total: totalDonations,
              sortBy: sort.sort_by,
              sortDirection: sort.sort_direction
            }) }}
          </template>
          <template #order_id-cell="{ row }">
            <div class="min-w-40">
              <p class="font-mono text-xs text-highlighted">
                {{ row.original.order_id }}
              </p>
              <p
                v-if="row.original.no_ref"
                class="text-xs text-muted"
              >
                {{ row.original.no_ref }}
              </p>
            </div>
          </template>
          <template #campaign-cell="{ row }">
            <div class="min-w-36">
              <p class="text-sm text-highlighted">
                {{ row.original.campaign.name }}
              </p>
              <p class="text-xs text-muted">
                {{ row.original.campaign.category.name }}
              </p>
            </div>
          </template>
          <template #donor-cell="{ row }">
            <span
              v-if="row.original.is_anonymous"
              class="text-muted italic"
            >Hamba Allah</span>
            <div
              v-else-if="row.original.donor"
              class="min-w-32"
            >
              <p class="text-sm text-highlighted">
                {{ row.original.donor.name }}
              </p>
              <p
                v-if="row.original.donor.email"
                class="text-xs text-muted"
              >
                {{ row.original.donor.email }}
              </p>
            </div>
            <span
              v-else
              class="text-muted"
            >—</span>
          </template>
          <template #amount-cell="{ row }">
            <span class="whitespace-nowrap font-medium text-highlighted">
              {{ formatAmount(row.original.amount) }}
            </span>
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
            <div class="flex justify-center gap-1">
              <UTooltip text="Lihat detail donasi">
                <UButton
                  :to="`/dashboard/donations/${row.original.id}`"
                  icon="i-lucide-eye"
                  color="neutral"
                  variant="ghost"
                  size="xs"
                  :aria-label="`Lihat detail donasi ${row.original.order_id}`"
                />
              </UTooltip>
              <UTooltip
                v-if="canExport"
                text="Export donasi ini"
              >
                <UButton
                  icon="i-lucide-file-down"
                  color="neutral"
                  variant="ghost"
                  size="xs"
                  :aria-label="`Export donasi ${row.original.order_id}`"
                  @click="exportDonation(row.original.id)"
                />
              </UTooltip>
            </div>
          </template>
        </UTable>
      </div>
    </UCard>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="text-muted">
        Menampilkan <span class="font-medium text-default">{{ rangeStart }}–{{ rangeEnd }}</span>
        dari <span class="font-medium text-default">{{ totalDonations }}</span>
      </p>
      <UPagination
        v-if="lastPage > 1"
        :page="currentPage"
        :total="totalDonations"
        :items-per-page="perPage"
        :sibling-count="1"
        show-edges
        @update:page="onPageChange"
      />
    </div>
  </div>

  <UAlert
    v-else-if="auth.user"
    color="error"
    title="Akses tidak tersedia"
    description="Akun Anda tidak memiliki izin untuk melihat data donasi."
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
