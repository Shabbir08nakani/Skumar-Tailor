<script setup lang="ts">
import { computed, ref } from 'vue'
import { RouterLink } from 'vue-router'
import GroupPicker from '@/components/GroupPicker.vue'
import { useConfirm } from '@/composables/useConfirm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { Customer, Group } from '@/types'

/** The groups on a customer's profile, with adding and removing. */
const props = defineProps<{ customer: Customer }>()
const emit = defineEmits<{ changed: [] }>()

const auth = useAuthStore()
const toast = useToast()
const { confirm } = useConfirm()
const busy = ref(false)
const groups = computed(() => props.customer.groups ?? [])

async function change(action: () => Promise<unknown>, done: string): Promise<void> {
  if (busy.value) return
  busy.value = true
  try {
    await action()
    toast.success(done)
    emit('changed')
  } catch (thrown) {
    toast.error(parseError(thrown).message)
  } finally {
    busy.value = false
  }
}

function add(group: Group): Promise<void> {
  return change(
    () => api.post(`/api/v1/groups/${group.id}/customers`, { customer_id: props.customer.id }),
    `Added to ${group.name}.`,
  )
}

async function remove(group: { id: number; name: string }): Promise<void> {
  const ok = await confirm({
    title: 'Remove from group',
    message: `${props.customer.name} will be removed from ${group.name}. Neither is deleted.`,
    confirmLabel: 'Remove',
    danger: true,
  })
  if (ok) {
    await change(
      () => api.delete(`/api/v1/groups/${group.id}/customers/${props.customer.id}`),
      `Removed from ${group.name}.`,
    )
  }
}
</script>

<template>
  <section class="card space-y-3">
    <h3 class="font-semibold text-ink">Groups</h3>
    <ul v-if="groups.length" class="flex flex-wrap gap-2">
      <li v-for="group in groups" :key="group.id" class="badge-muted flex items-center gap-2">
        <RouterLink class="link" :to="`/groups/${group.id}`"
          >{{ group.name }} ({{ group.code }})</RouterLink
        >
        <button
          v-if="auth.can('groups.detach')"
          type="button"
          class="cursor-pointer text-danger"
          :disabled="busy"
          :aria-label="`Remove from ${group.name}`"
          @click="remove(group)"
        >
          ✕
        </button>
      </li>
    </ul>
    <p v-else class="text-sm text-muted">Not in any group.</p>
    <GroupPicker
      v-if="customer.is_active && auth.can('groups.attach') && auth.can('groups.view')"
      label="Add to a group"
      :busy="busy"
      @select="add"
    />
  </section>
</template>
