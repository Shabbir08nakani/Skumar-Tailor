<script setup lang="ts">
import { ref, watch } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import AccessSummary from '@/components/account/AccessSummary.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { Admin } from '@/types'

const route = useRoute()
const auth = useAuthStore()
const admin = ref<Admin | null>(null)
const error = ref('')

async function load(): Promise<void> {
  if (!route.params.id) return
  admin.value = null
  error.value = ''
  try {
    const { data } = await api.get<{ data: Admin }>(`/api/v1/admins/${route.params.id}`)
    admin.value = data.data
  } catch (thrown) {
    error.value = parseError(thrown).message
  }
}

watch(() => route.params.id, load, { immediate: true })
</script>

<template>
  <ErrorMessage :message="error" />
  <p v-if="!admin && !error" class="text-sm text-muted" role="status">Loading...</p>

  <template v-if="admin">
    <PageHeader :title="admin.name" :subtitle="admin.email">
      <RouterLink class="btn-secondary" to="/admins">Back</RouterLink>
      <RouterLink
        v-if="auth.can('admins.update')"
        class="btn-primary"
        :to="admin.id === auth.admin?.id ? '/account' : `/admins?edit=${admin.id}`"
        >Edit</RouterLink
      >
    </PageHeader>

    <div class="grid items-start gap-6 lg:grid-cols-2">
      <section class="card text-sm">
        <h3 class="text-base font-semibold">Contact</h3>
        <dl class="mt-4 space-y-3">
          <div>
            <dt class="text-muted">Email</dt>
            <dd>{{ admin.email }}</dd>
          </div>
          <div>
            <dt class="text-muted">Phone</dt>
            <dd>{{ admin.phone || '-' }}</dd>
          </div>
        </dl>
      </section>
      <AccessSummary :admin="admin" />
    </div>
  </template>
</template>
