import { readonly, ref } from 'vue'

export const THEMES = [
  { id: 'emerald', label: 'Emerald', swatch: '#1f4a3f' },
  { id: 'indigo', label: 'Indigo', swatch: '#303a78' },
  { id: 'maroon', label: 'Maroon', swatch: '#7a2e38' },
  { id: 'dark', label: 'Dark', swatch: '#121412' },
] as const

export type ThemeId = (typeof THEMES)[number]['id']

const KEY = 'skumar-theme'
const theme = ref<ThemeId>('emerald')

function apply(id: ThemeId): void {
  theme.value = id
  document.documentElement.dataset.theme = id
}

// Storage can be blocked, and then the choice simply lasts until the page is closed.
function stored(): ThemeId {
  try {
    const value = localStorage.getItem(KEY)
    return THEMES.find((item) => item.id === value)?.id ?? 'emerald'
  } catch {
    return 'emerald'
  }
}

function setTheme(id: ThemeId): void {
  apply(id)
  try {
    localStorage.setItem(KEY, id)
  } catch {
    // Not saved; see stored().
  }
}

export function initTheme(): void {
  apply(stored())
}

export function useTheme() {
  return { theme: readonly(theme), setTheme }
}
