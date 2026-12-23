import { ref, watch } from 'vue';

const STORAGE_KEY = 'hkai_simple_mode';

function readInitialMode() {
  if (typeof window === 'undefined') return false;
  try {
    return localStorage.getItem(STORAGE_KEY) === 'true';
  } catch {
    return false;
  }
}

const isSimpleMode = ref(readInitialMode());

watch(isSimpleMode, (val) => {
  try {
    localStorage.setItem(STORAGE_KEY, val ? 'true' : 'false');
  } catch {
    // Ignore private mode storage failures
  }
});

export function useReadingMode() {
  const setSimpleMode = (value) => {
    isSimpleMode.value = Boolean(value);
  };

  const toggleReadingMode = () => {
    isSimpleMode.value = !isSimpleMode.value;
  };

  return {
    isSimpleMode,
    setSimpleMode,
    toggleReadingMode,
  };
}
