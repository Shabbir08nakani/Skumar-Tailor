<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import CustomerPicker from '@/components/CustomerPicker.vue'
import OrderItemsEditor, { type ItemDraft } from '@/components/orders/OrderItemsEditor.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { Customer, Measurement, MeasurementField, Order, Paginated } from '@/types'
import { today } from '@/utils/format'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const id = computed(() => (route.name === 'order-edit' ? String(route.params.id) : null))
const customer = ref<Customer | null>(null)
const measurements = ref<Measurement[]>([])
const fields = ref<MeasurementField[]>([])
const order = ref<Order | null>(null)
const loadError = ref('')
// Items are fixed once the order is completed.
const itemsLocked = computed(() => !!order.value && order.value.status !== 'received')

const blankItem = (): ItemDraft => ({
  key: 0,
  garment: '',
  quantity: '1',
  unit_price: '',
  measurement_record_id: '',
  refresh_measurement: false,
})

const { values, errors, message, submitting, reset, submit } = useForm(() => ({
  group_id: '' as number | '',
  order_date: today(),
  expected_delivery_date: '',
  notes: '',
  items: [blankItem()] as ItemDraft[],
  advance: { amount: '', method: 'cash' },
}))

const auth = useAuthStore()
const canMeasure = computed(() => auth.can('measurements.view'))

async function fetchCustomer(customerId: number): Promise<void> {
  const [profile, records] = await Promise.all([
    api.get<{ data: Customer }>(`/api/v1/customers/${customerId}`),
    canMeasure.value
      ? api.get<Paginated<Measurement>>(`/api/v1/customers/${customerId}/measurements`, {
          params: { sort: 'measured_on', direction: 'desc', per_page: 100, with_values: 1 },
        })
      : null,
  ])
  customer.value = profile.data.data
  measurements.value = records?.data.data ?? []
}

async function selectCustomer(customerId: number): Promise<void> {
  loadError.value = ''
  try {
    await fetchCustomer(customerId)
  } catch (thrown) {
    loadError.value = parseError(thrown).message
  }
}

/** The group and measurements belong to the customer being replaced. */
function changeCustomer(): void {
  customer.value = null
  measurements.value = []
  values.group_id = ''
  for (const item of values.items) item.measurement_record_id = ''
}

async function load(): Promise<void> {
  reset()
  customer.value = null
  order.value = null
  loadError.value = ''
  try {
    if (canMeasure.value) {
      const { data } = await api.get<{ data: MeasurementField[] }>('/api/v1/measurement-fields')
      fields.value = data.data
    }
    if (id.value) {
      const response = await api.get<{ data: Order }>(`/api/v1/orders/${id.value}`)
      const existing = response.data.data
      order.value = existing
      reset({
        group_id: existing.group?.id ?? '',
        order_date: existing.order_date,
        expected_delivery_date: existing.expected_delivery_date ?? '',
        notes: existing.notes ?? '',
        items: (existing.items ?? []).map((item) => ({
          id: item.id,
          key: item.id,
          garment: item.garment,
          quantity: String(item.quantity),
          unit_price: item.unit_price,
          measurement_record_id: item.measurement_record_id ?? '',
          refresh_measurement: false,
        })),
      })
      await fetchCustomer(existing.customer!.id)
    } else if (route.query.customer) {
      await fetchCustomer(Number(route.query.customer))
    }
  } catch (thrown) {
    loadError.value = parseError(thrown).message
  }
}

function body() {
  const shared = {
    order_date: values.order_date,
    expected_delivery_date: values.expected_delivery_date,
    notes: values.notes,
  }
  if (itemsLocked.value) return shared
  return {
    ...shared,
    group_id: values.group_id || null,
    items: values.items.map((item) => ({
      ...item,
      measurement_record_id: item.measurement_record_id || null,
    })),
  }
}

async function save(): Promise<void> {
  if (!customer.value) return
  await submit(async () => {
    const { data } = id.value
      ? await api.patch<{ data: Order }>(`/api/v1/orders/${id.value}`, body())
      : await api.post<{ data: Order }>('/api/v1/orders', {
          ...body(),
          customer_id: customer.value?.id,
          advance: values.advance.amount ? values.advance : undefined,
        })
    toast.success(id.value ? 'Order updated.' : 'Order created.')
    await router.push(`/orders/${data.data.id}`)
  })
}

watch(() => route.fullPath, load, { immediate: true })
</script>

<template>
  <PageHeader
    :title="id ? `Edit ${order?.order_number ?? 'order'}` : 'New order'"
    :subtitle="customer ? `${customer.name} · ${customer.mobile_number}` : undefined"
  >
    <button v-if="!id && customer" type="button" class="btn-secondary" @click="changeCustomer">
      Change customer
    </button>
  </PageHeader>
  <ErrorMessage :message="loadError" />
  <p v-if="!canMeasure" class="notice">
    Your role cannot see measurements, so garments that need one cannot be ordered. Ask a Super
    Admin.
  </p>

  <div v-if="!id && !customer" class="card">
    <CustomerPicker
      label="Who is the order for?"
      action="Select"
      @select="selectCustomer($event.id)"
    />
    <p class="mt-3 text-sm text-muted">
      New to the shop?
      <RouterLink class="link" to="/customers/new">Add the customer first</RouterLink>
    </p>
  </div>

  <form v-else-if="customer" class="card space-y-6" @submit.prevent="save">
    <div class="grid gap-4 md:grid-cols-3">
      <FormField label="Order date" :error="errors.order_date">
        <template #default="{ id: fieldId }">
          <input
            :id="fieldId"
            v-model="values.order_date"
            type="date"
            class="input"
            :max="today()"
            required
          />
        </template>
      </FormField>
      <FormField label="Expected delivery (optional)" :error="errors.expected_delivery_date">
        <template #default="{ id: fieldId }">
          <input
            :id="fieldId"
            v-model="values.expected_delivery_date"
            type="date"
            class="input"
            :min="values.order_date"
          />
        </template>
      </FormField>
      <FormField v-if="customer.groups?.length" label="Group (optional)" :error="errors.group_id">
        <template #default="{ id: fieldId }">
          <select :id="fieldId" v-model="values.group_id" class="input" :disabled="itemsLocked">
            <option value="">No group</option>
            <option v-for="group in customer.groups" :key="group.id" :value="group.id">
              {{ group.name }}
            </option>
          </select>
        </template>
      </FormField>
    </div>

    <p v-if="itemsLocked" class="notice">
      The items are fixed because this order is {{ order?.status }}.
    </p>
    <OrderItemsEditor
      v-else
      v-model="values.items"
      :customer-id="customer.id"
      :measurements="measurements"
      :fields="fields"
      :errors="errors"
    />

    <div v-if="!id" class="grid gap-4 md:grid-cols-3">
      <FormField
        label="Advance received (optional)"
        :error="errors['advance.amount'] || errors.amount"
      >
        <template #default="{ id: fieldId }">
          <input
            :id="fieldId"
            v-model="values.advance.amount"
            class="input"
            type="number"
            min="0"
            step="0.01"
          />
        </template>
      </FormField>
      <FormField label="Paid by" :error="errors['advance.method']">
        <template #default="{ id: fieldId }">
          <select :id="fieldId" v-model="values.advance.method" class="input">
            <option value="cash">Cash</option>
            <option value="upi">UPI</option>
            <option value="card">Card</option>
            <option value="other">Other</option>
          </select>
        </template>
      </FormField>
    </div>

    <FormField label="Notes (optional)" :error="errors.notes">
      <template #default="{ id: fieldId }">
        <textarea :id="fieldId" v-model="values.notes" class="input" rows="3" maxlength="5000" />
      </template>
    </FormField>

    <ErrorMessage :message="message" />
    <div class="flex gap-2">
      <button type="submit" class="btn-primary" :disabled="submitting">
        {{ submitting ? 'Saving...' : 'Save order' }}
      </button>
      <RouterLink class="btn-secondary" :to="id ? `/orders/${id}` : '/orders'">Cancel</RouterLink>
    </div>
  </form>
</template>
