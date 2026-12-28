<script setup lang="ts">
import { onMounted } from 'vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'

const toast = useToast()
const { values, errors, message, submitting, reset, submit } = useForm(() => ({
  shop_name: '',
  shop_address: '',
  shop_phone: '',
  shop_gstin: '',
  invoice_terms: '',
}))
const fields = [
  { key: 'shop_name', label: 'Shop name', max: 80 },
  { key: 'shop_phone', label: 'Phone (optional)', max: 60 },
  { key: 'shop_gstin', label: 'GSTIN (optional)', max: 20 },
] as const

onMounted(async () => {
  try {
    const { data } = await api.get<{ data: typeof values }>('/api/v1/settings')
    const { shop_name, shop_address, shop_phone, shop_gstin, invoice_terms } = data.data
    reset({ shop_name, shop_address, shop_phone, shop_gstin, invoice_terms })
  } catch (thrown) {
    toast.error(parseError(thrown).message)
  }
})

async function save(): Promise<void> {
  await submit(async () => {
    await api.patch('/api/v1/settings', values)
    toast.success('Shop details saved.')
  })
}
</script>

<template>
  <form class="card grid gap-4 md:grid-cols-3" @submit.prevent="save">
    <div class="md:col-span-3">
      <h3 class="font-semibold">Shop details</h3>
      <p class="text-sm text-muted">Printed on every invoice.</p>
    </div>
    <FormField
      v-for="field in fields"
      :key="field.key"
      :label="field.label"
      :error="errors[field.key]"
    >
      <template #default="{ id }">
        <input
          :id="id"
          v-model="values[field.key]"
          class="input"
          :maxlength="field.max"
          :required="field.key === 'shop_name'"
        />
      </template>
    </FormField>
    <FormField class="md:col-span-3" label="Address (optional)" :error="errors.shop_address">
      <template #default="{ id }">
        <textarea :id="id" v-model="values.shop_address" class="input" rows="2" maxlength="300" />
      </template>
    </FormField>
    <FormField class="md:col-span-3" label="Invoice terms (optional)" :error="errors.invoice_terms">
      <template #default="{ id }">
        <textarea :id="id" v-model="values.invoice_terms" class="input" rows="3" maxlength="1000" />
      </template>
    </FormField>
    <ErrorMessage class="md:col-span-3" :message="message" />
    <div>
      <button type="submit" class="btn-primary" :disabled="submitting">Save shop details</button>
    </div>
  </form>
</template>
