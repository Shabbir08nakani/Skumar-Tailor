<script setup lang="ts">
import { computed, ref, useTemplateRef, watch } from 'vue'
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
    { to: '/orders', label: 'Orders', show: auth.can('orders.view') },
    { to: '/measurements', label: 'Measurements', show: auth.can('measurements.view') },
    { to: '/inventory', label: 'Inventory', show: auth.can('inventory.view') },
    { to: '/admins', label: 'Admin Management', show: auth.can('admins.view') },
    { to: '/settings', label: 'Settings', show: auth.isSuperAdmin },
  ].filter((link) => link.show),
)

const content = useTemplateRef<HTMLElement>('content')

watch(
  () => route.path,
  () => {
    open.value = false
    // Keyboard and screen-reader users start at the new page, not back in the menu.
    content.value?.focus({ preventScroll: true })
  },
)

async function logout(): Promise<void> {
  await auth.logout()
  await router.push({ name: 'login' })
}
</script>

<template>
  <div class="min-h-screen">
    <a
      href="#content"
      class="btn-primary sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50"
      >Skip to content</a
    >
    <header
      class="flex items-center justify-between border-b border-line bg-surface px-5 py-3 md:hidden"
    >
      <span class="font-semibold text-ink">Skumar-Tailor</span>
      <button type="button" class="btn-secondary" :aria-expanded="open" @click="open = !open">
        Menu
      </button>
    </header>
    <aside
      class="border-b border-line bg-surface p-5 md:fixed md:inset-y-0 md:left-0 md:block md:w-64 md:border-r"
      :class="open ? 'block' : 'hidden'"
    >
      <h1 class="hidden text-lg font-semibold text-ink md:block">Skumar-Tailor</h1>
      <nav class="space-y-1 md:mt-8" aria-label="Main">
        <RouterLink
          v-for="link in links"
          :key="link.to"
          :to="link.to"
          class="block rounded-control px-3 py-2 text-sm text-ink hover:bg-accent-soft"
          :exact-active-class="link.to === '/' ? 'bg-accent-soft font-semibold text-accent' : ''"
          :active-class="link.to === '/' ? '' : 'bg-accent-soft font-semibold text-accent'"
        >
          {{ link.label }}
        </RouterLink>
      </nav>
      <p class="mt-8 text-xs text-muted">{{ auth.admin?.name }}</p>
      <button type="button" class="mt-1 text-sm text-danger" @click="logout">Logout</button>
    </aside>
    <main
      id="content"
      ref="content"
      tabindex="-1"
      class="space-y-6 p-5 outline-none md:ml-64 md:p-8"
    >
      <RouterView />
    </main>
  </div>
</template>
