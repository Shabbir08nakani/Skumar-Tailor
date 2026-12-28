<script setup lang="ts">
defineProps<{ active: boolean }>()
</script>

<template>
  <span
    class="rounded-full px-2 py-0.5 text-xs font-medium"
    :class="active ? 'bg-green-100 text-green-800' : 'bg-slate-200 text-slate-700'"
  >
    {{ active ? 'Active' : 'Inactive' }}
  </span>
</template>
