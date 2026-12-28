<script setup lang="ts">
import { readable } from '@/utils/format'

defineProps<{ value: string }>()

const tones: Record<string, string> = {
  received: 'badge-info',
  cutting: 'badge-info',
  stitching: 'badge-info',
  completed: 'badge-warning',
  delivered: 'badge-success',
  cancelled: 'badge-muted',
  paid: 'badge-success',
  partially_paid: 'badge-warning',
  unpaid: 'badge-danger',
}
</script>

<template>
  <span :class="tones[value] ?? 'badge-muted'">{{ readable(value) }}</span>
</template>
