<script setup lang="ts">
import type { TabsItem } from '@nuxt/ui'
import { useDebounceFn } from '@vueuse/core'
import type { GalleryCategory, PaginatedPublicGalleries } from '~/types/galleries'
import { fetchPublicGalleries, fetchPublicGalleryCategories } from '~/services/galleries'

useSeoMeta({
  title: 'Galeri Kebaikan | Titip Kebaikan',
  description: 'Dokumentasi kegiatan dan aksi kebaikan Titip Kebaikan.'
})

const perPage = 12
const currentPage = ref(1)
const selectedCategory = ref('all')
const search = ref('')
const appliedSearch = ref('')

const { data: categories, error: categoriesError, refresh: refreshCategories } = await useAsyncData(
  'public-gallery-categories',
  fetchPublicGalleryCategories,
  { default: () => [] as GalleryCategory[] }
)

const {
  data: galleryPage,
  error: galleriesError,
  status: galleriesStatus,
  refresh: refreshGalleries
} = await useAsyncData(
  'public-galleries',
  () => fetchPublicGalleries({
    page: currentPage.value,
    per_page: perPage,
    category: selectedCategory.value === 'all' ? undefined : selectedCategory.value,
    search: appliedSearch.value || undefined,
    sort_by: 'created_at',
    sort_direction: 'desc'
  }),
  {
    default: () => ({
      data: [],
      meta: { current_page: 1, last_page: 1, per_page: perPage, total: 0 }
    } satisfies PaginatedPublicGalleries),
    watch: [currentPage, selectedCategory, appliedSearch]
  }
)

const galleries = computed(() => galleryPage.value.data)
const categoryTabs = computed<TabsItem[]>(() => [
  { label: 'Semua', value: 'all', icon: 'i-lucide-layers' },
  ...categories.value.map(category => ({
    label: category.name,
    value: category.slug
  }))
])
const hasActiveFilters = computed(() => selectedCategory.value !== 'all' || Boolean(appliedSearch.value))
const dateFormatter = new Intl.DateTimeFormat('id-ID', {
  dateStyle: 'medium',
  timeZone: 'Asia/Jakarta'
})

function formatDate(value: string | null): string {
  if (!value) return 'Tanggal tidak dicantumkan'
  return dateFormatter.format(new Date(`${value}T00:00:00+07:00`))
}

const applySearch = useDebounceFn(() => {
  appliedSearch.value = search.value.trim()
  currentPage.value = 1
}, 300)

watch(search, () => {
  void applySearch()
})

function onCategoryChange(value: string | number): void {
  const slug = String(value)
  if (categoryTabs.value.some(tab => tab.value === slug)) {
    currentPage.value = 1
    selectedCategory.value = slug
  }
}

function resetFilters(): void {
  search.value = ''
  appliedSearch.value = ''
  selectedCategory.value = 'all'
  currentPage.value = 1
}

function onPageChange(page: number): void {
  currentPage.value = page
}
</script>

<template>
  <div class="w-full">
    <section class="border-b border-default bg-elevated/50">
      <div class="mx-auto max-w-7xl px-4 py-12 text-center sm:px-6 sm:py-16 lg:px-8">
        <p class="mb-3 text-sm font-semibold uppercase tracking-wide text-primary">
          Cerita di balik kebaikan
        </p>
        <h1 class="text-3xl font-bold tracking-tight text-highlighted sm:text-5xl">
          Galeri Kebaikan
        </h1>
        <p class="mx-auto mt-4 max-w-2xl text-base leading-7 text-muted sm:text-lg">
          Dokumentasi kegiatan dan momen kebersamaan yang menguatkan langkah kebaikan.
        </p>
      </div>
    </section>

    <section class="mx-auto max-w-7xl space-y-6 px-4 py-8 sm:px-6 lg:px-8 lg:py-12">
      <UAlert
        v-if="categoriesError"
        color="error"
        title="Kategori belum dapat dimuat"
        description="Daftar galeri tetap bisa dilihat. Coba muat ulang kategori."
      >
        <template #actions>
          <UButton
            color="error"
            variant="soft"
            label="Coba lagi"
            @click="() => refreshCategories()"
          />
        </template>
      </UAlert>

      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <UTabs
          :model-value="selectedCategory"
          :items="categoryTabs"
          :content="false"
          aria-label="Filter galeri berdasarkan kategori"
          @update:model-value="onCategoryChange"
        />
        <div class="flex items-center gap-2">
          <UInput
            v-model="search"
            icon="i-lucide-search"
            placeholder="Cari galeri..."
            aria-label="Cari galeri"
            class="w-full sm:w-64"
          />
          <UButton
            v-if="hasActiveFilters || search"
            color="neutral"
            variant="ghost"
            icon="i-lucide-rotate-ccw"
            aria-label="Reset filter"
            @click="resetFilters"
          />
        </div>
      </div>

      <UAlert
        v-if="galleriesError"
        color="error"
        title="Galeri belum dapat dimuat"
        description="Periksa koneksi lalu coba lagi."
      >
        <template #actions>
          <UButton
            color="error"
            variant="soft"
            label="Coba lagi"
            @click="() => refreshGalleries()"
          />
        </template>
      </UAlert>

      <div
        v-if="galleriesStatus === 'pending'"
        class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3"
        aria-label="Memuat galeri"
        aria-busy="true"
      >
        <USkeleton
          v-for="card in 6"
          :key="card"
          class="aspect-[4/3] rounded-xl"
        />
      </div>

      <div
        v-else-if="galleries.length"
        class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3"
      >
        <UCard
          v-for="gallery in galleries"
          :key="gallery.slug"
          :ui="{ body: 'p-0 sm:p-0' }"
          class="overflow-hidden"
        >
          <NuxtLink
            :to="`/galeri/${gallery.slug}`"
            class="group block"
          >
            <div class="relative aspect-[4/3] overflow-hidden bg-elevated">
              <img
                :src="gallery.cover_url"
                :alt="gallery.title"
                class="h-full w-full object-cover transition-transform duration-500 group-hover:scale-105"
                loading="lazy"
              >
              <UBadge
                v-if="gallery.type === 'video'"
                label="Video"
                icon="i-lucide-play"
                color="neutral"
                variant="solid"
                class="absolute left-3 top-3"
              />
            </div>
            <div class="space-y-2 p-4">
              <div class="flex items-start justify-between gap-3">
                <h2 class="line-clamp-2 font-semibold text-highlighted group-hover:text-primary">
                  {{ gallery.title }}
                </h2>
                <UIcon
                  name="i-lucide-arrow-up-right"
                  class="mt-1 size-4 shrink-0 text-muted"
                  aria-hidden="true"
                />
              </div>
              <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-sm text-muted">
                <span>{{ gallery.category?.name ?? 'Kegiatan' }}</span>
                <span aria-hidden="true">·</span>
                <span>{{ formatDate(gallery.date) }}</span>
              </div>
              <p
                v-if="gallery.description"
                class="line-clamp-2 text-sm leading-6 text-muted"
              >
                {{ gallery.description }}
              </p>
              <p class="text-xs text-muted">
                {{ gallery.items_count + 1 }} media
              </p>
            </div>
          </NuxtLink>
        </UCard>
      </div>

      <UCard
        v-else-if="!galleriesError"
        class="py-12 text-center"
      >
        <UIcon
          name="i-lucide-images"
          class="mx-auto size-10 text-muted"
          aria-hidden="true"
        />
        <h2 class="mt-4 text-lg font-semibold text-highlighted">
          Belum ada galeri
        </h2>
        <p class="mt-2 text-sm text-muted">
          Belum ada dokumentasi yang sesuai dengan pencarian atau kategori ini.
        </p>
      </UCard>

      <div
        v-if="galleryPage.meta.last_page > 1"
        class="flex justify-center pt-2"
      >
        <UPagination
          :page="currentPage"
          :total="galleryPage.meta.total"
          :items-per-page="galleryPage.meta.per_page"
          :sibling-count="1"
          show-edges
          @update:page="onPageChange"
        />
      </div>
    </section>
  </div>
</template>
