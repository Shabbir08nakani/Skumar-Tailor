<script setup lang="ts" generic="T extends { id: number }">
import type { Column } from '@/types'

defineProps<{
  columns: Column[]
  rows: T[]
  loading: boolean
  sort?: string
  direction?: 'asc' | 'desc'
  emptyText: string
}>()
defineEmits<{ sort: [key: string] }>()
defineSlots<{ [name: string]: (props: { row: T }) => unknown }>()

const value = (row: T, key: string) => (row as Record<string, unknown>)[key]
</script>

<template>
  <div class="overflow-x-auto rounded-panel border border-line bg-surface shadow-xs">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-line bg-canvas">
        <tr>
          <th
            v-for="column in columns"
            :key="column.key"
            scope="col"
            class="p-3 text-xs font-medium tracking-wide text-muted uppercase"
            :aria-sort="
              sort === column.key ? (direction === 'asc' ? 'ascending' : 'descending') : undefined
            "
          >
            <button
              v-if="column.sortable"
              type="button"
              class="cursor-pointer font-medium uppercase hover:text-ink"
              @click="$emit('sort', column.key)"
            >
              {{ column.label }}
              <span aria-hidden="true">{{
                sort === column.key ? (direction === 'asc' ? '▲' : '▼') : ''
              }}</span>
            </button>
            <template v-else-if="column.label">{{ column.label }}</template>
            <span v-else class="sr-only">Actions</span>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="loading">
          <td :colspan="columns.length" class="p-6 text-center text-muted" role="status">
            Loading...
          </td>
        </tr>
        <tr v-else-if="rows.length === 0">
          <td :colspan="columns.length" class="p-6 text-center text-muted">{{ emptyText }}</td>
        </tr>
        <template v-else>
          <tr
            v-for="row in rows"
            :key="row.id"
            class="border-b border-line last:border-0 hover:bg-accent-soft/50"
          >
            <td v-for="column in columns" :key="column.key" class="p-3">
              <slot :name="column.key" :row="row">{{ value(row, column.key) }}</slot>
            </td>
          </tr>
        </template>
      </tbody>
    </table>
  </div>
</template>
