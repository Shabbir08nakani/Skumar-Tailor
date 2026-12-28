<script setup lang="ts">
import { computed } from 'vue'
import FormField from '@/components/ui/FormField.vue'
import type { MeasurementField } from '@/types'
import { capitalize, today } from '@/utils/format'

/** Renders the date, every measurement field grouped by garment, and notes. */
const props = defineProps<{
  fields: MeasurementField[]
  errors: Record<string, string>
  readonly?: boolean
}>()
const form = defineModel<{
  title: string
  measured_on: string
  notes: string
  values: Record<string, string>
}>({ required: true })

const groups = computed(() => {
  const groups: Record<string, MeasurementField[]> = {}
  for (const field of props.fields) {
    // A switched-off field stays visible on records that already use it.
    if (field.is_active || form.value.values[field.id]) {
      ;(groups[field.category] ??= []).push(field)
    }
  }
  return groups
})

const label = (field: MeasurementField) =>
  `${field.label}${field.unit ? ` (${field.unit})` : ''}${field.is_required ? ' *' : ''}`
</script>

<template>
  <fieldset :disabled="readonly" class="space-y-6 disabled:[&_.input]:bg-canvas">
    <div class="grid gap-4 md:grid-cols-2">
      <FormField
        label="Name (optional)"
        :error="errors.title"
        hint="Such as Office wear or Uniform"
      >
        <template #default="{ id }">
          <input :id="id" v-model="form.title" class="input" maxlength="80" />
        </template>
      </FormField>
      <FormField label="Measured on" :error="errors.measured_on">
        <template #default="{ id }">
          <input
            :id="id"
            v-model="form.measured_on"
            type="date"
            class="input"
            :max="today()"
            required
          />
        </template>
      </FormField>
    </div>

    <div v-for="(items, category) in groups" :key="category">
      <h3 class="font-semibold text-ink">{{ capitalize(String(category)) }}</h3>
      <div class="mt-3 grid grid-cols-2 gap-4 md:grid-cols-4">
        <FormField
          v-for="field in items"
          :key="field.id"
          :label="label(field)"
          :error="errors[`values.${field.id}`]"
        >
          <template #default="{ id }">
            <input
              :id="id"
              v-model="form.values[field.id]"
              class="input"
              maxlength="255"
              :inputmode="field.data_type === 'text' ? 'text' : 'decimal'"
              :list="field.suggestions ? `${id}-choices` : undefined"
            />
            <datalist v-if="field.suggestions" :id="`${id}-choices`">
              <option v-for="choice in field.suggestions" :key="choice" :value="choice" />
            </datalist>
          </template>
        </FormField>
      </div>
    </div>
    <p v-if="errors.values" class="text-sm text-danger" role="alert">{{ errors.values }}</p>

    <FormField label="Notes (optional)" :error="errors.notes">
      <template #default="{ id }">
        <textarea :id="id" v-model="form.notes" class="input" rows="3" maxlength="5000" />
      </template>
    </FormField>
  </fieldset>
</template>
