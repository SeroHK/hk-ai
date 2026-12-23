<template>
  <header
    class="sticky top-0 z-40 border-b border-slate-200/80 bg-white/85 backdrop-blur-md transition-colors dark:border-slate-800/80 dark:bg-slate-950/85"
  >
    <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
      <!-- Brand Wordmark + Live Status Pill -->
      <div class="flex items-center gap-3">
        <RouterLink
          to="/"
          class="group inline-flex items-center gap-1.5 text-xl font-extrabold tracking-tight text-slate-900 dark:text-white"
          @click="handleLogoClick"
        >
          <span
            class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-600 text-xs font-black text-white shadow-sm transition-transform group-hover:scale-105 dark:bg-indigo-500"
          >
            HK
          </span>
          <span>
            HK<span class="text-indigo-600 dark:text-indigo-400">.AI</span>
          </span>
        </RouterLink>

        <span
          class="hidden items-center gap-1.5 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300 md:inline-flex"
        >
          <span class="relative flex h-2 w-2">
            <span
              class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"
            />
            <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500" />
          </span>
          Daily AI Feed
        </span>
      </div>

      <!-- Centerpiece Reading Mode Pill Switch -->
      <div
        class="order-3 flex w-full justify-center sm:order-2 sm:w-auto"
        role="group"
        aria-label="Reading mode switch"
      >
        <div
          class="inline-flex items-center rounded-full border border-slate-200 bg-slate-100/90 p-1 shadow-inner dark:border-slate-800 dark:bg-slate-900"
        >
          <button
            type="button"
            :aria-pressed="!isSimpleMode"
            class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition-all duration-200 sm:text-sm"
            :class="
              !isSimpleMode
                ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-800 dark:text-white'
                : 'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-slate-200'
            "
            @click="setSimpleMode(false)"
          >
            <Cpu class="h-3.5 w-3.5" />
            <span>Technical</span>
          </button>

          <button
            type="button"
            :aria-pressed="isSimpleMode"
            class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition-all duration-200 sm:text-sm"
            :class="
              isSimpleMode
                ? 'bg-indigo-600 text-white shadow-sm shadow-indigo-500/30 dark:bg-indigo-500'
                : 'text-slate-600 hover:text-indigo-600 dark:text-slate-400 dark:hover:text-indigo-300'
            "
            @click="setSimpleMode(true)"
          >
            <Sparkles class="h-3.5 w-3.5" />
            <span>Simple Mode</span>
          </button>
        </div>
      </div>

      <!-- Right Controls: Saved, Support Me, Theme -->
      <div class="order-2 flex items-center gap-2 sm:order-3">
        <!-- Saved Reading List Toggle -->
        <button
          type="button"
          class="relative inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors sm:text-sm"
          :class="
            showSavedOnly && route.path === '/'
              ? 'border-indigo-600 bg-indigo-50 text-indigo-700 dark:border-indigo-400 dark:bg-indigo-500/20 dark:text-indigo-200'
              : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800'
          "
          :aria-pressed="showSavedOnly"
          title="View saved stories"
          @click="handleSavedClick"
        >
          <Bookmark
            class="h-4 w-4"
            :class="showSavedOnly && route.path === '/' ? 'fill-current' : ''"
          />
          <span class="hidden md:inline">Saved</span>
          <span
            v-if="savedCount > 0"
            class="inline-flex min-w-[1.25rem] items-center justify-center rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white dark:bg-indigo-500"
          >
            {{ savedCount }}
          </span>
        </button>

        <!-- Support Me Pill Button -->
        <RouterLink
          to="/support"
          class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-semibold transition-all sm:text-sm"
          :class="
            route.path === '/support'
              ? 'border-rose-500 bg-rose-500 text-white shadow-sm'
              : 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20'
          "
        >
          <Heart class="h-3.5 w-3.5 fill-current" />
          <span>Support Me</span>
        </RouterLink>

        <!-- Dark/Light Theme Toggle -->
        <button
          type="button"
          class="inline-flex h-9 w-9 items-center justify-center rounded-full border border-slate-200 bg-white text-slate-700 transition-colors hover:bg-slate-100 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
          :aria-label="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
          :title="isDark ? 'Switch to light mode' : 'Switch to dark mode'"
          @click="toggleTheme"
        >
          <Sun v-if="isDark" class="h-4 w-4 text-amber-400" />
          <Moon v-else class="h-4 w-4 text-slate-600" />
        </button>
      </div>
    </div>
  </header>
</template>

<script setup>
import { useRoute, useRouter } from 'vue-router';
import { Bookmark, Cpu, Heart, Moon, Sparkles, Sun } from 'lucide-vue-next';
import { useReadingMode } from '../composables/useReadingMode';
import { useEngagementStore } from '../composables/useEngagementStore';
import { useTheme } from '../composables/useTheme';

const route = useRoute();
const router = useRouter();
const { isSimpleMode, setSimpleMode } = useReadingMode();
const { savedCount, showSavedOnly, toggleSavedFilter } = useEngagementStore();
const { isDark, toggleTheme } = useTheme();

function handleLogoClick() {
  if (showSavedOnly.value) {
    toggleSavedFilter(false);
  }
}

function handleSavedClick() {
  if (route.path !== '/') {
    toggleSavedFilter(true);
    router.push('/');
  } else {
    toggleSavedFilter();
  }
}
</script>
