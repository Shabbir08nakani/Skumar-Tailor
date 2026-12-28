<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import DataTable from '@/components/ui/DataTable.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import { useList } from '@/composables/useList'
import type { Column, Measurement } from '@/types'
import { formatDate } from '@/utils/format'

/** Records for everyone, or for one customer. */
const props = defineProps<{ url: string; showCustomer?: boolean; searchable?: boolean }>()
const { query, rows, meta, loading, error, toggleSort } = useList<Measurement>(
  props.url,
  'measured_on',
  'desc',
)

const columns = computed<Column[]>(() => [
  { key: 'measured_on', label: 'Measured on', sortable: true },
  ...(props.showCustomer ? [{ key: 'customer', label: 'Customer' }] : []),
  { key: 'title', label: 'Name' },
  { key: 'is_used', label: 'Used in order' },
  { key: 'notes', label: 'Notes' },
])
</script>

<template>
  <div class="space-y-4">
    <input
      v-if="searchable"
      v-model="query.search"
      type="search"
      class="input max-w-sm"
      placeholder="Search customer name, mobile or ID"
      aria-label="Search measurements"
    />
    <ErrorMessage :message="error" />
    <DataTable
      :columns="columns"
      :rows="rows"
      :loading="loading"
      :sort="query.sort"
      :direction="query.direction"
      empty-text="No measurements found."
      @sort="toggleSort"
    >
      <template #measured_on="{ row }">
        <RouterLink class="link" :to="`/measurements/${row.id}`">{{
          formatDate(row.measured_on)
        }}</RouterLink>
      </template>
      <template #customer="{ row }">
        <RouterLink class="link" :to="`/customers/${row.customer?.id}`">{{
          row.customer?.name
        }}</RouterLink>
      </template>
      <template #title="{ row }">{{ row.title || '-' }}</template>
      <template #is_used="{ row }">{{ row.is_used ? 'Yes' : 'No' }}</template>
      <template #notes="{ row }">{{ row.notes || '-' }}</template>
    </DataTable>
    <PaginationBar
      :page="meta.current_page"
      :last-page="meta.last_page"
      :total="meta.total"
      @change="query.page = $event"
    />
  </div>
</template>
