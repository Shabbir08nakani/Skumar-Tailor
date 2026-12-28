<script setup lang="ts">
import { useToast } from '@/composables/useToast'

const { toasts, dismiss } = useToast()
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
      :class="toast.type === 'success' ? 'bg-success' : 'bg-danger'"
      @click="dismiss(toast.id)"
    >
      {{ toast.message }}
    </button>
  </div>
</template>
