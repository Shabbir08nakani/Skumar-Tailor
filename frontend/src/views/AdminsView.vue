<script setup lang="ts">
import { computed, onMounted, ref } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import DataTable from '@/components/ui/DataTable.vue'
import ErrorMessage from '@/components/ui/ErrorMessage.vue'
import FormField from '@/components/ui/FormField.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { useConfirm } from '@/composables/useConfirm'
import { useForm } from '@/composables/useForm'
import { useList } from '@/composables/useList'
import { useToast } from '@/composables/useToast'
import { api } from '@/services/api'
import { parseError } from '@/services/errors'
import { useAuthStore } from '@/stores/auth'
import type { Admin, Column, Role } from '@/types'

const auth = useAuthStore()
const route = useRoute()
const toast = useToast()
const { confirm } = useConfirm()
const { query, rows, meta, loading, error, load, toggleSort } = useList<Admin>('/api/v1/admins')

const roleNames = ref<string[]>(['Super Admin', 'Staff'])
const editing = ref<Admin | null>(null)
const showForm = ref(false)
const { values, errors, message, submitting, reset, submit } = useForm(() => ({
  name: '',
  email: '',
  phone: '',
  password: '',
  password_confirmation: '',
  role: 'Staff',
}))

const columns: Column[] = [
  { key: 'name', label: 'Name', sortable: true },
  { key: 'email', label: 'Email', sortable: true },
  { key: 'phone', label: 'Phone' },
  { key: 'roles', label: 'Role' },
  { key: 'last_login_at', label: 'Last sign-in', sortable: true },
  { key: 'is_active', label: 'Status' },
  { key: 'actions', label: 'Actions' },
]
const title = computed(() => (editing.value ? `Edit ${editing.value.name}` : 'New admin'))

function open(admin: Admin | null): void {
  editing.value = admin
  reset(
    admin
      ? {
          name: admin.name,
          email: admin.email,
          phone: admin.phone ?? '',
          role: admin.roles[0] ?? 'Staff',
        }
      : {},
  )
  showForm.value = true
}

async function save(): Promise<void> {
  await submit(async () => {
    const target = editing.value
    const { password, password_confirmation, ...details } = values
    // A blank password on edit keeps the current one.
    const body = password || !target ? { ...details, password, password_confirmation } : details
    if (target) await api.patch(`/api/v1/admins/${target.id}`, body)
    else await api.post('/api/v1/admins', body)
    toast.success(target ? 'Admin updated.' : 'Admin created.')
    showForm.value = false
    await load()
  })
}

async function setActive(admin: Admin, active: boolean): Promise<void> {
  const ok = await confirm({
    title: active ? 'Activate admin' : 'Deactivate admin',
    message: active
      ? `${admin.name} will be able to sign in.`
      : `${admin.name} will be signed out and unable to sign in.`,
    confirmLabel: active ? 'Activate' : 'Deactivate',
    danger: !active,
  })
  if (!ok) return
  try {
    await api.post(`/api/v1/admins/${admin.id}/${active ? 'activate' : 'deactivate'}`)
    toast.success(active ? 'Admin activated.' : 'Admin deactivated.')
    await load()
  } catch (thrown) {
    toast.error(parseError(thrown).message)
  }
}

onMounted(async () => {
  // Arriving from a profile page with Edit.
  if (route.query.edit) {
    try {
      const { data } = await api.get<{ data: Admin }>(`/api/v1/admins/${route.query.edit}`)
      open(data.data)
    } catch (thrown) {
      toast.error(parseError(thrown).message)
    }
  }
  if (!auth.isSuperAdmin) return
  try {
    const { data } = await api.get<{ data: Role[] }>('/api/v1/roles')
    roleNames.value = data.data.map((role) => role.name)
  } catch (thrown) {
    toast.error(parseError(thrown).message)
  }
})
</script>

<template>
  <PageHeader title="Admin Management">
    <button v-if="auth.can('admins.create')" type="button" class="btn-primary" @click="open(null)">
      New admin
    </button>
  </PageHeader>

  <form v-if="showForm" class="card grid gap-4 md:grid-cols-2" @submit.prevent="save">
    <h3 class="font-semibold text-ink md:col-span-2">{{ title }}</h3>
    <FormField label="Name" :error="errors.name">
      <template #default="{ id }"
        ><input :id="id" v-model="values.name" class="input" required
      /></template>
    </FormField>
    <FormField label="Email" :error="errors.email">
      <template #default="{ id }"
        ><input :id="id" v-model="values.email" class="input" type="email" required
      /></template>
    </FormField>
    <FormField label="Phone (optional)" :error="errors.phone">
      <template #default="{ id }"
        ><input :id="id" v-model="values.phone" class="input" type="tel" maxlength="20"
      /></template>
    </FormField>
    <FormField
      label="Password"
      :error="errors.password"
      :hint="
        editing
          ? 'Leave blank to keep the current password'
          : '12+ characters with upper and lower case, a number and a symbol'
      "
    >
      <template #default="{ id }"
        ><input
          :id="id"
          v-model="values.password"
          class="input"
          type="password"
          minlength="12"
          autocomplete="new-password"
          :required="!editing"
      /></template>
    </FormField>
    <FormField label="Confirm password">
      <template #default="{ id }"
        ><input
          :id="id"
          v-model="values.password_confirmation"
          class="input"
          type="password"
          autocomplete="new-password"
          :required="!editing || !!values.password"
      /></template>
    </FormField>
    <FormField label="Role" :error="errors.role">
      <template #default="{ id }">
        <select :id="id" v-model="values.role" class="input">
          <option v-for="name in roleNames" :key="name">{{ name }}</option>
        </select>
      </template>
    </FormField>
    <ErrorMessage class="md:col-span-2" :message="errors.admin ?? message" />
    <div class="flex gap-2 md:col-span-2">
      <button type="submit" class="btn-primary" :disabled="submitting">Save</button>
      <button type="button" class="btn-secondary" @click="showForm = false">Cancel</button>
    </div>
  </form>

  <div class="flex flex-wrap gap-3">
    <input
      v-model="query.search"
      type="search"
      class="input max-w-sm"
      placeholder="Search name or email"
      aria-label="Search admins"
    />
    <select v-model="query.role" class="input max-w-44" aria-label="Filter by role">
      <option value="">All roles</option>
      <option v-for="name in roleNames" :key="name">{{ name }}</option>
    </select>
    <select v-model="query.status" class="input max-w-44" aria-label="Filter by status">
      <option value="">All statuses</option>
      <option value="active">Active</option>
      <option value="inactive">Inactive</option>
    </select>
  </div>

  <ErrorMessage :message="error" />

  <DataTable
    :columns="columns"
    :rows="rows"
    :loading="loading"
    :sort="query.sort"
    :direction="query.direction"
    empty-text="No administrators found."
    @sort="toggleSort"
  >
    <template #name="{ row }">
      <RouterLink class="link" :to="`/admins/${row.id}`">{{ row.name }}</RouterLink>
    </template>
    <template #phone="{ row }">{{ row.phone || '-' }}</template>
    <template #last_login_at="{ row }">{{
      row.last_login_at ? new Date(row.last_login_at).toLocaleDateString('en-IN') : 'Never'
    }}</template>
    <template #roles="{ row }">{{ row.roles.join(', ') }}</template>
    <template #is_active="{ row }"><StatusBadge :active="row.is_active" /></template>
    <template #actions="{ row }">
      <div class="flex gap-3">
        <button v-if="auth.can('admins.update')" type="button" class="link" @click="open(row)">
          Edit
        </button>
        <template v-if="row.id !== auth.admin?.id">
          <button
            v-if="row.is_active && auth.can('admins.deactivate')"
            type="button"
            class="text-danger"
            @click="setActive(row, false)"
          >
            Deactivate
          </button>
          <button
            v-else-if="!row.is_active && auth.can('admins.activate')"
            type="button"
            class="text-success"
            @click="setActive(row, true)"
          >
            Activate
          </button>
        </template>
      </div>
    </template>
  </DataTable>

  <PaginationBar
    :page="meta.current_page"
    :last-page="meta.last_page"
    :total="meta.total"
    @change="query.page = $event"
  />
</template>
