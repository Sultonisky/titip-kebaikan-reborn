import { ref, watch, type Ref } from 'vue'
import type { SortingState } from '@tanstack/vue-table'

export type SortFilters = {
  sort_by: string
  sort_direction: 'asc' | 'desc'
}

/**
 * Bridges Nuxt UI / TanStack `sorting` state to server-side list filters.
 * Use with `manual-sorting` so UTable does not re-sort the page locally.
 */
export function useDataTableSort(
  filters: SortFilters,
  onChange: () => void
): { sorting: Ref<SortingState> } {
  const sorting = ref<SortingState>([{
    id: filters.sort_by,
    desc: filters.sort_direction === 'desc'
  }])

  let skipNext = false

  watch(
    sorting,
    (value) => {
      if (skipNext) {
        skipNext = false
        return
      }

      const first = value[0]
      if (!first) return

      const nextDirection: 'asc' | 'desc' = first.desc ? 'desc' : 'asc'
      if (filters.sort_by === first.id && filters.sort_direction === nextDirection) return

      filters.sort_by = first.id
      filters.sort_direction = nextDirection
      onChange()
    },
    { deep: true }
  )

  watch(
    () => [filters.sort_by, filters.sort_direction] as const,
    ([sortBy, direction]) => {
      const current = sorting.value[0]
      const desc = direction === 'desc'
      if (current?.id === sortBy && current.desc === desc) return
      skipNext = true
      sorting.value = [{ id: sortBy, desc }]
    }
  )

  return { sorting }
}
