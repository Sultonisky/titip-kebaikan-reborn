<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import { useDebounceFn } from '@vueuse/core'
import type { Donor } from '~/types/donations'
import { fetchDonors, buildDonorsExportUrl, buildDonorExportUrl } from '~/services/donations'
import { createSortableHeader } from '~/utils/dataTable'
import { hasUiPermission } from '~/utils/permissions'
import { createRequestSequence } from '~/utils/request-sequence'
import { tableRowNumber } from '~/utils/tableRowNumber'

useSeoMeta({
  title: 'Donatur | Titip Kebaikan',
  description: 'Kelola data donatur Titip Kebaikan.'
})

const auth = useAuthStore()
const toast = useToast()
const donorRequests = createRequestSequence()

const donors = ref<Donor[]>([])
const currentPage = ref(1)
const lastPage = ref(1)
const perPage = ref(15)
const totalDonors = ref(0)
const search = ref('')
const appliedSearch = ref('')
const loading = ref(false)
const sort = reactive({
  sort_by: 'number',
  sort_direction: 'asc' as 'asc' | 'desc'
})

const canView = computed(() => hasUiPermission(auth.user, 'donors.view'))
const canExport = computed(() => hasUiPermission(auth.user, 'donors.export'))

const { sorting } = useDataTableSort(sort, () => {
  currentPage.value = 1
  void loadDonors()
})

const columns = computed<TableColumn<Donor>[]>(() => [
  {
    id: 'number',
    accessorFn: row => row.id,
    header: ({ column }) => createSortableHeader(column, 'No.'),
    enableSorting: true,
    enableHiding: false,
    meta: { class: { th: 'w-14 text-center', td: 'text-center text-muted' } }
  },
  {
    accessorKey: 'name',
    header: ({ column }) => createSortableHeader(column, 'Donatur')
  },
  {
    accessorKey: 'email',
    header: ({ column }) => createSortableHeader(column, 'Email')
  },
  {
    accessorKey: 'phone',
    header: ({ column }) => createSortableHeader(column, 'Telepon')
  },
  {
    id: 'donations_count',
    accessorKey: 'donations_count',
    header: ({ column }) => createSortableHeader(column, 'Kali donasi')
  },
  {
    id: 'completed_amount_total',
    header: ({ column }) => createSortableHeader(column, 'Nominal berhasil')
  },
  {
    id: 'donation_types',
    header: 'Jenis',
    enableSorting: false
  },
  {
    id: 'last_donation',
    header: ({ column }) => createSortableHeader(column, 'Donasi terakhir')
  },
  {
    id: 'actions',
    header: 'Aksi',
    enableSorting: false,
    enableHiding: false,
    meta: { class: { th: 'text-center', td: 'text-center' } }
  }
])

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

function formatAmount(value: string | undefined): string {
  if (!value) return '—'
  const n = Number(value)
  return Number.isFinite(n) ? moneyFormatter.format(n) : '—'
}

function formatDate(value: string | undefined): string {
  if (!value) return '—'
  const d = new Date(value)
  return Number.isNaN(d.getTime()) ? '—' : dateFormatter.format(d)
}

function exportAllDonors(): void {
  if (!canExport.value) return

  const url = buildDonorsExportUrl({
    search: appliedSearch.value || undefined,
    sort_by: sort.sort_by,
    sort_direction: sort.sort_direction
  })

  window.location.href = url
}

function exportDonor(id: number): void {
  if (!canExport.value) return
  window.location.href = buildDonorExportUrl(id)
}

const hasActiveFilters = computed(
  () => Boolean(search.value.trim())
    || Boolean(appliedSearch.value)
)

const rangeStart = computed(() =>
  totalDonors.value === 0 || donors.value.length === 0
    ? 0
    : (currentPage.value - 1) * perPage.value + 1
)

const rangeEnd = computed(() =>
  totalDonors.value === 0 || donors.value.length === 0
    ? 0
    : Math.min(currentPage.value * perPage.value, totalDonors.value)
)

function getErrorMessage(error: unknown, fallback: string): string {
  const status = typeof error === 'object' && error !== null && 'statusCode' in error
    ? (error as { statusCode: number }).statusCode
    : undefined
  if (status === 401) return 'Sesi berakhir. Silakan masuk kembali.'
  if (status === 403) return 'Akun Anda tidak memiliki izin.'
  return fallback
}

async function loadDonors(): Promise<void> {
  const requestId = donorRequests.next()

  if (!canView.value) {
    donors.value = []
    loading.value = false
    return
  }

  loading.value = true
  try {
    const response = await fetchDonors({
      page: currentPage.value,
      per_page: perPage.value,
      search: appliedSearch.value || undefined,
      sort_by: sort.sort_by,
      sort_direction: sort.sort_direction
    })

    if (!donorRequests.isCurrent(requestId)) {
      return
    }

    donors.value = response.data
    currentPage.value = response.meta.current_page
    lastPage.value = response.meta.last_page
    perPage.value = response.meta.per_page
    totalDonors.value = response.meta.total
  } catch (error: unknown) {
    if (!donorRequests.isCurrent(requestId)) {
      return
    }
    donors.value = []
    toast.add({ title: 'Gagal memuat donatur', description: getErrorMessage(error, 'Silakan coba lagi.'), color: 'error' })
  } finally {
    if (donorRequests.isCurrent(requestId)) {
      loading.value = false
    }
  }
}

const applySearch = useDebounceFn(async () => {
  const next = search.value.trim()
  if (next === appliedSearch.value) {
    return
  }
  appliedSearch.value = next
  currentPage.value = 1
  await loadDonors()
}, 300)

watch(search, () => {
  void applySearch()
})

async function resetFilters(): Promise<void> {
  const changed = hasActiveFilters.value
  search.value = ''
  appliedSearch.value = ''
  currentPage.value = 1
  if (changed) {
    await loadDonors()
  }
}

async function onPageChange(page: number): Promise<void> {
  if (page === currentPage.value) {
    return
  }
  currentPage.value = page
  await loadDonors()
}

onMounted(() => {
  void loadDonors()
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
          Data donatur · <span class="font-semibold text-highlighted">{{ totalDonors }} donatur</span>
        </p>
        <p class="mt-1 text-xs text-muted">
          Donatur terdaftar dari alur donasi publik.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <UInput
          v-model="search"
          icon="i-lucide-search"
          placeholder="Cari nama, email, telepon..."
          class="w-full sm:w-64"
          aria-label="Cari donatur"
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
            aria-label="Export semua donatur"
            @click="exportAllDonors"
          >
            Export
          </UButton>
        </UTooltip>
      </div>
    </div>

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
          :data="donors"
          :columns="columns"
          manual-sorting
        >
          <template #empty>
            <DashboardEmpty
              icon="i-lucide-users-round"
              title="Tidak ada donatur"
              description="Coba ubah pencarian atau filter yang dipilih."
            />
          </template>
          <template #number-cell="{ row }">
            {{ tableRowNumber({
              index: row.index,
              page: currentPage,
              perPage,
              total: totalDonors,
              sortBy: sort.sort_by,
              sortDirection: sort.sort_direction
            }) }}
          </template>
          <template #name-cell="{ row }">
            <div class="flex flex-wrap items-center gap-2">
              <p class="font-medium text-highlighted">
                {{ row.original.name }}
              </p>
              <UBadge
                v-if="row.original.stats?.has_monthly"
                label="Bulanan"
                color="primary"
                variant="subtle"
                size="sm"
              />
            </div>
          </template>
          <template #email-cell="{ row }">
            <span class="text-muted">{{ row.original.email ?? '—' }}</span>
          </template>
          <template #phone-cell="{ row }">
            <span class="text-muted">{{ row.original.phone ?? '—' }}</span>
          </template>
          <template #donations_count-cell="{ row }">
            <span class="text-muted">
              {{ row.original.stats?.donations_count ?? row.original.donations_count ?? 0 }}
            </span>
          </template>
          <template #completed_amount_total-cell="{ row }">
            <span class="whitespace-nowrap font-medium text-highlighted">
              {{ formatAmount(row.original.stats?.completed_amount_total) }}
            </span>
          </template>
          <template #donation_types-cell="{ row }">
            <span class="whitespace-nowrap text-muted">
              Sekali {{ row.original.stats?.one_time_donations_count ?? 0 }}
              · Bulanan {{ row.original.stats?.monthly_donations_count ?? 0 }}
            </span>
          </template>
          <template #last_donation-cell="{ row }">
            <div
              v-if="row.original.stats?.last_donation"
              class="space-y-0.5"
            >
              <p class="whitespace-nowrap font-medium text-highlighted">
                {{ formatAmount(row.original.stats.last_donation.amount) }}
              </p>
              <p class="whitespace-nowrap text-xs text-muted">
                {{ formatDate(row.original.stats.last_donation.created_at) }}
              </p>
            </div>
            <span
              v-else
              class="text-muted"
            >—</span>
          </template>
          <template #actions-cell="{ row }">
            <div class="flex justify-center gap-1">
              <UTooltip text="Lihat detail donatur">
                <UButton
                  :to="`/dashboard/donors/${row.original.id}`"
                  icon="i-lucide-eye"
                  color="neutral"
                  variant="ghost"
                  size="xs"
                  :aria-label="`Lihat detail ${row.original.name}`"
                />
              </UTooltip>
              <UTooltip
                v-if="canExport"
                text="Export donatur ini"
              >
                <UButton
                  icon="i-lucide-file-down"
                  color="neutral"
                  variant="ghost"
                  size="xs"
                  :aria-label="`Export ${row.original.name}`"
                  @click="exportDonor(row.original.id)"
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
        dari <span class="font-medium text-default">{{ totalDonors }}</span>
      </p>
      <UPagination
        v-if="lastPage > 1"
        :page="currentPage"
        :total="totalDonors"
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
    description="Akun Anda tidak memiliki izin untuk melihat data donatur."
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
