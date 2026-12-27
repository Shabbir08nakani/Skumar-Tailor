<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '@/services/api'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()
type Metric = { available: boolean; value: number | null; reason?: string }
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
  jodi_sold: 'Jodi sold',
  available_stock: 'Available stock',
}

async function loadDashboard(): Promise<void> {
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
  return metric.available && metric.value !== null
    ? new Intl.NumberFormat().format(metric.value)
    : 'Not available yet'
}

function recordLabel(record: Record<string, unknown>): string {
  return String(record.name ?? record.item_name ?? record.order_number ?? record.customer_id ?? `#${record.id}`)
}

async function logout(): Promise<void> {
  await auth.logout()
  await router.push({ name: 'login' })
}

onMounted(loadDashboard)
</script>

<template>
  <div class="min-h-screen bg-slate-50">
    <header class="flex items-center justify-between border-b border-slate-200 bg-white px-5 py-3 md:hidden">
      <span class="font-semibold text-slate-900">Skumar-Tailor</span>
      <nav class="flex items-center gap-4">
        <RouterLink
          v-if="auth.admin?.roles.includes('Super Admin')"
          class="text-sm text-slate-700"
          to="/admins"
        >
          Admins
        </RouterLink>
        <button class="text-sm text-red-600" type="button" @click="logout">Logout</button>
      </nav>
    </header>
    <aside class="fixed inset-y-0 left-0 hidden w-64 border-r border-slate-200 bg-white p-5 md:block">
      <h1 class="text-lg font-semibold text-slate-900">Skumar-Tailor</h1>
      <nav class="mt-8 space-y-2">
        <RouterLink class="block rounded px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" to="/">Dashboard</RouterLink>
        <RouterLink
          v-if="auth.admin?.roles.includes('Super Admin')"
          class="block rounded px-3 py-2 text-sm text-slate-700 hover:bg-slate-100"
          to="/admins"
        >
          Admin Management
        </RouterLink>
      </nav>
      <button class="mt-8 text-sm text-red-600" type="button" @click="logout">Logout</button>
    </aside>
    <main class="p-5 md:ml-64 md:p-8">
      <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
          <h2 class="text-2xl font-semibold text-slate-900">Dashboard</h2>
          <p class="mt-2 text-slate-600">Welcome, {{ auth.admin?.name }}.</p>
        </div>
        <button class="rounded border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700" type="button" @click="loadDashboard">
          Refresh
        </button>
      </div>

      <p v-if="error" class="mt-6 rounded border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ error }}</p>
      <p v-else-if="loading" class="mt-6 text-sm text-slate-500" role="status">Loading dashboard data...</p>

      <template v-else-if="metrics">
        <section class="mt-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-5" aria-label="Business summary">
          <article v-for="(metric, key) in metrics" :key="key" class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="text-sm font-medium text-slate-500">{{ metricLabels[key] ?? key }}</h3>
            <p class="mt-3 text-2xl font-semibold text-slate-900">{{ displayMetric(metric) }}</p>
            <p v-if="!metric.available" class="mt-2 text-xs text-slate-500">{{ metric.reason }}</p>
          </article>
        </section>

        <section class="mt-6 grid gap-6 xl:grid-cols-2">
          <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-900">Recent customers</h3>
            <p v-if="!recentCustomers?.available" class="mt-4 text-sm text-slate-500">{{ recentCustomers?.reason }}</p>
            <p v-else-if="recentCustomers.records.length === 0" class="mt-4 text-sm text-slate-500">No customers recorded yet.</p>
            <ul v-else class="mt-3 divide-y divide-slate-100">
              <li v-for="record in recentCustomers.records" :key="String(record.id)" class="py-3 text-sm text-slate-700">
                {{ recordLabel(record) }}
                <span v-if="record.mobile_number" class="ml-2 text-slate-500">{{ record.mobile_number }}</span>
              </li>
            </ul>
          </article>

          <article class="rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
            <h3 class="font-semibold text-slate-900">Recent orders</h3>
            <p v-if="!recentOrders?.available" class="mt-4 text-sm text-slate-500">{{ recentOrders?.reason }}</p>
            <p v-else-if="recentOrders.records.length === 0" class="mt-4 text-sm text-slate-500">No orders recorded yet.</p>
            <ul v-else class="mt-3 divide-y divide-slate-100">
              <li v-for="record in recentOrders.records" :key="String(record.id)" class="py-3 text-sm text-slate-700">
                {{ recordLabel(record) }}
                <span v-if="record.total_amount" class="ml-2 text-slate-500">{{ record.total_amount }}</span>
              </li>
            </ul>
          </article>
        </section>

        <article class="mt-6 rounded-lg border border-slate-200 bg-white p-5 shadow-sm">
          <h3 class="font-semibold text-slate-900">Low-stock alerts</h3>
          <p v-if="!lowStock?.available" class="mt-4 text-sm text-slate-500">{{ lowStock?.reason }}</p>
          <p v-else-if="lowStock.records.length === 0" class="mt-4 text-sm text-slate-500">No low-stock items.</p>
          <ul v-else class="mt-3 divide-y divide-slate-100">
            <li v-for="record in lowStock.records" :key="String(record.id)" class="flex justify-between gap-4 py-3 text-sm text-slate-700">
              <span>{{ recordLabel(record) }}</span>
              <span>{{ record.available_quantity }} / minimum {{ record.minimum_stock }}</span>
            </li>
          </ul>
        </article>
      </template>
    </main>
  </div>
</template>
