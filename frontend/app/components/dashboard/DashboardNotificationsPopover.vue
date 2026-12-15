<script setup lang="ts">
</script>

<template>
  <UPopover :content="{ align: 'end' }">
    <UButton
      icon="i-lucide-bell"
      aria-label="Notifikasi"
      color="neutral"
      variant="ghost"
    />

    <template #content>
      <div class="w-72 p-4 sm:w-80">
        <div class="flex items-center gap-2">
          <UIcon
            name="i-lucide-bell"
            class="size-4 text-primary"
            aria-hidden="true"
          />
          <h2 class="font-semibold text-highlighted">
            Notifikasi
          </h2>
        </div>
        <div class="flex flex-col items-center gap-2 py-6 text-center">
          <span class="grid size-10 place-items-center rounded-full bg-primary-50 text-primary-700 dark:bg-primary-950 dark:text-primary-300">
            <UIcon
              name="i-lucide-bell-off"
              class="size-5"
              aria-hidden="true"
            />
          </span>
          <p class="font-medium text-highlighted">
            Notifikasi belum tersedia
          </p>
          <p class="text-sm leading-5 text-muted">
            Notifikasi akan muncul di sini setelah fitur ini terhubung.
          </p>
        </div>
      </div>
    </template>
  </UPopover>
</template>
