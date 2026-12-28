<script setup lang="ts">
import { useToast } from '@/composables/useToast'

const { toasts, dismiss } = useToast()
const tones = {
  success: 'bg-success',
  info: 'bg-info',
  warning: 'bg-warning',
  error: 'bg-danger',
}
</script>

<template>
  <div
    class="fixed right-4 bottom-4 z-50 w-80 max-w-[calc(100vw-2rem)] space-y-2"
    aria-live="polite"
  >
    <button
      v-for="toast in toasts"
      :key="toast.id"
      type="button"
      class="block w-full rounded-control px-4 py-3 text-left text-sm text-surface shadow-lg"
      :class="tones[toast.type]"
      :role="toast.type === 'error' ? 'alert' : undefined"
      title="Click to close"
      @click="dismiss(toast.id)"
    >
      {{ toast.message }}
      <span v-if="toast.type === 'error'" class="float-right pl-2" aria-hidden="true">✕</span>
    </button>
  </div>
</template>
