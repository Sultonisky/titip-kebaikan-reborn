<script setup lang="ts">
import type { DateValue } from '@internationalized/date'
import { dateValueToIso, isoToCalendarDate } from '~/utils/date'

const dateFrom = defineModel<string>('dateFrom', { default: '' })
const dateTo = defineModel<string>('dateTo', { default: '' })

const props = withDefaults(
  defineProps<{
    label?: string
    hint?: string
    /** Toolbar mode: no label/hint, fits beside search. */
    compact?: boolean
  }>(),
  {
    label: 'Rentang tanggal',
    hint: 'Berdasarkan tanggal dibuat',
    compact: false
  }
)

const inputDate = useTemplateRef('inputDate')

const range = shallowRef<{ start: DateValue | undefined, end: DateValue | undefined }>({
  start: undefined,
  end: undefined
})

const syncingFromProps = ref(false)

watch(
  [dateFrom, dateTo],
  ([from, to]) => {
    syncingFromProps.value = true
    range.value = {
      start: isoToCalendarDate(from),
      end: isoToCalendarDate(to)
    }
    nextTick(() => {
      syncingFromProps.value = false
    })
  },
  { immediate: true }
)

watch(
  range,
  (value) => {
    if (syncingFromProps.value) {
      return
    }

    const nextFrom = dateValueToIso(value?.start)
    const nextTo = dateValueToIso(value?.end)

    if (nextFrom !== dateFrom.value) {
      dateFrom.value = nextFrom
    }

    if (nextTo !== dateTo.value) {
      dateTo.value = nextTo
    }
  },
  { deep: true }
)

const hasValue = computed(() => Boolean(dateFrom.value || dateTo.value))

function clearRange(): void {
  dateFrom.value = ''
  dateTo.value = ''
}
</script>

<template>
  <UFormField
    :label="props.compact ? undefined : props.label"
    :hint="props.compact ? undefined : props.hint"
    :class="props.compact ? 'w-full min-w-0 sm:w-auto' : 'w-full min-w-0 sm:max-w-md'"
  >
    <UInputDate
      ref="inputDate"
      v-model="range"
      range
      separator-icon="i-lucide-arrow-right"
      class="w-full sm:w-[20rem]"
      :ui="{ trailing: 'pointer-events-auto' }"
      aria-label="Filter rentang tanggal"
    >
      <template #trailing>
        <div class="flex items-center gap-0.5">
          <UButton
            v-if="hasValue"
            color="neutral"
            variant="link"
            size="sm"
            icon="i-lucide-x"
            aria-label="Hapus rentang tanggal"
            class="px-0"
            @click.stop="clearRange"
          />
          <UPopover :reference="inputDate?.inputsRef?.[0]?.$el">
            <UButton
              color="neutral"
              variant="link"
              size="sm"
              icon="i-lucide-calendar"
              aria-label="Pilih rentang tanggal"
              class="px-0"
            />
            <template #content>
              <UCalendar
                v-model="range"
                range
                :number-of-months="2"
                class="p-2"
              />
            </template>
          </UPopover>
        </div>
      </template>
    </UInputDate>
  </UFormField>
</template>
