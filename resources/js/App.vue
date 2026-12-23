<template>
  <div class="flex min-h-screen flex-col">
    <Navbar />

    <div class="flex-1">
      <RouterView />
    </div>

    <!-- Global Toast Notification -->
    <Transition name="toast-slide">
      <div
        v-if="toastMessage"
        role="status"
        aria-live="polite"
        class="fixed bottom-6 left-1/2 z-50 -translate-x-1/2 rounded-full border border-slate-700 bg-slate-900 px-4 py-2 text-xs font-semibold text-white shadow-lg dark:border-slate-700 dark:bg-slate-800"
      >
        {{ toastMessage }}
      </div>
    </Transition>

    <!-- Footer -->
    <footer
      class="mt-16 border-t border-slate-200/80 bg-white/70 py-8 text-sm text-slate-600 dark:border-slate-800/80 dark:bg-slate-950/70 dark:text-slate-400"
    >
      <div class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-4 sm:flex-row sm:px-6 lg:px-8">
        <div class="flex flex-col items-center gap-1 sm:items-start">
          <p class="font-bold text-slate-900 dark:text-white">
            HK<span class="text-indigo-600 dark:text-indigo-400">.AI</span>
            <span class="ml-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">
              hkai.news — Daily AI news, without the buzzwords.
            </span>
          </p>
          <p class="text-xs text-slate-500 dark:text-slate-400">
            Crafted by Heddy Kurniawan (HK)
          </p>
        </div>

        <div class="flex items-center gap-5 text-xs font-semibold">
          <RouterLink
            to="/"
            class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400"
          >
            News Feed
          </RouterLink>
          <RouterLink
            to="/support"
            class="transition-colors hover:text-rose-600 dark:hover:text-rose-400"
          >
            Support Me
          </RouterLink>
          <a
            href="https://github.com/SeroHK/hk-ai"
            target="_blank"
            rel="noopener noreferrer"
            class="transition-colors hover:text-indigo-600 dark:hover:text-indigo-400"
          >
            GitHub
          </a>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import Navbar from './components/Navbar.vue';
import { useEngagementStore } from './composables/useEngagementStore';

const { toastMessage } = useEngagementStore();
</script>
