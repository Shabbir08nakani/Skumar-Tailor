<script setup lang="ts">
import { useId } from 'vue'

defineProps<{ label: string; error?: string; hint?: string }>()
const id = useId()
</script>

<template>
  <div>
    <label :for="id" class="mb-1 block text-sm font-medium text-ink">{{ label }}</label>
    <slot :id="id" />
    <p v-if="error" class="mt-1 text-sm text-danger" role="alert">{{ error }}</p>
    <p v-else-if="hint" class="mt-1 text-xs text-muted">{{ hint }}</p>
  </div>
</template>
