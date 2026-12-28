import { AxiosError, type AxiosResponse } from 'axios'
import { describe, expect, it } from 'vitest'
import { useForm } from '../useForm'

const refused = (data: object) =>
  new AxiosError('Refused', '422', undefined, undefined, { status: 422, data } as AxiosResponse)

describe('useForm', () => {
  it('shows server errors by field and clears them on reset', async () => {
    const { values, errors, submit, reset, submitting } = useForm(() => ({ name: '' }))
    values.name = 'x'

    await submit(async () => {
      throw refused({ message: 'Invalid', errors: { name: ['Too short.'] } })
    })
    expect(errors.value.name).toBe('Too short.')
    expect(submitting.value).toBe(false)

    reset()
    expect(values.name).toBe('')
    expect(errors.value).toEqual({})
  })

  it('does not run twice at once', async () => {
    const { submit } = useForm(() => ({}))
    let runs = 0
    const slow = async () => {
      runs += 1
      await new Promise((resolve) => setTimeout(resolve, 5))
    }

    await Promise.all([submit(slow), submit(slow)])
    expect(runs).toBe(1)
  })
})
