<script setup lang="ts">
defineProps<{ message: string }>()
</script>

<template>
  <div
    v-if="message"
    class="rounded-control bg-danger-soft px-4 py-3 text-sm text-danger"
    role="alert"
  >
    {{ message }} <slot />
  </div>
</template>
