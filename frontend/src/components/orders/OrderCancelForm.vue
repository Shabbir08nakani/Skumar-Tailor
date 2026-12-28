<script setup lang="ts">
import { computed } from 'vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import type { Order } from '@/types'
import { formatMoney } from '@/utils/format'

const props = defineProps<{ order: Order }>()
const emit = defineEmits<{ cancelled: [order: Order]; close: [] }>()

const toast = useToast()
const paid = computed(() => Number(props.order.paid_amount) > 0)

const { values, errors, message, submitting, submit } = useForm(() => ({
  cancelled_by_party: 'client',
  reason: '',
  money_returned: '' as '' | 'yes' | 'no',
  refund: { amount: props.order.paid_amount, method: 'cash' },
}))

async function save(): Promise<void> {
  await submit(async () => {
    const returned = values.money_returned === 'yes'
    const { data } = await api.post<{ data: Order }>(`/api/v1/orders/${props.order.id}/cancel`, {
      cancelled_by_party: values.cancelled_by_party,
      reason: values.reason,
      money_returned: paid.value ? returned : undefined,
      refund: paid.value && returned ? values.refund : undefined,
    })
    toast.success('Order cancelled.')
    emit('cancelled', data.data)
  })
}
</script>

<template>
  <form class="card grid gap-4 md:grid-cols-2" @submit.prevent="save">
    <h3 class="font-semibold md:col-span-2">Cancel this order</h3>
    <FormField label="Cancelled by" :error="errors.cancelled_by_party">
      <template #default="{ id }">
        <select :id="id" v-model="values.cancelled_by_party" class="input">
          <option value="client">Client</option>
          <option value="shop">Shop</option>
        </select>
      </template>
    </FormField>
    <FormField label="Reason" :error="errors.reason">
      <template #default="{ id }">
        <input :id="id" v-model="values.reason" class="input" maxlength="500" required />
      </template>
    </FormField>

    <template v-if="paid">
      <FormField
        :label="`Was the money returned? (${formatMoney(order.paid_amount)} paid)`"
        :error="errors.money_returned"
      >
        <template #default="{ id }">
          <select :id="id" v-model="values.money_returned" class="input" required>
            <option value="" disabled>Choose</option>
            <option value="yes">Yes, returned</option>
            <option value="no">No, the shop keeps it</option>
          </select>
        </template>
      </FormField>
      <div v-if="values.money_returned === 'yes'" class="grid grid-cols-2 gap-3">
        <FormField label="Amount returned" :error="errors['refund.amount'] || errors.amount">
          <template #default="{ id }">
            <input
              :id="id"
              v-model="values.refund.amount"
              class="input"
              type="number"
              min="0.01"
              step="0.01"
              required
            />
          </template>
        </FormField>
        <FormField label="Returned by" :error="errors['refund.method']">
          <template #default="{ id }">
            <select :id="id" v-model="values.refund.method" class="input">
              <option value="cash">Cash</option>
              <option value="upi">UPI</option>
              <option value="card">Card</option>
              <option value="other">Other</option>
            </select>
          </template>
        </FormField>
      </div>
    </template>

    <ErrorMessage class="md:col-span-2" :message="message" />
    <div class="flex gap-2 md:col-span-2">
      <button type="submit" class="btn-danger" :disabled="submitting">Cancel order</button>
      <button type="button" class="btn-secondary" @click="emit('close')">Keep order</button>
    </div>
  </form>
</template>
