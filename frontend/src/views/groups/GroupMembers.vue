<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import CustomerPicker from '@/components/CustomerPicker.vue'
import DataTable from '@/components/ui/DataTable.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useConfirm } from '@/composables/useConfirm'
import { useList } from '@/composables/useList'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { Column, Customer, Group } from '@/types'

const props = defineProps<{ group: Group }>()
const emit = defineEmits<{ changed: [] }>()

const auth = useAuthStore()
const toast = useToast()
const { confirm } = useConfirm()
const url = `/api/v1/groups/${props.group.id}/customers`
const { query, rows, meta, loading, error, load, toggleSort } = useList<Customer>(url)
const busy = ref(false)

const canDetach = computed(() => props.group.is_active && auth.can('groups.detach'))
const columns = computed<Column[]>(() => [
  { key: 'customer_id', label: 'Customer ID', sortable: true },
  { key: 'name', label: 'Name', sortable: true },
  { key: 'mobile_number', label: 'Mobile' },
  { key: 'is_active', label: 'Status' },
  ...(canDetach.value ? [{ key: 'actions', label: 'Actions' }] : []),
])

async function change(action: () => Promise<unknown>, done: string): Promise<void> {
  if (busy.value) return
  busy.value = true
  try {
    await action()
    toast.success(done)
    // Removing the only row of the last page would leave an empty page.
    if (rows.value.length === 1 && query.page > 1) query.page -= 1
    else await load()
    emit('changed')
  } catch (thrown) {
    toast.error(parseError(thrown).message)
  } finally {
    busy.value = false
  }
}

function add(customer: Customer): Promise<void> {
  return change(
    () => api.post(url, { customer_id: customer.id }),
    `${customer.name} added to the group.`,
  )
}

async function remove(customer: Customer): Promise<void> {
  const ok = await confirm({
    title: 'Remove from group',
    message: `${customer.name} will be removed from ${props.group.name}. The customer is not deleted.`,
    confirmLabel: 'Remove',
    danger: true,
  })
  if (ok) {
    await change(
      () => api.delete(`${url}/${customer.id}`),
      `${customer.name} removed from the group.`,
    )
  }
}
</script>

<template>
  <section class="space-y-4">
    <h3 class="text-lg font-semibold text-slate-900">Members</h3>

    <CustomerPicker
      v-if="group.is_active && auth.can('groups.attach')"
      label="Add a customer"
      action="Add"
      :busy="busy"
      @select="add"
    />

    <input
      v-model="query.search"
      type="search"
      class="input max-w-sm"
      placeholder="Search members"
      aria-label="Search members"
    />
    <ErrorMessage :message="error" />

    <DataTable
      :columns="columns"
      :rows="rows"
      :loading="loading"
      :sort="query.sort"
      :direction="query.direction"
      empty-text="No members found."
      @sort="toggleSort"
    >
      <template #name="{ row }">
        <RouterLink class="link" :to="`/customers/${row.id}`">{{ row.name }}</RouterLink>
      </template>
      <template #is_active="{ row }"><StatusBadge :active="row.is_active" /></template>
      <template #actions="{ row }">
        <button type="button" class="text-sm text-red-600" :disabled="busy" @click="remove(row)">
          Remove
        </button>
      </template>
    </DataTable>

    <PaginationBar
      :page="meta.current_page"
      :last-page="meta.last_page"
      :total="meta.total"
      @change="query.page = $event"
    />
  </section>
</template>
