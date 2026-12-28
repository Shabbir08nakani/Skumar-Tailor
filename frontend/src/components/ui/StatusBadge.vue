<script setup lang="ts">
defineProps<{ active: boolean }>()
</script>

<template>
  <span :class="active ? 'badge-success' : 'badge-muted'">
    {{ active ? 'Active' : 'Inactive' }}
  </span>
</template>
