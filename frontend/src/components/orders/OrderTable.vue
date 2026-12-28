<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import OrderStatusBadge from '@/components/orders/OrderStatusBadge.vue'
import DataTable from '@/components/ui/DataTable.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import { useList } from '@/composables/useList'
import type { Column, Order } from '@/types'
import { formatDate, formatMoney } from '@/utils/format'

/** All orders, or those of one customer or group. */
const props = defineProps<{ url: string; showCustomer?: boolean; filters?: boolean }>()
const { query, rows, meta, loading, error, toggleSort } = useList<Order>(
  props.url,
  'order_date',
  'desc',
)

const columns = computed<Column[]>(() => [
  { key: 'order_number', label: 'Order', sortable: true },
  { key: 'order_date', label: 'Date', sortable: true },
  ...(props.showCustomer ? [{ key: 'customer', label: 'Customer' }] : []),
  { key: 'quantity', label: 'Items' },
  { key: 'total_amount', label: 'Total', sortable: true },
  { key: 'balance', label: 'Balance' },
  { key: 'status', label: 'Status' },
  { key: 'payment_status', label: 'Payment' },
])
</script>

<template>
  <div class="space-y-4">
    <div v-if="filters" class="flex flex-wrap gap-3">
      <input
        v-model="query.search"
        type="search"
        class="input max-w-sm"
        placeholder="Search order number or customer"
        aria-label="Search orders"
      />
      <select v-model="query.status" class="input max-w-44" aria-label="Filter by status">
        <option value="">All statuses</option>
        <option value="received">Received</option>
        <option value="cutting">Cutting</option>
        <option value="stitching">Stitching</option>
        <option value="completed">Completed</option>
        <option value="delivered">Delivered</option>
        <option value="cancelled">Cancelled</option>
      </select>
      <select v-model="query.payment_status" class="input max-w-44" aria-label="Filter by payment">
        <option value="">All payments</option>
        <option value="unpaid">Unpaid</option>
        <option value="partially_paid">Partially paid</option>
        <option value="paid">Paid</option>
      </select>
    </div>
    <ErrorMessage :message="error" />
    <DataTable
      :columns="columns"
      :rows="rows"
      :loading="loading"
      :sort="query.sort"
      :direction="query.direction"
      empty-text="No orders found."
      @sort="toggleSort"
    >
      <template #order_number="{ row }">
        <RouterLink class="link" :to="`/orders/${row.id}`">{{ row.order_number }}</RouterLink>
      </template>
      <template #order_date="{ row }">{{ formatDate(row.order_date) }}</template>
      <template #customer="{ row }">{{ row.customer?.name }}</template>
      <template #total_amount="{ row }">{{ formatMoney(row.total_amount) }}</template>
      <template #balance="{ row }">{{ formatMoney(row.balance) }}</template>
      <template #status="{ row }"><OrderStatusBadge :value="row.status" /></template>
      <template #payment_status="{ row }">
        <OrderStatusBadge :value="row.payment_status" />
      </template>
    </DataTable>
    <PaginationBar
      :page="meta.current_page"
      :last-page="meta.last_page"
      :total="meta.total"
      @change="query.page = $event"
    />
  </div>
</template>
