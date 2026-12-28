<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import MeasurementTable from '@/components/measurements/MeasurementTable.vue'
import OrderTable from '@/components/orders/OrderTable.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useActivation } from '@/composables/useActivation'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { Customer } from '@/types'

const route = useRoute()
const auth = useAuthStore()
const customer = ref<Customer | null>(null)
const error = ref('')
const { setActive } = useActivation('/api/v1/customers', customer, 'customer')

async function load(): Promise<void> {
  if (!route.params.id) return
  customer.value = null
  error.value = ''
  try {
    const { data } = await api.get<{ data: Customer }>(`/api/v1/customers/${route.params.id}`)
    customer.value = data.data
  } catch (thrown) {
    error.value = parseError(thrown).message
  }
}

watch(() => route.params.id, load, { immediate: true })
</script>

<template>
  <ErrorMessage :message="error" />
  <p v-if="!customer && !error" class="text-sm text-muted" role="status">Loading...</p>

  <template v-if="customer">
    <PageHeader :title="customer.name" :subtitle="customer.customer_id">
      <RouterLink class="btn-secondary" to="/customers">Back</RouterLink>
      <template v-if="customer.is_active">
        <RouterLink
          v-if="auth.can('customers.update')"
          class="btn-primary"
          :to="`/customers/${customer.id}/edit`"
          >Edit</RouterLink
        >
        <button
          v-if="auth.can('customers.delete')"
          type="button"
          class="btn-danger"
          @click="setActive(false)"
        >
          Deactivate
        </button>
      </template>
      <button
        v-else-if="auth.can('customers.delete')"
        type="button"
        class="btn-primary"
        @click="setActive(true)"
      >
        Reactivate
      </button>
    </PageHeader>

    <dl class="card grid gap-4 text-sm md:grid-cols-2">
      <div>
        <dt class="text-muted">Status</dt>
        <dd><StatusBadge :active="customer.is_active" /></dd>
      </div>
      <div>
        <dt class="text-muted">Mobile</dt>
        <dd>{{ customer.mobile_number }}</dd>
      </div>
      <div>
        <dt class="text-muted">Alternate mobile</dt>
        <dd>{{ customer.alternate_mobile_number || '-' }}</dd>
      </div>
      <div>
        <dt class="text-muted">Address</dt>
        <dd>{{ customer.address }}</dd>
      </div>
      <div>
        <dt class="text-muted">Added</dt>
        <dd>{{ new Date(customer.created_at).toLocaleDateString('en-IN') }}</dd>
      </div>
      <div class="md:col-span-2">
        <dt class="text-muted">Notes</dt>
        <dd class="whitespace-pre-line">{{ customer.notes || '-' }}</dd>
      </div>
    </dl>

    <section v-if="customer.groups" class="card">
      <h3 class="font-semibold text-ink">Groups</h3>
      <ul v-if="customer.groups.length" class="mt-2 flex flex-wrap gap-3">
        <li v-for="group in customer.groups" :key="group.id">
          <RouterLink class="link" :to="`/groups/${group.id}`"
            >{{ group.name }} ({{ group.code }})</RouterLink
          >
        </li>
      </ul>
      <p v-else class="mt-2 text-sm text-muted">Not in any group.</p>
    </section>

    <section v-if="auth.can('measurements.view')" class="space-y-3">
      <div class="flex items-center justify-between gap-3">
        <h3 class="text-lg font-semibold text-ink">Measurements</h3>
        <RouterLink
          v-if="customer.is_active && auth.can('measurements.create')"
          class="btn-primary"
          :to="`/customers/${customer.id}/measurements/new`"
          >New measurement</RouterLink
        >
      </div>
      <MeasurementTable :key="customer.id" :url="`/api/v1/customers/${customer.id}/measurements`" />
    </section>

    <section v-if="auth.can('orders.view')" class="space-y-3">
      <div class="flex items-center justify-between gap-3">
        <h3 class="text-lg font-semibold text-ink">Purchase history</h3>
        <RouterLink
          v-if="customer.is_active && auth.can('orders.create')"
          class="btn-primary"
          :to="`/orders/new?customer=${customer.id}`"
          >New order</RouterLink
        >
      </div>
      <OrderTable :key="customer.id" :url="`/api/v1/customers/${customer.id}/orders`" />
    </section>
  </template>
</template>
