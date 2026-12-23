<template>
  <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <!-- Hero Intro -->
    <section class="mb-8 flex flex-col justify-between gap-4 md:flex-row md:items-end">
      <div class="max-w-2xl">
        <p
          class="mb-2 inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300"
        >
          <Sparkles class="h-3.5 w-3.5" />
          <span>hkai.news — Curated &amp; translated daily</span>
        </p>
        <h1 class="text-3xl font-extrabold tracking-tight text-slate-900 dark:text-white sm:text-4xl">
          Daily AI news, without the buzzwords.
        </h1>
        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400 sm:text-base">
          Official lab releases, gaming AI breakthroughs, top podcasts, and industry press—flip
          <strong class="font-semibold text-indigo-600 dark:text-indigo-400">Simple Mode</strong>
          anytime to turn technical jargon into plain English.
        </p>
      </div>

      <!-- Mode Indicator Pill -->
      <div
        class="inline-flex items-center gap-2 self-start rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-medium text-slate-600 shadow-sm dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 md:self-auto"
      >
        <span
          class="h-2 w-2 rounded-full"
          :class="isSimpleMode ? 'bg-indigo-500' : 'bg-slate-400 dark:bg-slate-500'"
        />
        <span>
          Currently reading in
          <strong class="font-semibold text-slate-900 dark:text-white">
            {{ isSimpleMode ? 'Simple Mode' : 'Technical Mode' }}
          </strong>
        </span>
      </div>
    </section>

    <!-- Deep-Linked Shared Story Highlight Banner (/?story=<slug>) -->
    <section v-if="sharedStoryLoading || sharedStory || sharedStoryError" class="mb-8">
      <div
        v-if="sharedStoryLoading"
        class="h-44 animate-pulse rounded-2xl border border-indigo-200 bg-indigo-50/40 dark:border-indigo-500/20 dark:bg-indigo-500/10"
      />

      <div
        v-else-if="sharedStoryError"
        class="flex items-center justify-between gap-3 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
      >
        <div class="flex items-center gap-2">
          <AlertCircle class="h-4 w-4 shrink-0" />
          <span>{{ sharedStoryError }}</span>
        </div>
        <button
          type="button"
          class="rounded-lg px-2.5 py-1 text-xs font-semibold hover:bg-amber-100 dark:hover:bg-amber-500/20"
          @click="clearSharedStory"
        >
          Dismiss
        </button>
      </div>

      <div
        v-else-if="sharedStory"
        class="rounded-3xl border border-indigo-200 bg-indigo-50/50 p-4 dark:border-indigo-500/30 dark:bg-indigo-950/30 sm:p-5"
      >
        <div class="mb-3 flex items-center justify-between gap-2">
          <div class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">
            <Link2 class="h-4 w-4" />
            <span>Shared Story Spotlight</span>
          </div>
          <button
            type="button"
            class="inline-flex items-center gap-1 rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 shadow-sm hover:text-slate-900 dark:bg-slate-900 dark:text-slate-300 dark:hover:text-white"
            @click="clearSharedStory"
          >
            <X class="h-3.5 w-3.5" />
            <span>Close spotlight</span>
          </button>
        </div>

        <NewsCard :item="sharedStory" :highlighted="true" @tag-click="applyTagSearch" />
      </div>
    </section>

    <!-- Top Daily Digest Strip (is_featured, top 4 from last 48h) -->
    <section v-if="featuredDigest.length && !showSavedOnly && !hasActiveFilters" class="mb-9">
      <div class="mb-3.5 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <Flame class="h-5 w-5 text-amber-500" />
          <h2 class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">
            Top Daily Digest
          </h2>
        </div>
        <span class="text-xs font-medium text-slate-500 dark:text-slate-400">
          Highest-signal stories (48h)
        </span>
      </div>

      <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-4">
        <a
          v-for="digest in featuredDigest"
          :key="digest.id"
          :href="`/?story=${encodeURIComponent(digest.slug)}`"
          class="group flex flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-4 shadow-sm transition-all hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/50"
          @click.prevent="openDigestSpotlight(digest)"
        >
          <div>
            <div class="mb-2 flex items-center justify-between gap-2 text-[11px]">
              <span
                class="inline-flex rounded-full px-2 py-0.5 font-semibold ring-1 ring-inset"
                :class="getSourceTypeMeta(digest.source_type).badgeClass"
              >
                {{ digest.source_name }}
              </span>
              <span class="font-bold text-indigo-600 dark:text-indigo-400">
                {{ digest.relevance_score }}/10
              </span>
            </div>

            <Transition name="mode-fade" mode="out-in">
              <h3
                :key="isSimpleMode ? 'simple' : 'tech'"
                class="line-clamp-3 text-sm font-bold leading-snug text-slate-900 transition-colors group-hover:text-indigo-600 dark:text-white dark:group-hover:text-indigo-400"
              >
                {{ isSimpleMode ? digest.simple_title : digest.title }}
              </h3>
            </Transition>
          </div>

          <div class="mt-3 flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400">
            <span>{{ digest.category }}</span>
            <span>{{ digest.published_human }}</span>
          </div>
        </a>
      </div>
    </section>

    <!-- Ad / Support Strip (Feature-Flagged via VITE_ENABLE_ADS) -->
    <AdSupportStrip />

    <!-- Saved Reading List Active Banner -->
    <section
      v-if="showSavedOnly"
      class="mb-6 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-indigo-200 bg-indigo-50/70 px-4 py-3 dark:border-indigo-500/30 dark:bg-indigo-500/10"
    >
      <div class="flex items-center gap-2 text-sm font-semibold text-indigo-900 dark:text-indigo-200">
        <Bookmark class="h-4 w-4 fill-current text-indigo-600 dark:text-indigo-400" />
        <span>Showing your Saved Reading List ({{ savedIds.length }})</span>
      </div>
      <button
        type="button"
        class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-indigo-700 shadow-sm hover:bg-indigo-50 dark:bg-slate-900 dark:text-indigo-300"
        @click="toggleSavedFilter(false)"
      >
        Back to all stories
      </button>
    </section>

    <!-- Filter & Search Control Bar -->
    <section class="mb-6 space-y-3 rounded-2xl border border-slate-200/90 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
      <!-- Row 1: Search Input + Sort Toggle -->
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative flex-1">
          <Search
            class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
          />
          <input
            v-model="searchInput"
            type="search"
            maxlength="100"
            placeholder="Search headlines, analogies, topics, or sources..."
            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-2 pl-10 pr-9 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:placeholder:text-slate-500 dark:focus:border-indigo-400 dark:focus:bg-slate-900"
          />
          <button
            v-if="searchInput"
            type="button"
            aria-label="Clear search"
            class="absolute right-2.5 top-1/2 -translate-y-1/2 rounded-md p-1 text-slate-400 hover:text-slate-700 dark:hover:text-slate-200"
            @click="searchInput = ''"
          >
            <X class="h-4 w-4" />
          </button>
        </div>

        <!-- Latest vs Most Popular Toggle -->
        <div
          class="inline-flex shrink-0 items-center rounded-xl border border-slate-200 bg-slate-100 p-1 dark:border-slate-800 dark:bg-slate-950"
        >
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
            :class="
              sortBy === 'latest'
                ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-white'
                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'
            "
            @click="setSort('latest')"
          >
            <Clock class="h-3.5 w-3.5" />
            <span>Latest</span>
          </button>
          <button
            type="button"
            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
            :class="
              sortBy === 'popular'
                ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-white'
                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'
            "
            @click="setSort('popular')"
          >
            <Flame class="h-3.5 w-3.5" />
            <span>Most Popular</span>
          </button>
        </div>
      </div>

      <!-- Row 2: Category Filter Pills -->
      <div class="no-scrollbar flex items-center gap-2 overflow-x-auto pb-0.5">
        <button
          type="button"
          class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold transition-colors"
          :class="
            selectedCategory === ''
              ? 'bg-slate-900 text-white dark:bg-white dark:text-slate-900'
              : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'
          "
          @click="setCategory('')"
        >
          All Categories
        </button>
        <button
          v-for="cat in categories"
          :key="cat"
          type="button"
          class="shrink-0 rounded-full px-3 py-1 text-xs font-semibold transition-colors"
          :class="
            selectedCategory === cat
              ? 'bg-indigo-600 text-white dark:bg-indigo-500'
              : 'bg-slate-100 text-slate-700 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'
          "
          @click="setCategory(cat)"
        >
          {{ cat }}
        </button>
      </div>

      <!-- Row 3: Source Type Chips -->
      <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800">
        <div class="flex flex-wrap items-center gap-1.5">
          <span class="mr-1 inline-flex items-center gap-1 text-[11px] font-semibold uppercase tracking-wider text-slate-400">
            <SlidersHorizontal class="h-3 w-3" />
            Source:
          </span>
          <button
            v-for="opt in sourceOptions"
            :key="opt.value"
            type="button"
            class="rounded-lg border px-2.5 py-1 text-xs font-medium transition-colors"
            :class="
              selectedSourceType === opt.value
                ? 'border-indigo-500 bg-indigo-50 text-indigo-700 dark:border-indigo-400 dark:bg-indigo-500/20 dark:text-indigo-200'
                : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800'
            "
            @click="setSourceType(opt.value)"
          >
            {{ opt.label }}
          </button>
        </div>

        <button
          v-if="hasActiveFilters || showSavedOnly"
          type="button"
          class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400"
          @click="resetAllFilters"
        >
          <RotateCcw class="h-3 w-3" />
          <span>Reset filters</span>
        </button>
      </div>
    </section>

    <!-- Error State -->
    <section
      v-if="errorMessage"
      class="mb-8 flex flex-col items-center justify-center rounded-2xl border border-rose-200 bg-rose-50/70 p-8 text-center dark:border-rose-500/30 dark:bg-rose-500/10"
    >
      <AlertCircle class="mb-2 h-8 w-8 text-rose-500" />
      <p class="text-sm font-semibold text-rose-800 dark:text-rose-200">{{ errorMessage }}</p>
      <button
        type="button"
        class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700"
        @click="fetchNews"
      >
        <RotateCcw class="h-3.5 w-3.5" />
        <span>Try again</span>
      </button>
    </section>

    <!-- Loading Skeleton Grid -->
    <section v-else-if="loading" class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
      <div
        v-for="n in 6"
        :key="n"
        class="flex h-80 flex-col justify-between rounded-2xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900"
      >
        <div class="space-y-3">
          <div class="flex gap-2">
            <div class="h-5 w-24 animate-pulse rounded-full bg-slate-200 dark:bg-slate-800" />
            <div class="h-5 w-28 animate-pulse rounded-full bg-slate-200 dark:bg-slate-800" />
          </div>
          <div class="h-6 w-11/12 animate-pulse rounded-lg bg-slate-200 dark:bg-slate-800" />
          <div class="h-6 w-3/4 animate-pulse rounded-lg bg-slate-200 dark:bg-slate-800" />
          <div class="space-y-2 pt-2">
            <div class="h-3.5 w-full animate-pulse rounded bg-slate-100 dark:bg-slate-800/80" />
            <div class="h-3.5 w-full animate-pulse rounded bg-slate-100 dark:bg-slate-800/80" />
            <div class="h-3.5 w-2/3 animate-pulse rounded bg-slate-100 dark:bg-slate-800/80" />
          </div>
        </div>
        <div class="h-8 w-full animate-pulse rounded-lg bg-slate-100 dark:bg-slate-800/80" />
      </div>
    </section>

    <!-- Empty State -->
    <section
      v-else-if="items.length === 0"
      class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center dark:border-slate-700 dark:bg-slate-900"
    >
      <Bookmark v-if="showSavedOnly" class="mb-3 h-9 w-9 text-slate-400" />
      <Search v-else class="mb-3 h-9 w-9 text-slate-400" />
      <h3 class="text-base font-bold text-slate-900 dark:text-white">
        {{ showSavedOnly ? 'Your reading list is empty' : 'No matching AI stories found' }}
      </h3>
      <p class="mt-1 max-w-md text-sm text-slate-500 dark:text-slate-400">
        {{
          showSavedOnly
            ? 'Tap the bookmark icon on any card to save stories here for distraction-free reading later.'
            : 'Try clearing a filter or searching for a broader topic like "NVIDIA", "podcast", or "local".'
        }}
      </p>
      <button
        type="button"
        class="mt-5 inline-flex items-center gap-1.5 rounded-full bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700"
        @click="resetAllFilters"
      >
        <RotateCcw class="h-3.5 w-3.5" />
        <span>Show all stories</span>
      </button>
    </section>

    <!-- News Cards Grid -->
    <section v-else>
      <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        <NewsCard
          v-for="item in items"
          :key="item.id"
          :item="item"
          @tag-click="applyTagSearch"
        />
      </div>

      <!-- Pagination -->
      <nav
        v-if="meta.last_page > 1"
        aria-label="Feed pagination"
        class="mt-10 flex items-center justify-center gap-3"
      >
        <button
          type="button"
          :disabled="meta.current_page <= 1"
          class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-45 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
          @click="goToPage(meta.current_page - 1)"
        >
          <ChevronLeft class="h-4 w-4" />
          <span>Previous</span>
        </button>

        <span class="text-xs font-semibold text-slate-600 dark:text-slate-400">
          Page {{ meta.current_page }} of {{ meta.last_page }}
        </span>

        <button
          type="button"
          :disabled="meta.current_page >= meta.last_page"
          class="inline-flex items-center gap-1 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-45 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
          @click="goToPage(meta.current_page + 1)"
        >
          <span>Next</span>
          <ChevronRight class="h-4 w-4" />
        </button>
      </nav>
    </section>
  </main>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import axios from 'axios';
import {
  AlertCircle,
  Bookmark,
  ChevronLeft,
  ChevronRight,
  Clock,
  Flame,
  Link2,
  RotateCcw,
  Search,
  SlidersHorizontal,
  Sparkles,
  X,
} from 'lucide-vue-next';
import NewsCard from '../components/NewsCard.vue';
import AdSupportStrip from '../components/AdSupportStrip.vue';
import { useReadingMode } from '../composables/useReadingMode';
import { useEngagementStore } from '../composables/useEngagementStore';
import { getSourceTypeMeta } from '../utils/formatters';

const route = useRoute();
const router = useRouter();
const { isSimpleMode } = useReadingMode();
const { savedIds, showSavedOnly, toggleSavedFilter } = useEngagementStore();

const categories = [
  'Official Statements',
  'Gaming & Interactive',
  'Podcasts & Discussions',
  'Tools & Dev',
  'Research & Breakthroughs',
];

const sourceOptions = [
  { value: '', label: 'All Sources' },
  { value: 'official', label: 'Official' },
  { value: 'gaming', label: 'Gaming' },
  { value: 'podcast', label: 'Podcasts' },
  { value: 'industry', label: 'Industry' },
];

const items = ref([]);
const featuredDigest = ref([]);
const meta = ref({ current_page: 1, last_page: 1, per_page: 12, total: 0 });
const loading = ref(true);
const errorMessage = ref('');

const selectedCategory = ref('');
const selectedSourceType = ref('');
const sortBy = ref('latest');
const searchInput = ref('');
const debouncedSearch = ref('');
const page = ref(1);

// Shared story spotlight state (/?story=<slug>)
const sharedStory = ref(null);
const sharedStoryLoading = ref(false);
const sharedStoryError = ref('');

let searchTimer = null;
let feedAbortController = null;

const hasActiveFilters = computed(
  () =>
    selectedCategory.value !== '' ||
    selectedSourceType.value !== '' ||
    debouncedSearch.value !== '' ||
    sortBy.value !== 'latest'
);

async function fetchNews() {
  // If user enabled "Saved" filter and has no saved stories, avoid unnecessary API call
  if (showSavedOnly.value && savedIds.value.length === 0) {
    items.value = [];
    meta.value = { current_page: 1, last_page: 1, per_page: 12, total: 0 };
    loading.value = false;
    errorMessage.value = '';
    return;
  }

  if (feedAbortController) {
    feedAbortController.abort();
  }
  feedAbortController = new AbortController();

  loading.value = true;
  errorMessage.value = '';

  const params = {
    page: page.value,
    sort: sortBy.value,
  };

  if (selectedCategory.value) params.category = selectedCategory.value;
  if (selectedSourceType.value) params.source_type = selectedSourceType.value;
  if (debouncedSearch.value) params.search = debouncedSearch.value;
  if (showSavedOnly.value && savedIds.value.length > 0) {
    params.ids = savedIds.value.join(',');
  }

  try {
    const { data } = await axios.get('/api/news', {
      params,
      signal: feedAbortController.signal,
    });

    items.value = Array.isArray(data?.data) ? data.data : [];
    featuredDigest.value = Array.isArray(data?.featured_digest) ? data.featured_digest : [];
    meta.value = data?.meta || { current_page: 1, last_page: 1, per_page: 12, total: 0 };
  } catch (err) {
    if (axios.isCancel(err) || err?.code === 'ERR_CANCELED') return;
    errorMessage.value = 'Unable to load AI news right now. Please try again shortly.';
  } finally {
    loading.value = false;
  }
}

async function fetchSharedStory(slug) {
  const cleanSlug = typeof slug === 'string' ? slug.trim() : '';
  if (!cleanSlug || !/^[a-z0-9-]+$/i.test(cleanSlug)) {
    sharedStory.value = null;
    sharedStoryError.value = '';
    return;
  }

  sharedStoryLoading.value = true;
  sharedStoryError.value = '';

  try {
    const { data } = await axios.get(`/api/news/${encodeURIComponent(cleanSlug)}`);
    sharedStory.value = data?.data || null;
  } catch {
    sharedStory.value = null;
    sharedStoryError.value = 'That shared story could not be found—it may have been removed.';
  } finally {
    sharedStoryLoading.value = false;
  }
}

function clearSharedStory() {
  sharedStory.value = null;
  sharedStoryError.value = '';
  if (route.query.story) {
    const nextQuery = { ...route.query };
    delete nextQuery.story;
    router.replace({ query: nextQuery });
  }
}

function openDigestSpotlight(digest) {
  sharedStory.value = digest;
  sharedStoryError.value = '';
  router.replace({ query: { ...route.query, story: digest.slug } });
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function setCategory(cat) {
  selectedCategory.value = cat;
  page.value = 1;
}

function setSourceType(src) {
  selectedSourceType.value = src;
  page.value = 1;
}

function setSort(nextSort) {
  sortBy.value = nextSort;
  page.value = 1;
}

function applyTagSearch(tag) {
  searchInput.value = tag;
  debouncedSearch.value = tag;
  page.value = 1;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function goToPage(nextPage) {
  if (nextPage < 1 || nextPage > meta.value.last_page) return;
  page.value = nextPage;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

function resetAllFilters() {
  selectedCategory.value = '';
  selectedSourceType.value = '';
  sortBy.value = 'latest';
  searchInput.value = '';
  debouncedSearch.value = '';
  page.value = 1;
  toggleSavedFilter(false);
}

// Debounced search (300ms)
watch(searchInput, (val) => {
  if (searchTimer) clearTimeout(searchTimer);
  searchTimer = setTimeout(() => {
    debouncedSearch.value = val.trim();
    page.value = 1;
  }, 300);
});

watch(
  [selectedCategory, selectedSourceType, sortBy, debouncedSearch, page, showSavedOnly],
  () => {
    fetchNews();
  }
);

// Re-query if user unsaves items while viewing Saved Reading List
watch(
  () => savedIds.value.length,
  () => {
    if (showSavedOnly.value) {
      fetchNews();
    }
  }
);

watch(
  () => route.query.story,
  (slug) => {
    if (slug) {
      fetchSharedStory(String(slug));
    } else {
      sharedStory.value = null;
      sharedStoryError.value = '';
    }
  },
  { immediate: true }
);

onMounted(() => {
  fetchNews();
});

onBeforeUnmount(() => {
  if (searchTimer) clearTimeout(searchTimer);
  if (feedAbortController) feedAbortController.abort();
});
</script>
