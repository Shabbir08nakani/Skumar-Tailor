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
  <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
    <table class="w-full text-left text-sm">
      <thead class="border-b border-slate-200 bg-slate-50">
        <tr>
          <th
            v-for="column in columns"
            :key="column.key"
            class="p-3 font-medium text-slate-700"
            :aria-sort="
              sort === column.key ? (direction === 'asc' ? 'ascending' : 'descending') : undefined
            "
          >
            <button
              v-if="column.sortable"
              type="button"
              class="font-medium"
              @click="$emit('sort', column.key)"
            >
              {{ column.label }}
              <span aria-hidden="true">{{
                sort === column.key ? (direction === 'asc' ? '▲' : '▼') : ''
              }}</span>
            </button>
            <template v-else>{{ column.label }}</template>
          </th>
        </tr>
      </thead>
      <tbody>
        <tr v-if="loading">
          <td :colspan="columns.length" class="p-6 text-center text-slate-500" role="status">
            Loading...
          </td>
        </tr>
        <tr v-else-if="rows.length === 0">
          <td :colspan="columns.length" class="p-6 text-center text-slate-500">{{ emptyText }}</td>
        </tr>
        <template v-else>
          <tr v-for="row in rows" :key="row.id" class="border-b border-slate-100 last:border-0">
            <td v-for="column in columns" :key="column.key" class="p-3">
              <slot :name="column.key" :row="row">{{ value(row, column.key) }}</slot>
            </td>
          </tr>
        </template>
      </tbody>
    </table>
  </div>
</template>
