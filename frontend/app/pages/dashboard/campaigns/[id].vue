<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import type {
  CampaignLedgerEntry,
  CampaignLedgerEntryInput,
  CampaignLedgerEntryType,
  CampaignRecord
} from '~/types/campaigns'
import {
  createCampaignLedgerEntry,
  fetchCampaign,
  fetchCampaignLedgerEntries,
  reverseCampaignLedgerEntry
} from '~/services/campaigns'
import { hasUiPermission } from '~/utils/permissions'

const route = useRoute()
const auth = useAuthStore()
const toast = useToast()
const campaignId = computed(() => Number(route.params.id))
const isValidId = computed(() => Number.isSafeInteger(campaignId.value) && campaignId.value > 0)

const campaign = ref<CampaignRecord | null>(null)
const ledgerEntries = ref<CampaignLedgerEntry[]>([])
const ledgerPage = ref(1)
const ledgerLastPage = ref(1)
const ledgerTotal = ref(0)
const loading = ref(false)
const saving = ref(false)
const reversing = ref(false)
const formOpen = ref(false)
const formError = ref('')
const reversalOpen = ref(false)
const reversalError = ref('')
const reversingEntry = ref<CampaignLedgerEntry | null>(null)
const reversalDescription = ref('')

const canViewCampaign = computed(() => hasUiPermission(auth.user, 'campaigns.view'))
const canViewLedger = computed(() => hasUiPermission(auth.user, 'campaigns.ledger.view'))
const canCreateLedger = computed(() => hasUiPermission(auth.user, 'campaigns.ledger.create'))

const form = reactive<CampaignLedgerEntryInput>({
  entry_type: 'disbursed',
  amount: '',
  description: ''
})

const entryTypeOptions: { label: string, value: CampaignLedgerEntryType }[] = [
  { label: 'Dana disalurkan', value: 'disbursed' },
  { label: 'Biaya operasional', value: 'operational' },
  { label: 'Dana relawan', value: 'volunteer' }
]

const entryTypeLabels: Record<CampaignLedgerEntryType, string> = {
  disbursed: 'Dana disalurkan',
  operational: 'Biaya operasional',
  volunteer: 'Dana relawan'
}

const columns: TableColumn<CampaignLedgerEntry>[] = [
  {
    id: 'number',
    header: 'No.',
    enableHiding: false,
    meta: { class: { th: 'w-14 text-center', td: 'text-center text-muted' } }
  },
  { accessorKey: 'created_at', header: 'Tanggal' },
  { accessorKey: 'entry_type', header: 'Jenis' },
  { accessorKey: 'amount', header: 'Nominal' },
  { accessorKey: 'description', header: 'Keterangan' },
  { accessorKey: 'creator', header: 'Dicatat oleh' },
  {
    id: 'actions',
    header: 'Aksi',
    enableHiding: false,
    meta: {
      class: {
        th: 'text-center',
        td: 'text-center'
      }
    }
  }
]

const moneyFormatter = new Intl.NumberFormat('id-ID', {
  style: 'currency',
  currency: 'IDR',
  maximumFractionDigits: 2
})

const dateTimeFormatter = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
  timeStyle: 'short',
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
    return 'Kampanye tidak ditemukan.'
  }
  if (status === 422) {
    return 'Data tidak valid atau entri ledger tidak dapat dibalik.'
  }
  return fallback
}

function formatAmount(value: string): string {
  const amount = Number(value)
  return Number.isFinite(amount) ? moneyFormatter.format(amount) : '—'
}

function formatDateTime(value: string): string {
  const date = new Date(value)
  return Number.isNaN(date.getTime()) ? '—' : dateTimeFormatter.format(date)
}

async function loadDetails(): Promise<void> {
  if (!isValidId.value || !canViewCampaign.value) {
    return
  }

  loading.value = true
  try {
    const [campaignResult, ledgerResult] = await Promise.all([
      fetchCampaign(campaignId.value),
      canViewLedger.value
        ? fetchCampaignLedgerEntries(campaignId.value, ledgerPage.value)
        : Promise.resolve(null)
    ])

    campaign.value = campaignResult
    if (ledgerResult) {
      ledgerEntries.value = ledgerResult.data
      ledgerPage.value = ledgerResult.meta.current_page
      ledgerLastPage.value = ledgerResult.meta.last_page
      ledgerTotal.value = ledgerResult.meta.total
    } else {
      ledgerEntries.value = []
      ledgerTotal.value = 0
      ledgerLastPage.value = 1
    }
  } catch (error: unknown) {
    toast.add({
      title: 'Gagal memuat detail kampanye',
      description: getErrorMessage(error, 'Silakan coba lagi.'),
      color: 'error'
    })
  } finally {
    loading.value = false
  }
}

function resetForm(): void {
  form.entry_type = 'disbursed'
  form.amount = ''
  form.description = ''
  formError.value = ''
}

function openCreateForm(): void {
  resetForm()
  formOpen.value = true
}

async function submitLedgerEntry(): Promise<void> {
  formError.value = ''
  saving.value = true
  try {
    await createCampaignLedgerEntry(campaignId.value, {
      entry_type: form.entry_type,
      amount: form.amount,
      description: form.description.trim()
    })
    toast.add({ title: 'Catatan keuangan ditambahkan', color: 'success' })
    formOpen.value = false
    resetForm()
    ledgerPage.value = 1
    await loadDetails()
  } catch (error: unknown) {
    formError.value = getErrorMessage(error, 'Gagal menambahkan catatan. Silakan coba lagi.')
  } finally {
    saving.value = false
  }
}

function openReversal(entry: CampaignLedgerEntry): void {
  reversingEntry.value = entry
  reversalDescription.value = ''
  reversalError.value = ''
  reversalOpen.value = true
}

async function submitReversal(): Promise<void> {
  const entry = reversingEntry.value
  if (!entry) {
    return
  }

  reversalError.value = ''
  reversing.value = true
  try {
    await reverseCampaignLedgerEntry(campaignId.value, entry.id, {
      description: reversalDescription.value.trim()
    })
    toast.add({ title: 'Entri ledger dibalik', color: 'success' })
    reversalOpen.value = false
    reversingEntry.value = null
    ledgerPage.value = 1
    await loadDetails()
  } catch (error: unknown) {
    reversalError.value = getErrorMessage(error, 'Gagal membalik entri. Silakan coba lagi.')
  } finally {
    reversing.value = false
  }
}

async function onLedgerPageChange(page: number): Promise<void> {
  if (page === ledgerPage.value) {
    return
  }
  ledgerPage.value = page
  await loadDetails()
}

onMounted(() => {
  void loadDetails()
})
</script>

<template>
  <div
    v-if="auth.user && canViewCampaign"
    class="space-y-4"
  >
    <div class="flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-3">
        <UButton
          to="/dashboard/campaigns"
          icon="i-lucide-arrow-left"
          color="neutral"
          variant="ghost"
          aria-label="Kembali ke daftar kampanye"
        />
        <div>
          <h1 class="text-xl font-semibold text-highlighted">
            {{ campaign?.name ?? 'Detail kampanye' }}
          </h1>
          <p class="text-sm text-muted">
            Informasi kampanye dan riwayat catatan keuangan.
          </p>
        </div>
      </div>
      <UBadge
        v-if="campaign"
        :label="campaign.category.name"
        color="neutral"
        variant="subtle"
      />
    </div>

    <template v-if="loading && !campaign">
      <DashboardTableSkeleton :columns="4" />
    </template>
    <template v-else-if="campaign">
      <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <UCard>
          <p class="text-sm text-muted">
            Target dana
          </p>
          <p class="mt-1 text-lg font-semibold text-highlighted">
            {{ formatAmount(campaign.financials.target_amount) }}
          </p>
        </UCard>
        <UCard>
          <p class="text-sm text-muted">
            Dana terkumpul
          </p>
          <p class="mt-1 text-lg font-semibold text-highlighted">
            {{ campaign.financials.collected_amount === null ? 'Belum tersedia' : formatAmount(campaign.financials.collected_amount) }}
          </p>
        </UCard>
        <UCard>
          <p class="text-sm text-muted">
            Dana disalurkan
          </p>
          <p class="mt-1 text-lg font-semibold text-highlighted">
            {{ formatAmount(campaign.financials.disbursed_amount) }}
          </p>
        </UCard>
        <UCard>
          <p class="text-sm text-muted">
            Operasional · Relawan
          </p>
          <p class="mt-1 text-lg font-semibold text-highlighted">
            {{ formatAmount(campaign.financials.operational_amount) }} · {{ formatAmount(campaign.financials.volunteer_amount) }}
          </p>
        </UCard>
      </div>

      <UCard>
        <template #header>
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
              <h2 class="font-semibold text-highlighted">
                Informasi kampanye
              </h2>
              <p class="text-sm text-muted">
                {{ campaign.slug }}
              </p>
            </div>
            <div class="flex items-center gap-2">
              <UBadge
                :label="campaign.status === 'active' ? 'Aktif' : campaign.status === 'inactive' ? 'Nonaktif' : campaign.status === 'completed' ? 'Selesai' : 'Terhapus'"
                :color="campaign.status === 'active' ? 'success' : campaign.status === 'completed' ? 'neutral' : campaign.status === 'inactive' ? 'warning' : 'error'"
                variant="subtle"
              />
              <UBadge
                v-if="campaign.is_featured"
                label="Unggulan"
                color="primary"
                variant="subtle"
              />
            </div>
          </div>
        </template>
        <dl class="grid gap-4 sm:grid-cols-2">
          <div>
            <dt class="text-sm text-muted">
              Alamat
            </dt>
            <dd class="mt-1 text-sm text-highlighted">
              {{ campaign.address || '—' }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-muted">
              Kedaluwarsa
            </dt>
            <dd class="mt-1 text-sm text-highlighted">
              {{ campaign.expires_at || 'Tidak ditentukan' }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-muted">
              Tujuan
            </dt>
            <dd class="mt-1 whitespace-pre-wrap text-sm text-highlighted">
              {{ campaign.goal || '—' }}
            </dd>
          </div>
          <div>
            <dt class="text-sm text-muted">
              Persyaratan
            </dt>
            <dd class="mt-1 text-sm text-highlighted">
              <ul
                v-if="campaign.requirements.length"
                class="list-inside list-disc"
              >
                <li
                  v-for="requirement in campaign.requirements"
                  :key="requirement"
                >
                  {{ requirement }}
                </li>
              </ul>
              <span v-else>—</span>
            </dd>
          </div>
          <div class="sm:col-span-2">
            <dt class="text-sm text-muted">
              Deskripsi
            </dt>
            <dd class="mt-1 whitespace-pre-wrap text-sm text-highlighted">
              {{ campaign.description }}
            </dd>
          </div>
        </dl>
      </UCard>

      <UCard>
        <template #header>
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
              <h2 class="font-semibold text-highlighted">
                Catatan keuangan
              </h2>
              <p class="text-sm text-muted">
                Entri bersifat tetap. Koreksi dilakukan dengan pembalikan yang tertaut ke entri asal.
              </p>
            </div>
            <UButton
              v-if="canCreateLedger"
              icon="i-lucide-plus"
              label="Catat keuangan"
              @click="openCreateForm"
            />
          </div>
        </template>

        <template v-if="canViewLedger">
          <DashboardTableSkeleton
            v-if="loading && ledgerEntries.length === 0"
            :columns="7"
          />
          <div
            v-else
            class="overflow-x-auto"
          >
            <UTable
              :data="ledgerEntries"
              :columns="columns"
            >
              <template #empty>
                <DashboardEmpty
                  icon="i-lucide-receipt-text"
                  title="Belum ada catatan keuangan"
                  description="Catatan yang ditambahkan akan muncul di sini."
                />
              </template>
              <template #number-cell="{ row }">
                {{ (ledgerPage - 1) * 15 + row.index + 1 }}
              </template>
              <template #created_at-cell="{ row }">
                <span class="whitespace-nowrap text-muted">{{ formatDateTime(row.original.created_at) }}</span>
              </template>
              <template #entry_type-cell="{ row }">
                <span class="text-muted">{{ entryTypeLabels[row.original.entry_type] }}</span>
              </template>
              <template #amount-cell="{ row }">
                <span :class="row.original.amount.startsWith('-') ? 'text-error' : 'text-highlighted'">
                  {{ formatAmount(row.original.amount) }}
                </span>
              </template>
              <template #description-cell="{ row }">
                <div class="min-w-48">
                  <p class="text-highlighted">
                    {{ row.original.description }}
                  </p>
                  <p
                    v-if="row.original.reversal_of_id"
                    class="text-xs text-muted"
                  >
                    Pembalikan dari entri #{{ row.original.reversal_of_id }}
                  </p>
                  <p
                    v-else-if="row.original.is_reversed"
                    class="text-xs text-muted"
                  >
                    Entri ini telah dibalik.
                  </p>
                </div>
              </template>
              <template #creator-cell="{ row }">
                <span class="text-muted">{{ row.original.creator.name }}</span>
              </template>
              <template #actions-cell="{ row }">
                <div class="flex justify-center">
                  <UTooltip
                    v-if="canCreateLedger && !row.original.reversal_of_id && !row.original.is_reversed"
                    text="Buat entri pembalik"
                  >
                    <UButton
                      icon="i-lucide-undo-2"
                      color="warning"
                      variant="ghost"
                      size="xs"
                      :aria-label="`Balik entri ${row.original.id}`"
                      @click="openReversal(row.original)"
                    />
                  </UTooltip>
                  <span
                    v-else
                    class="text-xs text-muted"
                  >—</span>
                </div>
              </template>
            </UTable>
          </div>

          <div
            v-if="ledgerTotal > 0"
            class="mt-4 flex flex-wrap items-center justify-between gap-3"
          >
            <p class="text-sm text-muted">
              {{ ledgerTotal }} catatan keuangan
            </p>
            <UPagination
              v-if="ledgerLastPage > 1"
              :page="ledgerPage"
              :total="ledgerTotal"
              :items-per-page="15"
              :sibling-count="1"
              show-edges
              @update:page="onLedgerPageChange"
            />
          </div>
        </template>
        <DashboardEmpty
          v-else
          icon="i-lucide-lock-keyhole"
          title="Riwayat dibatasi"
          description="Anda tidak memiliki izin untuk melihat riwayat catatan keuangan."
        />
      </UCard>
    </template>
    <DashboardEmpty
      v-else
      icon="i-lucide-heart-handshake"
      title="Detail kampanye tidak tersedia"
      description="Periksa kembali kampanye atau coba muat ulang halaman."
    />

    <UModal
      v-model:open="formOpen"
      title="Catat keuangan kampanye"
      :ui="{ content: 'sm:max-w-xl', footer: 'justify-end' }"
    >
      <template #body>
        <form
          class="space-y-4"
          @submit.prevent="submitLedgerEntry"
        >
          <UAlert
            v-if="formError"
            color="error"
            title="Catatan belum tersimpan"
            :description="formError"
          />
          <UFormField
            label="Jenis catatan"
            name="entry_type"
            required
          >
            <USelect
              v-model="form.entry_type"
              class="w-full"
              :items="entryTypeOptions"
            />
          </UFormField>
          <UFormField
            label="Nominal (Rupiah)"
            name="amount"
            required
          >
            <UInput
              v-model="form.amount"
              class="w-full"
              type="number"
              min="0.01"
              step="0.01"
              required
            />
          </UFormField>
          <UFormField
            label="Keterangan"
            name="description"
            required
          >
            <UTextarea
              v-model="form.description"
              class="w-full"
              :rows="3"
              maxlength="2000"
              required
            />
          </UFormField>
          <div class="flex justify-end gap-2">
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
              label="Simpan catatan"
              :loading="saving"
            />
          </div>
        </form>
      </template>
    </UModal>

    <UModal
      v-model:open="reversalOpen"
      title="Balik entri ledger"
      :ui="{ footer: 'justify-end' }"
    >
      <template #body>
        <form
          class="space-y-4"
          @submit.prevent="submitReversal"
        >
          <p class="text-sm text-muted">
            Entri #{{ reversingEntry?.id }} sebesar {{ reversingEntry ? formatAmount(reversingEntry.amount) : '' }}
            tidak akan dihapus. Sistem akan menambahkan entri pembalik dengan nominal berlawanan.
          </p>
          <UAlert
            v-if="reversalError"
            color="error"
            title="Entri belum dibalik"
            :description="reversalError"
          />
          <UFormField
            label="Alasan pembalikan"
            name="reversal_description"
            required
          >
            <UTextarea
              v-model="reversalDescription"
              class="w-full"
              :rows="3"
              maxlength="2000"
              required
            />
          </UFormField>
          <div class="flex justify-end gap-2">
            <UButton
              color="neutral"
              variant="ghost"
              label="Batal"
              type="button"
              :disabled="reversing"
              @click="reversalOpen = false"
            />
            <UButton
              type="submit"
              color="warning"
              label="Tambahkan pembalikan"
              :loading="reversing"
            />
          </div>
        </form>
      </template>
    </UModal>
  </div>

  <UAlert
    v-else-if="auth.user"
    color="error"
    title="Akses tidak tersedia"
    description="Akun Anda tidak memiliki izin untuk melihat detail kampanye."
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
