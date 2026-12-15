<script setup lang="ts">
defineProps<{
  disabled?: boolean
}>()

defineEmits<{
  click: []
}>()
</script>

<template>
  <UTooltip text="Reset filter">
    <UButton
      color="neutral"
      variant="ghost"
      icon="i-lucide-rotate-ccw"
      aria-label="Reset filter"
      :disabled="disabled"
      @click="$emit('click')"
    />
  </UTooltip>
</template>
