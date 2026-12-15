<script setup lang="ts">
import type { TableColumn, TabsItem } from '@nuxt/ui'
import { useDebounceFn } from '@vueuse/core'
import type { UserRole } from '~/types/auth'
import type { CreateUserInput, UpdateUserInput, UserAccountStatus, UserRecord } from '~/types/users'
import { createUser, deleteUser, fetchUsers, restoreUser, updateUser, updateUserStatus } from '~/services/users'
import { createSortableHeader } from '~/utils/dataTable'
import { hasUiPermission } from '~/utils/permissions'
import { tableRowNumber } from '~/utils/tableRowNumber'

// Auth + dashboard layout come from pages/dashboard.vue

useSeoMeta({
  title: 'Pengguna | Titip Kebaikan',
  description: 'Kelola akun pengguna Titip Kebaikan.'
})

const auth = useAuthStore()
const toast = useToast()

const users = ref<UserRecord[]>([])
const currentPage = ref(1)
const lastPage = ref(1)
const perPage = ref(15)
const totalUsers = ref(0)
const activeStatus = ref<'active' | 'inactive' | 'trashed'>('active')
const activeRole = ref<'all' | UserRole>('all')
const search = ref('')
const appliedSearch = ref('')
const loading = ref(false)
const sort = reactive({
  sort_by: 'number',
  sort_direction: 'asc' as 'asc' | 'desc'
})
const saving = ref(false)
const deleting = ref(false)
const restoringUserId = ref<number | null>(null)
const statusUserId = ref<number | null>(null)
const formOpen = ref(false)
const deleteOpen = ref(false)
const statusOpen = ref(false)
const showPassword = ref(false)
const editingUser = ref<UserRecord | null>(null)
const pendingDelete = ref<UserRecord | null>(null)
const pendingStatus = ref<UserRecord | null>(null)
const formError = ref('')

const canViewUsers = computed(() => hasUiPermission(auth.user, 'users.view'))
const canCreateUsers = computed(() => hasUiPermission(auth.user, 'users.create'))
const canUpdateUsers = computed(() => hasUiPermission(auth.user, 'users.update'))
const canDeleteUsers = computed(() => hasUiPermission(auth.user, 'users.delete'))
const canRestoreUsers = computed(() => hasUiPermission(auth.user, 'users.restore'))

const showTrashed = computed(() => activeStatus.value === 'trashed')
const showInactive = computed(() => activeStatus.value === 'inactive')

const roleOptions: { label: string, value: UserRole }[] = [
  { label: 'Super Admin', value: 'super_admin' },
  { label: 'Admin', value: 'admin' },
  { label: 'Pengguna', value: 'user' }
]

const roleLabels: Record<UserRole, string> = {
  super_admin: 'Super Admin',
  admin: 'Admin',
  user: 'Pengguna'
}

const roleTabs: TabsItem[] = [
  { label: 'Semua', value: 'all', icon: 'i-lucide-users' },
  { label: 'Super Admin', value: 'super_admin', icon: 'i-lucide-shield-check' },
  { label: 'Admin', value: 'admin', icon: 'i-lucide-shield' },
  { label: 'Pengguna', value: 'user', icon: 'i-lucide-user' }
]

const statusTabs: TabsItem[] = [
  { label: 'Aktif', value: 'active', icon: 'i-lucide-circle-check' },
  { label: 'Nonaktif', value: 'inactive', icon: 'i-lucide-circle-minus' },
  { label: 'Terhapus', value: 'trashed', icon: 'i-lucide-archive' }
]

const form = reactive({
  name: '',
  email: '',
  password: '',
  role: 'user' as UserRole
})

const createdAtFormatter = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
  timeZone: 'Asia/Jakarta'
})

const filteredUsers = computed(() => {
  if (activeRole.value === 'all') {
    return users.value
  }

  return users.value.filter(user => user.role === activeRole.value)
})

const hasActiveFilters = computed(
  () =>
    Boolean(search.value.trim())
    || Boolean(appliedSearch.value)
    || activeStatus.value !== 'active'
    || activeRole.value !== 'all'
)

const headerCountText = computed(() => {
  const count = activeRole.value === 'all' ? totalUsers.value : filteredUsers.value.length
  return `${count} pengguna`
})

const rangeStart = computed(() => {
  if (totalUsers.value === 0 || filteredUsers.value.length === 0) {
    return 0
  }

  return (currentPage.value - 1) * perPage.value + 1
})

const rangeEnd = computed(() => {
  if (totalUsers.value === 0 || filteredUsers.value.length === 0) {
    return 0
  }

  if (activeRole.value !== 'all') {
    return rangeStart.value + filteredUsers.value.length - 1
  }

  return Math.min(currentPage.value * perPage.value, totalUsers.value)
})

const { sorting } = useDataTableSort(sort, () => {
  currentPage.value = 1
  void loadUsers()
})

const columns = computed<TableColumn<UserRecord>[]>(() => [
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
    header: ({ column }) => createSortableHeader(column, 'Nama')
  },
  {
    accessorKey: 'email',
    header: ({ column }) => createSortableHeader(column, 'Email')
  },
  {
    accessorKey: 'role',
    header: 'Peran',
    enableSorting: false
  },
  {
    accessorKey: 'status',
    header: ({ column }) => createSortableHeader(column, 'Status')
  },
  {
    accessorKey: 'created_at',
    header: ({ column }) => createSortableHeader(column, 'Terdaftar')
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
    return 'Data tidak valid. Periksa kembali nama, email, kata sandi, dan peran.'
  }

  return fallback
}

function roleColor(role: UserRole): 'error' | 'warning' | 'neutral' {
  if (role === 'super_admin') {
    return 'error'
  }

  if (role === 'admin') {
    return 'warning'
  }

  return 'neutral'
}

function statusColor(status: UserAccountStatus): 'success' | 'warning' {
  return status === 'active' ? 'success' : 'warning'
}

function statusLabel(status: UserAccountStatus): string {
  return status === 'active' ? 'Aktif' : 'Nonaktif'
}

function formatCreatedAt(value: string): string {
  const date = new Date(value)

  return Number.isNaN(date.getTime()) ? '—' : createdAtFormatter.format(date)
}

async function loadUsers(): Promise<void> {
  if (!canViewUsers.value) {
    users.value = []
    return
  }

  loading.value = true

  try {
    const response = await fetchUsers({
      page: currentPage.value,
      trashed: showTrashed.value,
      is_active: showTrashed.value ? undefined : activeStatus.value === 'active',
      search: appliedSearch.value,
      sort_by: sort.sort_by,
      sort_direction: sort.sort_direction
    })
    users.value = response.data
    currentPage.value = response.meta.current_page
    lastPage.value = response.meta.last_page
    perPage.value = response.meta.per_page
    totalUsers.value = response.meta.total
  } catch (error: unknown) {
    users.value = []
    toast.add({
      title: 'Gagal memuat pengguna',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}

function resetForm(): void {
  form.name = ''
  form.email = ''
  form.password = ''
  form.role = 'user'
  showPassword.value = false
}

function openCreateForm(): void {
  editingUser.value = null
  resetForm()
  formError.value = ''
  formOpen.value = true
}

function openEditForm(user: UserRecord): void {
  editingUser.value = user
  form.name = user.name
  form.email = user.email
  form.password = ''
  form.role = user.role
  showPassword.value = false
  formError.value = ''
  formOpen.value = true
}

function closeForm(): void {
  formOpen.value = false
  editingUser.value = null
  formError.value = ''
}

async function submitForm(): Promise<void> {
  formError.value = ''
  saving.value = true

  try {
    if (editingUser.value) {
      const input: UpdateUserInput = {
        name: form.name,
        email: form.email,
        role: form.role
      }

      if (form.password) {
        input.password = form.password
      }

      await updateUser(editingUser.value.id, input)
      toast.add({
        title: 'Pengguna diperbarui',
        description: `${form.name} berhasil disimpan.`,
        color: 'success'
      })
    } else {
      const input: CreateUserInput = {
        name: form.name,
        email: form.email,
        password: form.password,
        role: form.role
      }

      await createUser(input)
      toast.add({
        title: 'Pengguna ditambahkan',
        description: `${form.name} berhasil dibuat.`,
        color: 'success'
      })
    }

    formOpen.value = false
    editingUser.value = null
    await loadUsers()
  } catch (error: unknown) {
    formError.value = getErrorMessage(error, 'Gagal menyimpan data pengguna. Silakan coba lagi.')
  } finally {
    saving.value = false
  }
}

function confirmDelete(user: UserRecord): void {
  pendingDelete.value = user
  deleteOpen.value = true
}

async function doDelete(): Promise<void> {
  const user = pendingDelete.value

  if (!user) {
    return
  }

  deleting.value = true

  try {
    await deleteUser(user.id)
    toast.add({
      title: 'Pengguna dihapus',
      description: `${user.name} dipindahkan ke terhapus.`,
      color: 'success'
    })
    deleteOpen.value = false
    pendingDelete.value = null

    if (users.value.length === 1 && currentPage.value > 1) {
      currentPage.value -= 1
    }

    await loadUsers()
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal menghapus',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    deleting.value = false
  }
}

function confirmStatusChange(user: UserRecord): void {
  pendingStatus.value = user
  statusOpen.value = true
}

async function doStatusChange(): Promise<void> {
  const user = pendingStatus.value

  if (!user) {
    return
  }

  const nextActive = !user.is_active
  statusUserId.value = user.id

  try {
    const updated = await updateUserStatus(user.id, nextActive)
    toast.add({
      title: updated.is_active ? 'Pengguna diaktifkan' : 'Pengguna dinonaktifkan',
      description: `${updated.name} sekarang ${statusLabel(updated.status)}.`,
      color: 'success'
    })
    statusOpen.value = false
    pendingStatus.value = null

    if (users.value.length === 1 && currentPage.value > 1) {
      currentPage.value -= 1
    }

    await loadUsers()
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal mengubah status',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    statusUserId.value = null
  }
}

async function restore(user: UserRecord): Promise<void> {
  restoringUserId.value = user.id

  try {
    await restoreUser(user.id)
    toast.add({
      title: 'Pengguna dipulihkan',
      description: `${user.name} berhasil dipulihkan dari terhapus.`,
      color: 'success'
    })
    await loadUsers()
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal memulihkan',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    restoringUserId.value = null
  }
}

const applySearch = useDebounceFn(async () => {
  const next = search.value.trim()

  if (next === appliedSearch.value) {
    return
  }

  appliedSearch.value = next
  currentPage.value = 1
  await loadUsers()
}, 300)

async function resetFilters(): Promise<void> {
  const hadFilters = hasActiveFilters.value

  search.value = ''
  appliedSearch.value = ''
  activeStatus.value = 'active'
  activeRole.value = 'all'
  currentPage.value = 1

  if (hadFilters) {
    await loadUsers()
  }
}

async function onStatusChange(value: string | number): Promise<void> {
  if (value === 'trashed' || value === 'inactive' || value === 'active') {
    activeStatus.value = value
  } else {
    activeStatus.value = 'active'
  }

  currentPage.value = 1
  await loadUsers()
}

async function onPageChange(page: number): Promise<void> {
  if (page === currentPage.value) {
    return
  }

  currentPage.value = page
  await loadUsers()
}

watch(search, () => {
  void applySearch()
})

onMounted(() => {
  void loadUsers()
})
</script>

<template>
  <div
    v-if="auth.user && canViewUsers"
    class="space-y-4"
  >
    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="text-muted">
        Kelola akun pengguna ·
        <span class="font-semibold text-highlighted">{{ headerCountText }}</span>
      </p>
      <div class="flex flex-wrap items-center gap-2">
        <UInput
          v-model="search"
          icon="i-lucide-search"
          placeholder="Cari nama atau email..."
          class="w-full sm:w-64"
          aria-label="Cari pengguna"
        />
        <DashboardFilterResetButton
          :disabled="!hasActiveFilters"
          @click="resetFilters"
        />
        <UButton
          v-if="canCreateUsers"
          icon="i-lucide-plus"
          label="Tambah"
          @click="openCreateForm"
        />
      </div>
    </div>

    <UTabs
      v-model="activeRole"
      :items="roleTabs"
      :content="false"
      aria-label="Filter pengguna berdasarkan peran"
    />
    <UTabs
      :model-value="activeStatus"
      :items="statusTabs"
      :content="false"
      aria-label="Filter pengguna berdasarkan status"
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
          :data="filteredUsers"
          :columns="columns"
          manual-sorting
        >
          <template #empty>
            <DashboardEmpty
              icon="i-lucide-users"
              title="Tidak ada pengguna"
              :description="showTrashed
                ? 'Tidak ada pengguna terhapus yang cocok dengan filter.'
                : showInactive
                  ? 'Tidak ada pengguna nonaktif yang cocok dengan filter.'
                  : 'Coba ubah pencarian atau filter peran/status.'"
            />
          </template>
          <template #number-cell="{ row }">
            {{ activeRole === 'all'
              ? tableRowNumber({
                  index: row.index,
                  page: currentPage,
                  perPage,
                  total: totalUsers,
                  sortBy: sort.sort_by,
                  sortDirection: sort.sort_direction
                })
              : row.index + 1 }}
          </template>

          <template #name-cell="{ row }">
            <span class="font-medium text-highlighted">{{ row.original.name }}</span>
          </template>

          <template #email-cell="{ row }">
            <span class="text-muted">{{ row.original.email }}</span>
          </template>

          <template #role-cell="{ row }">
            <UBadge
              :color="roleColor(row.original.role)"
              variant="subtle"
              :label="roleLabels[row.original.role]"
            />
          </template>

          <template #status-cell="{ row }">
            <UBadge
              :color="statusColor(row.original.status)"
              variant="subtle"
              :label="statusLabel(row.original.status)"
            />
          </template>

          <template #created_at-cell="{ row }">
            <span class="text-muted">{{ formatCreatedAt(row.original.created_at) }}</span>
          </template>

          <template #actions-cell="{ row }">
            <div class="flex justify-center gap-1">
              <template v-if="showTrashed">
                <UTooltip
                  v-if="canRestoreUsers"
                  text="Pulihkan pengguna"
                >
                  <UButton
                    icon="i-lucide-undo-2"
                    color="success"
                    variant="ghost"
                    size="xs"
                    type="button"
                    :aria-label="`Pulihkan ${row.original.name}`"
                    :loading="restoringUserId === row.original.id"
                    @click="restore(row.original)"
                  />
                </UTooltip>
              </template>
              <template v-else>
                <UTooltip
                  v-if="canUpdateUsers"
                  text="Ubah pengguna"
                >
                  <UButton
                    icon="i-lucide-pencil"
                    color="neutral"
                    variant="ghost"
                    size="xs"
                    type="button"
                    :aria-label="`Ubah ${row.original.name}`"
                    @click="openEditForm(row.original)"
                  />
                </UTooltip>
                <UTooltip
                  v-if="canUpdateUsers && auth.user?.id !== row.original.id"
                  :text="row.original.is_active ? 'Nonaktifkan akun' : 'Aktifkan akun'"
                >
                  <UButton
                    :icon="row.original.is_active ? 'i-lucide-user-round-x' : 'i-lucide-user-round-check'"
                    :color="row.original.is_active ? 'warning' : 'success'"
                    variant="ghost"
                    size="xs"
                    type="button"
                    :aria-label="`${row.original.is_active ? 'Nonaktifkan' : 'Aktifkan'} ${row.original.name}`"
                    :loading="statusUserId === row.original.id"
                    @click="confirmStatusChange(row.original)"
                  />
                </UTooltip>
                <UTooltip
                  v-else-if="canUpdateUsers"
                  text="Anda tidak dapat mengubah status akun sendiri"
                >
                  <span class="inline-flex">
                    <UButton
                      icon="i-lucide-lock-keyhole"
                      color="neutral"
                      variant="ghost"
                      size="xs"
                      type="button"
                      disabled
                      aria-label="Tidak dapat mengubah status akun sendiri"
                    />
                  </span>
                </UTooltip>
                <UTooltip
                  v-if="canDeleteUsers && auth.user?.id !== row.original.id"
                  text="Hapus pengguna"
                >
                  <UButton
                    icon="i-lucide-archive"
                    color="error"
                    variant="ghost"
                    size="xs"
                    type="button"
                    :aria-label="`Hapus ${row.original.name}`"
                    @click="confirmDelete(row.original)"
                  />
                </UTooltip>
                <UTooltip
                  v-else-if="canDeleteUsers"
                  text="Anda tidak dapat menghapus akun sendiri"
                >
                  <span class="inline-flex">
                    <UButton
                      icon="i-lucide-lock-keyhole"
                      color="neutral"
                      variant="ghost"
                      size="xs"
                      type="button"
                      disabled
                      aria-label="Tidak dapat menghapus akun sendiri"
                    />
                  </span>
                </UTooltip>
              </template>
            </div>
          </template>
        </UTable>
      </div>
    </UCard>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="text-muted">
        Menampilkan
        <span class="font-medium text-default">{{ rangeStart }}–{{ rangeEnd }}</span>
        dari
        <span class="font-medium text-default">{{ activeRole === 'all' ? totalUsers : filteredUsers.length }}</span>
      </p>
      <UPagination
        v-if="activeRole === 'all'"
        :page="currentPage"
        :total="totalUsers"
        :items-per-page="perPage"
        :sibling-count="1"
        show-edges
        @update:page="onPageChange"
      />
    </div>

    <UModal
      v-model:open="formOpen"
      :title="editingUser ? 'Ubah pengguna' : 'Tambah pengguna'"
      :ui="{ footer: 'justify-end' }"
    >
      <template #body>
        <form
          class="space-y-4"
          @submit.prevent="submitForm"
        >
          <UAlert
            v-if="formError"
            color="error"
            title="Data belum tersimpan"
            :description="formError"
          />

          <UFormField
            label="Nama"
            name="name"
            required
          >
            <UInput
              v-model="form.name"
              class="w-full"
              autocomplete="name"
              maxlength="255"
              required
            />
          </UFormField>

          <UFormField
            label="Email"
            name="email"
            required
          >
            <UInput
              v-model="form.email"
              class="w-full"
              type="email"
              autocomplete="email"
              maxlength="255"
              required
            />
          </UFormField>

          <UFormField
            label="Peran"
            name="role"
            required
          >
            <USelect
              v-model="form.role"
              class="w-full"
              :items="roleOptions"
              :ui="{ content: 'z-[100] bg-default shadow-xl ring ring-default' }"
            />
          </UFormField>

          <UFormField
            :label="editingUser ? 'Kata sandi baru (opsional)' : 'Kata sandi'"
            name="password"
            :required="!editingUser"
          >
            <UInput
              v-model="form.password"
              class="w-full"
              :type="showPassword ? 'text' : 'password'"
              autocomplete="new-password"
              minlength="8"
              :required="!editingUser"
              :placeholder="editingUser ? 'Kosongkan jika tidak diubah' : 'Minimal 8 karakter'"
              :ui="{ trailing: 'pe-1' }"
            >
              <template #trailing>
                <UButton
                  color="neutral"
                  variant="link"
                  size="sm"
                  :icon="showPassword ? 'i-lucide-eye-off' : 'i-lucide-eye'"
                  :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                  @click="showPassword = !showPassword"
                />
              </template>
            </UInput>
          </UFormField>

          <div class="flex justify-end gap-2 pt-2">
            <UButton
              color="neutral"
              variant="ghost"
              label="Batal"
              type="button"
              :disabled="saving"
              @click="closeForm"
            />
            <UButton
              type="submit"
              :label="editingUser ? 'Simpan' : 'Tambah'"
              :loading="saving"
            />
          </div>
        </form>
      </template>
    </UModal>

    <UModal
      v-model:open="statusOpen"
      :title="pendingStatus?.is_active ? 'Nonaktifkan akun' : 'Aktifkan akun'"
      :ui="{ footer: 'justify-end' }"
    >
      <template #body>
        <p class="text-muted">
          {{ pendingStatus?.is_active ? 'Nonaktifkan' : 'Aktifkan' }}
          <span class="font-medium text-highlighted">{{ pendingStatus?.name }}</span>?
          {{ pendingStatus?.is_active
            ? 'Akun tidak dapat masuk sampai diaktifkan kembali.'
            : 'Akun dapat masuk kembali setelah diaktifkan.' }}
        </p>
      </template>
      <template #footer>
        <UButton
          color="neutral"
          variant="ghost"
          label="Batal"
          type="button"
          :disabled="statusUserId !== null"
          @click="statusOpen = false"
        />
        <UButton
          :color="pendingStatus?.is_active ? 'warning' : 'success'"
          :icon="pendingStatus?.is_active ? 'i-lucide-user-round-x' : 'i-lucide-user-round-check'"
          :label="pendingStatus?.is_active ? 'Nonaktifkan' : 'Aktifkan'"
          type="button"
          :loading="statusUserId !== null"
          @click="doStatusChange"
        />
      </template>
    </UModal>

    <UModal
      v-model:open="deleteOpen"
      title="Hapus pengguna"
      :ui="{ footer: 'justify-end' }"
    >
      <template #body>
        <p class="text-muted">
          Hapus
          <span class="font-medium text-highlighted">{{ pendingDelete?.name }}</span>?
          Akun dan riwayatnya tetap disimpan, dan dapat dipulihkan dari tab Terhapus.
        </p>
      </template>
      <template #footer>
        <UButton
          color="neutral"
          variant="ghost"
          label="Batal"
          type="button"
          :disabled="deleting"
          @click="deleteOpen = false"
        />
        <UButton
          color="error"
          icon="i-lucide-archive"
          label="Hapus"
          type="button"
          :loading="deleting"
          @click="doDelete"
        />
      </template>
    </UModal>
  </div>

  <UAlert
    v-else-if="auth.user"
    color="error"
    title="Akses tidak tersedia"
    description="Akun Anda tidak memiliki izin untuk melihat manajemen pengguna."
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
