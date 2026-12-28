<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, useRoute, useRouter } from 'vue-router'
import GroupPicker from '@/components/GroupPicker.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { Customer, Group } from '@/types'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const id = computed(() => (route.name === 'customer-edit' ? String(route.params.id) : null))
type Owner = Pick<Customer, 'id' | 'name' | 'is_active'>
type NumberField = 'mobile_number' | 'alternate_mobile_number'
const numberFields: { key: NumberField; label: string; required: boolean }[] = [
  { key: 'mobile_number', label: 'Mobile number', required: true },
  { key: 'alternate_mobile_number', label: 'Alternate mobile (optional)', required: false },
]
/** Who already has the number typed in each field. */
const taken = ref<Partial<Record<NumberField, Owner>>>({})
const loading = ref(false)
const auth = useAuthStore()
/** Groups to join once a new customer has been saved. */
const joining = ref<Group[]>([])
const canJoin = computed(() => !id.value && auth.can('groups.view') && auth.can('groups.attach'))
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
  taken.value = {}
  joining.value = []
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

/** Warns as soon as a whole number is typed. Saving checks again on the server. */
async function checkNumber(field: NumberField): Promise<void> {
  delete taken.value[field]
  const typed = values[field]
  if (typed.replace(/\D/g, '').length < 10) return
  try {
    const { data } = await api.get<{ data: Customer | null }>('/api/v1/customers/lookup', {
      params: { mobile: typed },
    })
    // Ignore a reply for a number that has since been changed, and the customer being edited.
    if (values[field] === typed && data.data && String(data.data.id) !== id.value) {
      taken.value[field] = data.data
    }
  } catch {
    // A failed check does not block the form.
  }
}

function choose(group: Group): void {
  if (!joining.value.some((chosen) => chosen.id === group.id)) joining.value.push(group)
}

/** The customer is already saved, so a group that fails is reported and can be added later. */
async function joinGroups(customerId: number): Promise<void> {
  for (const group of joining.value) {
    try {
      await api.post(`/api/v1/groups/${group.id}/customers`, { customer_id: customerId })
    } catch (thrown) {
      toast.warning(`Not added to ${group.name}: ${parseError(thrown).message}`)
    }
  }
}

async function save(): Promise<void> {
  const error = await submit(async () => {
    const { data } = id.value
      ? await api.patch<{ data: Customer }>(`/api/v1/customers/${id.value}`, values)
      : await api.post<{ data: Customer }>('/api/v1/customers', values)
    toast.success(id.value ? 'Customer updated.' : 'Customer created.')
    await joinGroups(data.data.id)
    await router.push(`/customers/${data.data.id}`)
  })
  const owner = error?.data.existing_customer as Owner | undefined
  const field = numberFields.find(({ key }) => error?.fields[key])
  if (owner && field) {
    taken.value[field.key] = owner
  }
}

watch(() => route.fullPath, load, { immediate: true })
</script>

<template>
  <PageHeader :title="id ? 'Edit customer' : 'New customer'" />
  <ErrorMessage :message="loadError" />
  <p v-if="loading" class="text-sm text-muted" role="status">Loading...</p>

  <form
    v-else-if="!loadError"
    class="card grid max-w-3xl gap-4 md:grid-cols-2"
    @submit.prevent="save"
  >
    <FormField label="Full name" :error="errors.name">
      <template #default="{ id: fieldId }">
        <input :id="fieldId" v-model="values.name" class="input" maxlength="255" required />
      </template>
    </FormField>
    <div v-for="field in numberFields" :key="field.key">
      <FormField
        :label="field.label"
        :error="errors[field.key]"
        :hint="field.required ? '10-digit Indian number' : undefined"
      >
        <template #default="{ id: fieldId }">
          <input
            :id="fieldId"
            v-model="values[field.key]"
            class="input"
            type="tel"
            inputmode="numeric"
            maxlength="16"
            :required="field.required"
            @input="checkNumber(field.key)"
          />
        </template>
      </FormField>
      <p v-if="taken[field.key]" class="notice mt-2" role="alert">
        {{ taken[field.key]?.name }} already uses this number{{
          taken[field.key]?.is_active ? '' : ' (deactivated)'
        }}.
        <RouterLink class="link" :to="`/customers/${taken[field.key]?.id}`"
          >Open their profile</RouterLink
        >
      </p>
    </div>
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

    <div v-if="canJoin" class="space-y-2 md:col-span-2">
      <GroupPicker label="Groups (optional)" :busy="submitting" @select="choose" />
      <ul class="flex flex-wrap gap-2" aria-label="Chosen groups">
        <li v-for="group in joining" :key="group.id" class="badge-muted flex items-center gap-2">
          {{ group.name }}
          <button
            type="button"
            class="cursor-pointer text-danger"
            :aria-label="`Do not add to ${group.name}`"
            @click="joining = joining.filter((chosen) => chosen.id !== group.id)"
          >
            ✕
          </button>
        </li>
      </ul>
    </div>

    <ErrorMessage class="md:col-span-2" :message="message" />
    <div class="flex gap-2 md:col-span-2">
      <button
        type="submit"
        class="btn-primary"
        :disabled="submitting || Object.keys(taken).length > 0"
      >
        {{ submitting ? 'Saving...' : 'Save' }}
      </button>
      <RouterLink class="btn-secondary" :to="id ? `/customers/${id}` : '/customers'"
        >Cancel</RouterLink
      >
    </div>
  </form>
</template>
