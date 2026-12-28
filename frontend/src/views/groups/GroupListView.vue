<script setup lang="ts">
import { RouterLink } from 'vue-router'
import DataTable from '@/components/ui/DataTable.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useList } from '@/composables/useList'
import { useAuthStore } from '@/stores/auth'
import type { Column, Group } from '@/types'

const auth = useAuthStore()
const { query, rows, meta, loading, error, toggleSort } = useList<Group>('/api/v1/groups')

const columns: Column[] = [
  { key: 'code', label: 'Code', sortable: true },
  { key: 'name', label: 'Name', sortable: true },
  { key: 'contact_person', label: 'Contact' },
  { key: 'customers_count', label: 'Customers' },
  { key: 'is_active', label: 'Status' },
]
</script>

<template>
  <PageHeader title="Groups">
    <RouterLink v-if="auth.can('groups.create')" class="btn-primary" to="/groups/new">
      New group
    </RouterLink>
  </PageHeader>

  <div class="flex flex-wrap gap-3">
    <input
      v-model="query.search"
      type="search"
      class="input max-w-sm"
      placeholder="Search name, code or contact"
      aria-label="Search groups"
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
    empty-text="No groups found."
    @sort="toggleSort"
  >
    <template #name="{ row }">
      <RouterLink class="link" :to="`/groups/${row.id}`">{{ row.name }}</RouterLink>
    </template>
    <template #contact_person="{ row }">{{ row.contact_person || '-' }}</template>
    <template #is_active="{ row }"><StatusBadge :active="row.is_active" /></template>
  </DataTable>

  <PaginationBar
    :page="meta.current_page"
    :last-page="meta.last_page"
    :total="meta.total"
    @change="query.page = $event"
  />
</template>
