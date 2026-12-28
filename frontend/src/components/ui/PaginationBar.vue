<script setup lang="ts">
defineProps<{ page: number; lastPage: number; total: number }>()
defineEmits<{ change: [page: number] }>()
</script>

<template>
  <nav
    class="flex items-center justify-between gap-4 text-sm text-slate-600"
    aria-label="Pagination"
  >
    <span>{{ total }} {{ total === 1 ? 'record' : 'records' }}</span>
    <div class="flex items-center gap-3">
      <button
        type="button"
        class="btn-secondary"
        :disabled="page <= 1"
        @click="$emit('change', page - 1)"
      >
        Previous
      </button>
      <span>Page {{ page }} of {{ lastPage }}</span>
      <button
        type="button"
        class="btn-secondary"
        :disabled="page >= lastPage"
        @click="$emit('change', page + 1)"
      >
        Next
      </button>
    </div>
  </nav>
</template>
