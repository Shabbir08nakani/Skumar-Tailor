<script setup lang="ts">
import type { MeasurementVersion } from '@/types'
import { capitalize, formatDate } from '@/utils/format'

defineProps<{ versions: MeasurementVersion[] }>()

const changedAt = (value: string) => new Date(value).toLocaleString('en-IN')
</script>

<template>
  <section class="card">
    <h3 class="font-semibold text-slate-900">Previous versions</h3>
    <p v-if="!versions.length" class="mt-2 text-sm text-slate-500">
      This measurement has not been changed.
    </p>
    <details v-for="version in versions" :key="version.id" class="mt-3 text-sm">
      <summary class="cursor-pointer">
        Before the change on {{ changedAt(version.changed_at) }}
        <template v-if="version.changed_by">by {{ version.changed_by }}</template>
      </summary>
      <p class="mt-2 text-slate-600">Measured on {{ formatDate(version.measured_on) }}</p>
      <ul class="mt-2 grid gap-1 md:grid-cols-3">
        <li v-for="item in version.values" :key="item.field_id">
          {{ capitalize(item.category) }} {{ item.label.toLowerCase() }}: {{ item.value }}
          {{ item.unit }}
        </li>
      </ul>
      <p v-if="version.notes" class="mt-2 whitespace-pre-line text-slate-600">
        Notes: {{ version.notes }}
      </p>
    </details>
  </section>
</template>
