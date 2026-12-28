<script setup lang="ts">
import { useToast } from '@/composables/useToast'
import { parseError } from '@/services/errors'
import { computed, ref, useTemplateRef, watch } from 'vue'
import { RouterLink, RouterView, useRoute, useRouter } from 'vue-router'
import BrandLogo from '@/components/brand/BrandLogo.vue'
import AppIcon, { type IconName } from '@/components/ui/AppIcon.vue'
import ThemePicker from '@/components/ui/ThemePicker.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const toast = useToast()
const route = useRoute()
const router = useRouter()
const open = ref(false)

type NavLink = { to: string; label: string; icon: IconName; show: boolean }

// Add a module here once its screens exist.
const sections = computed(() => {
  const all: { title: string; links: NavLink[] }[] = [
    {
      title: 'Shop',
      links: [
        { to: '/', label: 'Dashboard', icon: 'dashboard', show: auth.can('dashboard.view') },
        {
          to: '/customers',
          label: 'Customers',
          icon: 'customers',
          show: auth.can('customers.view'),
        },
        { to: '/groups', label: 'Groups', icon: 'groups', show: auth.can('groups.view') },
        { to: '/orders', label: 'Orders', icon: 'orders', show: auth.can('orders.view') },
        {
          to: '/measurements',
          label: 'Measurements',
          icon: 'measurements',
          show: auth.can('measurements.view'),
        },
        {
          to: '/inventory',
          label: 'Inventory',
          icon: 'inventory',
          show: auth.can('inventory.view'),
        },
      ],
    },
    {
      title: 'Manage',
      links: [
        { to: '/admins', label: 'Admin Management', icon: 'admins', show: auth.can('admins.view') },
        { to: '/settings', label: 'Settings', icon: 'settings', show: auth.isSuperAdmin },
      ],
    },
  ]

  return all
    .map((section) => ({ ...section, links: section.links.filter((link) => link.show) }))
    .filter((section) => section.links.length)
})

const initials = computed(() =>
  (auth.admin?.name ?? '')
    .split(/\s+/)
    .slice(0, 2)
    .map((part) => part.charAt(0).toUpperCase())
    .join(''),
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
  try {
    await auth.logout()
  } catch (thrown) {
    // An ended session has already gone to the sign-in page.
    if (auth.isAuthenticated) toast.error(parseError(thrown).message)
    return
  }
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
    <header class="flex items-center justify-between bg-brand px-4 py-3 text-on-brand md:hidden">
      <BrandLogo inverted class="h-9" />
      <button
        type="button"
        class="cursor-pointer rounded-control p-2 hover:bg-on-brand/10"
        aria-label="Menu"
        :aria-expanded="open"
        @click="open = !open"
      >
        <AppIcon name="menu" />
      </button>
    </header>
    <aside
      class="flex-col overflow-y-auto bg-brand p-4 text-on-brand md:fixed md:inset-y-0 md:left-0 md:flex md:w-64"
      :class="open ? 'flex' : 'hidden'"
    >
      <BrandLogo inverted class="mb-6 hidden h-12 self-start md:block" />
      <nav class="space-y-5" aria-label="Main">
        <div v-for="section in sections" :key="section.title" class="space-y-1">
          <p class="px-3 text-xs font-medium tracking-widest text-on-brand/60 uppercase">
            {{ section.title }}
          </p>
          <RouterLink
            v-for="link in section.links"
            :key="link.to"
            :to="link.to"
            class="flex items-center gap-3 rounded-control px-3 py-2 text-sm text-on-brand/85 hover:bg-on-brand/10"
            :exact-active-class="
              link.to === '/' ? 'bg-on-brand/15 font-semibold text-on-brand!' : ''
            "
            :active-class="link.to === '/' ? '' : 'bg-on-brand/15 font-semibold text-on-brand!'"
          >
            <AppIcon :name="link.icon" />
            {{ link.label }}
          </RouterLink>
        </div>
      </nav>
      <div class="mt-auto space-y-4 border-t border-on-brand/15 pt-4">
        <ThemePicker class="px-1" />
        <div class="flex items-center gap-3">
          <span
            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gold text-sm font-semibold text-brand"
            aria-hidden="true"
            >{{ initials }}</span
          >
          <RouterLink
            to="/account"
            class="min-w-0 flex-1 truncate text-sm underline-offset-4 hover:underline"
            title="My account and password"
            >{{ auth.admin?.name }}</RouterLink
          >
          <button
            type="button"
            class="cursor-pointer rounded-control p-2 hover:bg-on-brand/10"
            aria-label="Logout"
            title="Logout"
            @click="logout"
          >
            <AppIcon name="logout" />
          </button>
        </div>
      </div>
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
