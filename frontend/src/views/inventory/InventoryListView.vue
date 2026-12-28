<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import DataTable from '@/components/ui/DataTable.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useList } from '@/composables/useList'
import { api } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import type { Column, InventoryItem } from '@/types'

const auth = useAuthStore()
const route = useRoute()
const { query, rows, meta, loading, error, toggleSort } =
  useList<InventoryItem>('/api/v1/inventory-items')
query.low_stock = route.query.low ? '1' : ''
const categories = ref<{ id: number; name: string }[]>([])

const columns: Column[] = [
  { key: 'item_code', label: 'Number', sortable: true },
  { key: 'name', label: 'Name', sortable: true },
  { key: 'category', label: 'Category' },
  { key: 'available_quantity', label: 'In stock', sortable: true },
  { key: 'minimum_stock', label: 'Minimum' },
  { key: 'is_active', label: 'Status' },
]

onMounted(async () => {
  try {
    const { data } = await api.get<{ data: typeof categories.value }>(
      '/api/v1/inventory-categories',
    )
    categories.value = data.data
  } catch {
    // The list itself reports errors; the filter just stays empty.
  }
})
</script>

<template>
  <PageHeader title="Inventory">
    <RouterLink v-if="auth.can('inventory.create')" class="btn-primary" to="/inventory/new">
      New item
    </RouterLink>
  </PageHeader>

  <div class="flex flex-wrap items-center gap-3">
    <input
      v-model="query.search"
      type="search"
      class="input max-w-sm"
      placeholder="Search name or number"
      aria-label="Search inventory"
    />
    <select v-model="query.category_id" class="input max-w-44" aria-label="Filter by category">
      <option value="">All categories</option>
      <option v-for="category in categories" :key="category.id" :value="String(category.id)">
        {{ category.name }}
      </option>
    </select>
    <select v-model="query.status" class="input max-w-44" aria-label="Filter by status">
      <option value="">All statuses</option>
      <option value="active">Active</option>
      <option value="inactive">Inactive</option>
    </select>
    <label class="flex items-center gap-2 text-sm">
      <input v-model="query.low_stock" type="checkbox" true-value="1" false-value="" />
      Low stock only
    </label>
  </div>

  <ErrorMessage :message="error" />

  <DataTable
    :columns="columns"
    :rows="rows"
    :loading="loading"
    :sort="query.sort"
    :direction="query.direction"
    empty-text="No items found."
    @sort="toggleSort"
  >
    <template #name="{ row }">
      <RouterLink class="link" :to="`/inventory/${row.id}`">{{ row.name }}</RouterLink>
    </template>
    <template #category="{ row }">{{ row.category?.name }}</template>
    <template #available_quantity="{ row }">
      <span :class="{ 'badge-danger': row.is_low }"
        >{{ row.available_quantity }} {{ row.unit }}</span
      >
    </template>
    <template #is_active="{ row }"><StatusBadge :active="row.is_active" /></template>
  </DataTable>

  <PaginationBar
    :page="meta.current_page"
    :last-page="meta.last_page"
    :total="meta.total"
    @change="query.page = $event"
  />
</template>
