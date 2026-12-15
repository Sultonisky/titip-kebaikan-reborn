<script setup lang="ts">
withDefaults(
  defineProps<{
    rows?: number
    columns?: number
  }>(),
  {
    rows: 6,
    columns: 5
  }
)
</script>

<template>
  <div
    class="space-y-3 p-4"
    aria-busy="true"
    aria-label="Memuat tabel"
  >
    <div
      v-for="row in rows"
      :key="row"
      class="grid gap-3"
      :style="{ gridTemplateColumns: `repeat(${columns}, minmax(0, 1fr))` }"
    >
      <USkeleton
        v-for="column in columns"
        :key="`${row}-${column}`"
        class="h-4 w-full"
      />
    </div>
  </div>
</template>
