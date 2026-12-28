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
import type { Group } from '@/types'

const route = useRoute()
const router = useRouter()
const toast = useToast()
const id = computed(() => (route.name === 'group-edit' ? String(route.params.id) : null))
const loading = ref(false)
const loadError = ref('')

const { values, errors, message, submitting, reset, submit } = useForm(() => ({
  name: '',
  code: '',
  description: '',
  contact_person: '',
  contact_number: '',
  address: '',
}))

async function load(): Promise<void> {
  reset()
  loadError.value = ''
  if (!id.value) return
  loading.value = true
  try {
    const { data } = await api.get<{ data: Group }>(`/api/v1/groups/${id.value}`)
    const group = data.data
    reset({
      name: group.name,
      code: group.code,
      description: group.description ?? '',
      contact_person: group.contact_person ?? '',
      contact_number: group.contact_number ?? '',
      address: group.address ?? '',
    })
  } catch (thrown) {
    loadError.value = parseError(thrown).message
  } finally {
    loading.value = false
  }
}

async function save(): Promise<void> {
  await submit(async () => {
    const { data } = id.value
      ? await api.patch<{ data: Group }>(`/api/v1/groups/${id.value}`, values)
      : await api.post<{ data: Group }>('/api/v1/groups', values)
    toast.success(id.value ? 'Group updated.' : 'Group created.')
    await router.push(`/groups/${data.data.id}`)
  })
}

watch(() => route.fullPath, load, { immediate: true })
</script>

<template>
  <PageHeader :title="id ? 'Edit group' : 'New group'" />
  <ErrorMessage :message="loadError" />
  <p v-if="loading" class="text-sm text-slate-500" role="status">Loading...</p>

  <form
    v-else-if="!loadError"
    class="card grid max-w-3xl gap-4 md:grid-cols-2"
    @submit.prevent="save"
  >
    <FormField label="Name" :error="errors.name">
      <template #default="{ id: fieldId }">
        <input :id="fieldId" v-model="values.name" class="input" maxlength="255" required />
      </template>
    </FormField>
    <FormField label="Group code" :error="errors.code" hint="Letters, numbers, - and _">
      <template #default="{ id: fieldId }">
        <input :id="fieldId" v-model="values.code" class="input" maxlength="30" required />
      </template>
    </FormField>
    <FormField label="Contact person (optional)" :error="errors.contact_person">
      <template #default="{ id: fieldId }">
        <input :id="fieldId" v-model="values.contact_person" class="input" maxlength="255" />
      </template>
    </FormField>
    <FormField
      label="Contact number (optional)"
      :error="errors.contact_number"
      hint="10-digit Indian number"
    >
      <template #default="{ id: fieldId }">
        <input
          :id="fieldId"
          v-model="values.contact_number"
          class="input"
          type="tel"
          inputmode="numeric"
          maxlength="16"
        />
      </template>
    </FormField>
    <FormField class="md:col-span-2" label="Address (optional)" :error="errors.address">
      <template #default="{ id: fieldId }">
        <input :id="fieldId" v-model="values.address" class="input" maxlength="500" />
      </template>
    </FormField>
    <FormField class="md:col-span-2" label="Description (optional)" :error="errors.description">
      <template #default="{ id: fieldId }">
        <textarea
          :id="fieldId"
          v-model="values.description"
          class="input"
          rows="3"
          maxlength="2000"
        />
      </template>
    </FormField>

    <ErrorMessage class="md:col-span-2" :message="message" />
    <div class="flex gap-2 md:col-span-2">
      <button type="submit" class="btn-primary" :disabled="submitting">
        {{ submitting ? 'Saving...' : 'Save' }}
      </button>
      <RouterLink class="btn-secondary" :to="id ? `/groups/${id}` : '/groups'">Cancel</RouterLink>
    </div>
  </form>
</template>
