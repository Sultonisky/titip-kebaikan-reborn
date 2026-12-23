<script setup lang="ts">
import type { TableColumn, TabsItem } from '@nuxt/ui'
import { useDebounceFn } from '@vueuse/core'
import type { LpyaStudent } from '~/types/lpya'
import { createSortableHeader } from '~/utils/dataTable'
import { tableRowNumber } from '~/utils/tableRowNumber'
import {
  fetchLpyaStudents,
  updateLpyaStudent,
  updateLpyaStudentStatus
} from '~/services/lpya'
import { hasUiPermission } from '~/utils/permissions'

useSeoMeta({ title: 'Data Murid LPYA | Titip Kebaikan' })

const auth = useAuthStore()
const toast = useToast()
const students = ref<LpyaStudent[]>([])
const status = ref<'active' | 'inactive' | 'all'>('active')
const search = ref('')
const appliedSearch = ref('')
const page = ref(1)
const perPage = ref(15)
const lastPage = ref(1)
const total = ref(0)
const loading = ref(false)
const saving = ref(false)
const statusSavingId = ref<number | null>(null)
const editOpen = ref(false)
const statusOpen = ref(false)
const editingStudent = ref<LpyaStudent | null>(null)
const pendingStatusStudent = ref<LpyaStudent | null>(null)
const formError = ref('')
const sort = reactive({
  sort_by: 'number',
  sort_direction: 'asc' as 'asc' | 'desc'
})

const statusTabs: TabsItem[] = [
  { label: 'Aktif', value: 'active', icon: 'i-lucide-circle-check' },
  { label: 'Nonaktif', value: 'inactive', icon: 'i-lucide-circle-minus' },
  { label: 'Semua', value: 'all', icon: 'i-lucide-layers' }
]

const hasActiveFilters = computed(() =>
  Boolean(search.value.trim())
  || Boolean(appliedSearch.value)
  || status.value !== 'active'
)

const headerCountText = computed(() => `${total.value} murid`)

const rangeStart = computed(() =>
  total.value === 0 ? 0 : (page.value - 1) * perPage.value + 1
)

const rangeEnd = computed(() =>
  total.value === 0 ? 0 : Math.min(page.value * perPage.value, total.value)
)

const { sorting } = useDataTableSort(sort, () => {
  page.value = 1
  void loadStudents()
})

const canView = computed(() => hasUiPermission(auth.user, 'lpya.students.view'))
const canUpdate = computed(() => hasUiPermission(auth.user, 'lpya.students.update'))
const canUpdateStatus = computed(() => hasUiPermission(auth.user, 'lpya.students.update_status'))

const form = reactive({
  name: '',
  gender: 'L' as 'L' | 'P',
  nis: '',
  jenjang: 'SD' as 'SD' | 'SMP' | 'SMA',
  kelas: 1,
  school_name: '',
  academic_year: '',
  is_active: true
})

const columns = computed<TableColumn<LpyaStudent>[]>(() => [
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
    header: ({ column }) => createSortableHeader(column, 'Nama Murid')
  },
  { accessorKey: 'gender', header: 'Gender', enableSorting: false },
  {
    accessorKey: 'nis',
    header: ({ column }) => createSortableHeader(column, 'NIS')
  },
  {
    accessorKey: 'jenjang',
    header: ({ column }) => createSortableHeader(column, 'Jenjang')
  },
  {
    accessorKey: 'school_name',
    header: ({ column }) => createSortableHeader(column, 'Sekolah')
  },
  {
    accessorKey: 'academic_year',
    header: ({ column }) => createSortableHeader(column, 'Tahun Ajaran')
  },
  {
    accessorKey: 'is_active',
    header: ({ column }) => createSortableHeader(column, 'Status')
  },
  { id: 'actions', header: 'Aksi', enableSorting: false }
])

async function loadStudents(): Promise<void> {
  if (!canView.value) return
  loading.value = true
  try {
    const response = await fetchLpyaStudents({
      page: page.value,
      per_page: perPage.value,
      status: status.value,
      search: appliedSearch.value || undefined,
      sort_by: sort.sort_by,
      sort_direction: sort.sort_direction
    })
    students.value = response.data
    page.value = response.meta.current_page
    lastPage.value = response.meta.last_page
    perPage.value = response.meta.per_page
    total.value = response.meta.total
  } finally {
    loading.value = false
  }
}

function openEdit(student: LpyaStudent): void {
  editingStudent.value = student
  form.name = student.name
  form.gender = student.gender
  form.nis = student.nis ?? ''
  form.jenjang = student.jenjang
  form.kelas = student.kelas
  form.school_name = student.school_name ?? ''
  form.academic_year = student.academic_year
  form.is_active = student.is_active
  formError.value = ''
  editOpen.value = true
}

async function submitEdit(): Promise<void> {
  if (!editingStudent.value) return
  saving.value = true
  formError.value = ''
  try {
    await updateLpyaStudent(editingStudent.value.id, {
      ...form,
      nis: form.nis || null,
      school_name: form.school_name || null
    })
    editOpen.value = false
    editingStudent.value = null
    await loadStudents()
  } catch {
    formError.value = 'Data murid gagal disimpan.'
  } finally {
    saving.value = false
  }
}

function confirmStatus(student: LpyaStudent): void {
  pendingStatusStudent.value = student
  statusOpen.value = true
}

async function submitStatus(): Promise<void> {
  const student = pendingStatusStudent.value
  if (!student) return
  statusSavingId.value = student.id
  try {
    await updateLpyaStudentStatus(student.id, !student.is_active)
    statusOpen.value = false
    pendingStatusStudent.value = null
    await loadStudents()
  } catch {
    toast.add({ title: 'Gagal mengubah status murid', color: 'error' })
  } finally {
    statusSavingId.value = null
  }
}

const applySearch = useDebounceFn(async () => {
  const next = search.value.trim()
  if (next === appliedSearch.value) return

  appliedSearch.value = next
  page.value = 1
  await loadStudents()
}, 300)

watch(search, () => {
  void applySearch()
})

async function onStatusChange(value: string | number): Promise<void> {
  if (value === 'active' || value === 'inactive' || value === 'all') {
    status.value = value
  } else {
    status.value = 'active'
  }
  page.value = 1
  await loadStudents()
}

async function resetFilters(): Promise<void> {
  search.value = ''
  appliedSearch.value = ''
  status.value = 'active'
  page.value = 1
  await loadStudents()
}

async function onPageChange(nextPage: number): Promise<void> {
  if (nextPage === page.value) return
  page.value = nextPage
  await loadStudents()
}

onMounted(() => {
  void loadStudents()
})
</script>

<template>
  <div
    v-if="canView"
    class="space-y-4"
  >
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div>
        <p class="text-muted">
          Kelola profil dan status murid ·
          <span class="font-semibold text-highlighted">{{ headerCountText }}</span>
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <UInput
          v-model="search"
          icon="i-lucide-search"
          placeholder="Cari nama, NIS, atau sekolah..."
          class="w-full sm:w-72"
        />
        <DashboardFilterResetButton
          :disabled="!hasActiveFilters"
          @click="resetFilters"
        />
      </div>
    </div>

    <UTabs
      :model-value="status"
      :items="statusTabs"
      :content="false"
      aria-label="Filter murid LPYA berdasarkan status"
      @update:model-value="onStatusChange"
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
          :data="students"
          :columns="columns"
          manual-sorting
        >
          <template #empty>
            <DashboardEmpty
              icon="i-lucide-graduation-cap"
              title="Tidak ada murid LPYA"
              description="Coba ubah pencarian atau filter status."
            />
          </template>
          <template #number-cell="{ row }">
            {{ tableRowNumber({
              index: row.index,
              page,
              perPage,
              total,
              sortBy: sort.sort_by,
              sortDirection: sort.sort_direction
            }) }}
          </template>
          <template #name-cell="{ row }">
            <span class="font-medium text-highlighted">{{ row.original.name }}</span>
          </template>
          <template #gender-cell="{ row }">
            {{ row.original.gender === 'L' ? 'Laki-laki' : 'Perempuan' }}
          </template>
          <template #nis-cell="{ row }">
            {{ row.original.nis || '—' }}
          </template>
          <template #jenjang-cell="{ row }">
            {{ row.original.jenjang }} Kelas {{ row.original.kelas }}
          </template>
          <template #school_name-cell="{ row }">
            {{ row.original.school_name || '—' }}
          </template>
          <template #is_active-cell="{ row }">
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
                text="Ubah murid"
              >
                <UButton
                  icon="i-lucide-pencil"
                  color="neutral"
                  variant="ghost"
                  size="xs"
                  :aria-label="`Ubah ${row.original.name}`"
                  @click="openEdit(row.original)"
                />
              </UTooltip>
              <UTooltip
                v-if="canUpdateStatus"
                :text="row.original.is_active ? 'Nonaktifkan murid' : 'Aktifkan murid'"
              >
                <UButton
                  :icon="row.original.is_active ? 'i-lucide-user-round-x' : 'i-lucide-user-round-check'"
                  :color="row.original.is_active ? 'warning' : 'success'"
                  variant="ghost"
                  size="xs"
                  :aria-label="`${row.original.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${row.original.name}`"
                  :loading="statusSavingId === row.original.id"
                  @click="confirmStatus(row.original)"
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
        dari <span class="font-medium text-default">{{ total }}</span>
      </p>
      <UPagination
        v-if="lastPage > 1"
        :page="page"
        :total="total"
        :items-per-page="perPage"
        :sibling-count="1"
        show-edges
        @update:page="onPageChange"
      />
    </div>

    <UModal
      v-model:open="editOpen"
      title="Ubah murid LPYA"
      :ui="{ footer: 'justify-end' }"
    >
      <template #body>
        <UAlert
          v-if="formError"
          color="error"
          title="Data belum tersimpan"
          :description="formError"
        />
        <div class="grid gap-3 sm:grid-cols-2">
          <UFormField
            label="Nama"
            required
          >
            <UInput
              v-model="form.name"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Jenis kelamin">
            <USelect
              v-model="form.gender"
              :items="[{ label: 'Laki-laki', value: 'L' }, { label: 'Perempuan', value: 'P' }]"
              class="w-full"
            />
          </UFormField>
          <UFormField label="NIS">
            <UInput
              v-model="form.nis"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Sekolah">
            <UInput
              v-model="form.school_name"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Jenjang">
            <USelect
              v-model="form.jenjang"
              :items="['SD', 'SMP', 'SMA']"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Kelas">
            <UInput
              v-model="form.kelas"
              type="number"
              min="1"
              :max="form.jenjang === 'SD' ? 6 : 3"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Tahun ajaran">
            <UInput
              v-model="form.academic_year"
              class="w-full"
            />
          </UFormField>
        </div>
      </template>
      <template #footer>
        <UButton
          label="Batal"
          variant="ghost"
          @click="editOpen = false"
        />
        <UButton
          label="Simpan"
          :loading="saving"
          @click="submitEdit"
        />
      </template>
    </UModal>

    <UModal
      v-model:open="statusOpen"
      :title="pendingStatusStudent?.is_active ? 'Nonaktifkan murid' : 'Aktifkan murid'"
      :ui="{ footer: 'justify-end' }"
    >
      <template #body>
        <p class="text-muted">
          {{ pendingStatusStudent?.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
          <span class="font-medium text-highlighted">{{ pendingStatusStudent?.name }}</span>?
        </p>
      </template>
      <template #footer>
        <UButton
          label="Batal"
          variant="ghost"
          @click="statusOpen = false"
        />
        <UButton
          :label="pendingStatusStudent?.is_active ? 'Nonaktifkan' : 'Aktifkan'"
          :loading="statusSavingId !== null"
          @click="submitStatus"
        />
      </template>
    </UModal>
  </div>
  <DashboardEmpty
    v-else
    icon="i-lucide-lock-keyhole"
    title="Akses LPYA tidak tersedia"
    description="Akun Anda tidak memiliki izin melihat data murid LPYA."
  />
</template>
