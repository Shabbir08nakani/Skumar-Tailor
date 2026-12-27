<script setup lang="ts">
import { onMounted, ref } from 'vue'
import { api } from '@/services/api'

interface AdminRow {
  id: number
  name: string
  email: string
  is_active: boolean
  roles: string[]
}

const admins = ref<AdminRow[]>([])
const loading = ref(false)
const error = ref('')
const form = ref({ name: '', email: '', password: '', password_confirmation: '', role: 'Staff', is_active: true })

async function loadAdmins(): Promise<void> {
  loading.value = true
  error.value = ''
  try {
    const response = await api.get<{ data: AdminRow[] }>('/api/v1/admins')
    admins.value = response.data.data
  } catch {
    error.value = 'Unable to load administrators.'
  } finally {
    loading.value = false
  }
}

async function createAdmin(): Promise<void> {
  error.value = ''
  try {
    await api.post('/api/v1/admins', form.value)
    form.value = { name: '', email: '', password: '', password_confirmation: '', role: 'Staff', is_active: true }
    await loadAdmins()
  } catch {
    error.value = 'Unable to create administrator. Check the form and password requirements.'
  }
}

async function setActive(admin: AdminRow, active: boolean): Promise<void> {
  try {
    await api.post(`/api/v1/admins/${admin.id}/${active ? 'activate' : 'deactivate'}`)
    await loadAdmins()
  } catch {
    error.value = 'Unable to change administrator status.'
  }
}

onMounted(loadAdmins)
</script>

<template>
  <div class="min-h-screen bg-slate-50 p-8">
    <div class="mx-auto max-w-5xl">
      <h1 class="text-2xl font-semibold text-slate-900">Admin Management</h1>

      <form class="mt-6 grid gap-3 rounded-lg border border-slate-200 bg-white p-5 md:grid-cols-5" @submit.prevent="createAdmin">
        <input v-model="form.name" placeholder="Name" required class="rounded border border-slate-300 px-3 py-2" />
        <input v-model="form.email" type="email" placeholder="Email" required class="rounded border border-slate-300 px-3 py-2" />
        <input v-model="form.password" type="password" minlength="12" placeholder="Password" required class="rounded border border-slate-300 px-3 py-2" />
        <input v-model="form.password_confirmation" type="password" minlength="12" placeholder="Confirm password" required class="rounded border border-slate-300 px-3 py-2" />
        <button type="submit" class="rounded bg-slate-900 px-4 py-2 text-sm text-white">Create admin</button>
      </form>

      <p v-if="error" class="mt-4 rounded bg-red-50 px-3 py-2 text-sm text-red-700">{{ error }}</p>

      <div class="mt-6 overflow-x-auto rounded-lg border border-slate-200 bg-white">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-slate-200 bg-slate-50">
            <tr><th class="p-3">Name</th><th>Email</th><th>Role</th><th>Status</th><th>Action</th></tr>
          </thead>
          <tbody>
            <tr v-for="admin in admins" :key="admin.id" class="border-b border-slate-100">
              <td class="p-3">{{ admin.name }}</td>
              <td>{{ admin.email }}</td>
              <td>{{ admin.roles.join(', ') }}</td>
              <td>{{ admin.is_active ? 'Active' : 'Inactive' }}</td>
              <td>
                <button v-if="admin.is_active" type="button" class="text-red-600" @click="setActive(admin, false)">Deactivate</button>
                <button v-else type="button" class="text-green-700" @click="setActive(admin, true)">Activate</button>
              </td>
            </tr>
            <tr v-if="!loading && admins.length === 0"><td colspan="5" class="p-6 text-center text-slate-500">No administrators found.</td></tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>
