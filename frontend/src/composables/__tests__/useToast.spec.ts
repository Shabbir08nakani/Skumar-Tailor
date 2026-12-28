import { afterEach, describe, expect, it, vi } from 'vitest'
import { useToast } from '../useToast'

describe('useToast', () => {
  afterEach(() => vi.useRealTimers())

  it('keeps errors once until closed and lets the others expire', () => {
    vi.useFakeTimers()
    const { toasts, success, error, dismiss } = useToast()

    success('Payment recorded.')
    success('Payment recorded.')
    error('Failed.')
    error('Failed.')
    expect(toasts.map((toast) => toast.type)).toEqual(['success', 'success', 'error'])

    vi.advanceTimersByTime(60_000)
    expect(toasts.map((toast) => toast.type)).toEqual(['error'])
    dismiss(toasts[0]!.id)
    expect(toasts).toHaveLength(0)
  })
})
