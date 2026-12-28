<script setup lang="ts">
import { onMounted, ref } from 'vue'
import DataTable from '@/components/ui/DataTable.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import type { Column, MeasurementField } from '@/types'
import { capitalize } from '@/utils/format'

const toast = useToast()
const rows = ref<MeasurementField[]>([])
const loading = ref(true)
const error = ref('')
const editing = ref<MeasurementField | null>(null)
const showForm = ref(false)
const { values, errors, message, submitting, reset, submit } = useForm(() => ({
  category: '',
  label: '',
  data_type: 'decimal' as MeasurementField['data_type'],
  unit: 'inch',
  is_required: false,
  is_active: true,
  sort_order: undefined as number | undefined,
}))

const columns: Column[] = [
  { key: 'category', label: 'Garment' },
  { key: 'label', label: 'Field' },
  { key: 'unit', label: 'Unit' },
  { key: 'is_required', label: 'Required' },
  { key: 'is_active', label: 'Status' },
  { key: 'actions', label: 'Actions' },
]

async function load(): Promise<void> {
  error.value = ''
  try {
    const { data } = await api.get<{ data: MeasurementField[] }>('/api/v1/measurement-fields')
    rows.value = data.data
  } catch (thrown) {
    error.value = parseError(thrown).message
  } finally {
    loading.value = false
  }
}

function open(field: MeasurementField | null): void {
  editing.value = field
  // Only what the form edits: the server refuses a change to the code.
  reset(
    field
      ? {
          category: field.category,
          label: field.label,
          data_type: field.data_type,
          unit: field.unit ?? '',
          is_required: field.is_required,
          is_active: field.is_active,
          sort_order: field.sort_order,
        }
      : {},
  )
  showForm.value = true
}

async function save(): Promise<void> {
  await submit(async () => {
    if (editing.value) await api.patch(`/api/v1/measurement-fields/${editing.value.id}`, values)
    else await api.post('/api/v1/measurement-fields', values)
    toast.success('Field saved.')
    showForm.value = false
    await load()
  })
}

onMounted(load)
</script>

<template>
  <PageHeader
    title="Measurement fields"
    subtitle="Switch a field off to stop using it. Saved records keep their values."
  >
    <button type="button" class="btn-primary" @click="open(null)">New field</button>
  </PageHeader>
  <ErrorMessage :message="error" />

  <form v-if="showForm" class="card grid gap-4 md:grid-cols-3" @submit.prevent="save">
    <FormField label="Garment" :error="errors.category">
      <template #default="{ id }">
        <input :id="id" v-model="values.category" class="input" maxlength="40" required />
      </template>
    </FormField>
    <FormField label="Field name" :error="errors.label || errors.code">
      <template #default="{ id }">
        <input :id="id" v-model="values.label" class="input" maxlength="80" required />
      </template>
    </FormField>
    <FormField label="Type" :error="errors.data_type">
      <template #default="{ id }">
        <select :id="id" v-model="values.data_type" class="input">
          <option value="decimal">Number with decimals</option>
          <option value="integer">Whole number</option>
          <option value="text">Text</option>
        </select>
      </template>
    </FormField>
    <FormField label="Unit (optional)" :error="errors.unit">
      <template #default="{ id }">
        <input :id="id" v-model="values.unit" class="input" maxlength="20" />
      </template>
    </FormField>
    <label class="flex items-center gap-2 text-sm">
      <input v-model="values.is_required" type="checkbox" /> Required
    </label>
    <label class="flex items-center gap-2 text-sm">
      <input v-model="values.is_active" type="checkbox" /> Active
    </label>
    <ErrorMessage class="md:col-span-3" :message="message" />
    <div class="flex gap-2 md:col-span-3">
      <button type="submit" class="btn-primary" :disabled="submitting">Save</button>
      <button type="button" class="btn-secondary" @click="showForm = false">Cancel</button>
    </div>
  </form>

  <DataTable :columns="columns" :rows="rows" :loading="loading" empty-text="No fields yet.">
    <template #category="{ row }">{{ capitalize(row.category) }}</template>
    <template #unit="{ row }">{{ row.unit || '-' }}</template>
    <template #is_required="{ row }">{{ row.is_required ? 'Yes' : 'No' }}</template>
    <template #is_active="{ row }"><StatusBadge :active="row.is_active" /></template>
    <template #actions="{ row }">
      <button type="button" class="link" @click="open(row)">Edit</button>
    </template>
  </DataTable>
</template>
