<template>
  <article
    ref="cardEl"
    class="group flex h-full flex-col justify-between rounded-2xl border bg-white p-5 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md dark:bg-slate-900"
    :class="
      highlighted
        ? 'border-indigo-500 ring-2 ring-indigo-500/25 dark:border-indigo-400 dark:ring-indigo-400/25'
        : 'border-slate-200/90 hover:border-slate-300 dark:border-slate-800 dark:hover:border-slate-700'
    "
  >
    <div>
      <!-- Top Meta Row: Source Badge, Category, Timestamp -->
      <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex flex-wrap items-center gap-1.5">
          <span
            class="inline-flex items-center rounded-full px-2.5 py-0.5 font-semibold ring-1 ring-inset"
            :class="sourceMeta.badgeClass"
          >
            {{ item.source_name }}
          </span>
          <span
            class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300"
          >
            {{ item.category }}
          </span>
        </div>

        <time
          :datetime="item.published_at"
          class="text-[11px] font-medium text-slate-500 dark:text-slate-400"
        >
          {{ item.published_human || 'Today' }}
        </time>
      </div>

      <!-- Optional Thumbnail -->
      <div
        v-if="safeThumb"
        class="mb-4 overflow-hidden rounded-xl border border-slate-100 bg-slate-100 dark:border-slate-800 dark:bg-slate-800"
      >
        <img
          :src="safeThumb"
          :alt="displayTitle"
          loading="lazy"
          referrerpolicy="no-referrer"
          class="h-40 w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
          @error="thumbFailed = true"
        />
      </div>

      <!-- Smooth Cross-Fading Headline & Summary -->
      <Transition name="mode-fade" mode="out-in">
        <div :key="isSimpleMode ? 'simple' : 'technical'">
          <div class="mb-1.5 flex items-center gap-1.5">
            <span
              v-if="isSimpleMode"
              class="inline-flex items-center gap-1 rounded-md bg-indigo-50 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300"
            >
              <Sparkles class="h-3 w-3" />
              Plain English
            </span>
            <span
              v-if="item.is_featured"
              class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-amber-700 dark:bg-amber-500/15 dark:text-amber-300"
            >
              Top Pick
            </span>
          </div>

          <h3 class="text-base font-bold leading-snug tracking-tight text-slate-900 dark:text-white sm:text-lg">
            <a
              :href="safeUrl"
              target="_blank"
              rel="noopener noreferrer"
              class="hover:text-indigo-600 dark:hover:text-indigo-400"
              @click="handleOpenOriginal"
            >
              {{ displayTitle }}
            </a>
          </h3>

          <p class="mt-2.5 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
            {{ displaySummary }}
          </p>
        </div>
      </Transition>

      <!-- Practical Takeaway Callout -->
      <div
        class="mt-4 rounded-xl border border-slate-200/70 bg-slate-50/90 px-3.5 py-2.5 text-xs leading-relaxed text-slate-700 dark:border-slate-800 dark:bg-slate-800/60 dark:text-slate-300"
      >
        <span class="mr-1 inline-flex items-center gap-1 font-bold text-indigo-600 dark:text-indigo-400">
          <Lightbulb class="h-3.5 w-3.5" />
          Why it matters:
        </span>
        <span>{{ item.why_it_matters }}</span>
      </div>

      <!-- Interactive Tags -->
      <div v-if="item.tags?.length" class="mt-3.5 flex flex-wrap gap-1.5">
        <button
          v-for="tag in item.tags"
          :key="tag"
          type="button"
          class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-medium text-slate-600 transition-colors hover:bg-indigo-50 hover:text-indigo-700 dark:bg-slate-800/90 dark:text-slate-400 dark:hover:bg-indigo-500/20 dark:hover:text-indigo-300"
          @click="$emit('tag-click', tag)"
        >
          #{{ tag }}
        </button>
      </div>
    </div>

    <!-- Card Stats & Action Footer -->
    <div
      class="mt-5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3.5 dark:border-slate-800"
    >
      <div class="flex items-center gap-1.5">
        <!-- Views -->
        <span
          class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-medium text-slate-500 dark:text-slate-400"
          :title="`${item.views_count} views`"
        >
          <Eye class="h-3.5 w-3.5" />
          <span>{{ formatCount(item.views_count) }}</span>
        </span>

        <!-- Like Button -->
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold transition-colors"
          :class="
            liked
              ? 'bg-rose-50 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400'
              : 'text-slate-500 hover:bg-slate-100 hover:text-rose-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-rose-400'
          "
          :aria-pressed="liked"
          :title="liked ? 'Unlike story' : 'Like story'"
          @click="handleLike"
        >
          <Heart
            class="h-3.5 w-3.5 transition-transform"
            :class="[liked ? 'fill-current' : '', popping ? 'animate-heart-pop' : '']"
          />
          <span>{{ formatCount(item.likes_count) }}</span>
        </button>

        <!-- Save Bookmark Button -->
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold transition-colors"
          :class="
            saved
              ? 'bg-indigo-50 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-400'
              : 'text-slate-500 hover:bg-slate-100 hover:text-indigo-600 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-indigo-400'
          "
          :aria-pressed="saved"
          :title="saved ? 'Remove from saved' : 'Save for later'"
          @click="toggleSave(item)"
        >
          <Bookmark class="h-3.5 w-3.5" :class="saved ? 'fill-current' : ''" />
        </button>

        <!-- Share / Copy Link Button -->
        <button
          type="button"
          class="inline-flex items-center gap-1 rounded-lg px-2 py-1 text-xs font-semibold transition-all duration-200"
          :class="
            copied
              ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300'
              : 'text-slate-500 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white'
          "
          :title="copied ? 'Copied link!' : 'Copy direct link to this story'"
          @click="handleShare"
        >
          <Check v-if="copied" class="h-3.5 w-3.5" />
          <Share2 v-else class="h-3.5 w-3.5" />
          <span v-if="copied">Copied!</span>
        </button>
      </div>

      <!-- Read Original CTA -->
      <a
        :href="safeUrl"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center gap-1 rounded-lg px-2.5 py-1 text-xs font-semibold text-indigo-600 transition-colors hover:bg-indigo-50 dark:text-indigo-400 dark:hover:bg-indigo-500/15"
        @click="handleOpenOriginal"
      >
        <span>Read original</span>
        <ArrowUpRight class="h-3.5 w-3.5" />
      </a>
    </div>
  </article>
</template>

<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import {
  ArrowUpRight,
  Bookmark,
  Check,
  Eye,
  Heart,
  Lightbulb,
  Share2,
  Sparkles,
} from 'lucide-vue-next';
import { useReadingMode } from '../composables/useReadingMode';
import { useEngagementStore } from '../composables/useEngagementStore';
import { formatCount, getSourceTypeMeta, safeExternalUrl } from '../utils/formatters';

const props = defineProps({
  item: {
    type: Object,
    required: true,
  },
  highlighted: {
    type: Boolean,
    default: false,
  },
});

defineEmits(['tag-click']);

const { isSimpleMode } = useReadingMode();
const { isLiked, isSaved, toggleLike, toggleSave, recordViewOnce, shareStory } =
  useEngagementStore();

const cardEl = ref(null);
const thumbFailed = ref(false);
const copied = ref(false);
const popping = ref(false);

let copyTimer = null;
let popTimer = null;
let observer = null;

const liked = computed(() => isLiked(props.item.id));
const saved = computed(() => isSaved(props.item.id));
const sourceMeta = computed(() => getSourceTypeMeta(props.item.source_type));
const safeUrl = computed(() => safeExternalUrl(props.item.source_url));
const safeThumb = computed(() => {
  if (thumbFailed.value || !props.item.thumbnail_url) return null;
  const url = safeExternalUrl(props.item.thumbnail_url);
  return url === '#' ? null : url;
});

const displayTitle = computed(() =>
  isSimpleMode.value ? props.item.simple_title || props.item.title : props.item.title
);

const displaySummary = computed(() =>
  isSimpleMode.value
    ? props.item.simple_summary || props.item.standard_summary
    : props.item.standard_summary
);

function handleLike() {
  popping.value = true;
  if (popTimer) clearTimeout(popTimer);
  popTimer = setTimeout(() => {
    popping.value = false;
  }, 280);
  toggleLike(props.item);
}

function handleOpenOriginal() {
  recordViewOnce(props.item);
}

async function handleShare() {
  const ok = await shareStory(props.item, isSimpleMode.value);
  if (ok) {
    copied.value = true;
    if (copyTimer) clearTimeout(copyTimer);
    copyTimer = setTimeout(() => {
      copied.value = false;
    }, 2000);
  }
}

onMounted(() => {
  if (typeof IntersectionObserver === 'undefined' || !cardEl.value) return;

  observer = new IntersectionObserver(
    (entries) => {
      for (const entry of entries) {
        if (entry.isIntersecting) {
          recordViewOnce(props.item);
          observer?.disconnect();
          observer = null;
          break;
        }
      }
    },
    { threshold: 0.55 }
  );

  observer.observe(cardEl.value);
});

onBeforeUnmount(() => {
  observer?.disconnect();
  if (copyTimer) clearTimeout(copyTimer);
  if (popTimer) clearTimeout(popTimer);
});
</script>
