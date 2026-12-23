<script setup lang="ts">
import type { TableColumn, TabsItem } from '@nuxt/ui'
import type { LpyaManualRow, SawRow } from '~/types/lpya'
import { createSortableHeader } from '~/utils/dataTable'
import {
  createLpyaManual,
  fetchLpyaSaw,
  recalculateLpyaSaw
} from '~/services/lpya'
import { hasUiPermission } from '~/utils/permissions'

useSeoMeta({
  title: 'Perhitungan SAW LPYA | Titip Kebaikan',
  description: 'Kelola kriteria dan ranking SAW murid LPYA.'
})

const auth = useAuthStore()
const toast = useToast()
const sawRows = ref<SawRow[]>([])
const filteredRows = ref<SawRow[]>([])
const page = ref(1)
const perPage = ref(15)
const lastPage = ref(1)
const total = ref(0)
const loading = ref(false)
const saving = ref(false)
const manualOpen = ref(false)
const formulaOpen = ref(false)
const formError = ref('')
const academicYear = ref(currentAcademicYear())
const semester = ref(1)
const manualYear = ref(currentAcademicYear())
const manualSemester = ref(1)
const sort = reactive({
  sort_by: 'ranking',
  sort_direction: 'asc' as 'asc' | 'desc'
})
const activeFilter = ref<'all' | 'top10' | 'bottom10'>('all')

const filterTabs: TabsItem[] = [
  { label: 'Semua', value: 'all', icon: 'i-lucide-layers' },
  { label: 'Top 10', value: 'top10', icon: 'i-lucide-trophy' },
  { label: 'Bottom 10', value: 'bottom10', icon: 'i-lucide-arrow-down-narrow-wide' }
]

const canView = computed(() => hasUiPermission(auth.user, 'lpya.saw.view'))
const canCreate = computed(() => hasUiPermission(auth.user, 'lpya.saw.create'))
const canUpdate = computed(() => hasUiPermission(auth.user, 'lpya.saw.update'))

function currentAcademicYear(): string {
  const now = new Date()
  const year = now.getFullYear()
  return now.getMonth() >= 6
    ? `${year}/${year + 1}`
    : `${year - 1}/${year}`
}

const academicYearOptions = computed(() => {
  const start = Number(manualYear.value.slice(0, 4))
  return [-1, 0, 1].map((offset) => {
    const year = start + offset
    return `${year}/${year + 1}`
  }).reverse()
})

function emptyRow(): LpyaManualRow {
  return {
    name: '',
    gender: '',
    jenjang: '',
    kelas: '',
    school_name: '',
    nis: '',
    avg_score: '',
    ekskul_count: '',
    attendance_count: '',
    parent_income: '',
    notes: ''
  }
}

const manualRows = ref<LpyaManualRow[]>([emptyRow()])

const columns = computed<TableColumn<SawRow>[]>(() => [
  {
    id: 'number',
    accessorFn: row => row.ranking,
    header: ({ column }) => createSortableHeader(column, 'No.'),
    enableHiding: false,
    meta: { class: { th: 'w-14 text-center', td: 'text-center text-muted' } }
  },
  { accessorKey: 'ranking', header: ({ column }) => createSortableHeader(column, 'Rank') },
  { accessorKey: 'name', header: ({ column }) => createSortableHeader(column, 'Nama Murid') },
  { accessorKey: 'jenjang', header: ({ column }) => createSortableHeader(column, 'Jenjang') },
  { accessorKey: 'avg_score', header: ({ column }) => createSortableHeader(column, 'Rata-rata') },
  { accessorKey: 'ekskul_count', header: ({ column }) => createSortableHeader(column, 'Ekskul') },
  { accessorKey: 'attendance_count', header: ({ column }) => createSortableHeader(column, 'Hadir') },
  { accessorKey: 'parent_income', header: ({ column }) => createSortableHeader(column, 'Penghasilan Ortu') },
  { accessorKey: 'w', header: ({ column }) => createSortableHeader(column, 'W') },
  { accessorKey: 'final_score', header: ({ column }) => createSortableHeader(column, 'Nilai Akhir') }
])

async function loadSaw(): Promise<void> {
  if (!canView.value) return
  loading.value = true
  try {
    const response = await fetchLpyaSaw({
      academic_year: academicYear.value,
      semester: semester.value
    })
    sawRows.value = response.rows
    applySawFilter()
  } finally {
    loading.value = false
  }
}

const { sorting } = useDataTableSort(sort, () => {
  page.value = 1
  applySawFilter()
})

function applySawFilter(): void {
  let rows = [...sawRows.value]

  if (activeFilter.value === 'top10') {
    rows = [...rows].sort((a, b) => a.ranking - b.ranking).slice(0, 10)
  } else if (activeFilter.value === 'bottom10') {
    rows = [...rows].sort((a, b) => b.ranking - a.ranking).slice(0, 10)
  }

  const direction = sort.sort_direction
  const key = sort.sort_by === 'number' ? 'ranking' : sort.sort_by

  rows.sort((a, b) => {
    const first = a[key as keyof SawRow]
    const second = b[key as keyof SawRow]
    const comparison = typeof first === 'string' && typeof second === 'string'
      ? first.localeCompare(second)
      : Number(first) - Number(second)
    return direction === 'asc' ? comparison : -comparison
  })

  total.value = rows.length
  lastPage.value = Math.max(1, Math.ceil(rows.length / perPage.value))
  page.value = Math.min(page.value, lastPage.value)
  const start = (page.value - 1) * perPage.value
  filteredRows.value = rows.slice(start, start + perPage.value)
}

async function onFilterChange(value: string | number): Promise<void> {
  if (value === 'all' || value === 'top10' || value === 'bottom10') {
    activeFilter.value = value
  }
  page.value = 1
  applySawFilter()
}

async function onPageChange(nextPage: number): Promise<void> {
  if (nextPage === page.value) return
  page.value = nextPage
  applySawFilter()
}

async function submitManual(): Promise<void> {
  saving.value = true
  formError.value = ''
  try {
    await createLpyaManual({
      academic_year: manualYear.value,
      semester: manualSemester.value,
      rows: manualRows.value
    })
    manualOpen.value = false
    manualRows.value = [emptyRow()]
    toast.add({ title: 'Data murid dan nilai SAW berhasil dihitung', color: 'success' })
    await loadSaw()
  } catch {
    formError.value = 'Periksa kembali data murid dan kriteria SAW.'
  } finally {
    saving.value = false
  }
}

async function recalculate(): Promise<void> {
  if (!canUpdate.value) return
  saving.value = true
  try {
    await recalculateLpyaSaw({
      academic_year: academicYear.value,
      semester: semester.value
    })
    await loadSaw()
  } finally {
    saving.value = false
  }
}

onMounted(() => {
  void loadSaw()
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
          C1–C5, normalisasi, preferensi, dan ranking ·
          <span class="font-semibold text-highlighted">{{ total }} murid</span>
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <UTooltip text="Lihat bobot dan formula SAW">
          <button
            type="button"
            class="grid place-items-center rounded-md bg-elevated text-highlighted ring-1 ring-default transition-colors hover:bg-accented"
            aria-label="Lihat bobot dan formula SAW"
            @click="formulaOpen = true"
          >
            <UIcon
              name="i-lucide-info"
              class="size-5"
              aria-hidden="true"
            />
          </button>
        </UTooltip>
        <UInput
          v-model="academicYear"
          class="w-40"
          aria-label="Tahun ajaran"
        />
        <USelect
          v-model="semester"
          :items="[
            { label: 'Semester 1', value: 1 },
            { label: 'Semester 2', value: 2 }
          ]"
          class="w-36"
          @change="loadSaw"
        />
        <UButton
          v-if="canCreate"
          icon="i-lucide-plus"
          label="Input Manual"
          @click="manualOpen = true"
        />
        <UButton
          v-if="canUpdate"
          icon="i-lucide-refresh-cw"
          label="Hitung Ulang"
          :loading="saving"
          @click="recalculate"
        />
      </div>
    </div>

    <UTabs
      :model-value="activeFilter"
      :items="filterTabs"
      :content="false"
      aria-label="Filter ranking SAW"
      @update:model-value="onFilterChange"
    />

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <DashboardTableSkeleton
        v-if="loading"
        :columns="10"
      />
      <div
        v-else
        class="overflow-x-auto"
      >
        <UTable
          v-model:sorting="sorting"
          :data="filteredRows"
          :columns="columns"
          manual-sorting
        >
          <template #empty>
            <DashboardEmpty
              icon="i-lucide-calculator"
              title="Tidak ada perhitungan SAW"
              description="Coba ubah tahun ajaran/semester atau input data SAW."
            />
          </template>
          <template #number-cell="{ row }">
            {{ (page - 1) * perPage + row.index + 1 }}
          </template>
          <template #parent_income-cell="{ row }">
            {{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(row.original.parent_income) }}
          </template>
          <template #w-cell="{ row }">
            {{ row.original.w.toFixed(4) }}
          </template>
          <template #final_score-cell="{ row }">
            <span class="font-semibold text-success">{{ row.original.final_score.toFixed(2) }}</span>
          </template>
        </UTable>
      </div>
    </UCard>

    <div class="flex flex-wrap items-center justify-between gap-3">
      <p class="text-muted">
        Menampilkan
        <span class="font-medium text-default">
          {{ total === 0 ? 0 : (page - 1) * perPage + 1 }}–{{ Math.min(page * perPage, total) }}
        </span>
        dari
        <span class="font-medium text-default">{{ total }}</span>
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
      v-model:open="formulaOpen"
      title="Bobot & Formula SAW"
      :ui="{ content: 'sm:max-w-4xl', footer: 'justify-end' }"
    >
      <template #body>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="border-b border-default text-left text-muted">
              <tr>
                <th class="px-3 py-2">
                  Kode
                </th>
                <th class="px-3 py-2">
                  Kriteria
                </th>
                <th class="px-3 py-2">
                  Jenis
                </th>
                <th class="px-3 py-2">
                  Bobot
                </th>
                <th class="px-3 py-2">
                  Konversi nilai
                </th>
              </tr>
            </thead>
            <tbody>
              <tr class="border-b border-default">
                <td class="px-3 py-2 font-semibold">
                  C1
                </td>
                <td class="px-3 py-2">
                  Rata-rata Nilai Rapor
                </td>
                <td class="px-3 py-2">
                  Benefit
                </td>
                <td class="px-3 py-2">
                  35% (0,35)
                </td>
                <td class="px-3 py-2">
                  ≤60 = 1; 61–70 = 2; 71–80 = 3; 81–90 = 4; &gt;90 = 5
                </td>
              </tr>
              <tr class="border-b border-default">
                <td class="px-3 py-2 font-semibold">
                  C2
                </td>
                <td class="px-3 py-2">
                  Jumlah Ekstrakurikuler
                </td>
                <td class="px-3 py-2">
                  Benefit
                </td>
                <td class="px-3 py-2">
                  15% (0,15)
                </td>
                <td class="px-3 py-2">
                  0 = 1; 1 = 2; 2 = 3; ≥3 = 4
                </td>
              </tr>
              <tr class="border-b border-default">
                <td class="px-3 py-2 font-semibold">
                  C3
                </td>
                <td class="px-3 py-2">
                  Kehadiran Bimbingan Belajar
                </td>
                <td class="px-3 py-2">
                  Benefit
                </td>
                <td class="px-3 py-2">
                  15% (0,15)
                </td>
                <td class="px-3 py-2">
                  ≤4 = 1; 5–8 = 2; 9–12 = 3; ≥13 = 4
                </td>
              </tr>
              <tr class="border-b border-default">
                <td class="px-3 py-2 font-semibold">
                  C4
                </td>
                <td class="px-3 py-2">
                  Penghasilan Orang Tua
                </td>
                <td class="px-3 py-2">
                  Cost
                </td>
                <td class="px-3 py-2">
                  25% (0,25)
                </td>
                <td class="px-3 py-2">
                  &lt;500rb = 1; 500rb–1,49jt = 2; 1,5jt–2,49jt = 3; 2,5jt–3,49jt = 4; ≥3,5jt = 5
                </td>
              </tr>
              <tr>
                <td class="px-3 py-2 font-semibold">
                  C5
                </td>
                <td class="px-3 py-2">
                  Jenjang
                </td>
                <td class="px-3 py-2">
                  Benefit
                </td>
                <td class="px-3 py-2">
                  10% (0,10)
                </td>
                <td class="px-3 py-2">
                  SD = 1; SMP = 2; SMA = 3
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div class="mt-4 space-y-2 text-sm text-muted">
          <p>Ranking dihitung per tahun ajaran dan semester.</p>
          <p>Normalisasi benefit: <code>C / MAX(C)</code></p>
          <p>Normalisasi cost C4: <code>MIN(C4) / C4</code></p>
          <p>Nilai akhir: <code>(N_C1×0,35 + N_C2×0,15 + N_C3×0,15 + N_C4×0,25 + N_C5×0,10) × 100</code></p>
        </div>
      </template>
      <template #footer>
        <UButton
          label="Tutup"
          color="neutral"
          variant="ghost"
          @click="formulaOpen = false"
        />
      </template>
    </UModal>

    <UModal
      v-model:open="manualOpen"
      title="Input Manual Murid & SAW"
      :ui="{ content: 'sm:max-w-5xl', footer: 'justify-end' }"
    >
      <template #body>
        <UAlert
          v-if="formError"
          color="error"
          title="Data belum tersimpan"
          :description="formError"
        />
        <div class="grid gap-3 sm:grid-cols-2">
          <UFormField label="Tahun ajaran">
            <USelect
              v-model="manualYear"
              :items="academicYearOptions"
              class="w-full"
            />
          </UFormField>
          <UFormField label="Semester">
            <USelect
              v-model="manualSemester"
              :items="[{ label: 'Semester 1', value: 1 }, { label: 'Semester 2', value: 2 }]"
              class="w-full"
            />
          </UFormField>
        </div>
        <div class="mt-4 space-y-3">
          <UCard
            v-for="(row, index) in manualRows"
            :key="index"
            :ui="{ body: 'grid gap-3 sm:grid-cols-3' }"
          >
            <UInput
              v-model="row.name"
              placeholder="Nama murid"
            />
            <USelect
              v-model="row.gender"
              :items="[{ label: 'Laki-laki', value: 'L' }, { label: 'Perempuan', value: 'P' }]"
              placeholder="Gender"
            />
            <USelect
              v-model="row.jenjang"
              :items="['SD', 'SMP', 'SMA']"
              placeholder="Jenjang"
            />
            <UInput
              v-model="row.kelas"
              type="number"
              min="1"
              placeholder="Kelas"
            />
            <UInput
              v-model="row.nis"
              placeholder="NIS"
            />
            <UInput
              v-model="row.school_name"
              placeholder="Sekolah"
            />
            <UInput
              v-model="row.avg_score"
              type="number"
              min="0"
              max="100"
              placeholder="Rata-rata nilai"
            />
            <UInput
              v-model="row.ekskul_count"
              type="number"
              min="0"
              max="20"
              placeholder="Jumlah ekskul"
            />
            <UInput
              v-model="row.attendance_count"
              type="number"
              min="0"
              max="31"
              placeholder="Kehadiran"
            />
            <UInput
              v-model="row.parent_income"
              type="number"
              min="0"
              placeholder="Penghasilan orang tua"
            />
            <UInput
              v-model="row.notes"
              class="sm:col-span-2"
              placeholder="Catatan"
            />
            <UButton
              v-if="manualRows.length > 1"
              icon="i-lucide-trash"
              color="error"
              variant="ghost"
              aria-label="Hapus baris"
              @click="manualRows.splice(index, 1)"
            />
          </UCard>
        </div>
        <UButton
          class="mt-3"
          icon="i-lucide-plus"
          label="Tambah baris"
          variant="soft"
          @click="manualRows.push({
            name: '',
            gender: '',
            jenjang: '',
            kelas: '',
            school_name: '',
            nis: '',
            avg_score: '',
            ekskul_count: '',
            attendance_count: '',
            parent_income: '',
            notes: ''
          })"
        />
      </template>
      <template #footer>
        <UButton
          label="Batal"
          variant="ghost"
          @click="manualOpen = false"
        />
        <UButton
          label="Simpan & Hitung SAW"
          :loading="saving"
          @click="submitManual"
        />
      </template>
    </UModal>
  </div>
  <DashboardEmpty
    v-else
    icon="i-lucide-lock-keyhole"
    title="Akses SAW LPYA tidak tersedia"
    description="Akun Anda tidak memiliki izin melihat perhitungan SAW LPYA."
  />
</template>
