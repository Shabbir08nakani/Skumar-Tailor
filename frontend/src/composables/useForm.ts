import { reactive, ref } from 'vue'
import { parseError, type ApiError } from '@/services/errors'

/** Form values plus the submit state and server errors every form needs. */
export function useForm<T extends object>(initial: () => T) {
  const values = reactive(initial()) as T
  const errors = ref<Record<string, string>>({})
  const message = ref('')
  const submitting = ref(false)

  function reset(next: Partial<T> = {}): void {
    Object.assign(values, initial(), next)
    errors.value = {}
    message.value = ''
  }

  /** Runs the action once at a time. Returns the parsed error if it failed. */
  async function submit(action: () => Promise<void>): Promise<ApiError | null> {
    if (submitting.value) return null
    submitting.value = true
    errors.value = {}
    message.value = ''
    try {
      await action()
      return null
    } catch (thrown) {
      const error = parseError(thrown)
      errors.value = error.fields
      message.value = error.message
      return error
    } finally {
      submitting.value = false
    }
  }

  return { values, errors, message, submitting, reset, submit }
}
