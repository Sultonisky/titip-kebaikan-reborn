import { h } from 'vue'
import type { Column } from '@tanstack/vue-table'
import UButton from '@nuxt/ui/components/Button.vue'

/**
 * Nuxt UI sortable column header (TanStack `column.toggleSorting`).
 * Imports UButton directly — `resolveComponent` fails inside TanStack header render.
 */
export function createSortableHeader<T>(column: Column<T, unknown>, label: string) {
  const isSorted = column.getIsSorted()
  const canSort = column.getCanSort()

  return h(UButton, {
    color: 'neutral',
    variant: 'ghost',
    label,
    icon: canSort
      ? (isSorted === 'asc'
          ? 'i-lucide-arrow-up-narrow-wide'
          : isSorted === 'desc'
            ? 'i-lucide-arrow-down-wide-narrow'
            : 'i-lucide-arrow-up-down')
      : undefined,
    class: canSort ? '-mx-2.5 cursor-pointer' : 'cursor-default',
    disabled: !canSort,
    onClick: canSort ? () => column.toggleSorting(column.getIsSorted() === 'asc') : undefined
  })
}
