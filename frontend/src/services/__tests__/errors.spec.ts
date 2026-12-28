import { AxiosError, type AxiosResponse } from 'axios'
import { describe, expect, it } from 'vitest'
import { parseError } from '../errors'

const failure = (status: number, data: object) =>
  new AxiosError('failed', undefined, undefined, undefined, { status, data } as AxiosResponse)

describe('parseError', () => {
  it('keeps the first message for each field', () => {
    const error = parseError(
      failure(422, { message: 'Invalid', errors: { name: ['Required', 'Other'] } }),
    )

    expect(error.fields).toEqual({ name: 'Required' })
  })

  it('hides server internals', () => {
    expect(parseError(failure(500, { message: 'SQLSTATE...' })).message).not.toContain('SQLSTATE')
  })

  it('handles an unreachable server', () => {
    expect(parseError(new Error('network')).status).toBeNull()
  })
})
