<script setup lang="ts">
import { computed } from 'vue'
import type { Order, OrderStatus } from '@/types'
import { readable } from '@/utils/format'

/** Where the order is, with who moved it to each stage. */
const props = defineProps<{ order: Order }>()

const STEPS: OrderStatus[] = ['received', 'cutting', 'stitching', 'completed', 'delivered']

const reached = computed(() => STEPS.indexOf(props.order.status))
const steps = computed(() =>
  STEPS.map((status, index) => ({
    status,
    done: index <= reached.value,
    // The latest visit counts, if a stage was repeated after a correction.
    change:
      index <= reached.value
        ? [...(props.order.stages ?? [])].reverse().find((change) => change.status === status)
        : undefined,
  })),
)
const when = (value: string) =>
  new Date(value).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' })
</script>

<template>
  <section class="card">
    <h3 class="font-semibold">Progress</h3>
    <ol class="mt-4 grid gap-3 sm:grid-cols-5">
      <li
        v-for="(step, index) in steps"
        :key="step.status"
        class="border-t-4 pt-2 text-sm"
        :class="step.done ? 'border-accent' : 'border-line text-muted'"
        :aria-current="index === reached ? 'step' : undefined"
      >
        <p :class="index === reached ? 'font-semibold text-accent' : 'font-medium'">
          {{ readable(step.status) }}
        </p>
        <p v-if="step.change" class="text-xs text-muted">
          {{ when(step.change.at) }}<br />{{ step.change.by }}
        </p>
        <p v-else-if="step.done" class="text-xs text-muted">Skipped</p>
      </li>
    </ol>
  </section>
</template>
