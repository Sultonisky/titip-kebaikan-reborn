<script setup lang="ts">
import type { PermissionTarget } from '~/types/permissions'
import {
  fetchPermissionTargets,
  fetchUserPermissionSettings,
  updateUserPermissions
} from '~/services/permissions'
import {
  groupPermissionCatalog,
  hasUiPermission,
  type PermissionCatalogGroup
} from '~/utils/permissions'
import { createRequestSequence } from '~/utils/request-sequence'

useSeoMeta({
  title: 'Hak Akses | Titip Kebaikan',
  description: 'Atur izin akses dashboard untuk setiap pengguna.'
})

const auth = useAuthStore()
const toast = useToast()

const targets = ref<PermissionTarget[]>([])
const selectedUserId = ref('')
const permissionGroups = ref<PermissionCatalogGroup[]>([])
const selectedPermissions = ref<string[]>([])
const savedPermissions = ref<string[]>([])
const loadingTargets = ref(false)
const loadingPermissions = ref(false)
const saving = ref(false)
const targetLoadError = ref(false)
const permissionLoadError = ref(false)
const permissionRequests = createRequestSequence()

const canViewPermissions = computed(() => hasUiPermission(auth.user, 'users.permissions.view'))
const canUpdatePermissions = computed(() => hasUiPermission(auth.user, 'users.permissions.update'))
const selectedTarget = computed(() =>
  targets.value.find(target => String(target.id) === selectedUserId.value) ?? null
)
const targetOptions = computed(() => targets.value.map(target => ({
  label: `${target.name} (${target.email}) — ${target.role === 'admin' ? 'Admin' : 'Pengguna'}`,
  value: String(target.id)
})))
const permissionCount = computed(() =>
  permissionGroups.value.reduce((count, group) => count + group.permissions.length, 0)
)
const hasUnsavedChanges = computed(() =>
  !samePermissions(selectedPermissions.value, savedPermissions.value)
)

function samePermissions(first: string[], second: string[]): boolean {
  if (first.length !== second.length) {
    return false
  }

  const sortedFirst = [...first].sort()
  const sortedSecond = [...second].sort()

  return sortedFirst.every((permission, index) => permission === sortedSecond[index])
}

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

function errorDescription(error: unknown, fallback: string): string {
  const status = getErrorStatus(error)

  if (status === 401) {
    return 'Sesi berakhir. Silakan masuk kembali.'
  }

  if (status === 403) {
    return 'Akun Anda tidak memiliki izin untuk melakukan tindakan ini.'
  }

  if (status === 404) {
    return 'Pengguna tidak ditemukan atau tidak dapat diatur.'
  }

  if (status === 422) {
    return 'Daftar hak akses tidak valid. Muat ulang halaman lalu coba kembali.'
  }

  return fallback
}

async function loadTargets(): Promise<void> {
  loadingTargets.value = true
  targetLoadError.value = false

  try {
    targets.value = await fetchPermissionTargets()
  } catch (error: unknown) {
    targets.value = []
    targetLoadError.value = true
    toast.add({
      title: 'Gagal memuat daftar pengguna',
      description: errorDescription(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    loadingTargets.value = false
  }
}

async function loadPermissions(userId: string): Promise<void> {
  const request = permissionRequests.next()
  permissionGroups.value = []
  selectedPermissions.value = []
  savedPermissions.value = []
  permissionLoadError.value = false

  if (!userId) {
    loadingPermissions.value = false
    return
  }

  loadingPermissions.value = true

  try {
    const settings = await fetchUserPermissionSettings(Number(userId))

    if (!permissionRequests.isCurrent(request)) {
      return
    }

    permissionGroups.value = groupPermissionCatalog(settings.permissions)
    selectedPermissions.value = [...settings.direct_permissions]
    savedPermissions.value = [...settings.direct_permissions]
  } catch (error: unknown) {
    if (!permissionRequests.isCurrent(request)) {
      return
    }

    toast.add({
      title: 'Gagal memuat katalog hak akses',
      description: errorDescription(error, 'Silakan pilih pengguna kembali atau muat ulang halaman.'),
      color: 'error'
    })
    permissionLoadError.value = true
  } finally {
    if (permissionRequests.isCurrent(request)) {
      loadingPermissions.value = false
    }
  }
}

function setPermission(permission: string, checked: boolean | 'indeterminate'): void {
  if (checked === true && !selectedPermissions.value.includes(permission)) {
    selectedPermissions.value = [...selectedPermissions.value, permission]
  } else if (checked === false) {
    selectedPermissions.value = selectedPermissions.value.filter(item => item !== permission)
  }
}

function setGroupPermissions(group: PermissionCatalogGroup, enabled: boolean): void {
  const names = new Set(group.permissions.map(permission => permission.name))
  const remaining = selectedPermissions.value.filter(permission => !names.has(permission))

  selectedPermissions.value = enabled
    ? [...remaining, ...names]
    : remaining
}

function selectAllPermissions(): void {
  selectedPermissions.value = permissionGroups.value.flatMap(group =>
    group.permissions.map(permission => permission.name)
  )
}

function clearPermissions(): void {
  selectedPermissions.value = []
}

function resetPermissions(): void {
  selectedPermissions.value = [...savedPermissions.value]
}

async function savePermissions(): Promise<void> {
  if (!selectedTarget.value || !canUpdatePermissions.value || !hasUnsavedChanges.value) {
    return
  }

  saving.value = true

  try {
    const updated = await updateUserPermissions(
      selectedTarget.value.id,
      selectedPermissions.value
    )
    selectedPermissions.value = [...updated.direct_permissions]
    savedPermissions.value = [...updated.direct_permissions]
    toast.add({
      title: 'Hak akses disimpan',
      description: `Hak akses ${updated.name} berhasil diperbarui.`,
      color: 'success'
    })
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal menyimpan hak akses',
      description: errorDescription(error, 'Perubahan belum tersimpan. Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    saving.value = false
  }
}

watch(selectedUserId, (userId) => {
  void loadPermissions(userId)
})

onMounted(() => {
  if (canViewPermissions.value) {
    void loadTargets()
  }
})
</script>

<template>
  <div
    v-if="canViewPermissions"
    class="space-y-5"
  >
    <section class="space-y-1">
      <p class="text-muted">
        Pengaturan akses ·
        <span class="font-semibold text-highlighted">{{ targets.length }} akun yang dapat diatur</span>
      </p>
      <p class="mt-1 text-xs text-muted">
        Pilih pengguna untuk melihat dan mengatur izin menu serta aksi dashboard. Hak akses ditetapkan langsung per pengguna.
      </p>
    </section>

    <UCard :ui="{ body: 'space-y-3' }">
      <UFormField
        label="Pengguna"
        description="Akun Super Admin dan akun yang sudah dihapus tidak ditampilkan."
        name="permission-user"
      >
        <USelectMenu
          v-model="selectedUserId"
          class="w-full sm:max-w-xl"
          :items="targetOptions"
          value-key="value"
          :search-input="{ placeholder: 'Cari nama atau email...' }"
          :loading="loadingTargets"
          :disabled="loadingTargets || saving || targets.length === 0"
          placeholder="Pilih pengguna..."
          aria-label="Pilih pengguna untuk mengatur hak akses"
        />
      </UFormField>

      <div
        v-if="selectedTarget"
        class="flex flex-wrap items-center gap-2 border-t border-default pt-3"
      >
        <span class="font-medium text-highlighted">{{ selectedTarget.name }}</span>
        <span class="text-muted">{{ selectedTarget.email }}</span>
        <UBadge
          :label="selectedTarget.role === 'admin' ? 'Admin' : 'Pengguna'"
          :color="selectedTarget.role === 'admin' ? 'warning' : 'neutral'"
          variant="subtle"
        />
      </div>
    </UCard>

    <UAlert
      v-if="!canUpdatePermissions"
      color="warning"
      title="Akses hanya lihat"
      description="Anda dapat melihat katalog dan hak akses, tetapi tidak memiliki izin untuk mengubahnya."
    />

    <UAlert
      v-if="targetLoadError"
      color="error"
      title="Daftar pengguna belum tersedia"
      description="Coba muat ulang daftar pengguna sebelum mengatur hak akses."
    >
      <template #actions>
        <UButton
          label="Coba lagi"
          color="error"
          variant="soft"
          :loading="loadingTargets"
          @click="loadTargets"
        />
      </template>
    </UAlert>

    <DashboardEmpty
      v-if="!loadingTargets && targets.length === 0 && !targetLoadError"
      icon="i-lucide-users-round"
      title="Belum ada pengguna yang dapat diatur"
      description="Tambahkan akun Admin atau Pengguna terlebih dahulu. Super Admin otomatis memiliki akses penuh."
    />

    <DashboardEmpty
      v-else-if="!selectedUserId && !loadingTargets && targets.length > 0"
      icon="i-lucide-mouse-pointer-click"
      title="Pilih pengguna"
      description="Katalog permission akan ditampilkan setelah Anda memilih akun."
    />

    <div
      v-else-if="loadingPermissions"
      class="grid gap-4 lg:grid-cols-2"
      aria-busy="true"
      aria-label="Memuat katalog hak akses"
    >
      <UCard
        v-for="card in 4"
        :key="card"
        class="space-y-4"
      >
        <USkeleton class="h-5 w-40" />
        <USkeleton class="h-10 w-full" />
        <USkeleton class="h-10 w-full" />
        <USkeleton class="h-10 w-full" />
      </UCard>
    </div>

    <template v-else-if="selectedUserId && permissionGroups.length > 0">
      <div class="flex flex-wrap items-center justify-between gap-3">
        <p class="text-sm text-muted">
          {{ selectedPermissions.length }} dari {{ permissionCount }} hak akses dipilih
        </p>
        <div class="flex flex-wrap items-center gap-2">
          <UButton
            label="Pilih semua"
            color="neutral"
            variant="soft"
            size="sm"
            :disabled="!canUpdatePermissions || saving || permissionCount === selectedPermissions.length"
            @click="selectAllPermissions"
          />
          <UButton
            label="Bersihkan"
            color="neutral"
            variant="ghost"
            size="sm"
            :disabled="!canUpdatePermissions || saving || selectedPermissions.length === 0"
            @click="clearPermissions"
          />
        </div>
      </div>

      <div class="grid gap-4 lg:grid-cols-2">
        <UCard
          v-for="group in permissionGroups"
          :key="group.key"
          :ui="{ root: 'bg-default shadow-sm ring-1 ring-default' }"
        >
          <template #header>
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div class="flex items-center gap-3">
                <span class="grid size-9 place-items-center rounded-lg bg-elevated text-primary">
                  <UIcon
                    :name="group.icon"
                    class="size-4"
                    aria-hidden="true"
                  />
                </span>
                <div>
                  <h2 class="font-semibold text-highlighted">
                    {{ group.label }}
                  </h2>
                  <p class="text-xs text-muted">
                    {{ group.permissions.length }} izin
                  </p>
                </div>
              </div>
              <UButton
                :label="group.permissions.every(permission => selectedPermissions.includes(permission.name)) ? 'Batal pilih' : 'Pilih semua'"
                color="neutral"
                variant="ghost"
                size="xs"
                :disabled="!canUpdatePermissions || saving"
                @click="setGroupPermissions(
                  group,
                  !group.permissions.every(permission => selectedPermissions.includes(permission.name))
                )"
              />
            </div>
          </template>

          <div class="divide-y divide-default">
            <div
              v-for="permission in group.permissions"
              :key="permission.name"
              class="flex items-center justify-between gap-3 py-3 first:pt-0 last:pb-0"
            >
              <div class="min-w-0">
                <UCheckbox
                  :model-value="selectedPermissions.includes(permission.name)"
                  :label="permission.label"
                  color="primary"
                  :disabled="!canUpdatePermissions || saving"
                  @update:model-value="setPermission(permission.name, $event)"
                />
                <code class="ml-6 break-all text-xs text-muted">{{ permission.name }}</code>
              </div>
            </div>
          </div>
        </UCard>
      </div>

      <div class="flex flex-wrap justify-end gap-2 border-t border-default pt-4">
        <UButton
          v-if="canUpdatePermissions"
          label="Kembalikan perubahan"
          color="neutral"
          variant="ghost"
          :disabled="!hasUnsavedChanges || saving"
          @click="resetPermissions"
        />
        <UButton
          v-if="canUpdatePermissions"
          icon="i-lucide-save"
          label="Simpan hak akses"
          :loading="saving"
          :disabled="!hasUnsavedChanges || loadingPermissions"
          @click="savePermissions"
        />
      </div>
    </template>

    <UAlert
      v-else-if="selectedUserId && permissionLoadError"
      color="error"
      title="Katalog hak akses belum tersedia"
      description="Izin belum berhasil dimuat. Coba muat ulang sebelum melakukan perubahan."
    >
      <template #actions>
        <UButton
          label="Coba lagi"
          color="error"
          variant="soft"
          :loading="loadingPermissions"
          @click="loadPermissions(selectedUserId)"
        />
      </template>
    </UAlert>

    <DashboardEmpty
      v-else-if="selectedUserId && !loadingPermissions"
      icon="i-lucide-key-round"
      title="Katalog permission kosong"
      description="Belum ada permission yang terdaftar pada API."
    />
  </div>

  <UAlert
    v-else
    color="error"
    icon="i-lucide-lock-keyhole"
    title="Akses ditolak"
    description="Akun Anda tidak memiliki izin untuk melihat pengaturan hak akses."
  />
</template>
