<script setup lang="ts">
import { computed } from 'vue'
import { RouterLink } from 'vue-router'
import FormField from '@/components/ui/FormField.vue'
import type { Measurement, MeasurementField } from '@/types'
import { capitalize, formatDate, formatMoney } from '@/utils/format'

export interface ItemDraft {
  id?: number
  key: number
  garment: string
  quantity: string
  unit_price: string
  measurement_record_id: number | ''
  refresh_measurement: boolean
}

/** One row per garment on the order, each with its own quantity, price and measurement. */
const props = defineProps<{
  customerId: number
  measurements: Measurement[]
  fields: MeasurementField[]
  errors: Record<string, string>
}>()
const items = defineModel<ItemDraft[]>({ required: true })

const garments = computed(() => [...new Set(props.fields.map((field) => field.category))])

const total = computed(() =>
  items.value.reduce((sum, item) => sum + Number(item.quantity) * Number(item.unit_price), 0),
)

const needsMeasurement = (garment: string) => garments.value.includes(garment.trim().toLowerCase())

/** Records that have at least one value for this garment. */
function choices(garment: string): Measurement[] {
  const name = garment.trim().toLowerCase()
  const ids = props.fields.filter((field) => field.category === name).map((field) => field.id)
  if (!ids.length) return props.measurements
  return props.measurements.filter((record) => ids.some((id) => record.values?.[id]))
}

/** Picks the newest suitable record when the garment changes. */
function pickLatest(item: ItemDraft): void {
  item.measurement_record_id = needsMeasurement(item.garment)
    ? (choices(item.garment)[0]?.id ?? '')
    : ''
}

function add(): void {
  items.value.push({
    key: Date.now() + items.value.length,
    garment: '',
    quantity: '1',
    unit_price: '',
    measurement_record_id: '',
    refresh_measurement: false,
  })
}
</script>

<template>
  <section class="space-y-3">
    <h3 class="font-semibold">Items</h3>
    <datalist id="garments">
      <option v-for="garment in garments" :key="garment" :value="capitalize(garment)" />
    </datalist>

    <div
      v-for="(item, index) in items"
      :key="item.key"
      class="grid gap-3 rounded-xl border border-line p-4 md:grid-cols-[2fr_1fr_1fr_2fr_auto]"
    >
      <FormField label="Garment" :error="errors[`items.${index}.garment`]">
        <template #default="{ id }">
          <input
            :id="id"
            v-model="item.garment"
            class="input"
            list="garments"
            maxlength="40"
            placeholder="Shirt, trouser..."
            required
            @change="pickLatest(item)"
          />
        </template>
      </FormField>
      <FormField label="Quantity" :error="errors[`items.${index}.quantity`]">
        <template #default="{ id }">
          <input
            :id="id"
            v-model="item.quantity"
            class="input"
            type="number"
            min="1"
            max="10000"
            required
          />
        </template>
      </FormField>
      <FormField label="Price each" :error="errors[`items.${index}.unit_price`]">
        <template #default="{ id }">
          <input
            :id="id"
            v-model="item.unit_price"
            class="input"
            type="number"
            min="0"
            step="0.01"
            required
          />
        </template>
      </FormField>
      <div>
        <FormField label="Measurement" :error="errors[`items.${index}.measurement_record_id`]">
          <template #default="{ id }">
            <select
              :id="id"
              v-model="item.measurement_record_id"
              class="input"
              :required="needsMeasurement(item.garment)"
            >
              <option value="">
                {{ needsMeasurement(item.garment) ? 'Choose' : 'Not needed' }}
              </option>
              <option v-for="record in choices(item.garment)" :key="record.id" :value="record.id">
                Taken {{ formatDate(record.measured_on) }} (#{{ record.id }})
              </option>
            </select>
          </template>
        </FormField>
        <p
          v-if="needsMeasurement(item.garment) && !choices(item.garment).length"
          class="mt-1 text-xs"
        >
          No {{ item.garment.toLowerCase() }} measurement yet.
          <RouterLink class="link" :to="`/customers/${customerId}/measurements/new`"
            >Add one</RouterLink
          >
        </p>
        <label v-if="item.id && item.measurement_record_id" class="mt-2 flex gap-2 text-xs">
          <input v-model="item.refresh_measurement" type="checkbox" />
          Copy the latest values into this order
        </label>
      </div>
      <button
        type="button"
        class="btn-ghost self-end"
        :disabled="items.length === 1"
        @click="items.splice(index, 1)"
      >
        Remove
      </button>
    </div>

    <p v-if="errors.items" class="text-sm text-danger" role="alert">{{ errors.items }}</p>
    <div class="flex items-center justify-between gap-3">
      <button type="button" class="btn-secondary" @click="add">Add item</button>
      <p class="text-lg font-semibold">Total {{ formatMoney(total) }}</p>
    </div>
  </section>
</template>
