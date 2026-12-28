<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useActivation } from '@/composables/useActivation'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { Group } from '@/types'
import GroupMembers from './GroupMembers.vue'

const route = useRoute()
const auth = useAuthStore()
const group = ref<Group | null>(null)
const error = ref('')
const { setActive } = useActivation('/api/v1/groups', group, 'group')

async function load(): Promise<void> {
  const id = route.params.id
  if (!id) return
  error.value = ''
  try {
    const { data } = await api.get<{ data: Group }>(`/api/v1/groups/${id}`)
    group.value = data.data
  } catch (thrown) {
    group.value = null
    error.value = parseError(thrown).message
  }
}

watch(() => route.params.id, load, { immediate: true })
</script>

<template>
  <ErrorMessage :message="error" />
  <p v-if="!group && !error" class="text-sm text-slate-500" role="status">Loading...</p>

  <template v-if="group">
    <PageHeader :title="group.name" :subtitle="`${group.group_id} · ${group.code}`">
      <RouterLink class="btn-secondary" to="/groups">Back</RouterLink>
      <template v-if="group.is_active">
        <RouterLink
          v-if="auth.can('groups.update')"
          class="btn-primary"
          :to="`/groups/${group.id}/edit`"
          >Edit</RouterLink
        >
        <button
          v-if="auth.can('groups.delete')"
          type="button"
          class="btn-danger"
          @click="setActive(false)"
        >
          Deactivate
        </button>
      </template>
      <button
        v-else-if="auth.can('groups.delete')"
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
        <dd><StatusBadge :active="group.is_active" /></dd>
      </div>
      <div>
        <dt class="text-slate-500">Customers</dt>
        <dd>{{ group.customers_count }}</dd>
      </div>
      <div>
        <dt class="text-slate-500">Contact person</dt>
        <dd>{{ group.contact_person || '-' }}</dd>
      </div>
      <div>
        <dt class="text-slate-500">Contact number</dt>
        <dd>{{ group.contact_number || '-' }}</dd>
      </div>
      <div>
        <dt class="text-slate-500">Address</dt>
        <dd>{{ group.address || '-' }}</dd>
      </div>
      <div class="md:col-span-2">
        <dt class="text-slate-500">Description</dt>
        <dd class="whitespace-pre-line">{{ group.description || '-' }}</dd>
      </div>
    </dl>

    <!-- The member list is customer data, so it needs that permission too. -->
    <GroupMembers
      v-if="auth.can('customers.view')"
      :key="group.id"
      :group="group"
      @changed="load"
    />

    <section class="card">
      <h3 class="font-semibold text-slate-900">Purchase history</h3>
      <p class="mt-2 text-sm text-slate-500">Not available yet.</p>
    </section>
  </template>
</template>
