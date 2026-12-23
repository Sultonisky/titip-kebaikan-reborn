<script setup lang="ts">
import type { TableColumn } from '@nuxt/ui'
import type { LpyaManualRow, SawRow } from '~/types/lpya'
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
const loading = ref(false)
const saving = ref(false)
const manualOpen = ref(false)
const formError = ref('')
const academicYear = ref(currentAcademicYear())
const semester = ref(1)
const manualYear = ref(currentAcademicYear())
const manualSemester = ref(1)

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
  { accessorKey: 'ranking', header: 'Rank' },
  { accessorKey: 'name', header: 'Nama Murid' },
  { accessorKey: 'jenjang', header: 'Jenjang' },
  { accessorKey: 'avg_score', header: 'Rata-rata' },
  { accessorKey: 'ekskul_count', header: 'Ekskul' },
  { accessorKey: 'attendance_count', header: 'Hadir' },
  { accessorKey: 'parent_income', header: 'Penghasilan Ortu' },
  { accessorKey: 'w', header: 'W' },
  { accessorKey: 'final_score', header: 'Nilai Akhir' }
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
  } finally {
    loading.value = false
  }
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
        <h1 class="text-xl font-semibold text-highlighted">
          Perhitungan SAW LPYA
        </h1>
        <p class="text-muted">
          C1–C5, normalisasi, preferensi, dan ranking.
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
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

    <UAlert
      title="Bobot SAW"
      description="C1 35% · C2 15% · C3 15% · C4 25% · C5 10%"
      color="neutral"
    />

    <UCard :ui="{ body: 'p-0 sm:p-0' }">
      <UTable
        :data="sawRows"
        :columns="columns"
        :loading="loading"
      >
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
    </UCard>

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
