<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import OrderCancelForm from '@/components/orders/OrderCancelForm.vue'
import OrderItemCloths from '@/components/orders/OrderItemCloths.vue'
import OrderProgress from '@/components/orders/OrderProgress.vue'
import OrderPayments from '@/components/orders/OrderPayments.vue'
import OrderStatusBadge from '@/components/orders/OrderStatusBadge.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { useConfirm } from '@/composables/useConfirm'
import { useInvoice } from '@/composables/useInvoice'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { Order, OrderStatus } from '@/types'
import { capitalize, formatDate, formatMoney, readable } from '@/utils/format'

const route = useRoute()
const auth = useAuthStore()
const toast = useToast()
const invoice = useInvoice()
const { confirm } = useConfirm()
const order = ref<Order | null>(null)
const error = ref('')
const cancelling = ref(false)

async function load(): Promise<void> {
  const id = route.params.id
  if (!id) return
  order.value = null
  cancelling.value = false
  error.value = ''
  try {
    const { data } = await api.get<{ data: Order }>(`/api/v1/orders/${id}`)
    order.value = data.data
  } catch (thrown) {
    error.value = parseError(thrown).message
  }
}

const STAGE_ACTIONS: Partial<Record<OrderStatus, { next: OrderStatus; label: string }>> = {
  received: { next: 'cutting', label: 'Start cutting' },
  cutting: { next: 'stitching', label: 'Start stitching' },
}
const PREVIOUS: Partial<Record<OrderStatus, OrderStatus>> = {
  cutting: 'received',
  stitching: 'cutting',
}
const inWork = (status: OrderStatus) => ['received', 'cutting', 'stitching'].includes(status)

async function setStage(stage: OrderStatus): Promise<void> {
  const target = order.value
  if (!target) return
  try {
    const { data } = await api.post<{ data: Order }>(`/api/v1/orders/${target.id}/stage`, { stage })
    order.value = data.data
    toast.success(`Order is now ${readable(data.data.status).toLowerCase()}.`)
  } catch (thrown) {
    toast.error(parseError(thrown).message)
  }
}

async function move(action: 'complete' | 'deliver'): Promise<void> {
  const target = order.value
  if (!target) return
  const due = Number(target.balance) > 0
  const ok = await confirm(
    action === 'complete'
      ? {
          title: 'Mark as completed',
          message: 'The items can no longer be changed after this.',
          confirmLabel: 'Mark completed',
        }
      : {
          title: 'Mark as delivered',
          message: due
            ? `${formatMoney(target.balance)} is still due. Deliver anyway?`
            : 'The customer has received this order.',
          confirmLabel: 'Mark delivered',
          danger: due,
        },
  )
  if (!ok) return
  try {
    const { data } = await api.post<{ data: Order }>(`/api/v1/orders/${target.id}/${action}`)
    order.value = data.data
    toast.success(`Order ${readable(data.data.status).toLowerCase()}.`)
    if (action === 'deliver' && due) {
      toast.warning(`Delivered with ${formatMoney(data.data.balance)} still to collect.`)
    }
  } catch (thrown) {
    toast.error(parseError(thrown).message)
  }
}

function onCancelled(updated: Order): void {
  order.value = updated
  cancelling.value = false
}

watch(() => route.params.id, load, { immediate: true })
</script>

<template>
  <ErrorMessage :message="error" />
  <p v-if="!order && !error" class="text-sm text-muted" role="status">Loading...</p>

  <template v-if="order">
    <PageHeader :title="order.order_number" :subtitle="`Ordered ${formatDate(order.order_date)}`">
      <RouterLink class="btn-secondary" to="/orders">Back</RouterLink>
      <button
        type="button"
        class="btn-secondary"
        :disabled="invoice.busy.value"
        @click="invoice.open(order.id, order.order_number)"
      >
        View invoice
      </button>
      <button
        type="button"
        class="btn-secondary"
        :disabled="invoice.busy.value"
        @click="invoice.open(order.id, order.order_number, true)"
      >
        Download invoice
      </button>
      <RouterLink
        v-if="order.status !== 'cancelled' && auth.can('orders.update')"
        class="btn-secondary"
        :to="`/orders/${order.id}/edit`"
        >Edit</RouterLink
      >
      <template v-if="inWork(order.status) && auth.can('orders.update')">
        <button
          v-if="PREVIOUS[order.status]"
          type="button"
          class="btn-ghost"
          @click="setStage(PREVIOUS[order.status]!)"
        >
          Move back
        </button>
        <button
          type="button"
          :class="STAGE_ACTIONS[order.status] ? 'btn-secondary' : 'btn-primary'"
          @click="move('complete')"
        >
          Mark completed
        </button>
        <button
          v-if="STAGE_ACTIONS[order.status]"
          type="button"
          class="btn-primary"
          @click="setStage(STAGE_ACTIONS[order.status]!.next)"
        >
          {{ STAGE_ACTIONS[order.status]!.label }}
        </button>
      </template>
      <button
        v-if="order.status === 'completed' && auth.can('orders.update')"
        type="button"
        class="btn-primary"
        @click="move('deliver')"
      >
        Mark delivered
      </button>
      <button
        v-if="(inWork(order.status) || order.status === 'completed') && auth.can('orders.cancel')"
        type="button"
        class="btn-danger"
        @click="cancelling = true"
      >
        Cancel order
      </button>
    </PageHeader>

    <OrderCancelForm
      v-if="cancelling"
      :order="order"
      @cancelled="onCancelled"
      @close="cancelling = false"
    />

    <dl class="card grid gap-4 text-sm md:grid-cols-3">
      <div>
        <dt class="text-muted">Customer</dt>
        <dd>
          <RouterLink class="link" :to="`/customers/${order.customer?.id}`">{{
            order.customer?.name
          }}</RouterLink>
          · {{ order.customer?.mobile_number }}
        </dd>
      </div>
      <div>
        <dt class="text-muted">Status</dt>
        <dd class="flex gap-2">
          <OrderStatusBadge :value="order.status" />
          <OrderStatusBadge :value="order.payment_status" />
        </dd>
      </div>
      <div>
        <dt class="text-muted">Expected delivery</dt>
        <dd>
          {{ order.expected_delivery_date ? formatDate(order.expected_delivery_date) : '-' }}
        </dd>
      </div>
      <div v-if="order.group">
        <dt class="text-muted">Group</dt>
        <dd>
          <RouterLink class="link" :to="`/groups/${order.group.id}`">{{
            order.group.name
          }}</RouterLink>
        </dd>
      </div>
      <div v-if="order.delivered_at">
        <dt class="text-muted">Delivered</dt>
        <dd>{{ formatDate(order.delivered_at) }}</dd>
      </div>
      <div v-if="order.status === 'cancelled'">
        <dt class="text-muted">Cancelled by {{ order.cancelled_by_party }}</dt>
        <dd>{{ order.cancel_reason }}</dd>
      </div>
      <div v-if="order.notes" class="md:col-span-3">
        <dt class="text-muted">Notes</dt>
        <dd class="whitespace-pre-line">{{ order.notes }}</dd>
      </div>
    </dl>

    <OrderProgress v-if="order.status !== 'cancelled'" :order="order" />

    <section class="card">
      <h3 class="font-semibold">Items</h3>
      <div
        v-for="item in order.items"
        :key="item.id"
        class="border-b border-line py-3 last:border-0"
      >
        <div class="flex flex-wrap justify-between gap-2 text-sm">
          <span class="font-medium">{{ capitalize(item.garment) }} × {{ item.quantity }}</span>
          <span
            >{{ formatMoney(item.unit_price) }} each ·
            {{ formatMoney(item.quantity * Number(item.unit_price)) }}</span
          >
        </div>
        <p v-if="item.measurements.length" class="mt-1 text-sm text-muted">
          <template v-if="item.measured_on">Measured {{ formatDate(item.measured_on) }}: </template>
          <span
            v-for="value in item.measurements"
            :key="value.field_code"
            class="mr-3 inline-block"
          >
            {{ value.label }} {{ value.value }} {{ value.unit }}
          </span>
        </p>
        <OrderItemCloths :order-id="order.id" :item="item" @changed="order = $event" />
        <RouterLink
          v-if="item.measurement_record_id && auth.can('measurements.view')"
          class="link text-xs"
          :to="`/measurements/${item.measurement_record_id}`"
          >Open measurement</RouterLink
        >
      </div>
    </section>

    <OrderPayments :key="order.id" :order="order" @changed="order = $event" />
  </template>
</template>
