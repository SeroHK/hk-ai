<template>
  <main class="mx-auto max-w-xl px-4 py-8 sm:px-6 sm:py-12">
    <!-- Back Navigation -->
    <div class="mb-6">
      <RouterLink
        to="/"
        class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:border-indigo-300 hover:text-indigo-600 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:border-indigo-500/50 dark:hover:text-indigo-400"
      >
        <ArrowLeft class="h-3.5 w-3.5" />
        <span>Back to AI News</span>
      </RouterLink>
    </div>

    <!-- Creator Bio Card -->
    <section
      class="mb-8 rounded-3xl border border-slate-200/90 bg-white p-6 text-center shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-8"
    >
      <div class="mx-auto mb-4 h-24 w-24 overflow-hidden rounded-full ring-4 ring-indigo-500/20">
        <img
          v-if="!avatarFailed"
          src="https://github.com/SeroHK.png"
          alt="Heddy Kurniawan"
          class="h-full w-full object-cover"
          referrerpolicy="no-referrer"
          @error="avatarFailed = true"
        />
        <div
          v-else
          class="flex h-full w-full items-center justify-center bg-indigo-600 text-2xl font-extrabold text-white"
        >
          HK
        </div>
      </div>

      <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-white">
        Heddy Kurniawan
      </h1>
      <p class="mt-1 text-xs font-semibold text-indigo-600 dark:text-indigo-400 sm:text-sm">
        Computer Science — Interactive Multimedia Student &amp; Full-Stack Developer
      </p>

      <p class="mt-4 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
        I built <strong class="font-bold text-slate-900 dark:text-white">HK.AI</strong>
        (<span class="font-medium">hkai.news</span>) so anyone can keep up with AI across
        <span class="font-medium">gaming, podcasts, official labs, and dev tools</span> without
        wading through hype or dense acronyms. Your support helps cover API summarization, hosting,
        and late-night coffee!
      </p>
    </section>

    <!-- Loading Skeleton -->
    <section v-if="loading" class="space-y-4">
      <div
        v-for="n in 4"
        :key="n"
        class="h-20 animate-pulse rounded-2xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900"
      />
    </section>

    <!-- Error State -->
    <section
      v-else-if="errorMessage"
      class="rounded-2xl border border-rose-200 bg-rose-50/70 p-6 text-center dark:border-rose-500/30 dark:bg-rose-500/10"
    >
      <AlertCircle class="mx-auto mb-2 h-7 w-7 text-rose-500" />
      <p class="text-sm font-semibold text-rose-800 dark:text-rose-200">{{ errorMessage }}</p>
      <button
        type="button"
        class="mt-4 inline-flex items-center gap-1.5 rounded-full bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700"
        @click="fetchSupportLinks"
      >
        <RotateCcw class="h-3.5 w-3.5" />
        <span>Retry</span>
      </button>
    </section>

    <!-- Dynamic Linktree-Style Sections -->
    <div v-else class="space-y-8">
      <!-- 1. Direct Support -->
      <section v-if="sections.direct_support.length">
        <div class="mb-3 flex items-center gap-2">
          <Heart class="h-4 w-4 fill-current text-rose-500" />
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
            Direct Support
          </h2>
        </div>

        <div class="space-y-3">
          <a
            v-for="link in sections.direct_support"
            :key="link.id"
            :href="safeExternalUrl(link.url)"
            target="_blank"
            rel="noopener noreferrer"
            class="group flex items-center justify-between gap-4 rounded-2xl border p-4 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md"
            :class="
              link.is_highlighted
                ? 'border-rose-300 bg-gradient-to-r from-rose-50 via-white to-indigo-50/60 ring-1 ring-rose-500/20 dark:border-rose-500/40 dark:from-rose-950/35 dark:via-slate-900 dark:to-indigo-950/30'
                : 'border-slate-200/90 bg-white hover:border-indigo-300 dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/50'
            "
          >
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-bold text-slate-900 dark:text-white">
                  {{ link.title }}
                </span>
                <span
                  v-if="link.badge_text"
                  class="rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide"
                  :class="
                    link.is_highlighted
                      ? 'bg-rose-500 text-white'
                      : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300'
                  "
                >
                  {{ link.badge_text }}
                </span>
              </div>
              <p v-if="link.subtitle" class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
                {{ link.subtitle }}
              </p>
            </div>
            <ArrowUpRight
              class="h-4 w-4 shrink-0 text-slate-400 transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-indigo-600 dark:group-hover:text-indigo-400"
            />
          </a>
        </div>
      </section>

      <!-- 2. Tools & Affiliate Links -->
      <section v-if="sections.affiliate_tools.length">
        <div class="mb-1.5 flex items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <Wrench class="h-4 w-4 text-indigo-500" />
            <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
              Tools &amp; Affiliate Links
            </h2>
          </div>
          <span class="text-[11px] text-slate-400 dark:text-slate-500">
            Transparent disclosure
          </span>
        </div>
        <p class="mb-3 text-xs text-slate-500 dark:text-slate-400">
          Tools and gear I genuinely use to build HK.AI. Some links below are affiliate links that help support the site at no extra cost to you.
        </p>

        <div class="space-y-3">
          <a
            v-for="link in sections.affiliate_tools"
            :key="link.id"
            :href="safeExternalUrl(link.url)"
            target="_blank"
            :rel="link.is_affiliate ? 'noopener noreferrer sponsored' : 'noopener noreferrer'"
            class="group flex items-center justify-between gap-4 rounded-2xl border border-slate-200/90 bg-white p-4 shadow-sm transition-all hover:-translate-y-0.5 hover:border-indigo-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-indigo-500/50"
          >
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-bold text-slate-900 dark:text-white">
                  {{ link.title }}
                </span>
                <span
                  v-if="link.badge_text"
                  class="rounded-full bg-indigo-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300"
                >
                  {{ link.badge_text }}
                </span>
                <span
                  v-if="link.is_affiliate"
                  class="rounded-md border border-amber-200 bg-amber-50 px-1.5 py-0.5 text-[10px] font-semibold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
                >
                  Affiliate link
                </span>
              </div>
              <p v-if="link.subtitle" class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
                {{ link.subtitle }}
              </p>
            </div>
            <ArrowUpRight
              class="h-4 w-4 shrink-0 text-slate-400 transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-indigo-600 dark:group-hover:text-indigo-400"
            />
          </a>
        </div>
      </section>

      <!-- 3. Socials -->
      <section v-if="sections.socials.length">
        <div class="mb-3 flex items-center gap-2">
          <Globe class="h-4 w-4 text-emerald-500" />
          <h2 class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
            Socials &amp; Code
          </h2>
        </div>

        <div class="space-y-3">
          <a
            v-for="link in sections.socials"
            :key="link.id"
            :href="safeExternalUrl(link.url)"
            target="_blank"
            rel="noopener noreferrer"
            class="group flex items-center justify-between gap-4 rounded-2xl border border-slate-200/90 bg-white p-4 shadow-sm transition-all hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-emerald-500/50"
          >
            <div class="min-w-0">
              <div class="flex flex-wrap items-center gap-2">
                <span class="text-sm font-bold text-slate-900 dark:text-white">
                  {{ link.title }}
                </span>
                <span
                  v-if="link.badge_text"
                  class="rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300"
                >
                  {{ link.badge_text }}
                </span>
              </div>
              <p v-if="link.subtitle" class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-400">
                {{ link.subtitle }}
              </p>
            </div>
            <ArrowUpRight
              class="h-4 w-4 shrink-0 text-slate-400 transition-transform group-hover:-translate-y-0.5 group-hover:translate-x-0.5 group-hover:text-emerald-600 dark:group-hover:text-emerald-400"
            />
          </a>
        </div>
      </section>
    </div>
  </main>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import axios from 'axios';
import {
  AlertCircle,
  ArrowLeft,
  ArrowUpRight,
  Globe,
  Heart,
  RotateCcw,
  Wrench,
} from 'lucide-vue-next';
import { safeExternalUrl } from '../utils/formatters';

const avatarFailed = ref(false);
const loading = ref(true);
const errorMessage = ref('');
const sections = ref({
  direct_support: [],
  affiliate_tools: [],
  socials: [],
});

async function fetchSupportLinks() {
  loading.value = true;
  errorMessage.value = '';

  try {
    const { data } = await axios.get('/api/support-links');
    const payload = data?.data || {};
    sections.value = {
      direct_support: Array.isArray(payload.direct_support) ? payload.direct_support : [],
      affiliate_tools: Array.isArray(payload.affiliate_tools) ? payload.affiliate_tools : [],
      socials: Array.isArray(payload.socials) ? payload.socials : [],
    };
  } catch {
    errorMessage.value = 'Unable to load support links right now. Please try again.';
  } finally {
    loading.value = false;
  }
}

onMounted(fetchSupportLinks);
</script>
