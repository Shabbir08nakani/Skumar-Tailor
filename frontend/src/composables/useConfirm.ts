import { shallowRef } from 'vue'

export interface ConfirmOptions {
  title: string
  message: string
  confirmLabel: string
  danger?: boolean
}

const pending = shallowRef<(ConfirmOptions & { resolve: (ok: boolean) => void }) | null>(null)

function confirm(options: ConfirmOptions): Promise<boolean> {
  pending.value?.resolve(false)
  return new Promise((resolve) => {
    pending.value = { ...options, resolve }
  })
}

function answer(ok: boolean): void {
  pending.value?.resolve(ok)
  pending.value = null
}

export function useConfirm() {
  return { pending, confirm, answer }
}
