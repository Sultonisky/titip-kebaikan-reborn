<script setup lang="ts">
import type { TableColumn, TabsItem } from '@nuxt/ui'
import { useDebounceFn } from '@vueuse/core'
import type {
  KotakAmalInput,
  KotakAmalQuery,
  KotakAmalRecord,
  KotakAmalStatus
} from '~/types/kotak-amal'
import {
  createKotakAmalPartner,
  deleteKotakAmalPartner,
  fetchKotakAmal,
  fetchKotakAmalPartner,
  restoreKotakAmalPartner,
  updateKotakAmalPartner
} from '~/services/kotak-amal'
import { createSortableHeader } from '~/utils/dataTable'
import { hasUiPermission } from '~/utils/permissions'
import { createRequestSequence } from '~/utils/request-sequence'
import { tableRowNumber } from '~/utils/tableRowNumber'

useSeoMeta({
  title: 'Kotak Amal | Titip Kebaikan',
  description: 'Kelola daftar mitra Kotak Amal Titip Kebaikan.'
})

const auth = useAuthStore()
const toast = useToast()
const requests = createRequestSequence()

const partners = ref<KotakAmalRecord[]>([])
const currentPage = ref(1)
const lastPage = ref(1)
const perPage = ref(15)
const totalPartners = ref(0)
const activeStatus = ref<KotakAmalStatus | 'all'>('active')
const search = ref('')
const appliedSearch = ref('')
const loading = ref(false)
const saving = ref(false)
const restoringId = ref<number | null>(null)
const loadingEditId = ref<number | null>(null)
const formOpen = ref(false)
const formError = ref('')
const editingPartner = ref<KotakAmalRecord | null>(null)
const selectedPartner = ref<KotakAmalRecord | null>(null)
const detailOpen = ref(false)
const confirmOpen = ref(false)
const pendingDelete = ref<KotakAmalRecord | null>(null)
const actionSaving = ref(false)
const imageInput = ref<HTMLInputElement | null>(null)
const imagePreviewUrl = ref<string | null>(null)
const temporaryImageUrl = ref<string | null>(null)
const sort = reactive({
  sort_by: 'number' as KotakAmalQuery['sort_by'],
  sort_direction: 'asc' as 'asc' | 'desc'
})
const form = reactive({
  name: '',
  address: '',
  description: '',
  status: 'active' as 'active' | 'inactive',
  image: null as File | null
})

const canView = computed(() => hasUiPermission(auth.user, 'kotak_amal.view'))
const canCreate = computed(() => hasUiPermission(auth.user, 'kotak_amal.create'))
const canUpdate = computed(() => hasUiPermission(auth.user, 'kotak_amal.update'))
const canDelete = computed(() => hasUiPermission(auth.user, 'kotak_amal.delete'))
const canRestore = computed(() => hasUiPermission(auth.user, 'kotak_amal.restore'))
const isTrashed = computed(() => activeStatus.value === 'trashed')
const hasActiveFilters = computed(() =>
  Boolean(search.value.trim())
  || Boolean(appliedSearch.value)
  || activeStatus.value !== 'active'
)

const statusTabs: TabsItem[] = [
  { label: 'Aktif', value: 'active', icon: 'i-lucide-circle-check' },
  { label: 'Nonaktif', value: 'inactive', icon: 'i-lucide-circle-minus' },
  { label: 'Semua', value: 'all', icon: 'i-lucide-layers' },
  { label: 'Terhapus', value: 'trashed', icon: 'i-lucide-archive' }
]

const statusOptions = [
  { label: 'Aktif', value: 'active' },
  { label: 'Tidak aktif', value: 'inactive' }
]

const { sorting } = useDataTableSort(sort, () => {
  currentPage.value = 1
  void loadPartners()
})

const columns = computed<TableColumn<KotakAmalRecord>[]>(() => [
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
    header: ({ column }) => createSortableHeader(column, 'Nama Mitra')
  },
  {
    accessorKey: 'address',
    header: 'Alamat',
    enableSorting: false
  },
  {
    accessorKey: 'status',
    header: 'Status',
    enableSorting: false
  },
  {
    accessorKey: 'created_at',
    header: ({ column }) => createSortableHeader(column, 'Tanggal Bergabung')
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
  totalPartners.value === 0 || partners.value.length === 0
    ? 0
    : (currentPage.value - 1) * perPage.value + 1
)

const rangeEnd = computed(() =>
  totalPartners.value === 0 || partners.value.length === 0
    ? 0
    : Math.min(currentPage.value * perPage.value, totalPartners.value)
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
    return 'Mitra Kotak Amal tidak ditemukan.'
  }
  if (status === 422) {
    return 'Data tidak valid. Periksa kembali isian dan format foto.'
  }
  return fallback
}

function statusLabel(status: KotakAmalStatus): string {
  return {
    active: 'Aktif',
    inactive: 'Tidak aktif',
    completed: 'Selesai',
    trashed: 'Terhapus'
  }[status]
}

function statusColor(status: KotakAmalStatus): 'success' | 'warning' | 'neutral' | 'error' {
  const colors: Record<KotakAmalStatus, 'success' | 'warning' | 'neutral' | 'error'> = {
    active: 'success',
    inactive: 'warning',
    completed: 'neutral',
    trashed: 'error'
  }

  return colors[status]
}

function formatDate(value: string | null): string {
  if (!value) {
    return '—'
  }
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date)
}

async function loadPartners(): Promise<void> {
  const request = requests.next()

  if (!canView.value) {
    partners.value = []
    totalPartners.value = 0
    loading.value = false
    return
  }

  loading.value = true
  try {
    const response = await fetchKotakAmal({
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

    partners.value = response.data
    currentPage.value = response.meta.current_page
    lastPage.value = response.meta.last_page
    perPage.value = response.meta.per_page
    totalPartners.value = response.meta.total
  } catch (error: unknown) {
    if (!requests.isCurrent(request)) {
      return
    }
    partners.value = []
    totalPartners.value = 0
    toast.add({
      title: 'Gagal memuat mitra Kotak Amal',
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
  form.name = ''
  form.address = ''
  form.description = ''
  form.status = 'active'
  form.image = null
  imagePreviewUrl.value = null
  if (imageInput.value) {
    imageInput.value.value = ''
  }
}

function openCreateForm(): void {
  resetForm()
  editingPartner.value = null
  formError.value = ''
  formOpen.value = true
}

async function openEditForm(partner: KotakAmalRecord): Promise<void> {
  loadingEditId.value = partner.id
  formError.value = ''
  try {
    const detail = await fetchKotakAmalPartner(partner.id)
    editingPartner.value = detail
    form.name = detail.name
    form.address = detail.address ?? ''
    form.description = detail.description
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
      title: 'Gagal memuat detail mitra',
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
  imagePreviewUrl.value = file ? URL.createObjectURL(file) : editingPartner.value?.image_url ?? null
  temporaryImageUrl.value = file ? imagePreviewUrl.value : null
}

function openDetail(partner: KotakAmalRecord): void {
  selectedPartner.value = partner
  detailOpen.value = true
}

function openDeleteConfirmation(partner: KotakAmalRecord): void {
  pendingDelete.value = partner
  confirmOpen.value = true
}

async function submitForm(): Promise<void> {
  formError.value = ''
  saving.value = true
  const input: KotakAmalInput = {
    name: form.name.trim(),
    address: form.address.trim() || null,
    description: form.description.trim(),
    is_active: form.status === 'active',
    image: form.image
  }

  try {
    if (editingPartner.value) {
      await updateKotakAmalPartner(editingPartner.value.id, input)
      toast.add({ title: 'Mitra Kotak Amal diperbarui', color: 'success' })
    } else {
      await createKotakAmalPartner(input)
      toast.add({ title: 'Mitra Kotak Amal ditambahkan', color: 'success' })
    }
    formOpen.value = false
    editingPartner.value = null
    resetForm()
    await loadPartners()
  } catch (error: unknown) {
    formError.value = getErrorMessage(error, 'Gagal menyimpan mitra. Silakan coba lagi.')
  } finally {
    saving.value = false
  }
}

async function performConfirmedDelete(): Promise<void> {
  const partner = pendingDelete.value
  if (!partner) {
    return
  }

  actionSaving.value = true
  try {
    await deleteKotakAmalPartner(partner.id)
    toast.add({ title: 'Mitra dipindahkan ke tempat sampah', color: 'success' })
    confirmOpen.value = false
    pendingDelete.value = null
    if (partners.value.length === 1 && currentPage.value > 1) {
      currentPage.value -= 1
    }
    await loadPartners()
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal menghapus mitra',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    actionSaving.value = false
  }
}

async function restore(partner: KotakAmalRecord): Promise<void> {
  restoringId.value = partner.id
  try {
    await restoreKotakAmalPartner(partner.id)
    toast.add({ title: 'Mitra Kotak Amal dipulihkan', color: 'success' })
    if (partners.value.length === 1 && currentPage.value > 1) {
      currentPage.value -= 1
    }
    await loadPartners()
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal memulihkan mitra',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    restoringId.value = null
  }
}

const applySearch = useDebounceFn(async () => {
  const nextSearch = search.value.trim()
  if (nextSearch === appliedSearch.value) {
    return
  }
  appliedSearch.value = nextSearch
  currentPage.value = 1
  await loadPartners()
}, 300)

watch(search, () => {
  void applySearch()
})

async function onStatusChange(value: string | number): Promise<void> {
  if (['all', 'active', 'inactive', 'trashed'].includes(String(value))) {
    activeStatus.value = value as KotakAmalStatus | 'all'
  }
  currentPage.value = 1
  await loadPartners()
}

async function resetFilters(): Promise<void> {
  const changed = hasActiveFilters.value
  search.value = ''
  appliedSearch.value = ''
  activeStatus.value = 'active'
  currentPage.value = 1
  if (changed) {
    await loadPartners()
  }
}

async function onPageChange(page: number): Promise<void> {
  if (page === currentPage.value) {
    return
  }
  currentPage.value = page
  await loadPartners()
}

onMounted(() => {
  if (canView.value) {
    void loadPartners()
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
          Kelola mitra dan titik penempatan Kotak Amal ·
          <span class="font-semibold text-highlighted">{{ totalPartners }} mitra</span>
        </p>
        <p class="mt-1 text-xs text-muted">
          Data Kotak Amal dikelola terpisah dari kampanye donasi.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <UInput
          v-model="search"
          icon="i-lucide-search"
          placeholder="Cari nama atau alamat..."
          class="w-full sm:w-64"
          aria-label="Cari mitra Kotak Amal"
        />
        <DashboardFilterResetButton
          :disabled="!hasActiveFilters"
          @click="resetFilters"
        />
        <UButton
          v-if="canCreate"
          icon="i-lucide-plus"
          label="Tambah Mitra"
          @click="openCreateForm"
        />
      </div>
    </div>

    <UTabs
      :model-value="activeStatus"
      :items="statusTabs"
      :content="false"
      aria-label="Filter mitra Kotak Amal berdasarkan status"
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
          :data="partners"
          :columns="columns"
          manual-sorting
        >
          <template #empty>
            <DashboardEmpty
              icon="i-lucide-store"
              title="Tidak ada mitra Kotak Amal"
              description="Coba ubah pencarian atau filter yang dipilih."
            />
          </template>
          <template #number-cell="{ row }">
            {{ tableRowNumber({
              index: row.index,
              page: currentPage,
              perPage,
              total: totalPartners,
              sortBy: sort.sort_by,
              sortDirection: sort.sort_direction
            }) }}
          </template>
          <template #name-cell="{ row }">
            <div class="flex min-w-48 items-center gap-3">
              <img
                v-if="row.original.image_url"
                :src="row.original.image_url"
                :alt="`Foto ${row.original.name}`"
                class="size-10 rounded-lg object-cover"
              >
              <span
                v-else
                class="grid size-10 place-items-center rounded-lg bg-elevated text-muted"
              >
                <UIcon
                  name="i-lucide-store"
                  class="size-4"
                  aria-hidden="true"
                />
              </span>
              <div class="min-w-0">
                <p class="truncate font-medium text-highlighted">
                  {{ row.original.name }}
                </p>
                <p class="truncate text-xs text-muted">
                  {{ row.original.slug }}
                </p>
              </div>
            </div>
          </template>
          <template #address-cell="{ row }">
            <span class="block max-w-xs truncate text-muted">
              {{ row.original.address || '—' }}
            </span>
          </template>
          <template #status-cell="{ row }">
            <UBadge
              :color="statusColor(row.original.status)"
              variant="subtle"
              :label="statusLabel(row.original.status)"
            />
          </template>
          <template #created_at-cell="{ row }">
            <span class="whitespace-nowrap text-muted">
              {{ formatDate(row.original.created_at) }}
            </span>
          </template>
          <template #actions-cell="{ row }">
            <div class="flex justify-center gap-1">
              <template v-if="isTrashed">
                <UTooltip
                  v-if="canRestore"
                  text="Pulihkan mitra"
                >
                  <UButton
                    icon="i-lucide-undo-2"
                    color="success"
                    variant="ghost"
                    size="xs"
                    :aria-label="`Pulihkan ${row.original.name}`"
                    :loading="restoringId === row.original.id"
                    @click="restore(row.original)"
                  />
                </UTooltip>
              </template>
              <template v-else>
                <UTooltip text="Lihat detail mitra">
                  <UButton
                    icon="i-lucide-eye"
                    color="neutral"
                    variant="ghost"
                    size="xs"
                    :aria-label="`Lihat detail ${row.original.name}`"
                    @click="openDetail(row.original)"
                  />
                </UTooltip>
                <UTooltip
                  v-if="canUpdate"
                  text="Ubah mitra"
                >
                  <UButton
                    icon="i-lucide-pencil"
                    color="neutral"
                    variant="ghost"
                    size="xs"
                    :aria-label="`Ubah ${row.original.name}`"
                    :loading="loadingEditId === row.original.id"
                    @click="openEditForm(row.original)"
                  />
                </UTooltip>
                <UTooltip
                  v-if="canDelete"
                  text="Pindahkan ke tempat sampah"
                >
                  <UButton
                    icon="i-lucide-archive"
                    color="error"
                    variant="ghost"
                    size="xs"
                    :aria-label="`Hapus ${row.original.name}`"
                    @click="openDeleteConfirmation(row.original)"
                  />
                </UTooltip>
              </template>
            </div>
          </template>
        </UTable>
      </div>
    </UCard>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="text-muted">
        Menampilkan <span class="font-medium text-default">{{ rangeStart }}–{{ rangeEnd }}</span>
        dari <span class="font-medium text-default">{{ totalPartners }}</span>
      </p>
      <UPagination
        v-if="lastPage > 1"
        :page="currentPage"
        :total="totalPartners"
        :items-per-page="perPage"
        :sibling-count="1"
        show-edges
        @update:page="onPageChange"
      />
    </div>

    <UModal
      v-model:open="formOpen"
      :title="editingPartner ? 'Ubah mitra Kotak Amal' : 'Tambah mitra Kotak Amal'"
      :ui="{ content: 'sm:max-w-2xl', footer: 'justify-end' }"
    >
      <template #body>
        <form
          class="space-y-4"
          @submit.prevent="submitForm"
        >
          <UAlert
            v-if="formError"
            color="error"
            title="Mitra belum tersimpan"
            :description="formError"
          />
          <div class="grid gap-4 sm:grid-cols-2">
            <UFormField
              label="Nama Mitra"
              name="name"
              required
            >
              <UInput
                v-model="form.name"
                class="w-full"
                maxlength="255"
                required
              />
            </UFormField>
            <UFormField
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
            label="Alamat"
            name="address"
          >
            <UInput
              v-model="form.address"
              class="w-full"
              maxlength="500"
              placeholder="Alamat lokasi mitra"
            />
          </UFormField>
          <UFormField
            label="Deskripsi"
            name="description"
            required
          >
            <UTextarea
              v-model="form.description"
              class="w-full"
              :rows="5"
              maxlength="10000"
              required
            />
          </UFormField>
          <UFormField
            label="Foto Mitra (opsional)"
            name="image"
            :description="editingPartner ? 'Pilih foto baru untuk mengganti foto saat ini.' : 'Format JPEG, PNG, GIF, atau WebP; maksimal 5 MB.'"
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
              alt="Pratinjau foto mitra"
              class="max-h-64 w-full object-contain"
            >
          </div>
          <p class="text-xs text-muted">
            Kotak Amal dikelola sebagai kategori Campaign khusus. Nilai keuangan tidak diinput dari menu ini.
          </p>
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
              :label="editingPartner ? 'Simpan' : 'Tambah Mitra'"
              :loading="saving"
              :disabled="saving || (editingPartner ? !canUpdate : !canCreate)"
            />
          </div>
        </form>
      </template>
    </UModal>

    <UModal
      v-model:open="detailOpen"
      title="Detail Mitra Kotak Amal"
      :ui="{ content: 'sm:max-w-2xl' }"
    >
      <template #body>
        <div
          v-if="selectedPartner"
          class="space-y-5"
        >
          <img
            v-if="selectedPartner.image_url"
            :src="selectedPartner.image_url"
            :alt="`Foto ${selectedPartner.name}`"
            class="max-h-80 w-full rounded-xl object-cover"
          >
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
              <h2 class="text-xl font-semibold text-highlighted">
                {{ selectedPartner.name }}
              </h2>
              <p class="mt-1 text-sm text-muted">
                {{ selectedPartner.address || 'Alamat belum diisi' }}
              </p>
            </div>
            <UBadge
              :color="statusColor(selectedPartner.status)"
              variant="subtle"
              :label="statusLabel(selectedPartner.status)"
            />
          </div>
          <div>
            <h3 class="mb-1 text-sm font-medium text-highlighted">
              Deskripsi
            </h3>
            <p class="whitespace-pre-line text-sm leading-6 text-muted">
              {{ selectedPartner.description || 'Belum ada deskripsi.' }}
            </p>
          </div>
          <div class="grid gap-3 border-t border-default pt-4 text-sm sm:grid-cols-2">
            <p><span class="text-muted">Tanggal bergabung:</span> {{ formatDate(selectedPartner.created_at) }}</p>
            <p><span class="text-muted">Terakhir diperbarui:</span> {{ formatDate(selectedPartner.updated_at) }}</p>
          </div>
        </div>
      </template>
    </UModal>

    <UModal
      v-model:open="confirmOpen"
      title="Pindahkan mitra ke tempat sampah?"
      :description="`Mitra ${pendingDelete?.name ?? ''} dapat dipulihkan dari filter Terhapus.`"
      :ui="{ footer: 'justify-end' }"
    >
      <template #footer>
        <UButton
          color="neutral"
          variant="ghost"
          label="Batal"
          :disabled="actionSaving"
          @click="confirmOpen = false"
        />
        <UButton
          color="error"
          label="Pindahkan"
          :loading="actionSaving"
          @click="performConfirmedDelete"
        />
      </template>
    </UModal>
  </div>

  <DashboardEmpty
    v-else
    icon="i-lucide-lock-keyhole"
    title="Akses Kotak Amal tidak tersedia"
    description="Akun Anda tidak memiliki izin untuk melihat mitra Kotak Amal."
  />
</template>
