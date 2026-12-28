import { shallowRef } from 'vue'

/** Holds the request waiting for the admin to enter their password. */
const pending = shallowRef<{ resolve: (ok: boolean) => void } | null>(null)
let waiting: Promise<boolean> | null = null

/** Several refused requests share one prompt. */
function ask(): Promise<boolean> {
  waiting ??= new Promise<boolean>((resolve) => {
    pending.value = { resolve }
  })
  return waiting
}

function answer(ok: boolean): void {
  pending.value?.resolve(ok)
  pending.value = null
  waiting = null
}

export function usePasswordPrompt() {
  return { pending, ask, answer }
}
