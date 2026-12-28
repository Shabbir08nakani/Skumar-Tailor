import { reactive } from 'vue'

export interface Toast {
  id: number
  type: 'success' | 'error'
  message: string
}

const toasts = reactive<Toast[]>([])
let nextId = 0

function push(type: Toast['type'], message: string): void {
  const id = ++nextId
  toasts.push({ id, type, message })
  setTimeout(() => dismiss(id), 5000)
}

function dismiss(id: number): void {
  const index = toasts.findIndex((toast) => toast.id === id)
  if (index !== -1) toasts.splice(index, 1)
}

export function useToast() {
  return {
    toasts,
    dismiss,
    success: (message: string) => push('success', message),
    error: (message: string) => push('error', message),
  }
}
