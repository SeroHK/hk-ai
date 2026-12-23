/**
 * Format integer counters into compact editorial strings (e.g., 1240 -> "1.2k").
 */
export function formatCount(value) {
  const num = Number(value) || 0;
  if (num < 1000) return String(num);
  if (num < 1_000_000) {
    const formatted = (num / 1000).toFixed(num >= 10_000 ? 0 : 1);
    return `${formatted.replace(/\.0$/, '')}k`;
  }
  const formatted = (num / 1_000_000).toFixed(1);
  return `${formatted.replace(/\.0$/, '')}M`;
}

/**
 * Client-side defense-in-depth URL guard: only permit http:// or https:// links.
 */
export function safeExternalUrl(url) {
  if (typeof url !== 'string' || !url.trim()) return '#';
  try {
    const parsed = new URL(url.trim());
    if (parsed.protocol === 'http:' || parsed.protocol === 'https:') {
      return parsed.href;
    }
  } catch {
    return '#';
  }
  return '#';
}

export const SOURCE_TYPE_META = {
  official: {
    label: 'Official Lab',
    shortLabel: 'Official',
    badgeClass:
      'bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-500/15 dark:text-indigo-300 dark:ring-indigo-400/30',
  },
  gaming: {
    label: 'Gaming & Interactive',
    shortLabel: 'Gaming',
    badgeClass:
      'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-400/30',
  },
  podcast: {
    label: 'Podcast',
    shortLabel: 'Podcasts',
    badgeClass:
      'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-500/15 dark:text-amber-300 dark:ring-amber-400/30',
  },
  industry: {
    label: 'Industry Press',
    shortLabel: 'Industry',
    badgeClass:
      'bg-sky-50 text-sky-700 ring-sky-600/20 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-sky-400/30',
  },
};

export function getSourceTypeMeta(type) {
  return (
    SOURCE_TYPE_META[type] || {
      label: 'AI News',
      shortLabel: 'News',
      badgeClass:
        'bg-slate-100 text-slate-700 ring-slate-600/15 dark:bg-slate-800 dark:text-slate-300 dark:ring-slate-600/30',
    }
  );
}
