<script setup lang="ts">
import type { TableColumn, TabsItem } from '@nuxt/ui'
import { useDebounceFn } from '@vueuse/core'
import type {
  CampaignCategory,
  CampaignInput,
  CampaignRecord,
  CampaignStatus
} from '~/types/campaigns'
import {
  createCampaign,
  deleteCampaign,
  fetchCampaignCategories,
  fetchCampaigns,
  reactivateCampaign,
  restoreCampaign,
  updateCampaign,
  updateCampaignFeatured,
  updateCampaignStatus
} from '~/services/campaigns'
import { createSortableHeader } from '~/utils/dataTable'
import { hasUiPermission } from '~/utils/permissions'
import { createRequestSequence } from '~/utils/request-sequence'
import { tableRowNumber } from '~/utils/tableRowNumber'

useSeoMeta({
  title: 'Kampanye | Titip Kebaikan',
  description: 'Kelola kampanye kebaikan Titip Kebaikan.'
})

const auth = useAuthStore()
const toast = useToast()
const campaignRequests = createRequestSequence()

const campaigns = ref<CampaignRecord[]>([])
const categories = ref<CampaignCategory[]>([])
const currentPage = ref(1)
const lastPage = ref(1)
const perPage = ref(15)
const totalCampaigns = ref(0)
const activeStatus = ref<CampaignStatus | 'all'>('active')
const selectedCategory = ref<number | 'all'>('all')
const search = ref('')
const appliedSearch = ref('')
const loading = ref(false)
const sort = reactive({
  sort_by: 'number',
  sort_direction: 'asc' as 'asc' | 'desc'
})
const saving = ref(false)
const restoringId = ref<number | null>(null)
const formOpen = ref(false)
const editingCampaign = ref<CampaignRecord | null>(null)
const formError = ref('')
const confirmOpen = ref(false)
const confirmType = ref<'status' | 'featured' | 'delete' | 'reactivate' | null>(null)
const pendingCampaign = ref<CampaignRecord | null>(null)
const actionSaving = ref(false)

const canViewCampaigns = computed(() => hasUiPermission(auth.user, 'campaigns.view'))
const canCreateCampaigns = computed(() => hasUiPermission(auth.user, 'campaigns.create'))
const canUpdateCampaigns = computed(() => hasUiPermission(auth.user, 'campaigns.update'))
const canDeleteCampaigns = computed(() => hasUiPermission(auth.user, 'campaigns.delete'))
const canRestoreCampaigns = computed(() => hasUiPermission(auth.user, 'campaigns.restore'))
const canReactivateCampaigns = computed(() => hasUiPermission(auth.user, 'campaigns.reactivate'))
const canFeatureCampaigns = computed(() => hasUiPermission(auth.user, 'campaigns.feature'))
const isTrashed = computed(() => activeStatus.value === 'trashed')

const statusTabs: TabsItem[] = [
  { label: 'Aktif', value: 'active', icon: 'i-lucide-circle-check' },
  { label: 'Nonaktif', value: 'inactive', icon: 'i-lucide-circle-minus' },
  { label: 'Selesai', value: 'completed', icon: 'i-lucide-circle-check-big' },
  { label: 'Semua', value: 'all', icon: 'i-lucide-layers' },
  { label: 'Terhapus', value: 'trashed', icon: 'i-lucide-archive' }
]

const categoryOptions = computed(() => [
  { label: 'Semua kategori', value: 'all' as const },
  ...categories.value.map(category => ({ label: category.name, value: category.id }))
])

const { sorting } = useDataTableSort(sort, () => {
  currentPage.value = 1
  void loadCampaigns()
})

const columns = computed<TableColumn<CampaignRecord>[]>(() => [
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
    header: ({ column }) => createSortableHeader(column, 'Kampanye')
  },
  {
    accessorKey: 'category',
    header: 'Kategori',
    enableSorting: false
  },
  {
    id: 'target_amount',
    accessorFn: campaign => campaign.financials.target_amount,
    header: ({ column }) => createSortableHeader(column, 'Target')
  },
  {
    accessorKey: 'status',
    header: 'Status',
    enableSorting: false
  },
  {
    accessorKey: 'expires_at',
    header: ({ column }) => createSortableHeader(column, 'Kedaluwarsa')
  },
  {
    id: 'actions',
    header: 'Aksi',
    enableSorting: false,
    enableHiding: false,
    meta: {
      class: {
        th: 'text-center',
        td: 'text-center'
      }
    }
  }
])

const form = reactive({
  name: '',
  category_id: 0,
  address: '',
  description: '',
  goal: '',
  requirements: '',
  target_amount: '0',
  expires_at: ''
})

const hasActiveFilters = computed(
  () => Boolean(search.value.trim())
    || Boolean(appliedSearch.value)
    || selectedCategory.value !== 'all'
    || activeStatus.value !== 'active'
)

const rangeStart = computed(() =>
  totalCampaigns.value === 0 || campaigns.value.length === 0
    ? 0
    : (currentPage.value - 1) * perPage.value + 1
)

const rangeEnd = computed(() =>
  totalCampaigns.value === 0 || campaigns.value.length === 0
    ? 0
    : Math.min(currentPage.value * perPage.value, totalCampaigns.value)
)

const numberFormatter = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 0
})

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
  timeZone: 'Asia/Jakarta'
})

const confirmTitle = computed(() => {
  if (confirmType.value === 'status') {
    return pendingCampaign.value?.is_active ? 'Nonaktifkan kampanye' : 'Aktifkan kampanye'
  }
  if (confirmType.value === 'featured') {
    return pendingCampaign.value?.is_featured ? 'Lepas kampanye unggulan' : 'Jadikan kampanye unggulan'
  }
  if (confirmType.value === 'reactivate') {
    return 'Aktifkan kembali kampanye'
  }
  return 'Hapus kampanye'
})

const confirmDescription = computed(() => {
  const name = pendingCampaign.value?.name ?? 'kampanye ini'
  if (confirmType.value === 'status') {
    return pendingCampaign.value?.is_active
      ? `Nonaktifkan ${name}? Kampanye tidak akan tampil sebagai kampanye aktif.`
      : `Aktifkan ${name}?`
  }
  if (confirmType.value === 'featured') {
    return pendingCampaign.value?.is_featured
      ? `Lepaskan ${name} dari pilihan unggulan?`
      : `Jadikan ${name} sebagai kampanye unggulan? Kampanye unggulan lain akan diganti.`
  }
  if (confirmType.value === 'reactivate') {
    return `Aktifkan kembali ${name}? Pastikan tanggal kedaluwarsanya sudah diperbarui atau dihapus.`
  }
  return `Pindahkan ${name} ke daftar terhapus? Data kampanye tetap disimpan dan dapat dipulihkan.`
})

const confirmButtonLabel = computed(() => {
  if (confirmType.value === 'status') {
    return pendingCampaign.value?.is_active ? 'Nonaktifkan' : 'Aktifkan'
  }
  if (confirmType.value === 'featured') {
    return pendingCampaign.value?.is_featured ? 'Lepas unggulan' : 'Jadikan unggulan'
  }
  if (confirmType.value === 'reactivate') {
    return 'Aktifkan kembali'
  }
  return 'Hapus'
})

const confirmButtonColor = computed<'error' | 'warning' | 'primary'>(() => {
  if (confirmType.value === 'delete') {
    return 'error'
  }
  if (confirmType.value === 'status' && pendingCampaign.value?.is_active) {
    return 'warning'
  }
  return 'primary'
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
  if (status === 422) {
    return 'Data tidak valid atau aturan kampanye belum terpenuhi. Periksa kembali isian.'
  }
  return fallback
}

function statusLabel(status: CampaignStatus): string {
  return {
    active: 'Aktif',
    inactive: 'Nonaktif',
    completed: 'Selesai',
    trashed: 'Terhapus'
  }[status]
}

function statusColor(status: CampaignStatus): 'success' | 'warning' | 'neutral' | 'error' {
  const colors: Record<CampaignStatus, 'success' | 'warning' | 'neutral' | 'error'> = {
    active: 'success',
    inactive: 'warning',
    completed: 'neutral',
    trashed: 'error'
  }

  return colors[status]
}

function formatAmount(value: string): string {
  const amount = Number(value)
  return Number.isFinite(amount) ? numberFormatter.format(amount) : '—'
}

function formatDate(value: string | null): string {
  if (!value) {
    return '—'
  }
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '—' : dateFormatter.format(date)
}

async function loadCampaigns(): Promise<void> {
  const requestId = campaignRequests.next()

  if (!canViewCampaigns.value) {
    campaigns.value = []
    loading.value = false
    return
  }

  loading.value = true
  try {
    const response = await fetchCampaigns({
      page: currentPage.value,
      per_page: perPage.value,
      status: activeStatus.value,
      category_id: selectedCategory.value === 'all' ? undefined : selectedCategory.value,
      search: appliedSearch.value,
      sort_by: sort.sort_by,
      sort_direction: sort.sort_direction
    })
    if (!campaignRequests.isCurrent(requestId)) {
      return
    }

    campaigns.value = response.data
    currentPage.value = response.meta.current_page
    lastPage.value = response.meta.last_page
    perPage.value = response.meta.per_page
    totalCampaigns.value = response.meta.total
  } catch (error: unknown) {
    if (!campaignRequests.isCurrent(requestId)) {
      return
    }

    campaigns.value = []
    toast.add({
      title: 'Gagal memuat kampanye',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    if (campaignRequests.isCurrent(requestId)) {
      loading.value = false
    }
  }
}

async function loadCategories(): Promise<void> {
  if (!canViewCampaigns.value) {
    categories.value = []
    return
  }

  try {
    categories.value = await fetchCampaignCategories()
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal memuat kategori',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  }
}

function resetForm(): void {
  form.name = ''
  form.category_id = categories.value[0]?.id ?? 0
  form.address = ''
  form.description = ''
  form.goal = ''
  form.requirements = ''
  form.target_amount = '0'
  form.expires_at = ''
}

function openCreateForm(): void {
  editingCampaign.value = null
  resetForm()
  formError.value = ''
  formOpen.value = true
}

function openEditForm(campaign: CampaignRecord): void {
  editingCampaign.value = campaign
  form.name = campaign.name
  form.category_id = campaign.category.id
  form.address = campaign.address ?? ''
  form.description = campaign.description
  form.goal = campaign.goal ?? ''
  form.requirements = campaign.requirements.join('\n')
  form.target_amount = campaign.financials.target_amount
  form.expires_at = campaign.expires_at ? campaign.expires_at.slice(0, 10) : ''
  formError.value = ''
  formOpen.value = true
}

function openConfirmation(type: NonNullable<typeof confirmType.value>, campaign: CampaignRecord): void {
  confirmType.value = type
  pendingCampaign.value = campaign
  confirmOpen.value = true
}

async function submitForm(): Promise<void> {
  formError.value = ''
  saving.value = true

  const input: CampaignInput = {
    name: form.name.trim(),
    category_id: form.category_id,
    address: form.address.trim() || null,
    description: form.description.trim(),
    goal: form.goal.trim() || null,
    requirements: form.requirements.split('\n').map(value => value.trim()).filter(Boolean),
    target_amount: form.target_amount,
    expires_at: form.expires_at || null
  }

  try {
    if (editingCampaign.value) {
      await updateCampaign(editingCampaign.value.id, input)
      toast.add({ title: 'Kampanye diperbarui', color: 'success' })
    } else {
      await createCampaign(input)
      toast.add({ title: 'Kampanye ditambahkan', color: 'success' })
    }
    formOpen.value = false
    editingCampaign.value = null
    await loadCampaigns()
  } catch (error: unknown) {
    formError.value = getErrorMessage(error, 'Gagal menyimpan kampanye. Silakan coba lagi.')
  } finally {
    saving.value = false
  }
}

async function performConfirmedAction(): Promise<void> {
  const campaign = pendingCampaign.value
  const action = confirmType.value
  if (!campaign || !action) {
    return
  }

  actionSaving.value = true
  try {
    if (action === 'status') {
      await updateCampaignStatus(campaign.id, !campaign.is_active)
      toast.add({ title: campaign.is_active ? 'Kampanye dinonaktifkan' : 'Kampanye diaktifkan', color: 'success' })
    } else if (action === 'featured') {
      await updateCampaignFeatured(campaign.id, !campaign.is_featured)
      toast.add({ title: campaign.is_featured ? 'Kampanye bukan unggulan lagi' : 'Kampanye dijadikan unggulan', color: 'success' })
    } else if (action === 'delete') {
      await deleteCampaign(campaign.id)
      toast.add({ title: 'Kampanye dipindahkan ke terhapus', color: 'success' })
    } else {
      await reactivateCampaign(campaign.id)
      toast.add({ title: 'Kampanye diaktifkan kembali', color: 'success' })
    }
    if (['status', 'delete', 'reactivate'].includes(action) && campaigns.value.length === 1 && currentPage.value > 1) {
      currentPage.value -= 1
    }
    confirmOpen.value = false
    pendingCampaign.value = null
    await loadCampaigns()
  } catch (error: unknown) {
    toast.add({
      title: 'Tindakan gagal',
      description: getErrorMessage(error, 'Silakan periksa aturan kampanye lalu coba lagi.'),
      color: 'error'
    })
  } finally {
    actionSaving.value = false
  }
}

async function restore(campaign: CampaignRecord): Promise<void> {
  restoringId.value = campaign.id
  try {
    await restoreCampaign(campaign.id)
    toast.add({ title: 'Kampanye dipulihkan', color: 'success' })
    if (campaigns.value.length === 1 && currentPage.value > 1) {
      currentPage.value -= 1
    }
    await loadCampaigns()
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal memulihkan kampanye',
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
  await loadCampaigns()
}, 300)

watch(search, () => {
  void applySearch()
})

async function onStatusChange(value: string | number): Promise<void> {
  if (['all', 'active', 'inactive', 'completed', 'trashed'].includes(String(value))) {
    activeStatus.value = value as CampaignStatus | 'all'
  }
  currentPage.value = 1
  await loadCampaigns()
}

async function onCategoryChange(value: string | number): Promise<void> {
  selectedCategory.value = value === 'all' ? 'all' : Number(value)
  currentPage.value = 1
  await loadCampaigns()
}

async function resetFilters(): Promise<void> {
  const changed = hasActiveFilters.value
  search.value = ''
  appliedSearch.value = ''
  selectedCategory.value = 'all'
  activeStatus.value = 'active'
  currentPage.value = 1
  if (changed) {
    await loadCampaigns()
  }
}

async function onPageChange(page: number): Promise<void> {
  if (page === currentPage.value) {
    return
  }
  currentPage.value = page
  await loadCampaigns()
}

onMounted(() => {
  void loadCampaigns()
  void loadCategories()
})
</script>

<template>
  <div
    v-if="auth.user && canViewCampaigns"
    class="space-y-4"
  >
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <p class="text-muted">
          Kelola kampanye · <span class="font-semibold text-highlighted">{{ totalCampaigns }} kampanye</span>
        </p>
        <p class="mt-1 text-xs text-muted">
          Dana terkumpul tersedia setelah integrasi Donasi.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <UInput
          v-model="search"
          icon="i-lucide-search"
          placeholder="Cari nama kampanye..."
          class="w-full sm:w-64"
          aria-label="Cari kampanye"
        />
        <USelect
          :model-value="selectedCategory"
          :items="categoryOptions"
          aria-label="Filter kategori kampanye"
          @update:model-value="onCategoryChange"
        />
        <DashboardFilterResetButton
          :disabled="!hasActiveFilters"
          @click="resetFilters"
        />
        <UButton
          v-if="canCreateCampaigns"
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
      aria-label="Filter kampanye berdasarkan status"
      @update:model-value="onStatusChange"
    />

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <DashboardTableSkeleton
        v-if="loading"
        :columns="7"
      />
      <div
        v-else
        class="overflow-x-auto"
      >
        <UTable
          v-model:sorting="sorting"
          :data="campaigns"
          :columns="columns"
          manual-sorting
        >
          <template #empty>
            <DashboardEmpty
              icon="i-lucide-heart-handshake"
              title="Tidak ada kampanye"
              description="Coba ubah pencarian atau filter yang dipilih."
            />
          </template>
          <template #number-cell="{ row }">
            {{ tableRowNumber({
              index: row.index,
              page: currentPage,
              perPage,
              total: totalCampaigns,
              sortBy: sort.sort_by,
              sortDirection: sort.sort_direction
            }) }}
          </template>
          <template #name-cell="{ row }">
            <div class="min-w-48">
              <p class="font-medium text-highlighted">
                {{ row.original.name }}
              </p>
              <p class="text-xs text-muted">
                {{ row.original.slug }}
              </p>
              <UBadge
                v-if="row.original.is_featured"
                label="Unggulan"
                color="primary"
                variant="subtle"
                class="mt-1"
              />
            </div>
          </template>
          <template #category-cell="{ row }">
            <span class="text-muted">{{ row.original.category.name }}</span>
          </template>
          <template #target_amount-cell="{ row }">
            <span class="whitespace-nowrap text-muted">{{ formatAmount(row.original.financials.target_amount) }}</span>
          </template>
          <template #status-cell="{ row }">
            <UBadge
              :color="statusColor(row.original.status)"
              variant="subtle"
              :label="statusLabel(row.original.status)"
            />
          </template>
          <template #expires_at-cell="{ row }">
            <span class="whitespace-nowrap text-muted">{{ formatDate(row.original.expires_at) }}</span>
          </template>
          <template #actions-cell="{ row }">
            <div class="flex justify-center gap-1">
              <template v-if="isTrashed">
                <UTooltip
                  v-if="canRestoreCampaigns"
                  text="Pulihkan kampanye"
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
                <UTooltip text="Lihat detail kampanye">
                  <UButton
                    :to="`/dashboard/campaigns/${row.original.id}`"
                    icon="i-lucide-eye"
                    color="neutral"
                    variant="ghost"
                    size="xs"
                    :aria-label="`Lihat detail ${row.original.name}`"
                  />
                </UTooltip>
                <UTooltip
                  v-if="canUpdateCampaigns"
                  text="Ubah kampanye"
                >
                  <UButton
                    icon="i-lucide-pencil"
                    color="neutral"
                    variant="ghost"
                    size="xs"
                    :aria-label="`Ubah ${row.original.name}`"
                    @click="openEditForm(row.original)"
                  />
                </UTooltip>
                <UTooltip
                  v-if="canFeatureCampaigns"
                  :text="row.original.is_featured ? 'Lepas dari unggulan' : 'Jadikan unggulan'"
                >
                  <UButton
                    icon="i-lucide-star"
                    :color="row.original.is_featured ? 'warning' : 'neutral'"
                    variant="ghost"
                    size="xs"
                    :aria-label="`${row.original.is_featured ? 'Lepas unggulan' : 'Jadikan unggulan'} ${row.original.name}`"
                    :disabled="!row.original.is_active || row.original.status !== 'active'"
                    @click="openConfirmation('featured', row.original)"
                  />
                </UTooltip>
                <UTooltip
                  v-if="canUpdateCampaigns && row.original.status !== 'completed'"
                  :text="row.original.is_active ? 'Nonaktifkan kampanye' : 'Aktifkan kampanye'"
                >
                  <UButton
                    :icon="row.original.is_active ? 'i-lucide-circle-pause' : 'i-lucide-circle-play'"
                    :color="row.original.is_active ? 'warning' : 'success'"
                    variant="ghost"
                    size="xs"
                    :aria-label="`${row.original.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${row.original.name}`"
                    @click="openConfirmation('status', row.original)"
                  />
                </UTooltip>
                <UTooltip
                  v-if="canReactivateCampaigns && row.original.status === 'completed' && row.original.completion_reason === 'expired'"
                  text="Aktifkan kembali kampanye"
                >
                  <UButton
                    icon="i-lucide-rotate-ccw"
                    color="success"
                    variant="ghost"
                    size="xs"
                    :aria-label="`Aktifkan kembali ${row.original.name}`"
                    @click="openConfirmation('reactivate', row.original)"
                  />
                </UTooltip>
                <UTooltip
                  v-if="canDeleteCampaigns"
                  text="Hapus kampanye"
                >
                  <UButton
                    icon="i-lucide-archive"
                    color="error"
                    variant="ghost"
                    size="xs"
                    :aria-label="`Hapus ${row.original.name}`"
                    @click="openConfirmation('delete', row.original)"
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
        dari <span class="font-medium text-default">{{ totalCampaigns }}</span>
      </p>
      <UPagination
        v-if="lastPage > 1"
        :page="currentPage"
        :total="totalCampaigns"
        :items-per-page="perPage"
        :sibling-count="1"
        show-edges
        @update:page="onPageChange"
      />
    </div>

    <UModal
      v-model:open="formOpen"
      :title="editingCampaign ? 'Ubah kampanye' : 'Tambah kampanye'"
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
            title="Kampanye belum tersimpan"
            :description="formError"
          />
          <div class="grid gap-4 sm:grid-cols-2">
            <UFormField
              label="Nama kampanye"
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
              label="Alamat (opsional)"
              name="address"
            >
              <UInput
                v-model="form.address"
                class="w-full"
                maxlength="500"
              />
            </UFormField>
            <UFormField
              label="Target dana (Rupiah)"
              name="target_amount"
              required
            >
              <UInput
                v-model="form.target_amount"
                class="w-full"
                type="number"
                min="0"
                step="0.01"
                required
              />
            </UFormField>
            <UFormField
              label="Tanggal kedaluwarsa (opsional)"
              name="expires_at"
            >
              <UInput
                v-model="form.expires_at"
                class="w-full"
                type="date"
              />
            </UFormField>
            <UFormField
              label="Tujuan kampanye (opsional)"
              name="goal"
            >
              <UInput
                v-model="form.goal"
                class="w-full"
                maxlength="5000"
              />
            </UFormField>
          </div>
          <UFormField
            label="Deskripsi"
            name="description"
            required
          >
            <UTextarea
              v-model="form.description"
              class="w-full"
              :rows="4"
              maxlength="10000"
              required
            />
          </UFormField>
          <UFormField
            label="Persyaratan (satu per baris, opsional)"
            name="requirements"
          >
            <UTextarea
              v-model="form.requirements"
              class="w-full"
              :rows="3"
              maxlength="500"
            />
          </UFormField>
          <p class="text-xs text-muted">
            Slug dibuat otomatis dan tetap sama saat nama kampanye diubah. Dana terkumpul tidak dapat diedit dari dashboard.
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
              :label="editingCampaign ? 'Simpan' : 'Tambah'"
              :loading="saving"
            />
          </div>
        </form>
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
          :color="confirmButtonColor"
          :label="confirmButtonLabel"
          type="button"
          :loading="actionSaving"
          @click="performConfirmedAction"
        />
      </template>
    </UModal>
  </div>

  <UAlert
    v-else-if="auth.user"
    color="error"
    title="Akses tidak tersedia"
    description="Akun Anda tidak memiliki izin untuk melihat manajemen kampanye."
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
