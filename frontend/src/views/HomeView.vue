<script setup lang="ts">
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const router = useRouter()

async function logout(): Promise<void> {
  await auth.logout()
  await router.push({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen bg-slate-50">
    <aside class="fixed inset-y-0 left-0 w-64 border-r border-slate-200 bg-white p-5">
      <h1 class="text-lg font-semibold text-slate-900">Skumar-Tailor</h1>
      <nav class="mt-8 space-y-2">
        <RouterLink class="block rounded px-3 py-2 text-sm text-slate-700 hover:bg-slate-100" to="/">Dashboard</RouterLink>
        <RouterLink
          v-if="auth.admin?.roles.includes('Super Admin')"
          class="block rounded px-3 py-2 text-sm text-slate-700 hover:bg-slate-100"
          to="/admins"
        >
          Admin Management
        </RouterLink>
      </nav>
      <button class="mt-8 text-sm text-red-600" type="button" @click="logout">Logout</button>
    </aside>
    <main class="ml-64 p-8">
      <h2 class="text-2xl font-semibold text-slate-900">Dashboard</h2>
      <p class="mt-2 text-slate-600">Welcome, {{ auth.admin?.name }}.</p>
    </main>
  </div>
</template>
