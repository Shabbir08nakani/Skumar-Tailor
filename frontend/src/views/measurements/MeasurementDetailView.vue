<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import MeasurementHistory from '@/components/measurements/MeasurementHistory.vue'
import MeasurementInputs from '@/components/measurements/MeasurementInputs.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { useConfirm } from '@/composables/useConfirm'
import { useMeasurementForm } from '@/composables/useMeasurementForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { Measurement } from '@/types'

const route = useRoute()
const auth = useAuthStore()
const toast = useToast()
const { confirm } = useConfirm()
const record = ref<Measurement | null>(null)
const editing = ref(false)
const loadError = ref('')
const { values, errors, message, submitting, submit, fields, loadFields, fill } =
  useMeasurementForm()

async function load(): Promise<void> {
  const id = route.params.id
  if (!id) return
  record.value = null
  editing.value = false
  loadError.value = ''
  try {
    const [{ data }] = await Promise.all([
      api.get<{ data: Measurement }>(`/api/v1/measurements/${id}`),
      loadFields(),
    ])
    record.value = data.data
    fill(data.data)
  } catch (thrown) {
    loadError.value = parseError(thrown).message
  }
}

/** The record stays read-only until this is pressed, and confirmed if an order uses it. */
async function edit(): Promise<void> {
  if (record.value?.is_used) {
    const ok = await confirm({
      title: 'Edit a used measurement?',
      message:
        'This measurement is already used in an order. Are you sure you want to edit it? The old version is kept.',
      confirmLabel: 'Yes, edit',
    })
    if (!ok) return
  }
  editing.value = true
}

function cancel(): void {
  if (record.value) fill(record.value)
  editing.value = false
}

async function save(): Promise<void> {
  const target = record.value
  if (!target || !editing.value) return
  await submit(async () => {
    const { data } = await api.patch<{ data: Measurement }>(`/api/v1/measurements/${target.id}`, {
      ...values,
      // Editing was confirmed in edit() when the record is in use.
      confirm_used: target.is_used,
    })
    record.value = data.data
    fill(data.data)
    editing.value = false
    toast.success('Measurement saved.')
  })
}

watch(() => route.params.id, load, { immediate: true })
</script>

<template>
  <ErrorMessage :message="loadError" />
  <p v-if="!record && !loadError" class="text-sm text-slate-500" role="status">Loading...</p>

  <template v-if="record?.customer">
    <PageHeader title="Measurement" :subtitle="record.customer.name">
      <RouterLink class="btn-secondary" :to="`/customers/${record.customer.id}`"
        >Customer profile</RouterLink
      >
      <button
        v-if="!editing && record.customer.is_active && auth.can('measurements.update')"
        type="button"
        class="btn-primary"
        @click="edit"
      >
        Edit
      </button>
    </PageHeader>

    <p v-if="record.is_used" class="rounded border border-amber-300 bg-amber-50 p-3 text-sm">
      This measurement is used in an order.
    </p>

    <form class="card space-y-4" @submit.prevent="save">
      <MeasurementInputs
        :fields="fields"
        :model-value="values"
        :errors="errors"
        :readonly="!editing"
      />
      <ErrorMessage :message="message" />
      <div v-if="editing" class="flex gap-2">
        <button type="submit" class="btn-primary" :disabled="submitting">
          {{ submitting ? 'Saving...' : 'Save changes' }}
        </button>
        <button type="button" class="btn-secondary" @click="cancel">Cancel</button>
      </div>
    </form>

    <MeasurementHistory :versions="record.history ?? []" />
  </template>
</template>
