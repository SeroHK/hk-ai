<template>
  <section class="mb-7" aria-label="Support HK.AI">
    <!-- Mode A: Ad-Free Launch Banner (VITE_ENABLE_ADS !== 'true') -->
    <div
      v-if="!adsEnabled"
      class="flex flex-col items-start justify-between gap-4 rounded-2xl border border-indigo-200/80 bg-gradient-to-r from-indigo-50/90 via-white to-rose-50/70 px-5 py-4 shadow-sm dark:border-indigo-500/25 dark:from-indigo-950/40 dark:via-slate-900 dark:to-rose-950/30 sm:flex-row sm:items-center"
    >
      <div class="flex items-start gap-3 sm:items-center">
        <span
          class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400"
        >
          <Heart class="h-5 w-5 fill-current" />
        </span>
        <div>
          <p class="text-sm font-bold text-slate-900 dark:text-white">
            Enjoying jargon-free AI news?
          </p>
          <p class="text-xs text-slate-600 dark:text-slate-400">
            HK.AI is an independent project by Heddy Kurniawan—ad-free at launch and powered by community support.
          </p>
        </div>
      </div>

      <RouterLink
        to="/support"
        class="inline-flex shrink-0 items-center gap-1.5 rounded-full bg-indigo-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition-all hover:bg-indigo-700 hover:shadow dark:bg-indigo-500 dark:hover:bg-indigo-400"
      >
        <span>Support HK.AI</span>
        <ArrowRight class="h-3.5 w-3.5" />
      </RouterLink>
    </div>

    <!-- Mode B: Feature-Flagged Native Sponsor Slot (VITE_ENABLE_ADS === 'true') -->
    <div v-else class="grid gap-4 lg:grid-cols-3">
      <!-- 2/3 Fixed-Height Sponsored Frame (Zero Layout Shift) -->
      <div
        class="flex min-h-[130px] flex-col justify-between rounded-2xl border border-slate-200/90 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 lg:col-span-2"
      >
        <div class="flex items-center justify-between gap-2">
          <span
            class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:bg-slate-800 dark:text-slate-400"
          >
            <Megaphone class="h-3 w-3" />
            Sponsored
          </span>
          <span class="text-[11px] text-slate-400 dark:text-slate-500">
            Ethical, privacy-first partner slot
          </span>
        </div>

        <div class="my-2 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
          <div>
            <p class="text-sm font-bold text-slate-900 dark:text-white">
              Reach developers, gamers, and everyday AI readers on HK.AI
            </p>
            <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">
              Clean native placements with zero trackers or popups—reserved for useful developer &amp; AI tools.
            </p>
          </div>

          <RouterLink
            to="/support"
            class="inline-flex shrink-0 items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2 text-xs font-semibold text-slate-700 transition-colors hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
          >
            <span>Learn more</span>
            <ArrowRight class="h-3.5 w-3.5" />
          </RouterLink>
        </div>
      </div>

      <!-- 1/3 Support Me Card -->
      <RouterLink
        to="/support"
        class="group flex min-h-[130px] flex-col justify-between rounded-2xl border border-rose-200/80 bg-gradient-to-br from-rose-50 via-white to-indigo-50/70 p-5 shadow-sm transition-all hover:-translate-y-0.5 hover:shadow-md dark:border-rose-500/30 dark:from-rose-950/30 dark:via-slate-900 dark:to-indigo-950/30 lg:col-span-1"
      >
        <div class="flex items-center justify-between">
          <span
            class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-rose-100 text-rose-600 dark:bg-rose-500/20 dark:text-rose-400"
          >
            <Heart class="h-4 w-4 fill-current" />
          </span>
          <ArrowRight
            class="h-4 w-4 text-rose-500 transition-transform group-hover:translate-x-1"
          />
        </div>
        <div>
          <p class="text-sm font-bold text-slate-900 dark:text-white">Support Me &rarr;</p>
          <p class="mt-0.5 text-xs text-slate-600 dark:text-slate-400">
            Help keep daily AI summaries fast, independent, and jargon-free.
          </p>
        </div>
      </RouterLink>
    </div>
  </section>
</template>

<script setup>
import { ArrowRight, Heart, Megaphone } from 'lucide-vue-next';

const adsEnabled = import.meta.env.VITE_ENABLE_ADS === 'true';
</script>
