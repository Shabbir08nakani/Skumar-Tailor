<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useConfirm } from '@/composables/useConfirm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { Customer } from '@/types'

const route = useRoute()
const auth = useAuthStore()
const toast = useToast()
const { confirm } = useConfirm()
const customer = ref<Customer | null>(null)
const error = ref('')

// Each section fills in when its module is built.
const upcoming = ['Purchase history', 'Measurement history', 'Groups']

async function load(): Promise<void> {
  if (!route.params.id) return
  customer.value = null
  error.value = ''
  try {
    const { data } = await api.get<{ data: Customer }>(`/api/v1/customers/${route.params.id}`)
    customer.value = data.data
  } catch (thrown) {
    error.value = parseError(thrown).message
  }
}

async function setActive(active: boolean): Promise<void> {
  const target = customer.value
  if (!target) return
  const ok = await confirm({
    title: active ? 'Reactivate customer' : 'Deactivate customer',
    message: active
      ? `${target.name} will be available for use again.`
      : `${target.name} will be marked inactive. Their record and history are kept.`,
    confirmLabel: active ? 'Reactivate' : 'Deactivate',
    danger: !active,
  })
  if (!ok) return
  try {
    const url = `/api/v1/customers/${target.id}`
    const { data } = active
      ? await api.post<{ data: Customer }>(`${url}/reactivate`)
      : await api.delete<{ data: Customer }>(url)
    customer.value = data.data
    toast.success(active ? 'Customer reactivated.' : 'Customer deactivated.')
  } catch (thrown) {
    toast.error(parseError(thrown).message)
  }
}

watch(() => route.params.id, load, { immediate: true })
</script>

<template>
  <ErrorMessage :message="error" />
  <p v-if="!customer && !error" class="text-sm text-slate-500" role="status">Loading...</p>

  <template v-if="customer">
    <PageHeader :title="customer.name" :subtitle="customer.customer_id">
      <RouterLink class="btn-secondary" to="/customers">Back</RouterLink>
      <template v-if="customer.is_active">
        <RouterLink
          v-if="auth.can('customers.update')"
          class="btn-primary"
          :to="`/customers/${customer.id}/edit`"
          >Edit</RouterLink
        >
        <button
          v-if="auth.can('customers.delete')"
          type="button"
          class="btn-danger"
          @click="setActive(false)"
        >
          Deactivate
        </button>
      </template>
      <button
        v-else-if="auth.can('customers.delete')"
        type="button"
        class="btn-primary"
        @click="setActive(true)"
      >
        Reactivate
      </button>
    </PageHeader>

    <dl class="card grid gap-4 text-sm md:grid-cols-2">
      <div>
        <dt class="text-slate-500">Status</dt>
        <dd><StatusBadge :active="customer.is_active" /></dd>
      </div>
      <div>
        <dt class="text-slate-500">Mobile</dt>
        <dd>{{ customer.mobile_number }}</dd>
      </div>
      <div>
        <dt class="text-slate-500">Alternate mobile</dt>
        <dd>{{ customer.alternate_mobile_number || '-' }}</dd>
      </div>
      <div>
        <dt class="text-slate-500">Address</dt>
        <dd>{{ customer.address }}</dd>
      </div>
      <div>
        <dt class="text-slate-500">Added</dt>
        <dd>{{ new Date(customer.created_at).toLocaleDateString('en-IN') }}</dd>
      </div>
      <div class="md:col-span-2">
        <dt class="text-slate-500">Notes</dt>
        <dd class="whitespace-pre-line">{{ customer.notes || '-' }}</dd>
      </div>
    </dl>

    <div class="grid gap-4 md:grid-cols-3">
      <section v-for="title in upcoming" :key="title" class="card">
        <h3 class="font-semibold text-slate-900">{{ title }}</h3>
        <p class="mt-2 text-sm text-slate-500">Not available yet.</p>
      </section>
    </div>
  </template>
</template>
