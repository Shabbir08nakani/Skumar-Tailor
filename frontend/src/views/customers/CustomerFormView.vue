<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import type { Customer } from '@/types'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const id = computed(() => (route.name === 'customer-edit' ? String(route.params.id) : null))
const existing = ref<Pick<Customer, 'id' | 'name' | 'is_active'> | null>(null)
const loading = ref(false)
const loadError = ref('')

const { values, errors, message, submitting, reset, submit } = useForm(() => ({
  name: '',
  mobile_number: '',
  alternate_mobile_number: '',
  address: '',
  notes: '',
}))

async function load(): Promise<void> {
  reset()
  existing.value = null
  loadError.value = ''
  if (!id.value) return
  loading.value = true
  try {
    const { data } = await api.get<{ data: Customer }>(`/api/v1/customers/${id.value}`)
    const customer = data.data
    reset({
      name: customer.name,
      mobile_number: customer.mobile_number,
      alternate_mobile_number: customer.alternate_mobile_number ?? '',
      address: customer.address,
      notes: customer.notes ?? '',
    })
  } catch (thrown) {
    loadError.value = parseError(thrown).message
  } finally {
    loading.value = false
  }
}

/** Finds an existing customer before a second profile is typed in. */
async function lookup(): Promise<void> {
  existing.value = null
  if (id.value || values.mobile_number.replace(/\D/g, '').length < 10) return
  try {
    const { data } = await api.get<{ data: Customer | null }>('/api/v1/customers/lookup', {
      params: { mobile: values.mobile_number },
    })
    existing.value = data.data
  } catch {
    // Saving checks again, so a failed lookup does not block the form.
  }
}

async function save(): Promise<void> {
  const error = await submit(async () => {
    const { data } = id.value
      ? await api.patch<{ data: Customer }>(`/api/v1/customers/${id.value}`, values)
      : await api.post<{ data: Customer }>('/api/v1/customers', values)
    toast.success(id.value ? 'Customer updated.' : 'Customer created.')
    await router.push(`/customers/${data.data.id}`)
  })
  if (error?.data.existing_customer) {
    existing.value = error.data.existing_customer as Customer
  }
}

watch(() => route.fullPath, load, { immediate: true })
</script>

<template>
  <PageHeader :title="id ? 'Edit customer' : 'New customer'" />
  <ErrorMessage :message="loadError" />
  <p v-if="loading" class="text-sm text-slate-500" role="status">Loading...</p>

  <form
    v-else-if="!loadError"
    class="card grid max-w-3xl gap-4 md:grid-cols-2"
    @submit.prevent="save"
  >
    <FormField label="Mobile number" :error="errors.mobile_number" hint="10-digit Indian number">
      <template #default="{ id: fieldId }">
        <input
          :id="fieldId"
          v-model="values.mobile_number"
          class="input"
          type="tel"
          inputmode="numeric"
          maxlength="16"
          required
          @blur="lookup"
        />
      </template>
    </FormField>
    <FormField label="Alternate mobile (optional)" :error="errors.alternate_mobile_number">
      <template #default="{ id: fieldId }">
        <input
          :id="fieldId"
          v-model="values.alternate_mobile_number"
          class="input"
          type="tel"
          inputmode="numeric"
          maxlength="16"
        />
      </template>
    </FormField>

    <div
      v-if="existing"
      class="rounded border border-amber-300 bg-amber-50 p-3 text-sm md:col-span-2"
      role="alert"
    >
      {{ existing.name }} already uses this number{{ existing.is_active ? '' : ' (deactivated)' }}.
      <RouterLink class="link" :to="`/customers/${existing.id}`">Open their profile</RouterLink>
    </div>

    <FormField label="Full name" :error="errors.name">
      <template #default="{ id: fieldId }">
        <input :id="fieldId" v-model="values.name" class="input" maxlength="255" required />
      </template>
    </FormField>
    <FormField label="Address" :error="errors.address">
      <template #default="{ id: fieldId }">
        <input :id="fieldId" v-model="values.address" class="input" maxlength="500" required />
      </template>
    </FormField>
    <FormField class="md:col-span-2" label="Notes (optional)" :error="errors.notes">
      <template #default="{ id: fieldId }">
        <textarea :id="fieldId" v-model="values.notes" class="input" rows="3" maxlength="5000" />
      </template>
    </FormField>

    <ErrorMessage class="md:col-span-2" :message="message" />
    <div class="flex gap-2 md:col-span-2">
      <button type="submit" class="btn-primary" :disabled="submitting">
        {{ submitting ? 'Saving...' : 'Save' }}
      </button>
      <RouterLink class="btn-secondary" :to="id ? `/customers/${id}` : '/customers'"
        >Cancel</RouterLink
      >
    </div>
  </form>
</template>
