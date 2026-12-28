import { isAxiosError } from 'axios'

export interface ApiError {
  status: number | null
  message: string
  fields: Record<string, string>
  data: Record<string, unknown>
}

/** Turns any thrown request error into one shape the screens can display. */
export function parseError(error: unknown): ApiError {
  if (!isAxiosError(error) || !error.response) {
    return {
      status: null,
      message: 'Could not reach the server. Check that it is running.',
      fields: {},
      data: {},
    }
  }

  const { status, data } = error.response
  const fields = Object.fromEntries(
    Object.entries((data?.errors ?? {}) as Record<string, string[]>).map(([key, messages]) => [
      key,
      messages[0] ?? '',
    ]),
  )
  const messages: Record<number, string> = {
    403: 'You do not have permission to do that.',
    404: 'That record was not found.',
    423: 'Nothing was changed, because your password was not confirmed.',
    429: 'Too many changes at once. Wait a minute and try again.',
  }
  const fallback = status >= 500 ? 'Something went wrong on the server.' : data?.message

  return { status, message: messages[status] ?? fallback ?? 'Request failed.', fields, data }
}
