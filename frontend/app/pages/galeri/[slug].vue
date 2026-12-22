<script setup lang="ts">
import type { PublicGalleryRecord } from '~/types/galleries'
import { fetchPublicGallery } from '~/services/galleries'

const route = useRoute()
const slug = computed(() => String(route.params.slug ?? ''))

const {
  data: gallery,
  error,
  status,
  refresh
} = await useAsyncData<PublicGalleryRecord | null>(
  () => `public-gallery-${slug.value}`,
  () => fetchPublicGallery(slug.value),
  { default: () => null }
)

const safeVideoUrl = computed(() => {
  const value = gallery.value?.video_url
  if (!value) return null

  try {
    const url = new URL(value)
    return ['http:', 'https:'].includes(url.protocol) ? url.href : null
  } catch {
    return null
  }
})

const dateFormatter = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'long',
  timeZone: 'Asia/Jakarta'
})

function formatDate(value: string | null): string | null {
  if (!value) return null
  return dateFormatter.format(new Date(`${value}T00:00:00+07:00`))
}

function getErrorStatus(value: unknown): number | undefined {
  if (typeof value !== 'object' || value === null) return undefined
  if ('statusCode' in value && typeof value.statusCode === 'number') return value.statusCode
  if ('status' in value && typeof value.status === 'number') return value.status
  return undefined
}

const notFound = computed(() => getErrorStatus(error.value) === 404)

useSeoMeta({
  title: () => gallery.value ? `${gallery.value.title} | Galeri | Titip Kebaikan` : 'Galeri | Titip Kebaikan',
  description: () => gallery.value?.description ?? 'Dokumentasi kegiatan dan aksi kebaikan Titip Kebaikan.'
})
</script>

<template>
  <div class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
    <NuxtLink
      to="/galeri"
      class="mb-6 inline-flex items-center gap-2 text-sm font-medium text-muted hover:text-highlighted"
    >
      <UIcon
        name="i-lucide-arrow-left"
        class="size-4"
        aria-hidden="true"
      />
      Kembali ke Galeri
    </NuxtLink>

    <div
      v-if="status === 'pending'"
      class="space-y-5"
      aria-busy="true"
      aria-label="Memuat detail galeri"
    >
      <USkeleton class="aspect-[16/7] w-full rounded-2xl" />
      <USkeleton class="h-8 w-2/3" />
      <USkeleton class="h-20 w-full" />
    </div>

    <UAlert
      v-else-if="error"
      :color="notFound ? 'neutral' : 'error'"
      :title="notFound ? 'Galeri tidak ditemukan' : 'Galeri belum dapat dimuat'"
      :description="notFound ? 'Galeri ini tidak tersedia atau sudah tidak dipublikasikan.' : 'Periksa koneksi lalu coba lagi.'"
    >
      <template
        v-if="!notFound"
        #actions
      >
        <UButton
          color="error"
          variant="soft"
          label="Coba lagi"
          @click="() => refresh()"
        />
      </template>
    </UAlert>

    <article
      v-else-if="gallery"
      class="space-y-8"
    >
      <header class="space-y-4">
        <div class="flex flex-wrap items-center gap-2">
          <UBadge
            v-if="gallery.category"
            :label="gallery.category.name"
            color="primary"
            variant="subtle"
          />
          <UBadge
            v-if="gallery.type === 'video'"
            label="Video"
            icon="i-lucide-video"
            color="neutral"
            variant="subtle"
          />
          <span
            v-if="formatDate(gallery.date)"
            class="text-sm text-muted"
          >
            {{ formatDate(gallery.date) }}
          </span>
        </div>
        <h1 class="text-3xl font-bold tracking-tight text-highlighted sm:text-5xl">
          {{ gallery.title }}
        </h1>
        <p
          v-if="gallery.description"
          class="max-w-3xl whitespace-pre-line text-base leading-7 text-muted"
        >
          {{ gallery.description }}
        </p>
        <UButton
          v-if="safeVideoUrl"
          :to="safeVideoUrl"
          target="_blank"
          rel="noopener noreferrer"
          label="Tonton video"
          icon="i-lucide-play"
        />
      </header>

      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        <a
          :href="gallery.cover_url"
          target="_blank"
          rel="noopener noreferrer"
          class="group overflow-hidden rounded-xl bg-elevated"
          :aria-label="`Buka sampul ${gallery.title}`"
        >
          <img
            :src="gallery.cover_url"
            :alt="gallery.title"
            class="aspect-[4/3] w-full object-cover transition-transform duration-300 group-hover:scale-105"
          >
        </a>
        <a
          v-for="item in gallery.items ?? []"
          :key="item.id"
          :href="item.image_url"
          target="_blank"
          rel="noopener noreferrer"
          class="group overflow-hidden rounded-xl bg-elevated"
          :aria-label="`Buka foto tambahan galeri ${gallery.title}`"
        >
          <img
            :src="item.image_url"
            :alt="gallery.title"
            class="aspect-[4/3] w-full object-cover transition-transform duration-300 group-hover:scale-105"
            loading="lazy"
          >
        </a>
      </div>
    </article>
  </div>
</template>
