<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import MeasurementInputs from '@/components/measurements/MeasurementInputs.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { useMeasurementForm } from '@/composables/useMeasurementForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import type { Customer, Measurement } from '@/types'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const customerId = String(route.params.customerId)
const customer = ref<Customer | null>(null)
const loadError = ref('')
const { values, errors, message, submitting, submit, fields, loadFields } = useMeasurementForm()

onMounted(async () => {
  try {
    const [{ data }] = await Promise.all([
      api.get<{ data: Customer }>(`/api/v1/customers/${customerId}`),
      loadFields(),
    ])
    customer.value = data.data
  } catch (thrown) {
    loadError.value = parseError(thrown).message
  }
})

async function save(): Promise<void> {
  await submit(async () => {
    const { data } = await api.post<{ data: Measurement }>(
      `/api/v1/customers/${customerId}/measurements`,
      values,
    )
    toast.success('Measurement saved.')
    await router.push(`/measurements/${data.data.id}`)
  })
}
</script>

<template>
  <PageHeader title="New measurement" :subtitle="customer?.name" />
  <ErrorMessage :message="loadError" />
  <p v-if="!customer && !loadError" class="text-sm text-slate-500" role="status">Loading...</p>

  <form v-if="customer" class="card space-y-4" @submit.prevent="save">
    <MeasurementInputs :fields="fields" :model-value="values" :errors="errors" />
    <ErrorMessage :message="message" />
    <div class="flex gap-2">
      <button type="submit" class="btn-primary" :disabled="submitting">
        {{ submitting ? 'Saving...' : 'Save' }}
      </button>
      <RouterLink class="btn-secondary" :to="`/customers/${customerId}`">Cancel</RouterLink>
    </div>
  </form>
</template>
