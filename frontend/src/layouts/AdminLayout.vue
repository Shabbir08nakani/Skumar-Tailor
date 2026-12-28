<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const open = ref(false)

// Add a module here once its screens exist.
const links = computed(() =>
  [
    { to: '/', label: 'Dashboard', show: auth.can('dashboard.view') },
    { to: '/customers', label: 'Customers', show: auth.can('customers.view') },
    { to: '/groups', label: 'Groups', show: auth.can('groups.view') },
    { to: '/measurements', label: 'Measurements', show: auth.can('measurements.view') },
    { to: '/admins', label: 'Admin Management', show: auth.can('admins.view') },
    { to: '/roles', label: 'Staff Roles', show: auth.isSuperAdmin },
    { to: '/settings/measurement-fields', label: 'Measurement Fields', show: auth.isSuperAdmin },
  ].filter((link) => link.show),
)

watch(
  () => route.fullPath,
  () => (open.value = false),
)

async function logout(): Promise<void> {
  await auth.logout()
  await router.push({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen bg-slate-50">
    <header
      class="flex items-center justify-between border-b border-slate-200 bg-white px-5 py-3 md:hidden"
    >
      <span class="font-semibold text-slate-900">Skumar-Tailor</span>
      <button type="button" class="btn-secondary" :aria-expanded="open" @click="open = !open">
        Menu
      </button>
    </header>
    <aside
      class="border-b border-slate-200 bg-white p-5 md:fixed md:inset-y-0 md:left-0 md:block md:w-64 md:border-r"
      :class="open ? 'block' : 'hidden'"
    >
      <h1 class="hidden text-lg font-semibold text-slate-900 md:block">Skumar-Tailor</h1>
      <nav class="space-y-1 md:mt-8">
        <RouterLink
          v-for="link in links"
          :key="link.to"
          :to="link.to"
          class="block rounded px-3 py-2 text-sm text-slate-700 hover:bg-slate-100"
          :exact-active-class="link.to === '/' ? 'bg-slate-100 font-semibold' : ''"
          :active-class="link.to === '/' ? '' : 'bg-slate-100 font-semibold'"
        >
          {{ link.label }}
        </RouterLink>
      </nav>
      <p class="mt-8 text-xs text-slate-500">{{ auth.admin?.name }}</p>
      <button type="button" class="mt-1 text-sm text-red-600" @click="logout">Logout</button>
    </aside>
    <main class="space-y-6 p-5 md:ml-64 md:p-8">
      <RouterView />
    </main>
  </div>
</template>
