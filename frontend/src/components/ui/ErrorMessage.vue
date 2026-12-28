<script setup lang="ts">
defineProps<{ message: string }>()
</script>

<template>
  <div
    v-if="message"
    class="rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
    role="alert"
  >
    {{ message }} <slot />
  </div>
</template>
