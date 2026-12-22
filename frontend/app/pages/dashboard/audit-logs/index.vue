<script setup lang="ts">
import type { TableColumn, TabsItem } from '@nuxt/ui'
import { useDebounceFn } from '@vueuse/core'
import type { AuditLogRecord, AuditLogSortKey } from '~/types/audit-logs'
import { fetchAuditLogEvents, fetchAuditLogNames, fetchAuditLogs } from '~/services/audit-logs'
import { auditEventLabel, auditLogNameLabel } from '~/utils/audit-labels'
import { createSortableHeader } from '~/utils/dataTable'
import { hasUiPermission } from '~/utils/permissions'
import { createRequestSequence } from '~/utils/request-sequence'
import { tableRowNumber } from '~/utils/tableRowNumber'

useSeoMeta({
  title: 'Audit Logs | Titip Kebaikan',
  description: 'Riwayat mutasi dan autentikasi Titip Kebaikan.'
})

const auth = useAuthStore()
const toast = useToast()
const auditRequests = createRequestSequence()

const logs = ref<AuditLogRecord[]>([])
const logNames = ref<string[]>([])
const events = ref<string[]>([])
const currentPage = ref(1)
const lastPage = ref(1)
const perPage = ref(25)
const totalLogs = ref(0)
const search = ref('')
const appliedSearch = ref('')
const activeLogName = ref<'all' | string>('all')
const activeEvent = ref<'all' | string>('all')
const dateFrom = ref('')
const dateTo = ref('')
const loading = ref(false)
const detailOpen = ref(false)
const selected = ref<AuditLogRecord | null>(null)
const sort = reactive({
  sort_by: 'number',
  sort_direction: 'desc' as 'asc' | 'desc'
})

const canView = computed(() => hasUiPermission(auth.user, 'audit_logs.view'))

const { sorting } = useDataTableSort(sort, () => {
  currentPage.value = 1
  void loadLogs()
})

const logNameTabs = computed<TabsItem[]>(() => [
  { label: 'Semua', value: 'all', icon: 'i-lucide-layers' },
  ...logNames.value.map(name => ({
    label: auditLogNameLabel(name),
    value: name
  }))
])

const eventOptions = computed(() => [
  { label: 'Semua event', value: 'all' },
  ...events.value.map(event => ({
    label: auditEventLabel(event),
    value: event
  }))
])

const columns = computed<TableColumn<AuditLogRecord>[]>(() => [
  {
    id: 'number',
    accessorFn: row => row.id,
    header: ({ column }) => createSortableHeader(column, 'No.'),
    enableSorting: true,
    enableHiding: false,
    meta: { class: { th: 'w-14 text-center', td: 'text-center text-muted' } }
  },
  {
    accessorKey: 'created_at',
    header: ({ column }) => createSortableHeader(column, 'Waktu')
  },
  {
    accessorKey: 'log_name',
    header: ({ column }) => createSortableHeader(column, 'Kategori')
  },
  {
    accessorKey: 'event',
    header: ({ column }) => createSortableHeader(column, 'Event')
  },
  {
    accessorKey: 'description',
    header: ({ column }) => createSortableHeader(column, 'Deskripsi')
  },
  {
    id: 'causer',
    header: 'Pelaku',
    enableSorting: false
  },
  {
    id: 'subject',
    header: 'Subjek',
    enableSorting: false
  },
  {
    id: 'actions',
    header: 'Aksi',
    enableSorting: false,
    enableHiding: false,
    meta: { class: { th: 'text-center', td: 'text-center' } }
  }
])

const hasActiveFilters = computed(
  () => Boolean(search.value.trim())
    || Boolean(appliedSearch.value)
    || activeLogName.value !== 'all'
    || activeEvent.value !== 'all'
    || Boolean(dateFrom.value)
    || Boolean(dateTo.value)
)

const rangeStart = computed(() =>
  totalLogs.value === 0 || logs.value.length === 0
    ? 0
    : (currentPage.value - 1) * perPage.value + 1
)

const rangeEnd = computed(() =>
  totalLogs.value === 0 || logs.value.length === 0
    ? 0
    : Math.min(currentPage.value * perPage.value, totalLogs.value)
)

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
  timeStyle: 'short',
  timeZone: 'Asia/Jakarta'
})

function formatDate(value: string): string {
  const d = new Date(value)
  return Number.isNaN(d.getTime()) ? '—' : dateFormatter.format(d)
}

function formatValue(value: unknown): string {
  if (value === null || value === undefined || value === '') return '—'
  if (typeof value === 'boolean') return value ? 'Ya' : 'Tidak'
  if (typeof value === 'object') return JSON.stringify(value)
  return String(value)
}

function getErrorMessage(error: unknown, fallback: string): string {
  const status = typeof error === 'object' && error !== null && 'statusCode' in error
    ? (error as { statusCode: number }).statusCode
    : undefined
  if (status === 401) return 'Sesi berakhir. Silakan masuk kembali.'
  if (status === 403) return 'Akun Anda tidak memiliki izin.'
  return fallback
}

async function loadFilterOptions(): Promise<void> {
  if (!canView.value) return

  try {
    const [names, eventList] = await Promise.all([
      fetchAuditLogNames(),
      fetchAuditLogEvents(activeLogName.value === 'all' ? undefined : activeLogName.value)
    ])
    logNames.value = names
    events.value = eventList
  } catch {
    logNames.value = []
    events.value = []
  }
}

async function loadLogs(): Promise<void> {
  const requestId = auditRequests.next()

  if (!canView.value) {
    logs.value = []
    loading.value = false
    return
  }

  loading.value = true
  try {
    const response = await fetchAuditLogs({
      page: currentPage.value,
      per_page: perPage.value,
      search: appliedSearch.value || undefined,
      log_name: activeLogName.value === 'all' ? undefined : activeLogName.value,
      event: activeEvent.value === 'all' ? undefined : activeEvent.value,
      date_from: dateFrom.value || undefined,
      date_to: dateTo.value || undefined,
      sort_by: sort.sort_by as AuditLogSortKey,
      sort_direction: sort.sort_direction
    })

    if (!auditRequests.isCurrent(requestId)) return

    logs.value = response.data
    currentPage.value = response.meta.current_page
    lastPage.value = response.meta.last_page
    perPage.value = response.meta.per_page
    totalLogs.value = response.meta.total
  } catch (error: unknown) {
    if (!auditRequests.isCurrent(requestId)) return
    logs.value = []
    toast.add({
      title: 'Gagal memuat audit logs',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    if (auditRequests.isCurrent(requestId)) loading.value = false
  }
}

const applySearch = useDebounceFn(async () => {
  const next = search.value.trim()
  if (next === appliedSearch.value) return
  appliedSearch.value = next
  currentPage.value = 1
  await loadLogs()
}, 300)

watch(search, () => {
  void applySearch()
})

watch([dateFrom, dateTo], async () => {
  currentPage.value = 1
  await loadLogs()
})

async function onLogNameChange(value: string | number): Promise<void> {
  activeLogName.value = String(value)
  activeEvent.value = 'all'
  currentPage.value = 1
  await Promise.all([loadFilterOptions(), loadLogs()])
}

async function onEventChange(value: string | number | null | undefined): Promise<void> {
  activeEvent.value = value && value !== 'all' ? String(value) : 'all'
  currentPage.value = 1
  await loadLogs()
}

async function resetFilters(): Promise<void> {
  const changed = hasActiveFilters.value
  search.value = ''
  appliedSearch.value = ''
  activeLogName.value = 'all'
  activeEvent.value = 'all'
  dateFrom.value = ''
  dateTo.value = ''
  currentPage.value = 1
  if (changed) {
    await Promise.all([loadFilterOptions(), loadLogs()])
  }
}

async function onPageChange(page: number): Promise<void> {
  if (page === currentPage.value) return
  currentPage.value = page
  await loadLogs()
}

function openDetail(row: AuditLogRecord): void {
  selected.value = row
  detailOpen.value = true
}

onMounted(async () => {
  await Promise.all([loadFilterOptions(), loadLogs()])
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
          Mutasi & autentikasi ·
          <span class="font-semibold text-highlighted">{{ totalLogs }} entri</span>
        </p>
        <p class="mt-1 text-xs text-muted">
          Hanya event tulis dan auth; pembacaan biasa tidak dicatat.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <UInput
          v-model="search"
          icon="i-lucide-search"
          placeholder="Cari deskripsi, event, kategori..."
          class="w-full sm:w-72"
          aria-label="Cari audit logs"
        />
        <DashboardDateRangeFilter
          v-model:date-from="dateFrom"
          v-model:date-to="dateTo"
          compact
        />
        <USelect
          :model-value="activeEvent"
          :items="eventOptions"
          class="w-44"
          aria-label="Filter event"
          @update:model-value="onEventChange"
        />
        <DashboardFilterResetButton
          :disabled="!hasActiveFilters"
          @click="resetFilters"
        />
      </div>
    </div>

    <UTabs
      :model-value="activeLogName"
      :items="logNameTabs"
      :content="false"
      aria-label="Filter audit berdasarkan kategori"
      @update:model-value="onLogNameChange"
    />

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <DashboardTableSkeleton
        v-if="loading"
        :columns="8"
      />
      <div
        v-else
        class="overflow-x-auto"
      >
        <UTable
          v-model:sorting="sorting"
          :data="logs"
          :columns="columns"
          manual-sorting
        >
          <template #empty>
            <DashboardEmpty
              icon="i-lucide-scroll-text"
              title="Belum ada audit log"
              description="Mutasi data dan login/logout akan muncul di sini."
            />
          </template>
          <template #number-cell="{ row }">
            {{ tableRowNumber({
              index: row.index,
              page: currentPage,
              perPage,
              total: totalLogs,
              sortBy: sort.sort_by,
              sortDirection: sort.sort_direction
            }) }}
          </template>
          <template #created_at-cell="{ row }">
            <span class="whitespace-nowrap text-muted">{{ formatDate(row.original.created_at) }}</span>
          </template>
          <template #log_name-cell="{ row }">
            <UBadge
              :label="auditLogNameLabel(row.original.log_name)"
              color="neutral"
              variant="subtle"
            />
          </template>
          <template #event-cell="{ row }">
            <span class="text-sm text-highlighted">{{ auditEventLabel(row.original.event) }}</span>
          </template>
          <template #description-cell="{ row }">
            <span class="text-sm text-muted">{{ row.original.description }}</span>
          </template>
          <template #causer-cell="{ row }">
            <div
              v-if="row.original.causer"
              class="space-y-0.5"
            >
              <p class="text-sm font-medium text-highlighted">
                {{ row.original.causer.name ?? '—' }}
              </p>
              <p class="text-xs text-muted">
                {{ row.original.causer.email ?? '—' }}
              </p>
            </div>
            <span
              v-else
              class="text-muted"
            >Sistem / anonim</span>
          </template>
          <template #subject-cell="{ row }">
            <span class="text-sm text-muted">
              <template v-if="row.original.subject_type">
                {{ row.original.subject_type }}
                <span v-if="row.original.subject_label">· {{ row.original.subject_label }}</span>
              </template>
              <template v-else>—</template>
            </span>
          </template>
          <template #actions-cell="{ row }">
            <div class="flex justify-center">
              <UTooltip text="Lihat detail">
                <UButton
                  icon="i-lucide-eye"
                  color="neutral"
                  variant="ghost"
                  size="xs"
                  aria-label="Lihat detail audit"
                  @click="openDetail(row.original)"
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
        dari <span class="font-medium text-default">{{ totalLogs }}</span>
      </p>
      <UPagination
        v-if="lastPage > 1"
        :page="currentPage"
        :total="totalLogs"
        :items-per-page="perPage"
        :sibling-count="1"
        show-edges
        @update:page="onPageChange"
      />
    </div>

    <UModal
      v-model:open="detailOpen"
      title="Detail audit"
      description="Perubahan dan metadata event."
    >
      <template #body>
        <div
          v-if="selected"
          class="space-y-4"
        >
          <dl class="grid gap-3 sm:grid-cols-2">
            <div>
              <dt class="text-sm text-muted">
                Aksi
              </dt>
              <dd class="mt-1 text-sm text-highlighted">
                {{ selected.action }}
              </dd>
            </div>
            <div>
              <dt class="text-sm text-muted">
                Waktu
              </dt>
              <dd class="mt-1 text-sm text-highlighted">
                {{ formatDate(selected.created_at) }}
              </dd>
            </div>
            <div>
              <dt class="text-sm text-muted">
                Pelaku
              </dt>
              <dd class="mt-1 text-sm text-highlighted">
                {{ selected.causer?.name ?? 'Sistem / anonim' }}
                <span
                  v-if="selected.causer?.email"
                  class="text-muted"
                >· {{ selected.causer.email }}</span>
              </dd>
            </div>
            <div>
              <dt class="text-sm text-muted">
                Subjek
              </dt>
              <dd class="mt-1 text-sm text-highlighted">
                {{ selected.subject_type ?? '—' }}
                <span v-if="selected.subject_label">· {{ selected.subject_label }}</span>
              </dd>
            </div>
          </dl>

          <div>
            <h3 class="mb-2 text-sm font-medium text-highlighted">
              Perubahan
            </h3>
            <div
              v-if="selected.changes && Object.keys(selected.changes).length"
              class="overflow-x-auto rounded-md border border-default"
            >
              <table class="w-full text-sm">
                <thead class="bg-elevated/60 text-muted">
                  <tr>
                    <th class="px-3 py-2 text-left font-medium">
                      Field
                    </th>
                    <th class="px-3 py-2 text-left font-medium">
                      Dari
                    </th>
                    <th class="px-3 py-2 text-left font-medium">
                      Ke
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="(change, field) in selected.changes"
                    :key="field"
                    class="border-t border-default"
                  >
                    <td class="px-3 py-2 font-medium text-highlighted">
                      {{ field }}
                    </td>
                    <td class="px-3 py-2 text-muted">
                      {{ formatValue(change.from) }}
                    </td>
                    <td class="px-3 py-2 text-muted">
                      {{ formatValue(change.to) }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            <p
              v-else
              class="text-sm text-muted"
            >
              Tidak ada diff field (atau hanya field sensitif yang diubah).
            </p>
          </div>

          <div v-if="selected.properties && Object.keys(selected.properties).length">
            <h3 class="mb-2 text-sm font-medium text-highlighted">
              Properti
            </h3>
            <pre class="overflow-x-auto rounded-md bg-elevated p-3 text-xs text-muted">{{ JSON.stringify(selected.properties, null, 2) }}</pre>
          </div>
        </div>
      </template>
    </UModal>
  </div>

  <UAlert
    v-else-if="auth.user"
    color="error"
    title="Akses tidak tersedia"
    description="Akun Anda tidak memiliki izin untuk melihat audit logs."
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
