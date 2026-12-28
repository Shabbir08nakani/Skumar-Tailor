import { reactive } from 'vue'

export interface Toast {
  id: number
  type: 'success' | 'info' | 'warning' | 'error'
  message: string
}

const toasts = reactive<Toast[]>([])
let nextId = 0

function push(type: Toast['type'], message: string): void {
  // Errors stay on screen, so the same one is not stacked twice.
  if (type === 'error' && toasts.some((toast) => toast.type === type && toast.message === message))
    return
  const id = ++nextId
  toasts.push({ id, type, message })
  // Errors stay until they are closed, so they can be read.
  if (type !== 'error') setTimeout(() => dismiss(id), type === 'warning' ? 8000 : 5000)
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
    info: (message: string) => push('info', message),
    warning: (message: string) => push('warning', message),
    error: (message: string) => push('error', message),
  }
}
