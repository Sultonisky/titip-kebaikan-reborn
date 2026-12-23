<script setup lang="ts">
import type { TableColumn, TabsItem } from '@nuxt/ui'
import { useDebounceFn } from '@vueuse/core'
import type {
  SponsorshipInput,
  SponsorshipQuery,
  SponsorshipRecord,
  SponsorshipStatus,
  SponsorshipUpdateInput
} from '~/types/sponsorship'
import {
  createSponsorship,
  fetchSponsorship,
  fetchSponsorships,
  updateSponsorship,
  updateSponsorshipStatus
} from '~/services/sponsorships'
import { createSortableHeader } from '~/utils/dataTable'
import { hasUiPermission } from '~/utils/permissions'
import { createRequestSequence } from '~/utils/request-sequence'
import { tableRowNumber } from '~/utils/tableRowNumber'

useSeoMeta({
  title: 'Sponsorship | Titip Kebaikan',
  description: 'Kelola program sponsorship Titip Kebaikan.'
})

const auth = useAuthStore()
const toast = useToast()
const requests = createRequestSequence()
const sponsorships = ref<SponsorshipRecord[]>([])
const currentPage = ref(1)
const lastPage = ref(1)
const perPage = ref(15)
const totalSponsorships = ref(0)
const activeStatus = ref<SponsorshipStatus | 'all'>('active')
const search = ref('')
const appliedSearch = ref('')
const loading = ref(false)
const saving = ref(false)
const statusSavingId = ref<number | null>(null)
const loadingEditId = ref<number | null>(null)
const formOpen = ref(false)
const formError = ref('')
const editingSponsorship = ref<SponsorshipRecord | null>(null)
const selectedSponsorship = ref<SponsorshipRecord | null>(null)
const detailOpen = ref(false)
const statusConfirmationOpen = ref(false)
const pendingStatusChange = ref<SponsorshipRecord | null>(null)
const imageInput = ref<HTMLInputElement | null>(null)
const imagePreviewUrl = ref<string | null>(null)
const temporaryImageUrl = ref<string | null>(null)
const sort = reactive({
  sort_by: 'number' as SponsorshipQuery['sort_by'],
  sort_direction: 'asc' as 'asc' | 'desc'
})
const form = reactive({
  title: '',
  phone: '',
  status: 'active' as 'active' | 'inactive',
  image: null as File | null
})

const canView = computed(() => hasUiPermission(auth.user, 'sponsorships.view'))
const canCreate = computed(() => hasUiPermission(auth.user, 'sponsorships.create'))
const canUpdate = computed(() => hasUiPermission(auth.user, 'sponsorships.update'))
const canUpdateStatus = computed(() => hasUiPermission(auth.user, 'sponsorships.update_status'))
const hasActiveFilters = computed(() =>
  Boolean(search.value.trim())
  || Boolean(appliedSearch.value)
  || activeStatus.value !== 'active'
)

const statusTabs: TabsItem[] = [
  { label: 'Aktif', value: 'active', icon: 'i-lucide-circle-check' },
  { label: 'Nonaktif', value: 'inactive', icon: 'i-lucide-circle-minus' },
  { label: 'Semua', value: 'all', icon: 'i-lucide-layers' }
]

const statusOptions = [
  { label: 'Aktif', value: 'active' },
  { label: 'Tidak aktif', value: 'inactive' }
]

const { sorting } = useDataTableSort(sort, () => {
  currentPage.value = 1
  void loadSponsorships()
})

const columns = computed<TableColumn<SponsorshipRecord>[]>(() => [
  {
    id: 'number',
    accessorFn: row => row.id,
    header: ({ column }) => createSortableHeader(column, 'No.'),
    enableSorting: true,
    enableHiding: false,
    meta: { class: { th: 'w-14 text-center', td: 'text-center text-muted' } }
  },
  {
    accessorKey: 'title',
    header: ({ column }) => createSortableHeader(column, 'Nama Program')
  },
  {
    accessorKey: 'phone',
    header: 'Nomor HP',
    enableSorting: false
  },
  {
    accessorKey: 'status',
    header: 'Status',
    enableSorting: false
  },
  {
    accessorKey: 'created_at',
    header: ({ column }) => createSortableHeader(column, 'Tanggal Dibuat')
  },
  {
    id: 'actions',
    header: 'Aksi',
    enableSorting: false,
    enableHiding: false,
    meta: { class: { th: 'text-center', td: 'text-center' } }
  }
])

const rangeStart = computed(() =>
  totalSponsorships.value === 0 || sponsorships.value.length === 0
    ? 0
    : (currentPage.value - 1) * perPage.value + 1
)
const rangeEnd = computed(() =>
  totalSponsorships.value === 0 || sponsorships.value.length === 0
    ? 0
    : Math.min(currentPage.value * perPage.value, totalSponsorships.value)
)
const dateFormatter = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
  timeZone: 'Asia/Jakarta'
})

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

function getErrorMessage(error: unknown, fallback: string): string {
  const status = getErrorStatus(error)
  if (status === 401) {
    return 'Sesi berakhir. Silakan masuk kembali.'
  }
  if (status === 403) {
    return 'Akun Anda tidak memiliki izin untuk melakukan tindakan ini.'
  }
  if (status === 404) {
    return 'Program sponsorship tidak ditemukan.'
  }
  if (status === 422) {
    return 'Data tidak valid. Periksa kembali isian dan format foto.'
  }
  return fallback
}

function statusLabel(status: SponsorshipStatus): string {
  return { active: 'Aktif', inactive: 'Tidak aktif' }[status]
}

function statusColor(status: SponsorshipStatus): 'success' | 'warning' {
  const colors: Record<SponsorshipStatus, 'success' | 'warning'> = {
    active: 'success',
    inactive: 'warning'
  }

  return colors[status]
}

function formatDate(value: string): string {
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date)
}

async function loadSponsorships(): Promise<void> {
  const request = requests.next()
  if (!canView.value) {
    sponsorships.value = []
    totalSponsorships.value = 0
    loading.value = false
    return
  }

  loading.value = true
  try {
    const response = await fetchSponsorships({
      page: currentPage.value,
      per_page: perPage.value,
      status: activeStatus.value,
      search: appliedSearch.value,
      sort_by: sort.sort_by,
      sort_direction: sort.sort_direction
    })
    if (!requests.isCurrent(request)) {
      return
    }
    sponsorships.value = response.data
    currentPage.value = response.meta.current_page
    lastPage.value = response.meta.last_page
    perPage.value = response.meta.per_page
    totalSponsorships.value = response.meta.total
  } catch (error: unknown) {
    if (!requests.isCurrent(request)) {
      return
    }
    sponsorships.value = []
    totalSponsorships.value = 0
    toast.add({
      title: 'Gagal memuat program sponsorship',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    if (requests.isCurrent(request)) {
      loading.value = false
    }
  }
}

function revokeTemporaryImage(): void {
  if (temporaryImageUrl.value) {
    URL.revokeObjectURL(temporaryImageUrl.value)
    temporaryImageUrl.value = null
  }
}

function resetForm(): void {
  revokeTemporaryImage()
  form.title = ''
  form.phone = ''
  form.status = 'active'
  form.image = null
  imagePreviewUrl.value = null
  if (imageInput.value) {
    imageInput.value.value = ''
  }
}

function openCreateForm(): void {
  resetForm()
  editingSponsorship.value = null
  formError.value = ''
  formOpen.value = true
}

async function openEditForm(sponsorship: SponsorshipRecord): Promise<void> {
  loadingEditId.value = sponsorship.id
  formError.value = ''
  try {
    const detail = await fetchSponsorship(sponsorship.id)
    editingSponsorship.value = detail
    form.title = detail.title
    form.phone = detail.phone
    form.status = detail.is_active ? 'active' : 'inactive'
    form.image = null
    revokeTemporaryImage()
    imagePreviewUrl.value = detail.image_url
    if (imageInput.value) {
      imageInput.value.value = ''
    }
    formOpen.value = true
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal memuat detail program',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    loadingEditId.value = null
  }
}

function onImageChange(event: Event): void {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0] ?? null
  form.image = file
  revokeTemporaryImage()
  imagePreviewUrl.value = file ? URL.createObjectURL(file) : editingSponsorship.value?.image_url ?? null
  temporaryImageUrl.value = file ? imagePreviewUrl.value : null
}

function openStatusConfirmation(sponsorship: SponsorshipRecord): void {
  pendingStatusChange.value = sponsorship
  statusConfirmationOpen.value = true
}

async function submitForm(): Promise<void> {
  formError.value = ''
  saving.value = true
  const input: SponsorshipInput = {
    title: form.title.trim(),
    phone: form.phone.trim(),
    is_active: form.status === 'active',
    image: form.image
  }

  try {
    if (editingSponsorship.value) {
      const updateInput: SponsorshipUpdateInput = {
        title: input.title,
        phone: input.phone,
        image: input.image
      }
      await updateSponsorship(editingSponsorship.value.id, updateInput)
      toast.add({ title: 'Program sponsorship diperbarui', color: 'success' })
    } else {
      await createSponsorship(input)
      toast.add({ title: 'Program sponsorship ditambahkan', color: 'success' })
    }
    formOpen.value = false
    editingSponsorship.value = null
    resetForm()
    await loadSponsorships()
  } catch (error: unknown) {
    formError.value = getErrorMessage(error, 'Gagal menyimpan program. Silakan coba lagi.')
  } finally {
    saving.value = false
  }
}

async function performStatusChange(): Promise<void> {
  const sponsorship = pendingStatusChange.value
  if (!sponsorship) {
    return
  }
  const nextIsActive = !sponsorship.is_active
  statusSavingId.value = sponsorship.id
  try {
    await updateSponsorshipStatus(sponsorship.id, nextIsActive)
    toast.add({
      title: nextIsActive ? 'Program diaktifkan' : 'Program dinonaktifkan',
      color: 'success'
    })
    statusConfirmationOpen.value = false
    pendingStatusChange.value = null
    if (activeStatus.value !== 'all' && sponsorships.value.length === 1 && currentPage.value > 1) {
      currentPage.value -= 1
    }
    await loadSponsorships()
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal mengubah status program',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    statusSavingId.value = null
  }
}

const applySearch = useDebounceFn(async () => {
  const nextSearch = search.value.trim()
  if (nextSearch === appliedSearch.value) {
    return
  }
  appliedSearch.value = nextSearch
  currentPage.value = 1
  await loadSponsorships()
}, 300)

watch(search, () => {
  void applySearch()
})

async function onStatusChange(value: string | number): Promise<void> {
  if (['all', 'active', 'inactive'].includes(String(value))) {
    activeStatus.value = value as SponsorshipStatus | 'all'
  }
  currentPage.value = 1
  await loadSponsorships()
}

async function resetFilters(): Promise<void> {
  const changed = hasActiveFilters.value
  search.value = ''
  appliedSearch.value = ''
  activeStatus.value = 'active'
  currentPage.value = 1
  if (changed) {
    await loadSponsorships()
  }
}

async function onPageChange(page: number): Promise<void> {
  if (page !== currentPage.value) {
    currentPage.value = page
    await loadSponsorships()
  }
}

onMounted(() => {
  if (canView.value) {
    void loadSponsorships()
  }
})

onBeforeUnmount(revokeTemporaryImage)
</script>

<template>
  <div
    v-if="auth.user && canView"
    class="space-y-4"
  >
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <p class="text-muted">
          Kelola program sponsorship ·
          <span class="font-semibold text-highlighted">{{ totalSponsorships }} program</span>
        </p>
        <p class="mt-1 text-xs text-muted">
          Hanya program aktif yang akan ditampilkan saat halaman publik Sponsorship tersedia.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <UInput
          v-model="search"
          icon="i-lucide-search"
          placeholder="Cari nama atau nomor HP..."
          class="w-full sm:w-64"
          aria-label="Cari program sponsorship"
        />
        <DashboardFilterResetButton
          :disabled="!hasActiveFilters"
          @click="resetFilters"
        />
        <UButton
          v-if="canCreate"
          icon="i-lucide-plus"
          label="Tambah Program"
          @click="openCreateForm"
        />
      </div>
    </div>

    <UTabs
      :model-value="activeStatus"
      :items="statusTabs"
      :content="false"
      aria-label="Filter program sponsorship berdasarkan status"
      @update:model-value="onStatusChange"
    />

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <DashboardTableSkeleton
        v-if="loading"
        :columns="6"
      />
      <div
        v-else
        class="overflow-x-auto"
      >
        <UTable
          v-model:sorting="sorting"
          :data="sponsorships"
          :columns="columns"
          manual-sorting
        >
          <template #empty>
            <DashboardEmpty
              icon="i-lucide-handshake"
              title="Tidak ada program sponsorship"
              description="Coba ubah pencarian atau filter yang dipilih."
            />
          </template>
          <template #number-cell="{ row }">
            {{ tableRowNumber({
              index: row.index,
              page: currentPage,
              perPage,
              total: totalSponsorships,
              sortBy: sort.sort_by,
              sortDirection: sort.sort_direction
            }) }}
          </template>
          <template #title-cell="{ row }">
            <div class="flex min-w-48 items-center gap-3">
              <img
                v-if="row.original.image_url"
                :src="row.original.image_url"
                :alt="`Foto ${row.original.title}`"
                class="size-10 rounded-lg object-cover"
              >
              <span
                v-else
                class="grid size-10 place-items-center rounded-lg bg-elevated text-muted"
              >
                <UIcon
                  name="i-lucide-handshake"
                  class="size-4"
                  aria-hidden="true"
                />
              </span>
              <span class="font-medium text-highlighted">{{ row.original.title }}</span>
            </div>
          </template>
          <template #phone-cell="{ row }">
            <span class="whitespace-nowrap text-muted">{{ row.original.phone }}</span>
          </template>
          <template #status-cell="{ row }">
            <UBadge
              :color="statusColor(row.original.status)"
              variant="subtle"
              :label="statusLabel(row.original.status)"
            />
          </template>
          <template #created_at-cell="{ row }">
            <span class="whitespace-nowrap text-muted">{{ formatDate(row.original.created_at) }}</span>
          </template>
          <template #actions-cell="{ row }">
            <div class="flex justify-center gap-1">
              <UTooltip text="Lihat detail program">
                <UButton
                  icon="i-lucide-eye"
                  color="neutral"
                  variant="ghost"
                  size="xs"
                  :aria-label="`Lihat detail ${row.original.title}`"
                  @click="selectedSponsorship = row.original; detailOpen = true"
                />
              </UTooltip>
              <UTooltip
                v-if="canUpdate"
                text="Ubah program"
              >
                <UButton
                  icon="i-lucide-pencil"
                  color="neutral"
                  variant="ghost"
                  size="xs"
                  :aria-label="`Ubah ${row.original.title}`"
                  :loading="loadingEditId === row.original.id"
                  @click="openEditForm(row.original)"
                />
              </UTooltip>
              <UTooltip
                v-if="canUpdateStatus"
                :text="row.original.is_active ? 'Nonaktifkan program' : 'Aktifkan program'"
              >
                <UButton
                  :icon="row.original.is_active ? 'i-lucide-toggle-right' : 'i-lucide-toggle-left'"
                  :color="row.original.is_active ? 'warning' : 'success'"
                  variant="ghost"
                  size="xs"
                  :aria-label="`${row.original.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${row.original.title}`"
                  :loading="statusSavingId === row.original.id"
                  @click="openStatusConfirmation(row.original)"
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
        dari <span class="font-medium text-default">{{ totalSponsorships }}</span>
      </p>
      <UPagination
        v-if="lastPage > 1"
        :page="currentPage"
        :total="totalSponsorships"
        :items-per-page="perPage"
        :sibling-count="1"
        show-edges
        @update:page="onPageChange"
      />
    </div>

    <UModal
      v-model:open="formOpen"
      :title="editingSponsorship ? 'Ubah program sponsorship' : 'Tambah program sponsorship'"
      :ui="{ content: 'sm:max-w-2xl' }"
    >
      <template #body>
        <form
          class="space-y-4"
          @submit.prevent="submitForm"
        >
          <UAlert
            v-if="formError"
            color="error"
            title="Program belum tersimpan"
            :description="formError"
          />
          <div class="grid gap-4 sm:grid-cols-2">
            <UFormField
              label="Nama Program"
              name="title"
              required
            >
              <UInput
                v-model="form.title"
                class="w-full"
                maxlength="255"
                required
              />
            </UFormField>
            <UFormField
              v-if="!editingSponsorship"
              label="Status"
              name="status"
              required
            >
              <USelect
                v-model="form.status"
                class="w-full"
                :items="statusOptions"
              />
            </UFormField>
          </div>
          <UFormField
            label="Nomor HP"
            name="phone"
            required
          >
            <UInput
              v-model="form.phone"
              class="w-full"
              maxlength="255"
              required
            />
          </UFormField>
          <UFormField
            label="Foto Program (opsional)"
            name="image"
            :description="editingSponsorship ? 'Pilih foto baru untuk mengganti foto saat ini.' : 'Format JPEG, PNG, GIF, atau WebP; maksimal 5 MB.'"
          >
            <input
              ref="imageInput"
              type="file"
              accept="image/jpeg,image/png,image/gif,image/webp"
              class="block w-full rounded-md border border-default bg-default px-3 py-2 text-sm text-default file:mr-3 file:rounded-md file:border-0 file:bg-elevated file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-highlighted"
              @change="onImageChange"
            >
          </UFormField>
          <div
            v-if="imagePreviewUrl"
            class="overflow-hidden rounded-lg border border-default"
          >
            <img
              :src="imagePreviewUrl"
              alt="Pratinjau foto program"
              class="max-h-64 w-full object-contain"
            >
          </div>
          <div class="flex justify-end gap-2 pt-2">
            <UButton
              color="neutral"
              variant="ghost"
              label="Batal"
              type="button"
              :disabled="saving"
              @click="formOpen = false"
            />
            <UButton
              type="submit"
              :label="editingSponsorship ? 'Simpan' : 'Tambah Program'"
              :loading="saving"
              :disabled="saving || (editingSponsorship ? !canUpdate : !canCreate)"
            />
          </div>
        </form>
      </template>
    </UModal>

    <UModal
      v-model:open="detailOpen"
      title="Detail Program Sponsorship"
      :ui="{ content: 'sm:max-w-2xl' }"
    >
      <template #body>
        <div
          v-if="selectedSponsorship"
          class="space-y-5"
        >
          <img
            v-if="selectedSponsorship.image_url"
            :src="selectedSponsorship.image_url"
            :alt="`Foto ${selectedSponsorship.title}`"
            class="max-h-80 w-full rounded-xl object-cover"
          >
          <div class="flex flex-wrap items-start justify-between gap-3">
            <h2 class="text-xl font-semibold text-highlighted">
              {{ selectedSponsorship.title }}
            </h2>
            <UBadge
              :color="statusColor(selectedSponsorship.status)"
              variant="subtle"
              :label="statusLabel(selectedSponsorship.status)"
            />
          </div>
          <p class="text-muted">
            <span class="font-medium text-highlighted">Nomor HP:</span>
            {{ selectedSponsorship.phone }}
          </p>
          <div class="grid gap-3 border-t border-default pt-4 text-sm sm:grid-cols-2">
            <p><span class="text-muted">Tanggal dibuat:</span> {{ formatDate(selectedSponsorship.created_at) }}</p>
            <p><span class="text-muted">Terakhir diperbarui:</span> {{ formatDate(selectedSponsorship.updated_at) }}</p>
          </div>
        </div>
      </template>
    </UModal>

    <UModal
      v-model:open="statusConfirmationOpen"
      :title="pendingStatusChange?.is_active ? 'Nonaktifkan program?' : 'Aktifkan program?'"
      :description="pendingStatusChange?.is_active
        ? `Program ${pendingStatusChange.title} tidak akan ditampilkan di halaman publik Sponsorship.`
        : `Program ${pendingStatusChange?.title ?? ''} akan ditampilkan di halaman publik Sponsorship.`"
      :ui="{ footer: 'justify-end' }"
    >
      <template #footer>
        <UButton
          color="neutral"
          variant="ghost"
          label="Batal"
          :disabled="statusSavingId !== null"
          @click="statusConfirmationOpen = false"
        />
        <UButton
          :color="pendingStatusChange?.is_active ? 'warning' : 'success'"
          :label="pendingStatusChange?.is_active ? 'Nonaktifkan' : 'Aktifkan'"
          :loading="statusSavingId !== null"
          @click="performStatusChange"
        />
      </template>
    </UModal>
  </div>

  <DashboardEmpty
    v-else
    icon="i-lucide-lock-keyhole"
    title="Akses Sponsorship tidak tersedia"
    description="Akun Anda tidak memiliki izin untuk melihat program sponsorship."
  />
</template>
