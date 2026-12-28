import { describe, expect, it } from 'vitest'
import { initTheme, useTheme } from '../useTheme'

describe('useTheme', () => {
  it('applies and remembers a theme, and ignores an unknown one', () => {
    const { theme, setTheme } = useTheme()
    setTheme('dark')
    expect(document.documentElement.dataset.theme).toBe('dark')

    initTheme()
    expect(theme.value).toBe('dark')

    localStorage.setItem('skumar-theme', 'neon')
    initTheme()
    expect(theme.value).toBe('emerald')
  })
})
