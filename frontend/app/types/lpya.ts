export type LpyaGender = 'L' | 'P'
export type LpyaJenjang = 'SD' | 'SMP' | 'SMA'

export interface LpyaReportCard {
  id: number
  student_id: number
  semester: number
  academic_year: string
  avg_score: string | null
  ekskul_count: number | null
  attendance_count: number | null
  parent_income: number | null
  final_score: string
  notes: string | null
}

export interface LpyaStudent {
  id: number
  name: string
  gender: LpyaGender
  nis: string | null
  jenjang: LpyaJenjang
  kelas: number
  school_name: string | null
  academic_year: string
  is_active: boolean
  report_cards?: LpyaReportCard[]
  created_at: string
  updated_at: string
}

export interface PaginatedLpyaStudents {
  data: LpyaStudent[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

export interface LpyaManualRow {
  name: string
  gender: LpyaGender | ''
  jenjang: LpyaJenjang | ''
  kelas: string
  school_name: string
  nis: string
  avg_score: string
  ekskul_count: string
  attendance_count: string
  parent_income: string
  notes: string
}

export interface SawRow {
  id: number
  student_id: number
  name: string
  jenjang: LpyaJenjang
  kelas: number
  avg_score: number
  ekskul_count: number
  attendance_count: number
  parent_income: number
  c1: number
  c2: number
  c3: number
  c4: number
  c5: number
  n_c1: number
  n_c2: number
  n_c3: number
  n_c4: number
  n_c5: number
  w: number
  final_score: number
  ranking: number
}
