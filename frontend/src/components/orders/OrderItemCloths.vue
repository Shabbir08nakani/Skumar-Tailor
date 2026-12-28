<script setup lang="ts">
import { ref } from 'vue'
import { RouterLink } from 'vue-router'
import SearchPicker from '@/components/SearchPicker.vue'
import FormField from '@/components/ui/FormField.vue'
import { useConfirm } from '@/composables/useConfirm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { InventoryItem, Order, OrderItem, UsedCloth } from '@/types'

/** Optional record of which cloth an item was made from. Stock is not changed. */
const props = defineProps<{ orderId: number; item: OrderItem }>()
const emit = defineEmits<{ changed: [order: Order] }>()

const auth = useAuthStore()
const toast = useToast()
const { confirm } = useConfirm()
const adding = ref(false)
const quantity = ref('')
const busy = ref(false)
const url = `/api/v1/orders/${props.orderId}/items/${props.item.id}/cloths`

const describe = (cloth: InventoryItem) =>
  `${cloth.item_code} · ${cloth.name} · ${cloth.available_quantity} ${cloth.unit} in stock`

async function change(request: () => Promise<{ data: { data: Order } }>): Promise<void> {
  if (busy.value) return
  busy.value = true
  try {
    const { data } = await request()
    adding.value = false
    quantity.value = ''
    emit('changed', data.data)
  } catch (thrown) {
    const error = parseError(thrown)
    toast.error(error.fields.quantity ?? error.message)
  } finally {
    busy.value = false
  }
}

function add(cloth: InventoryItem): Promise<void> {
  return change(() =>
    api.post(url, { inventory_item_id: cloth.id, quantity: quantity.value || null }),
  )
}

async function remove(used: UsedCloth): Promise<void> {
  const ok = await confirm({
    title: 'Remove cloth',
    message: `${used.item_code} will be taken off this item. Stock is not changed.`,
    confirmLabel: 'Remove',
    danger: true,
  })
  if (ok) await change(() => api.delete(`${url}/${used.id}`))
}
</script>

<template>
  <div class="mt-2 text-sm">
    <ul v-if="item.cloths.length" class="flex flex-wrap gap-2">
      <li
        v-for="used in item.cloths"
        :key="used.id"
        class="flex items-center gap-2 rounded-full bg-accent-soft py-1 pr-2 pl-3"
      >
        <RouterLink
          v-if="auth.can('inventory.view')"
          class="link"
          :to="`/inventory/${used.inventory_item_id}`"
          >{{ used.item_code }}</RouterLink
        >
        <span v-else class="font-medium">{{ used.item_code }}</span>
        <span
          >{{ used.name
          }}<template v-if="used.quantity"> · {{ used.quantity }} {{ used.unit }}</template></span
        >
        <button
          v-if="auth.can('orders.update')"
          type="button"
          class="cursor-pointer text-muted hover:text-danger"
          :aria-label="`Remove cloth ${used.item_code}`"
          @click="remove(used)"
        >
          ×
        </button>
      </li>
    </ul>

    <template v-if="auth.can('orders.update') && auth.can('inventory.view')">
      <button v-if="!adding" type="button" class="btn-ghost mt-1 -ml-2" @click="adding = true">
        + Add cloth
      </button>
      <div v-else class="mt-2 space-y-3">
        <FormField class="max-w-xs" label="Amount used (optional)" hint="For your records only">
          <template #default="{ id }">
            <input :id="id" v-model="quantity" class="input" type="number" min="0.01" step="0.01" />
          </template>
        </FormField>
        <SearchPicker
          url="/api/v1/inventory-items"
          label="Cloth number or name"
          action="Add"
          hint="Type at least two characters, then press Add"
          empty-text="No active item matches."
          :describe="describe"
          :busy="busy"
          @select="add"
        />
        <button type="button" class="btn-secondary" @click="adding = false">Close</button>
      </div>
    </template>
  </div>
</template>
