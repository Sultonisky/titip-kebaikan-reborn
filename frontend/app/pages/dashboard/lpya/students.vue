<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import type { LpyaStudent } from '~/types/lpya'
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
  { accessorKey: 'name', header: 'Nama Murid' },
  { accessorKey: 'gender', header: 'Gender', enableSorting: false },
  { accessorKey: 'nis', header: 'NIS', enableSorting: false },
  { accessorKey: 'jenjang', header: 'Jenjang', enableSorting: false },
  { accessorKey: 'school_name', header: 'Sekolah', enableSorting: false },
  { accessorKey: 'academic_year', header: 'Tahun Ajaran', enableSorting: false },
  { accessorKey: 'is_active', header: 'Status', enableSorting: false },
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
      search: search.value.trim() || undefined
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

watch(search, () => {
  page.value = 1
  void loadStudents()
})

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
        <h1 class="text-xl font-semibold text-highlighted">
          Data Murid LPYA
        </h1>
        <p class="text-muted">
          Kelola profil dan status murid.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <UInput
          v-model="search"
          icon="i-lucide-search"
          placeholder="Cari nama, NIS, atau sekolah..."
          class="w-full sm:w-72"
        />
        <USelect
          v-model="status"
          :items="[
            { label: 'Aktif', value: 'active' },
            { label: 'Nonaktif', value: 'inactive' },
            { label: 'Semua', value: 'all' }
          ]"
          class="w-36"
          @change="page = 1; void loadStudents()"
        />
      </div>
    </div>

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <UTable
        :data="students"
        :columns="columns"
        :loading="loading"
      >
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
    </UCard>

    <UPagination
      v-if="lastPage > 1"
      v-model:page="page"
      :total="total"
      :items-per-page="perPage"
      @update:page="loadStudents"
    />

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
