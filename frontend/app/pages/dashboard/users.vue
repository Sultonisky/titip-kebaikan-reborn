<script setup lang="ts">
import type { TabsItem } from '@nuxt/ui'
import type { UserRole } from '~/types/auth'
import type { CreateUserInput, UpdateUserInput, UserRecord } from '~/types/users'
import { createUser, deleteUser, fetchUsers, restoreUser, updateUser } from '~/services/users'

definePageMeta({
  middleware: ['auth'],
  layout: 'dashboard'
})

useSeoMeta({
  title: 'Manajemen Pengguna | Titip Kebaikan',
  description: 'Kelola akun pengguna Titip Kebaikan.'
})

const auth = useAuthStore()
const users = ref<UserRecord[]>([])
const currentPage = ref(1)
const lastPage = ref(1)
const totalUsers = ref(0)
const activeFilter = ref('active')
const showTrashed = computed(() => activeFilter.value === 'trashed')
const searchInput = ref('')
const appliedSearch = ref('')
const loading = ref(false)
const saving = ref(false)
const deleting = ref(false)
const restoringUserId = ref<number | null>(null)
const pageError = ref('')
const formError = ref('')
const successMessage = ref('')
const formOpen = ref(false)
const editingUser = ref<UserRecord | null>(null)
const pendingDelete = ref<UserRecord | null>(null)

const canViewUsers = computed(() => auth.user?.permissions.includes('users.view') ?? false)
const canCreateUsers = computed(() => auth.user?.permissions.includes('users.create') ?? false)
const canUpdateUsers = computed(() => auth.user?.permissions.includes('users.update') ?? false)
const canDeleteUsers = computed(() => auth.user?.permissions.includes('users.delete') ?? false)
const canRestoreUsers = computed(() => auth.user?.permissions.includes('users.restore') ?? false)

const roleOptions: { label: string, value: UserRole }[] = [{
  label: 'Super Admin',
  value: 'super_admin'
}, {
  label: 'Admin',
  value: 'admin'
}, {
  label: 'Pengguna',
  value: 'user'
}]

const roleLabels: Record<UserRole, string> = {
  super_admin: 'Super Admin',
  admin: 'Admin',
  user: 'Pengguna'
}

const filterTabs: TabsItem[] = [{
  label: 'Aktif',
  value: 'active'
}, {
  label: 'Nonaktif',
  value: 'trashed'
}]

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

function roleColor(role: UserRole): 'primary' | 'info' | 'neutral' {
  if (role === 'super_admin') {
    return 'primary'
  }

  if (role === 'admin') {
    return 'info'
  }

  return 'neutral'
}

function formatCreatedAt(value: string): string {
  const date = new Date(value)

  return Number.isNaN(date.getTime()) ? '—' : createdAtFormatter.format(date)
}

async function loadUsers(): Promise<void> {
  if (!canViewUsers.value) {
    pageError.value = 'Akun Anda tidak memiliki izin untuk melihat daftar pengguna.'
    users.value = []
    return
  }

  loading.value = true
  pageError.value = ''

  try {
    const response = await fetchUsers(currentPage.value, showTrashed.value, appliedSearch.value)
    users.value = response.data
    currentPage.value = response.meta.current_page
    lastPage.value = response.meta.last_page
    totalUsers.value = response.meta.total
  } catch (error: unknown) {
    users.value = []
    pageError.value = getErrorMessage(error, 'Gagal memuat daftar pengguna. Silakan coba lagi.')
  } finally {
    loading.value = false
  }
}

function resetForm(): void {
  form.name = ''
  form.email = ''
  form.password = ''
  form.role = 'user'
}

function openCreateForm(): void {
  editingUser.value = null
  resetForm()
  formError.value = ''
  successMessage.value = ''
  formOpen.value = true
}

function openEditForm(user: UserRecord): void {
  editingUser.value = user
  form.name = user.name
  form.email = user.email
  form.password = ''
  form.role = user.role
  formError.value = ''
  successMessage.value = ''
  formOpen.value = true
}

function closeForm(): void {
  formOpen.value = false
  editingUser.value = null
  formError.value = ''
}

async function submitForm(): Promise<void> {
  formError.value = ''
  successMessage.value = ''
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
      successMessage.value = 'Data pengguna berhasil diperbarui.'
    } else {
      const input: CreateUserInput = {
        name: form.name,
        email: form.email,
        password: form.password,
        role: form.role
      }

      await createUser(input)
      successMessage.value = 'Pengguna berhasil ditambahkan.'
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

async function confirmDelete(): Promise<void> {
  const user = pendingDelete.value

  if (!user) {
    return
  }

  deleting.value = true
  pageError.value = ''
  successMessage.value = ''

  try {
    await deleteUser(user.id)
    pendingDelete.value = null
    successMessage.value = 'Pengguna berhasil dinonaktifkan.'

    if (users.value.length === 1 && currentPage.value > 1) {
      currentPage.value -= 1
    }

    await loadUsers()
  } catch (error: unknown) {
    pageError.value = getErrorMessage(error, 'Gagal menonaktifkan pengguna. Silakan coba lagi.')
  } finally {
    deleting.value = false
  }
}

async function restore(user: UserRecord): Promise<void> {
  restoringUserId.value = user.id
  pageError.value = ''
  successMessage.value = ''

  try {
    await restoreUser(user.id)
    successMessage.value = 'Pengguna berhasil dipulihkan.'
    await loadUsers()
  } catch (error: unknown) {
    pageError.value = getErrorMessage(error, 'Gagal memulihkan pengguna. Silakan coba lagi.')
  } finally {
    restoringUserId.value = null
  }
}

async function changePage(page: number): Promise<void> {
  currentPage.value = page
  await loadUsers()
}

async function applySearch(): Promise<void> {
  const search = searchInput.value.trim()

  if (search === appliedSearch.value) {
    return
  }

  appliedSearch.value = search
  currentPage.value = 1
  pendingDelete.value = null
  successMessage.value = ''
  await loadUsers()
}

async function clearSearch(): Promise<void> {
  if (!searchInput.value && !appliedSearch.value) {
    return
  }

  searchInput.value = ''
  appliedSearch.value = ''
  currentPage.value = 1
  pendingDelete.value = null
  successMessage.value = ''
  await loadUsers()
}

watch(activeFilter, async () => {
  currentPage.value = 1
  pendingDelete.value = null
  successMessage.value = ''
  await loadUsers()
})

onMounted(() => {
  void loadUsers()
})
</script>

<template>
  <div
    v-if="auth.user && canViewUsers"
    class="flex flex-col gap-6"
  >
    <header class="flex flex-wrap items-end justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-highlighted">
          Manajemen Pengguna
        </h1>
        <p class="mt-1 text-sm text-muted">
          Kelola akun dan peran pengguna.
        </p>
      </div>
      <UButton
        v-if="canCreateUsers"
        icon="i-lucide-user-plus"
        label="Tambah pengguna"
        color="primary"
        @click="openCreateForm"
      />
    </header>

    <UAlert
      v-if="pageError"
      color="error"
      title="Tidak dapat memuat atau menyimpan data"
      :description="pageError"
    />
    <UAlert
      v-if="successMessage"
      color="success"
      title="Berhasil"
      :description="successMessage"
    />

    <UCard v-if="formOpen">
      <template #header>
        <div class="flex items-center justify-between gap-4">
          <h2 class="font-semibold text-highlighted">
            {{ editingUser ? 'Ubah pengguna' : 'Tambah pengguna' }}
          </h2>
          <UButton
            icon="i-lucide-x"
            aria-label="Tutup formulir"
            color="neutral"
            variant="ghost"
            @click="closeForm"
          />
        </div>
      </template>

      <form
        class="grid gap-4 sm:grid-cols-2"
        @submit.prevent="submitForm"
      >
        <UAlert
          v-if="formError"
          class="sm:col-span-2"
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
          :label="editingUser ? 'Kata sandi baru (opsional)' : 'Kata sandi'"
          name="password"
          :required="!editingUser"
        >
          <UInput
            v-model="form.password"
            class="w-full"
            type="password"
            autocomplete="new-password"
            minlength="8"
            :required="!editingUser"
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
          />
        </UFormField>

        <div class="flex justify-end gap-2 sm:col-span-2">
          <UButton
            type="button"
            label="Batal"
            color="neutral"
            variant="outline"
            :disabled="saving"
            @click="closeForm"
          />
          <UButton
            type="submit"
            :label="editingUser ? 'Simpan perubahan' : 'Tambah pengguna'"
            icon="i-lucide-save"
            color="primary"
            :loading="saving"
          />
        </div>
      </form>
    </UCard>

    <div class="flex flex-col gap-4 xl:flex-row xl:items-center xl:justify-between">
      <form
        class="flex w-full gap-2 xl:max-w-xl"
        @submit.prevent="applySearch"
      >
        <UInput
          v-model="searchInput"
          class="min-w-0 flex-1"
          icon="i-lucide-search"
          placeholder="Cari nama atau email"
          aria-label="Cari pengguna berdasarkan nama atau email"
        >
          <template
            v-if="searchInput || appliedSearch"
            #trailing
          >
            <UButton
              type="button"
              icon="i-lucide-x"
              aria-label="Hapus pencarian"
              color="neutral"
              variant="link"
              size="sm"
              @click="clearSearch"
            />
          </template>
        </UInput>
        <UButton
          type="submit"
          label="Cari"
          color="primary"
          icon="i-lucide-search"
          :loading="loading"
        />
      </form>
      <div class="flex flex-wrap items-center justify-between gap-3 xl:justify-end">
        <UTabs
          v-model="activeFilter"
          :items="filterTabs"
          :content="false"
          color="primary"
          variant="pill"
          size="sm"
          class="w-fit"
        />
        <p class="text-sm text-muted">
          {{ totalUsers }} pengguna
        </p>
      </div>
    </div>

    <div
      v-if="pendingDelete"
      class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-warning-200 bg-warning-50 p-4 dark:border-warning-800 dark:bg-warning-950"
      role="alert"
    >
      <p class="text-sm text-highlighted">
        Nonaktifkan akun <strong>{{ pendingDelete.name }}</strong>? Akun dapat dipulihkan nanti.
      </p>
      <div class="flex gap-2">
        <UButton
          label="Batal"
          color="neutral"
          variant="outline"
          :disabled="deleting"
          @click="pendingDelete = null"
        />
        <UButton
          label="Nonaktifkan"
          color="error"
          icon="i-lucide-user-round-x"
          :loading="deleting"
          @click="confirmDelete"
        />
      </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-default bg-default">
      <table class="min-w-full divide-y divide-default text-sm">
        <thead class="bg-elevated text-left text-xs font-semibold uppercase tracking-wide text-muted">
          <tr>
            <th class="px-4 py-3">
              Pengguna
            </th>
            <th class="px-4 py-3">
              Peran
            </th>
            <th class="px-4 py-3">
              Terdaftar
            </th>
            <th class="px-4 py-3 text-right">
              Tindakan
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-default">
          <tr v-if="loading">
            <td
              colspan="4"
              class="px-4 py-10 text-center text-muted"
            >
              <span class="inline-flex items-center gap-2">
                <UIcon
                  name="i-lucide-loader-circle"
                  class="size-4 animate-spin"
                  aria-hidden="true"
                />
                Memuat pengguna...
              </span>
            </td>
          </tr>
          <tr v-else-if="users.length === 0">
            <td
              colspan="4"
              class="px-4 py-10 text-center text-muted"
            >
              {{ showTrashed ? 'Tidak ada pengguna nonaktif.' : 'Belum ada pengguna.' }}
            </td>
          </tr>
          <tr
            v-for="user in users"
            v-else
            :key="user.id"
            class="hover:bg-elevated/50"
          >
            <td class="px-4 py-3">
              <p class="font-medium text-highlighted">
                {{ user.name }}
              </p>
              <p class="mt-0.5 text-xs text-muted">
                {{ user.email }}
              </p>
            </td>
            <td class="whitespace-nowrap px-4 py-3">
              <UBadge
                :label="roleLabels[user.role]"
                :color="roleColor(user.role)"
                variant="subtle"
              />
            </td>
            <td class="whitespace-nowrap px-4 py-3 text-muted">
              {{ formatCreatedAt(user.created_at) }}
            </td>
            <td class="whitespace-nowrap px-4 py-3">
              <div class="flex justify-end gap-1">
                <template v-if="showTrashed">
                  <UButton
                    v-if="canRestoreUsers"
                    label="Pulihkan"
                    icon="i-lucide-undo-2"
                    color="primary"
                    variant="soft"
                    :loading="restoringUserId === user.id"
                    @click="restore(user)"
                  />
                </template>
                <template v-else>
                  <UButton
                    v-if="canUpdateUsers"
                    icon="i-lucide-pencil"
                    :aria-label="`Ubah ${user.name}`"
                    color="neutral"
                    variant="ghost"
                    @click="openEditForm(user)"
                  />
                  <UButton
                    v-if="canDeleteUsers && auth.user?.id !== user.id"
                    icon="i-lucide-user-round-x"
                    :aria-label="`Nonaktifkan ${user.name}`"
                    color="error"
                    variant="ghost"
                    @click="pendingDelete = user"
                  />
                </template>
              </div>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="flex items-center justify-between gap-3">
      <p class="text-sm text-muted">
        Halaman {{ currentPage }} dari {{ lastPage }}
      </p>
      <div class="flex gap-2">
        <UButton
          label="Sebelumnya"
          icon="i-lucide-chevron-left"
          color="neutral"
          variant="outline"
          :disabled="loading || currentPage <= 1"
          @click="changePage(currentPage - 1)"
        />
        <UButton
          label="Berikutnya"
          trailing-icon="i-lucide-chevron-right"
          color="neutral"
          variant="outline"
          :disabled="loading || currentPage >= lastPage"
          @click="changePage(currentPage + 1)"
        />
      </div>
    </div>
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
