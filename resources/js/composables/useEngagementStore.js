import { computed, ref } from 'vue';
import axios from 'axios';

const LIKED_KEY = 'hkai_liked_ids';
const SAVED_KEY = 'hkai_saved_ids';
const VIEWED_KEY = 'hkai_viewed_ids';

function readIdArray(storage, key) {
  try {
    const raw = storage.getItem(key);
    if (!raw) return [];
    const parsed = JSON.parse(raw);
    if (!Array.isArray(parsed)) return [];
    return [...new Set(parsed.map((v) => Number(v)).filter((n) => Number.isInteger(n) && n > 0))];
  } catch {
    return [];
  }
}

function writeIdArray(storage, key, ids) {
  try {
    storage.setItem(key, JSON.stringify(ids));
  } catch {
    // Ignore quota / privacy mode restrictions
  }
}

const likedIds = ref(typeof window !== 'undefined' ? readIdArray(localStorage, LIKED_KEY) : []);
const savedIds = ref(typeof window !== 'undefined' ? readIdArray(localStorage, SAVED_KEY) : []);
const viewedIds = ref(typeof window !== 'undefined' ? readIdArray(sessionStorage, VIEWED_KEY) : []);
const showSavedOnly = ref(false);

const toastMessage = ref('');
let toastTimer = null;

function notify(message) {
  toastMessage.value = message;
  if (toastTimer) clearTimeout(toastTimer);
  toastTimer = setTimeout(() => {
    toastMessage.value = '';
  }, 2400);
}

const inflightLikes = new Set();
const inflightViews = new Set();

export function useEngagementStore() {
  const savedCount = computed(() => savedIds.value.length);

  const isLiked = (id) => likedIds.value.includes(Number(id));
  const isSaved = (id) => savedIds.value.includes(Number(id));

  const toggleSavedFilter = (forceValue) => {
    if (typeof forceValue === 'boolean') {
      showSavedOnly.value = forceValue;
    } else {
      showSavedOnly.value = !showSavedOnly.value;
    }
  };

  const toggleSave = (item) => {
    const id = Number(item.id);
    if (isSaved(id)) {
      savedIds.value = savedIds.value.filter((x) => x !== id);
      notify('Removed from your saved reading list');
    } else {
      savedIds.value = [id, ...savedIds.value];
      notify('Saved to your reading list');
    }
    writeIdArray(localStorage, SAVED_KEY, savedIds.value);
  };

  const toggleLike = async (item) => {
    const id = Number(item.id);
    if (inflightLikes.has(id)) return;
    inflightLikes.add(id);

    const currentlyLiked = isLiked(id);
    const action = currentlyLiked ? 'unlike' : 'like';
    const prevLikesCount = Number(item.likes_count) || 0;

    // Optimistic UI update
    if (currentlyLiked) {
      likedIds.value = likedIds.value.filter((x) => x !== id);
      item.likes_count = Math.max(0, prevLikesCount - 1);
    } else {
      likedIds.value = [id, ...likedIds.value];
      item.likes_count = prevLikesCount + 1;
    }
    writeIdArray(localStorage, LIKED_KEY, likedIds.value);

    try {
      const { data } = await axios.post(`/api/news/${id}/like`, { action });
      if (typeof data?.likes_count === 'number') {
        item.likes_count = data.likes_count;
      }
    } catch {
      // Roll back optimistic state on error
      if (currentlyLiked) {
        likedIds.value = [id, ...likedIds.value];
      } else {
        likedIds.value = likedIds.value.filter((x) => x !== id);
      }
      item.likes_count = prevLikesCount;
      writeIdArray(localStorage, LIKED_KEY, likedIds.value);
      notify('Could not update like right now. Please try again.');
    } finally {
      inflightLikes.delete(id);
    }
  };

  const recordViewOnce = async (item) => {
    const id = Number(item?.id);
    if (!id || viewedIds.value.includes(id) || inflightViews.has(id)) return;

    inflightViews.add(id);
    viewedIds.value = [...viewedIds.value, id];
    writeIdArray(sessionStorage, VIEWED_KEY, viewedIds.value);

    try {
      const { data } = await axios.post(`/api/news/${id}/view`);
      if (typeof data?.views_count === 'number') {
        item.views_count = data.views_count;
      }
    } catch {
      // Non-critical telemetry; fail silently
    } finally {
      inflightViews.delete(id);
    }
  };

  const shareStory = async (item, preferSimpleTitle = false) => {
    const shareUrl = `${window.location.origin}/?story=${encodeURIComponent(item.slug)}`;
    const shareTitle = preferSimpleTitle ? item.simple_title : item.title;

    // Try modern clipboard first for crisp desktop UX
    if (navigator.clipboard?.writeText) {
      try {
        await navigator.clipboard.writeText(shareUrl);
        notify('Story link copied to clipboard');
        return true;
      } catch {
        // Fall through to Web Share API / legacy fallback
      }
    }

    // Mobile Web Share API fallback
    if (navigator.share) {
      try {
        await navigator.share({
          title: `${shareTitle} — HK.AI`,
          text: item.why_it_matters,
          url: shareUrl,
        });
        return true;
      } catch {
        // User cancelled or unsupported
      }
    }

    // Legacy textarea fallback
    try {
      const textarea = document.createElement('textarea');
      textarea.value = shareUrl;
      textarea.setAttribute('readonly', '');
      textarea.style.position = 'fixed';
      textarea.style.opacity = '0';
      document.body.appendChild(textarea);
      textarea.select();
      document.execCommand('copy');
      document.body.removeChild(textarea);
      notify('Story link copied to clipboard');
      return true;
    } catch {
      notify('Could not copy link automatically');
      return false;
    }
  };

  return {
    likedIds,
    savedIds,
    viewedIds,
    savedCount,
    showSavedOnly,
    toastMessage,
    notify,
    isLiked,
    isSaved,
    toggleSavedFilter,
    toggleSave,
    toggleLike,
    recordViewOnce,
    shareStory,
  };
}
