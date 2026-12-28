<script setup lang="ts">
import { onMounted, ref } from 'vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { useForm } from '@/composables/useForm'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import type { Role } from '@/types'

const toast = useToast()
const roles = ref<Role[]>([])
const available = ref<string[]>([])
const editing = ref<Role | null>(null)
const showForm = ref(false)
const error = ref('')
const { values, errors, message, submitting, reset, submit } = useForm(() => ({
  name: '',
  permissions: [] as string[],
}))

/** "customers.create" reads as "Customers: create". */
function label(permission: string): string {
  const [module = '', action = ''] = permission.split('.')
  const name = action === 'delete' ? 'deactivate' : action
  return `${module.charAt(0).toUpperCase()}${module.slice(1)}: ${name}`
}

async function load(): Promise<void> {
  error.value = ''
  try {
    const { data } = await api.get<{ data: Role[]; meta: { assignable_permissions: string[] } }>(
      '/api/v1/roles',
    )
    roles.value = data.data
    available.value = data.meta.assignable_permissions
  } catch (thrown) {
    error.value = parseError(thrown).message
  }
}

function open(role: Role | null): void {
  editing.value = role
  reset(role ? { name: role.name, permissions: [...role.permissions] } : {})
  showForm.value = true
}

async function save(): Promise<void> {
  await submit(async () => {
    if (editing.value) await api.patch(`/api/v1/roles/${editing.value.id}`, values)
    else await api.post('/api/v1/roles', values)
    toast.success('Role saved.')
    showForm.value = false
    await load()
  })
}

onMounted(load)
</script>

<template>
  <PageHeader
    title="Staff Roles"
    subtitle="Choose what each role can do, then assign it under Admin Management."
  >
    <button type="button" class="btn-primary" @click="open(null)">New role</button>
  </PageHeader>
  <ErrorMessage :message="error" />

  <form v-if="showForm" class="card space-y-4" @submit.prevent="save">
    <FormField label="Role name" :error="errors.name">
      <template #default="{ id }">
        <input
          :id="id"
          v-model="values.name"
          class="input max-w-sm"
          maxlength="50"
          required
          :disabled="editing?.is_renamable === false"
        />
      </template>
    </FormField>
    <fieldset class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
      <legend class="mb-2 text-sm font-medium text-slate-700">Permissions</legend>
      <label
        v-for="permission in available"
        :key="permission"
        class="flex items-center gap-2 text-sm"
      >
        <input v-model="values.permissions" type="checkbox" :value="permission" />
        {{ label(permission) }}
      </label>
    </fieldset>
    <ErrorMessage :message="message" />
    <div class="flex gap-2">
      <button type="submit" class="btn-primary" :disabled="submitting">Save</button>
      <button type="button" class="btn-secondary" @click="showForm = false">Cancel</button>
    </div>
  </form>

  <section
    v-for="role in roles"
    :key="role.id"
    class="card flex flex-wrap items-start justify-between gap-4"
  >
    <div>
      <h3 class="font-semibold text-slate-900">{{ role.name }}</h3>
      <p class="mt-1 text-sm text-slate-600">
        {{
          !role.is_editable
            ? 'Full access'
            : role.permissions.map(label).join(', ') || 'No permissions'
        }}
      </p>
    </div>
    <button v-if="role.is_editable" type="button" class="btn-secondary" @click="open(role)">
      Edit
    </button>
  </section>
</template>
