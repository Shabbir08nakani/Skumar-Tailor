<script setup lang="ts">
import { computed } from 'vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import type { Admin } from '@/types'
import { capitalize, readable } from '@/utils/format'

/** An admin's role, sign-in history and what they are allowed to do. */
const props = defineProps<{ admin: Admin }>()

const areas = computed(() => {
  const areas: Record<string, string[]> = {}
  for (const permission of props.admin.permissions) {
    const [area = '', action = ''] = permission.split('.')
    ;(areas[area] ??= []).push(readable(action).toLowerCase())
  }
  return areas
})
const when = (value: string | null) =>
  value
    ? new Date(value).toLocaleString('en-IN', { dateStyle: 'medium', timeStyle: 'short' })
    : 'Never'
</script>

<template>
  <section class="card space-y-4 text-sm">
    <h3 class="text-base font-semibold">Access</h3>
    <dl class="grid grid-cols-2 gap-3">
      <div>
        <dt class="text-muted">Role</dt>
        <dd>{{ admin.roles.join(', ') || '-' }}</dd>
      </div>
      <div>
        <dt class="text-muted">Status</dt>
        <dd><StatusBadge :active="admin.is_active" /></dd>
      </div>
      <div>
        <dt class="text-muted">Last sign-in</dt>
        <dd>{{ when(admin.last_login_at) }}</dd>
      </div>
      <div>
        <dt class="text-muted">Added</dt>
        <dd>{{ when(admin.created_at) }}</dd>
      </div>
    </dl>
    <div>
      <p class="text-muted">Allowed to</p>
      <ul class="mt-1 space-y-1">
        <li v-for="(actions, area) in areas" :key="area">
          <span class="font-medium">{{ capitalize(readable(String(area))) }}:</span>
          {{ actions.join(', ') }}
        </li>
      </ul>
    </div>
  </section>
</template>
