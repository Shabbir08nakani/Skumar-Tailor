<script setup lang="ts">
import { computed, watch } from 'vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import type { InventoryItem, InventoryMovement } from '@/types'
import { formatDate, today } from '@/utils/format'

/** Stock in, stock out or adjustment. Passing a wrong entry prefills its correction. */
const props = defineProps<{ item: InventoryItem; correcting: InventoryMovement | null }>()
const emit = defineEmits<{ saved: []; clearCorrection: [] }>()

const auth = useAuthStore()
const toast = useToast()

const actions = computed(() =>
  [
    { value: 'stock-in', label: 'Stock in', show: auth.can('inventory.stock_in') },
    { value: 'stock-out', label: 'Stock out', show: auth.can('inventory.stock_out') },
    { value: 'adjust', label: 'Adjust', show: auth.can('inventory.adjust') },
  ].filter((action) => action.show),
)

const { values, errors, message, submitting, reset, submit } = useForm(() => ({
  action: actions.value[0]?.value ?? '',
  direction: 'increase',
  quantity: '',
  moved_on: today(),
  reason: '',
  reference: '',
}))

watch(
  () => props.correcting,
  (entry) => {
    if (!entry) return
    reset({
      action: 'adjust',
      // The correction runs the opposite way to the mistake.
      direction: entry.type === 'in' || entry.type === 'adjust_in' ? 'decrease' : 'increase',
      quantity: entry.quantity,
      reason: `Correcting the entry of ${formatDate(entry.moved_on)}`,
    })
  },
)

async function save(): Promise<void> {
  await submit(async () => {
    const { action, direction, ...shared } = values
    await api.post(`/api/v1/inventory-items/${props.item.id}/${action}`, {
      ...shared,
      ...(action === 'adjust' ? { direction, corrects_movement_id: props.correcting?.id } : {}),
    })
    toast.success('Stock updated.')
    reset({ action })
    emit('clearCorrection')
    emit('saved')
  })
}

function cancelCorrection(): void {
  reset()
  emit('clearCorrection')
}
</script>

<template>
  <form v-if="actions.length" class="card grid gap-3 md:grid-cols-3" @submit.prevent="save">
    <h3 class="font-semibold md:col-span-3">
      {{ correcting ? 'Correct an entry' : 'Change stock' }}
    </h3>
    <FormField label="Action">
      <template #default="{ id }">
        <select :id="id" v-model="values.action" class="input" :disabled="!!correcting">
          <option v-for="action in actions" :key="action.value" :value="action.value">
            {{ action.label }}
          </option>
        </select>
      </template>
    </FormField>
    <FormField v-if="values.action === 'adjust'" label="Direction" :error="errors.direction">
      <template #default="{ id }">
        <select :id="id" v-model="values.direction" class="input">
          <option value="increase">Add to stock</option>
          <option value="decrease">Take from stock</option>
        </select>
      </template>
    </FormField>
    <FormField :label="`Quantity (${item.unit})`" :error="errors.quantity">
      <template #default="{ id }">
        <input
          :id="id"
          v-model="values.quantity"
          class="input"
          type="number"
          :min="item.unit === 'metre' ? '0.01' : '1'"
          :step="item.unit === 'metre' ? '0.01' : '1'"
          required
        />
      </template>
    </FormField>
    <FormField label="Date" :error="errors.moved_on">
      <template #default="{ id }">
        <input
          :id="id"
          v-model="values.moved_on"
          class="input"
          type="date"
          :max="today()"
          required
        />
      </template>
    </FormField>
    <FormField
      :label="values.action === 'stock-in' ? 'Reason (optional)' : 'Reason'"
      :error="errors.reason"
    >
      <template #default="{ id }">
        <input
          :id="id"
          v-model="values.reason"
          class="input"
          maxlength="500"
          :required="values.action !== 'stock-in'"
        />
      </template>
    </FormField>
    <FormField label="Reference (optional)" :error="errors.reference" hint="Bill or order number">
      <template #default="{ id }">
        <input :id="id" v-model="values.reference" class="input" maxlength="100" />
      </template>
    </FormField>
    <ErrorMessage class="md:col-span-3" :message="message" />
    <div class="flex gap-2 md:col-span-3">
      <button type="submit" class="btn-primary" :disabled="submitting">
        {{ submitting ? 'Saving...' : 'Save' }}
      </button>
      <button v-if="correcting" type="button" class="btn-secondary" @click="cancelCorrection">
        Cancel correction
      </button>
    </div>
  </form>
</template>
