import { describe, expect, it } from 'vitest'
import { usePasswordPrompt } from '../usePasswordPrompt'

describe('usePasswordPrompt', () => {
  it('shares one prompt between requests and asks again next time', async () => {
    const { pending, ask, answer } = usePasswordPrompt()
    const first = ask()
    expect(ask()).toBe(first)

    answer(true)
    expect(await first).toBe(true)
    expect(pending.value).toBeNull()

    const next = ask()
    expect(next).not.toBe(first)
    answer(false)
    expect(await next).toBe(false)
  })
})
