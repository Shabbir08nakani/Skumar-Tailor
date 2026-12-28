<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink } from 'vue-router'
import OrderStatusBadge from '@/components/orders/OrderStatusBadge.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { api } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { formatMoney } from '@/utils/format'

const auth = useAuthStore()
type Metric = { available: boolean; value: number | string; reason?: string }
type RecordCollection = { available: boolean; records: Record<string, unknown>[]; reason?: string }

const metrics = ref<Record<string, Metric> | null>(null)
const recentCustomers = ref<RecordCollection | null>(null)
const recentOrders = ref<RecordCollection | null>(null)
const lowStock = ref<RecordCollection | null>(null)
const loading = ref(true)
const error = ref('')

const metricLabels: Record<string, string> = {
  customers: 'Customers',
  groups: 'Groups',
  orders: 'Orders',
  items_sold: 'Items sold',
  available_stock: 'Available stock',
}

async function loadDashboard(): Promise<void> {
  if (!auth.can('dashboard.view')) {
    loading.value = false
    error.value = 'Your role does not include the dashboard. Ask a Super Admin for access.'
    return
  }
  loading.value = true
  error.value = ''
  try {
    const [summary, customers, orders, stock] = await Promise.all([
      api.get<{ data: Record<string, Metric> }>('/api/v1/dashboard/summary'),
      api.get<{ data: RecordCollection }>('/api/v1/dashboard/recent-customers'),
      api.get<{ data: RecordCollection }>('/api/v1/dashboard/recent-orders'),
      api.get<{ data: RecordCollection }>('/api/v1/dashboard/low-stock'),
    ])
    metrics.value = summary.data.data
    recentCustomers.value = customers.data.data
    recentOrders.value = orders.data.data
    lowStock.value = stock.data.data
  } catch {
    error.value = 'Dashboard data could not be loaded. Please try again.'
  } finally {
    loading.value = false
  }
}

function displayMetric(metric: Metric): string {
  return typeof metric.value === 'number'
    ? new Intl.NumberFormat('en-IN').format(metric.value)
    : String(metric.value)
}

function recordTo(record: Record<string, unknown>, section: string): string {
  return `/${section}/${record.id}`
}

function recordLabel(record: Record<string, unknown>): string {
  return String(
    record.name ?? record.item_name ?? record.order_number ?? record.customer_id ?? `#${record.id}`,
  )
}

onMounted(loadDashboard)
</script>

<template>
  <PageHeader title="Dashboard" :subtitle="`Welcome, ${auth.admin?.name}.`">
    <button class="btn-secondary" type="button" @click="loadDashboard">Refresh</button>
  </PageHeader>

  <ErrorMessage :message="error" />
  <p v-if="!error && loading" class="text-sm text-muted" role="status">Loading dashboard data...</p>

  <template v-if="!error && !loading && metrics">
    <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Business summary">
      <article v-for="(metric, key) in metrics" :key="key" class="card">
        <h3 class="text-sm text-muted">{{ metricLabels[key] ?? key }}</h3>
        <p v-if="metric.available" class="mt-2 text-3xl font-semibold tracking-tight">
          {{ displayMetric(metric) }}
        </p>
        <p v-else class="mt-2 text-xs text-muted">{{ metric.reason }}</p>
      </article>
    </section>

    <section class="grid gap-4 xl:grid-cols-2">
      <article class="card">
        <h3 class="font-semibold">Recent customers</h3>
        <p v-if="!recentCustomers?.available" class="mt-4 text-sm text-muted">
          {{ recentCustomers?.reason }}
        </p>
        <p v-else-if="recentCustomers.records.length === 0" class="mt-4 text-sm text-muted">
          No customers recorded yet.
        </p>
        <ul v-else class="mt-3 divide-y divide-line">
          <li
            v-for="record in recentCustomers.records"
            :key="String(record.id)"
            class="py-3 text-sm"
          >
            <RouterLink class="link" :to="recordTo(record, 'customers')">{{
              recordLabel(record)
            }}</RouterLink>
            <span v-if="record.mobile_number" class="ml-2 text-muted">{{
              record.mobile_number
            }}</span>
          </li>
        </ul>
      </article>

      <article class="card">
        <h3 class="font-semibold">Recent orders</h3>
        <p v-if="!recentOrders?.available" class="mt-4 text-sm text-muted">
          {{ recentOrders?.reason }}
        </p>
        <p v-else-if="recentOrders.records.length === 0" class="mt-4 text-sm text-muted">
          No orders recorded yet.
        </p>
        <ul v-else class="mt-3 divide-y divide-line">
          <li
            v-for="record in recentOrders.records"
            :key="String(record.id)"
            class="flex items-center justify-between gap-3 py-3 text-sm"
          >
            <RouterLink class="link" :to="recordTo(record, 'orders')">{{
              recordLabel(record)
            }}</RouterLink>
            <span class="ml-auto text-muted">{{ formatMoney(String(record.total_amount)) }}</span>
            <OrderStatusBadge :value="String(record.status)" />
          </li>
        </ul>
      </article>
    </section>

    <article class="card">
      <h3 class="font-semibold">Low-stock alerts</h3>
      <p v-if="!lowStock?.available" class="mt-4 text-sm text-muted">{{ lowStock?.reason }}</p>
      <p v-else-if="lowStock.records.length === 0" class="mt-4 text-sm text-muted">
        No low-stock items.
      </p>
      <ul v-else class="mt-3 divide-y divide-line">
        <li
          v-for="record in lowStock.records"
          :key="String(record.id)"
          class="flex justify-between gap-4 py-3 text-sm"
        >
          <RouterLink class="link" :to="recordTo(record, 'inventory')"
            >{{ recordLabel(record) }} ({{ record.item_code }})</RouterLink
          >
          <span
            >{{ Number(record.available_quantity) }} {{ record.unit }} · minimum
            {{ Number(record.minimum_stock) }}</span
          >
        </li>
      </ul>
    </article>
  </template>
</template>
