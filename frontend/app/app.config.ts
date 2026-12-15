const semanticColors = {
  primary: 'brand',
  secondary: 'blue',
  success: 'green',
  info: 'blue',
  warning: 'yellow',
  error: 'red',
  neutral: 'zinc'
} as const

export default defineAppConfig({
  ui: {
    colors: semanticColors,
    toast: {
      slots: {
        root: 'relative group overflow-hidden rounded-2xl border-2 border-b-0 border-brand-600 bg-white p-4 shadow-md ring-0 dark:border-brand-500 dark:bg-neutral-900 flex gap-3',
        wrapper: 'w-0 flex-1 flex flex-col gap-0.5',
        title: 'font-semibold text-brand-900 dark:text-brand-100',
        description: 'text-muted',
        icon: 'shrink-0 size-5 text-brand-700 dark:text-brand-300',
        progress: 'absolute inset-x-0 bottom-0 h-0.5 bg-brand-600/25',
        close: 'p-0'
      }
    }
  }
})
