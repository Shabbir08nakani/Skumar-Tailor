<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import DataTable from '@/components/ui/DataTable.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useList } from '@/composables/useList'
import { useAuthStore } from '@/stores/auth'
import type { Column, Customer } from '@/types'

const auth = useAuthStore()
const { query, rows, meta, loading, error, toggleSort } = useList<Customer>('/api/v1/customers')

const columns = computed<Column[]>(() => [
  { key: 'customer_id', label: 'Customer ID', sortable: true },
  { key: 'name', label: 'Name', sortable: true },
  { key: 'mobile_number', label: 'Mobile' },
  ...(auth.can('groups.view') ? [{ key: 'groups', label: 'Groups' }] : []),
  { key: 'is_active', label: 'Status' },
  { key: 'created_at', label: 'Added', sortable: true },
])
</script>

<template>
  <PageHeader title="Customers">
    <RouterLink v-if="auth.can('customers.create')" class="btn-primary" to="/customers/new">
      New customer
    </RouterLink>
  </PageHeader>

  <div class="flex flex-wrap gap-3">
    <input
      v-model="query.search"
      type="search"
      class="input max-w-sm"
      placeholder="Search name, mobile or customer ID"
      aria-label="Search customers"
    />
    <select v-model="query.status" class="input max-w-44" aria-label="Filter by status">
      <option value="">All statuses</option>
      <option value="active">Active</option>
      <option value="inactive">Inactive</option>
    </select>
  </div>

  <ErrorMessage :message="error" />

  <DataTable
    :columns="columns"
    :rows="rows"
    :loading="loading"
    :sort="query.sort"
    :direction="query.direction"
    empty-text="No customers found."
    @sort="toggleSort"
  >
    <template #name="{ row }">
      <RouterLink class="link" :to="`/customers/${row.id}`">{{ row.name }}</RouterLink>
    </template>
    <template #groups="{ row }">{{
      row.groups?.map((group) => group.code).join(', ') || '-'
    }}</template>
    <template #is_active="{ row }"><StatusBadge :active="row.is_active" /></template>
    <template #created_at="{ row }">{{
      new Date(row.created_at).toLocaleDateString('en-IN')
    }}</template>
  </DataTable>

  <PaginationBar
    :page="meta.current_page"
    :last-page="meta.last_page"
    :total="meta.total"
    @change="query.page = $event"
  />
</template>
