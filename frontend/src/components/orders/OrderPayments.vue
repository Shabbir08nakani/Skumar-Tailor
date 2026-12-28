<script setup lang="ts">
import { computed, ref } from 'vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import type { Order, Payment } from '@/types'
import { formatDate, formatMoney, readable, today } from '@/utils/format'

/** Money recorded against an order. Nothing is charged through the app. */
const props = defineProps<{ order: Order }>()
const emit = defineEmits<{ changed: [order: Order] }>()

const auth = useAuthStore()
const toast = useToast()
const voiding = ref<Payment | null>(null)
const reason = ref('')

const canRecord = computed(
  () =>
    auth.can('orders.update') &&
    props.order.status !== 'cancelled' &&
    Number(props.order.balance) > 0,
)

const { values, errors, message, submitting, reset, submit } = useForm(() => ({
  type: 'partial',
  amount: '',
  paid_on: today(),
  method: 'cash',
  note: '',
}))

async function record(): Promise<void> {
  await submit(async () => {
    const { data } = await api.post<{ data: Order }>(
      `/api/v1/orders/${props.order.id}/payments`,
      values,
    )
    toast.success('Payment recorded.')
    reset()
    emit('changed', data.data)
  })
}

async function voidPayment(): Promise<void> {
  const target = voiding.value
  if (!target) return
  await submit(async () => {
    const { data } = await api.post<{ data: Order }>(
      `/api/v1/orders/${props.order.id}/payments/${target.id}/void`,
      { reason: reason.value },
    )
    toast.success('Entry voided.')
    voiding.value = null
    emit('changed', data.data)
  })
}

function startVoid(payment: Payment): void {
  reset()
  reason.value = ''
  voiding.value = payment
}
</script>

<template>
  <section class="card space-y-4">
    <h3 class="font-semibold">Payments</h3>
    <dl class="grid grid-cols-3 gap-3 text-sm">
      <div>
        <dt class="text-muted">Total</dt>
        <dd class="text-lg font-semibold">{{ formatMoney(order.total_amount) }}</dd>
      </div>
      <div>
        <dt class="text-muted">Paid</dt>
        <dd class="text-lg font-semibold">{{ formatMoney(order.paid_amount) }}</dd>
      </div>
      <div>
        <dt class="text-muted">Balance</dt>
        <dd class="text-lg font-semibold">{{ formatMoney(order.balance) }}</dd>
      </div>
    </dl>

    <p v-if="!order.payments?.length" class="text-sm text-muted">No money recorded yet.</p>
    <ul v-else class="divide-y divide-line text-sm">
      <li
        v-for="payment in order.payments"
        :key="payment.id"
        class="flex flex-wrap items-center justify-between gap-2 py-2"
      >
        <span :class="{ 'text-muted line-through': payment.voided_at }">
          {{ formatDate(payment.paid_on) }} ·
          {{ payment.type === 'refund' ? 'Returned' : readable(payment.type) }} ·
          {{ formatMoney(payment.amount) }} · {{ readable(payment.method) }}
          <template v-if="payment.note"> · {{ payment.note }}</template>
        </span>
        <span v-if="payment.voided_at" class="text-muted">Voided: {{ payment.void_reason }}</span>
        <button
          v-else-if="auth.can('orders.void')"
          type="button"
          class="btn-ghost"
          @click="startVoid(payment)"
        >
          Void
        </button>
      </li>
    </ul>

    <form v-if="voiding" class="flex flex-wrap items-end gap-3" @submit.prevent="voidPayment">
      <FormField class="min-w-64" label="Why is this entry wrong?" :error="errors.reason">
        <template #default="{ id }">
          <input :id="id" v-model="reason" class="input" maxlength="500" required />
        </template>
      </FormField>
      <button type="submit" class="btn-danger" :disabled="submitting">Void entry</button>
      <button type="button" class="btn-secondary" @click="voiding = null">Keep it</button>
    </form>

    <form v-else-if="canRecord" class="grid gap-3 md:grid-cols-5" @submit.prevent="record">
      <FormField label="Amount" :error="errors.amount">
        <template #default="{ id }">
          <input
            :id="id"
            v-model="values.amount"
            class="input"
            type="number"
            min="0.01"
            step="0.01"
            required
          />
        </template>
      </FormField>
      <FormField label="Type" :error="errors.type">
        <template #default="{ id }">
          <select :id="id" v-model="values.type" class="input">
            <option value="advance">Advance</option>
            <option value="partial">Partial</option>
            <option value="final">Final</option>
          </select>
        </template>
      </FormField>
      <FormField label="Paid by" :error="errors.method">
        <template #default="{ id }">
          <select :id="id" v-model="values.method" class="input">
            <option value="cash">Cash</option>
            <option value="upi">UPI</option>
            <option value="card">Card</option>
            <option value="other">Other</option>
          </select>
        </template>
      </FormField>
      <FormField label="Date" :error="errors.paid_on">
        <template #default="{ id }">
          <input
            :id="id"
            v-model="values.paid_on"
            class="input"
            type="date"
            :max="today()"
            required
          />
        </template>
      </FormField>
      <button type="submit" class="btn-primary self-end" :disabled="submitting">Record</button>
    </form>
    <ErrorMessage :message="message" />
  </section>
</template>
