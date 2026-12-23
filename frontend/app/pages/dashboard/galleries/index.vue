<script setup lang="ts">
import type { TableColumn, TabsItem } from '@nuxt/ui'
import { useDebounceFn } from '@vueuse/core'
import type {
  GalleryCategory,
  GalleryItem,
  GalleryInput,
  GalleryRecord,
  GalleryStatus
} from '~/types/galleries'
import {
  createGallery,
  deleteGalleryItem,
  fetchGalleries,
  fetchGallery,
  fetchGalleryCategories,
  updateGallery,
  updateGalleryStatus
} from '~/services/galleries'
import { createSortableHeader } from '~/utils/dataTable'
import { hasUiPermission } from '~/utils/permissions'
import { createRequestSequence } from '~/utils/request-sequence'
import { tableRowNumber } from '~/utils/tableRowNumber'

useSeoMeta({
  title: 'Galeri | Titip Kebaikan',
  description: 'Kelola dokumentasi kegiatan Titip Kebaikan.'
})

const auth = useAuthStore()
const toast = useToast()
const requests = createRequestSequence()

const galleries = ref<GalleryRecord[]>([])
const categories = ref<GalleryCategory[]>([])
const currentPage = ref(1)
const lastPage = ref(1)
const perPage = ref(15)
const totalGalleries = ref(0)
const activeStatus = ref<GalleryStatus>('active')
const search = ref('')
const appliedSearch = ref('')
const loading = ref(false)
const saving = ref(false)
const statusGalleryId = ref<number | null>(null)
const loadingGalleryId = ref<number | null>(null)
const formOpen = ref(false)
const editingGallery = ref<GalleryRecord | null>(null)
const formError = ref('')
const confirmOpen = ref(false)
const confirmType = ref<'item' | null>(null)
const pendingGallery = ref<GalleryRecord | null>(null)
const pendingItem = ref<GalleryItem | null>(null)
const actionSaving = ref(false)
const statusOpen = ref(false)
const pendingStatusGallery = ref<GalleryRecord | null>(null)
const coverFileInput = ref<HTMLInputElement | null>(null)
const itemsFileInput = ref<HTMLInputElement | null>(null)
const sort = reactive({
  sort_by: 'number',
  sort_direction: 'asc' as 'asc' | 'desc'
})

const canView = computed(() => hasUiPermission(auth.user, 'galleries.view'))
const canCreate = computed(() => hasUiPermission(auth.user, 'galleries.create'))
const canUpdate = computed(() => hasUiPermission(auth.user, 'galleries.update'))
const canUpdateStatus = computed(() => hasUiPermission(auth.user, 'galleries.update_status'))
const hasActiveFilters = computed(() => Boolean(search.value.trim()) || Boolean(appliedSearch.value) || activeStatus.value !== 'active')

const statusTabs: TabsItem[] = [
  { label: 'Aktif', value: 'active', icon: 'i-lucide-circle-check' },
  { label: 'Nonaktif', value: 'inactive', icon: 'i-lucide-circle-minus' },
  { label: 'Semua', value: 'all', icon: 'i-lucide-layers' }
]

const { sorting } = useDataTableSort(sort, () => {
  currentPage.value = 1
  void loadGalleries()
})

const columns = computed<TableColumn<GalleryRecord>[]>(() => [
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
    header: ({ column }) => createSortableHeader(column, 'Galeri')
  },
  {
    accessorKey: 'category',
    header: 'Kategori',
    enableSorting: false
  },
  {
    accessorKey: 'type',
    header: 'Jenis',
    enableSorting: false
  },
  {
    accessorKey: 'date',
    header: ({ column }) => createSortableHeader(column, 'Tanggal')
  },
  {
    accessorKey: 'status',
    header: ({ column }) => createSortableHeader(column, 'Status')
  },
  {
    id: 'actions',
    header: 'Aksi',
    enableSorting: false,
    enableHiding: false,
    meta: { class: { th: 'text-center', td: 'text-center' } }
  }
])

const form = reactive({
  title: '',
  category_id: 0,
  date: '',
  type: 'photo' as 'photo' | 'video',
  video_url: '',
  description: '',
  image: null as File | null,
  items: [] as File[]
})

const rangeStart = computed(() =>
  totalGalleries.value === 0 || galleries.value.length === 0
    ? 0
    : (currentPage.value - 1) * perPage.value + 1
)
const rangeEnd = computed(() =>
  totalGalleries.value === 0 || galleries.value.length === 0
    ? 0
    : Math.min(currentPage.value * perPage.value, totalGalleries.value)
)
const dateFormatter = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
  timeZone: 'Asia/Jakarta'
})
const confirmTitle = computed(() => 'Hapus foto tambahan')
const confirmDescription = computed(() => {
  return `Hapus foto tambahan dari “${pendingGallery.value?.title ?? 'galeri ini'}”? File foto akan dihapus permanen.`
})
const confirmButtonLabel = computed(() => 'Hapus foto')

function getErrorStatus(error: unknown): number | undefined {
  if (typeof error !== 'object' || error === null) return undefined
  if ('statusCode' in error && typeof error.statusCode === 'number') return error.statusCode
  if ('status' in error && typeof error.status === 'number') return error.status
  return undefined
}

function getErrorMessage(error: unknown, fallback: string): string {
  const status = getErrorStatus(error)
  if (status === 401) return 'Sesi berakhir. Silakan masuk kembali.'
  if (status === 403) return 'Akun Anda tidak memiliki izin untuk melakukan tindakan ini.'
  if (status === 422) return 'Data tidak valid. Periksa kembali isian dan jenis file yang dipilih.'
  return fallback
}

function formatDate(value: string | null): string {
  if (!value) return '—'
  return dateFormatter.format(new Date(`${value}T00:00:00+07:00`))
}

async function loadGalleries(): Promise<void> {
  if (!canView.value) {
    galleries.value = []
    return
  }

  const requestId = requests.next()
  loading.value = true
  try {
    const response = await fetchGalleries({
      page: currentPage.value,
      per_page: perPage.value,
      status: activeStatus.value,
      search: appliedSearch.value || undefined,
      sort_by: sort.sort_by,
      sort_direction: sort.sort_direction
    })
    if (!requests.isCurrent(requestId)) return

    galleries.value = response.data
    currentPage.value = response.meta.current_page
    lastPage.value = response.meta.last_page
    perPage.value = response.meta.per_page
    totalGalleries.value = response.meta.total
  } catch (error: unknown) {
    if (!requests.isCurrent(requestId)) return
    galleries.value = []
    toast.add({
      title: 'Gagal memuat galeri',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    if (requests.isCurrent(requestId)) loading.value = false
  }
}

async function loadCategories(): Promise<void> {
  if (!canView.value) return
  try {
    categories.value = await fetchGalleryCategories()
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal memuat kategori',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  }
}

function resetForm(): void {
  clearFileInputs()
  form.title = ''
  form.category_id = categories.value[0]?.id ?? 0
  form.date = ''
  form.type = 'photo'
  form.video_url = ''
  form.description = ''
  form.image = null
  form.items = []
}

function clearFileInputs(): void {
  if (coverFileInput.value) coverFileInput.value.value = ''
  if (itemsFileInput.value) itemsFileInput.value.value = ''
}

function openCreateForm(): void {
  editingGallery.value = null
  resetForm()
  formError.value = ''
  formOpen.value = true
}

async function openEditForm(gallery: GalleryRecord): Promise<void> {
  if (loadingGalleryId.value !== null) return
  loadingGalleryId.value = gallery.id
  clearFileInputs()
  try {
    const detail = await fetchGallery(gallery.id)
    editingGallery.value = detail
    form.title = detail.title
    form.category_id = detail.category?.id ?? categories.value[0]?.id ?? 0
    form.date = detail.date ?? ''
    form.type = detail.type
    form.video_url = detail.video_url ?? ''
    form.description = detail.description ?? ''
    form.image = null
    form.items = []
    formError.value = ''
    formOpen.value = true
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal memuat detail galeri',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    loadingGalleryId.value = null
  }
}

function openDeleteItemConfirmation(gallery: GalleryRecord, item: GalleryItem): void {
  confirmType.value = 'item'
  pendingGallery.value = gallery
  pendingItem.value = item
  confirmOpen.value = true
}

async function submitForm(): Promise<void> {
  formError.value = ''
  saving.value = true
  const input: GalleryInput = {
    title: form.title.trim(),
    category_id: form.category_id,
    date: form.date,
    type: form.type,
    video_url: form.video_url.trim(),
    description: form.description.trim(),
    image: form.image,
    items: form.items
  }

  try {
    if (editingGallery.value) {
      await updateGallery(editingGallery.value.id, input)
      toast.add({ title: 'Galeri diperbarui', color: 'success' })
    } else {
      await createGallery(input)
      toast.add({ title: 'Galeri ditambahkan', color: 'success' })
    }
    formOpen.value = false
    editingGallery.value = null
    await loadGalleries()
  } catch (error: unknown) {
    formError.value = getErrorMessage(error, 'Gagal menyimpan galeri. Silakan coba lagi.')
  } finally {
    saving.value = false
  }
}

async function performConfirmedDelete(): Promise<void> {
  const gallery = pendingGallery.value
  const item = pendingItem.value
  const action = confirmType.value
  if (!gallery || !action || (action === 'item' && !item)) return

  actionSaving.value = true
  try {
    if (action === 'item' && item) {
      await deleteGalleryItem(gallery.id, item.id)
      const currentItems = editingGallery.value?.items ?? []
      const items = currentItems.filter(currentItem => currentItem.id !== item.id)
      if (editingGallery.value?.id === gallery.id) {
        editingGallery.value = {
          ...editingGallery.value,
          items,
          items_count: items.length
        }
      }
      galleries.value = galleries.value.map(currentGallery => currentGallery.id === gallery.id
        ? { ...currentGallery, items_count: items.length }
        : currentGallery)
      toast.add({ title: 'Foto dihapus dari galeri', color: 'success' })
    }

    confirmOpen.value = false
    confirmType.value = null
    pendingGallery.value = null
    pendingItem.value = null
  } catch (error: unknown) {
    toast.add({
      title: action === 'item' ? 'Gagal menghapus foto' : 'Gagal menghapus galeri',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    actionSaving.value = false
  }
}

function confirmStatusChange(gallery: GalleryRecord): void {
  pendingStatusGallery.value = gallery
  statusOpen.value = true
}

async function doStatusChange(): Promise<void> {
  const gallery = pendingStatusGallery.value
  if (!gallery) return

  statusGalleryId.value = gallery.id
  try {
    const nextActive = !gallery.is_active
    await updateGalleryStatus(gallery.id, nextActive)
    toast.add({
      title: nextActive ? 'Galeri diaktifkan' : 'Galeri dinonaktifkan',
      description: `${gallery.title} sekarang ${nextActive ? 'Aktif' : 'Nonaktif'}.`,
      color: 'success'
    })
    statusOpen.value = false
    pendingStatusGallery.value = null
    await loadGalleries()
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal mengubah status galeri',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    statusGalleryId.value = null
  }
}

const applySearch = useDebounceFn(async () => {
  const nextSearch = search.value.trim()
  if (nextSearch === appliedSearch.value) return
  appliedSearch.value = nextSearch
  currentPage.value = 1
  await loadGalleries()
}, 300)

watch(search, () => {
  void applySearch()
})

async function onStatusChange(value: string | number): Promise<void> {
  if (['active', 'inactive', 'all'].includes(String(value))) {
    activeStatus.value = String(value) as GalleryStatus
  }
  currentPage.value = 1
  await loadGalleries()
}

async function resetFilters(): Promise<void> {
  const changed = hasActiveFilters.value
  search.value = ''
  appliedSearch.value = ''
  activeStatus.value = 'active'
  currentPage.value = 1
  if (changed) await loadGalleries()
}

async function onPageChange(page: number): Promise<void> {
  if (page === currentPage.value) return
  currentPage.value = page
  await loadGalleries()
}

onMounted(() => {
  void loadGalleries()
  void loadCategories()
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
          Kelola galeri · <span class="font-semibold text-highlighted">{{ totalGalleries }} galeri</span>
        </p>
        <p class="mt-1 text-xs text-muted">
          Media saat ini memakai penyimpanan lokal; lokasi penyimpanan dapat berubah dan file mungkin perlu dipindahkan saat migrasi.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <UInput
          v-model="search"
          icon="i-lucide-search"
          placeholder="Cari judul galeri..."
          class="w-full sm:w-64"
          aria-label="Cari galeri"
        />
        <DashboardFilterResetButton
          :disabled="!hasActiveFilters"
          @click="resetFilters"
        />
        <UButton
          v-if="canCreate"
          icon="i-lucide-plus"
          label="Tambah"
          :disabled="categories.length === 0"
          @click="openCreateForm"
        />
      </div>
    </div>

    <UTabs
      :model-value="activeStatus"
      :items="statusTabs"
      :content="false"
      aria-label="Filter galeri berdasarkan status"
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
          :data="galleries"
          :columns="columns"
          manual-sorting
        >
          <template #empty>
            <DashboardEmpty
              icon="i-lucide-images"
              title="Tidak ada galeri"
              description="Coba ubah pencarian atau filter yang dipilih."
            />
          </template>
          <template #number-cell="{ row }">
            {{ tableRowNumber({
              index: row.index,
              page: currentPage,
              perPage,
              total: totalGalleries,
              sortBy: sort.sort_by,
              sortDirection: sort.sort_direction
            }) }}
          </template>
          <template #title-cell="{ row }">
            <div class="flex min-w-56 items-center gap-3">
              <img
                :src="row.original.cover_url"
                :alt="`Sampul ${row.original.title}`"
                class="size-12 rounded-md object-cover"
                loading="lazy"
              >
              <div>
                <p class="font-medium text-highlighted">
                  {{ row.original.title }}
                </p>
                <p class="text-xs text-muted">
                  {{ row.original.items_count ?? 0 }} foto tambahan
                </p>
              </div>
            </div>
          </template>
          <template #category-cell="{ row }">
            <span class="text-muted">{{ row.original.category?.name ?? '—' }}</span>
          </template>
          <template #type-cell="{ row }">
            <UBadge
              :label="row.original.type === 'video' ? 'Video' : 'Foto'"
              :icon="row.original.type === 'video' ? 'i-lucide-video' : 'i-lucide-image'"
              variant="subtle"
              color="neutral"
            />
          </template>
          <template #date-cell="{ row }">
            <span class="whitespace-nowrap text-muted">{{ formatDate(row.original.date) }}</span>
          </template>
          <template #status-cell="{ row }">
            <UBadge
              :color="row.original.is_active ? 'success' : 'warning'"
              variant="subtle"
              :label="row.original.is_active ? 'Aktif' : 'Nonaktif'"
            />
          </template>
          <template #actions-cell="{ row }">
            <div class="flex justify-center gap-1">
              <UTooltip
                v-if="canUpdate"
                text="Ubah galeri"
              >
                <UButton
                  icon="i-lucide-pencil"
                  color="neutral"
                  variant="ghost"
                  size="xs"
                  :aria-label="`Ubah ${row.original.title}`"
                  :loading="loadingGalleryId === row.original.id"
                  @click="openEditForm(row.original)"
                />
              </UTooltip>
              <UTooltip
                v-if="canUpdateStatus"
                :text="row.original.is_active ? 'Nonaktifkan galeri' : 'Aktifkan galeri'"
              >
                <UButton
                  :icon="row.original.is_active ? 'i-lucide-circle-pause' : 'i-lucide-circle-play'"
                  :color="row.original.is_active ? 'warning' : 'success'"
                  variant="ghost"
                  size="xs"
                  :aria-label="`${row.original.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${row.original.title}`"
                  :loading="statusGalleryId === row.original.id"
                  @click="confirmStatusChange(row.original)"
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
        dari <span class="font-medium text-default">{{ totalGalleries }}</span>
      </p>
      <UPagination
        v-if="lastPage > 1"
        :page="currentPage"
        :total="totalGalleries"
        :items-per-page="perPage"
        :sibling-count="1"
        show-edges
        @update:page="onPageChange"
      />
    </div>

    <UModal
      v-model:open="formOpen"
      :title="editingGallery ? 'Ubah galeri' : 'Tambah galeri'"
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
            title="Galeri belum tersimpan"
            :description="formError"
          />
          <div class="grid gap-4 sm:grid-cols-2">
            <UFormField
              label="Judul galeri"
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
              label="Kategori"
              name="category_id"
              required
            >
              <USelect
                v-model="form.category_id"
                class="w-full"
                :items="categories.map(category => ({ label: category.name, value: category.id }))"
                required
              />
            </UFormField>
            <UFormField
              label="Jenis media"
              name="type"
              required
            >
              <USelect
                v-model="form.type"
                class="w-full"
                :items="[
                  { label: 'Foto', value: 'photo' },
                  { label: 'Video', value: 'video' }
                ]"
              />
            </UFormField>
            <UFormField
              label="Tanggal (opsional)"
              name="date"
            >
              <UInput
                v-model="form.date"
                class="w-full"
                type="date"
              />
            </UFormField>
          </div>
          <UFormField
            v-if="form.type === 'video'"
            label="URL video"
            name="video_url"
            required
          >
            <UInput
              v-model="form.video_url"
              class="w-full"
              type="url"
              maxlength="2048"
              required
            />
          </UFormField>
          <UFormField
            label="Sampul"
            name="image"
            :required="!editingGallery"
            :description="editingGallery ? 'Kosongkan jika sampul tidak diganti.' : 'Wajib diisi. JPEG, PNG, GIF, atau WebP (maks. 5 MB).'"
          >
            <input
              ref="coverFileInput"
              class="block w-full text-sm text-muted file:mr-3 file:rounded-md file:border-0 file:bg-elevated file:px-3 file:py-2 file:text-sm file:font-medium file:text-default"
              type="file"
              accept="image/jpeg,image/png,image/gif,image/webp"
              :required="!editingGallery"
              @change="form.image = ($event.target as HTMLInputElement).files?.[0] ?? null"
            >
            <div
              v-if="editingGallery || form.image"
              class="mt-2 flex items-center gap-3"
            >
              <img
                v-if="editingGallery"
                :src="editingGallery.cover_url"
                :alt="`Sampul ${editingGallery.title}`"
                class="size-14 rounded-md object-cover"
              >
              <span class="text-xs text-muted">
                {{ form.image?.name ?? (editingGallery ? 'Sampul saat ini' : '') }}
              </span>
            </div>
          </UFormField>
          <UFormField
            label="Foto tambahan (opsional)"
            name="items"
            description="Pilih hingga 20 foto, masing-masing maksimal 5 MB."
          >
            <input
              ref="itemsFileInput"
              class="block w-full text-sm text-muted file:mr-3 file:rounded-md file:border-0 file:bg-elevated file:px-3 file:py-2 file:text-sm file:font-medium file:text-default"
              type="file"
              accept="image/jpeg,image/png,image/gif,image/webp"
              multiple
              @change="form.items = Array.from(($event.target as HTMLInputElement).files ?? [])"
            >
            <p
              v-if="form.items.length"
              class="mt-1 text-xs text-muted"
            >
              {{ form.items.length }} foto dipilih
            </p>
          </UFormField>
          <UFormField
            v-if="editingGallery?.items?.length"
            label="Foto tambahan saat ini"
            name="existing-items"
          >
            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
              <div
                v-for="item in editingGallery.items"
                :key="item.id"
                class="relative"
              >
                <img
                  :src="item.image_url"
                  :alt="`Foto tambahan ${editingGallery.title}`"
                  class="aspect-square w-full rounded-md object-cover"
                  loading="lazy"
                >
                <UButton
                  v-if="canUpdate"
                  icon="i-lucide-trash-2"
                  color="error"
                  variant="solid"
                  size="xs"
                  class="absolute right-1 top-1"
                  :aria-label="`Hapus foto tambahan dari ${editingGallery.title}`"
                  @click="openDeleteItemConfirmation(editingGallery, item)"
                />
              </div>
            </div>
          </UFormField>
          <UFormField
            label="Deskripsi (opsional)"
            name="description"
          >
            <UTextarea
              v-model="form.description"
              class="w-full"
              :rows="4"
              maxlength="10000"
            />
          </UFormField>
          <p class="text-xs text-muted">
            Berkas baru akan ditambahkan ke galeri. Mengganti sampul tidak menghapus foto tambahan yang sudah ada.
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
              :label="editingGallery ? 'Simpan' : 'Tambah'"
              :loading="saving"
            />
          </div>
        </form>
      </template>
    </UModal>

    <UModal
      v-model:open="statusOpen"
      :title="pendingStatusGallery?.is_active ? 'Nonaktifkan galeri' : 'Aktifkan galeri'"
      :ui="{ footer: 'justify-end' }"
    >
      <template #body>
        <p class="text-muted">
          {{ pendingStatusGallery?.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
          <span class="font-medium text-highlighted">{{ pendingStatusGallery?.title }}</span>?
          {{ pendingStatusGallery?.is_active
            ? 'Galeri tidak akan tampil di halaman publik.'
            : 'Galeri akan tampil kembali di halaman publik.' }}
        </p>
      </template>
      <template #footer>
        <UButton
          color="neutral"
          variant="ghost"
          label="Batal"
          type="button"
          :disabled="statusGalleryId !== null"
          @click="statusOpen = false"
        />
        <UButton
          :color="pendingStatusGallery?.is_active ? 'warning' : 'success'"
          :icon="pendingStatusGallery?.is_active ? 'i-lucide-circle-pause' : 'i-lucide-circle-play'"
          :label="pendingStatusGallery?.is_active ? 'Nonaktifkan' : 'Aktifkan'"
          type="button"
          :loading="statusGalleryId !== null"
          @click="doStatusChange"
        />
      </template>
    </UModal>

    <UModal
      v-model:open="confirmOpen"
      :title="confirmTitle"
      :ui="{ footer: 'justify-end' }"
    >
      <template #body>
        <p class="text-muted">
          {{ confirmDescription }}
        </p>
      </template>
      <template #footer>
        <UButton
          color="neutral"
          variant="ghost"
          label="Batal"
          type="button"
          :disabled="actionSaving"
          @click="confirmOpen = false"
        />
        <UButton
          color="error"
          :label="confirmButtonLabel"
          type="button"
          :loading="actionSaving"
          @click="performConfirmedDelete"
        />
      </template>
    </UModal>
  </div>

  <UAlert
    v-else-if="auth.user"
    color="error"
    title="Akses tidak tersedia"
    description="Akun Anda tidak memiliki izin untuk melihat galeri."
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
