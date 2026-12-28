import { ref } from 'vue'
import { createRouter, createWebHistory } from 'vue-router'
import AdminLayout from '@/layouts/AdminLayout.vue'
import { useToast } from '@/composables/useToast'
import { useAuthStore } from '@/stores/auth'

declare module 'vue-router' {
  interface RouteMeta {
    requiresAuth?: boolean
    guestOnly?: boolean
    permission?: string
    superAdmin?: boolean
    title?: string
  }
}

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes: [
    {
      path: '/login',
      name: 'login',
      component: () => import('@/views/LoginView.vue'),
      meta: { guestOnly: true, title: 'Sign in' },
    },
    {
      path: '/',
      component: AdminLayout,
      meta: { requiresAuth: true },
      children: [
        {
          path: '',
          name: 'home',
          component: () => import('@/views/HomeView.vue'),
          meta: { title: 'Dashboard' },
        },
        {
          path: 'admins/:id(\\d+)',
          name: 'admin-detail',
          component: () => import('@/views/AdminDetailView.vue'),
          meta: { permission: 'admins.view', title: 'Admin profile' },
        },
        {
          path: 'account',
          name: 'account',
          component: () => import('@/views/AccountView.vue'),
          meta: { title: 'My account' },
        },
        {
          path: 'customers',
          name: 'customers',
          component: () => import('@/views/customers/CustomerListView.vue'),
          meta: { permission: 'customers.view', title: 'Customers' },
        },
        {
          path: 'customers/new',
          name: 'customer-create',
          component: () => import('@/views/customers/CustomerFormView.vue'),
          meta: { permission: 'customers.create', title: 'New customer' },
        },
        {
          path: 'customers/:id(\\d+)',
          name: 'customer-detail',
          component: () => import('@/views/customers/CustomerDetailView.vue'),
          meta: { permission: 'customers.view', title: 'Customer' },
        },
        {
          path: 'customers/:id(\\d+)/edit',
          name: 'customer-edit',
          component: () => import('@/views/customers/CustomerFormView.vue'),
          meta: { permission: 'customers.update', title: 'Edit customer' },
        },
        {
          path: 'groups',
          name: 'groups',
          component: () => import('@/views/groups/GroupListView.vue'),
          meta: { permission: 'groups.view', title: 'Groups' },
        },
        {
          path: 'groups/new',
          name: 'group-create',
          component: () => import('@/views/groups/GroupFormView.vue'),
          meta: { permission: 'groups.create', title: 'New group' },
        },
        {
          path: 'groups/:id(\\d+)',
          name: 'group-detail',
          component: () => import('@/views/groups/GroupDetailView.vue'),
          meta: { permission: 'groups.view', title: 'Group' },
        },
        {
          path: 'groups/:id(\\d+)/edit',
          name: 'group-edit',
          component: () => import('@/views/groups/GroupFormView.vue'),
          meta: { permission: 'groups.update', title: 'Edit group' },
        },
        {
          path: 'measurements',
          name: 'measurements',
          component: () => import('@/views/measurements/MeasurementListView.vue'),
          meta: { permission: 'measurements.view', title: 'Measurements' },
        },
        {
          path: 'measurements/:id(\\d+)',
          name: 'measurement-detail',
          component: () => import('@/views/measurements/MeasurementDetailView.vue'),
          meta: { permission: 'measurements.view', title: 'Measurement' },
        },
        {
          path: 'customers/:customerId(\\d+)/measurements/new',
          name: 'measurement-create',
          component: () => import('@/views/measurements/MeasurementCreateView.vue'),
          meta: { permission: 'measurements.create', title: 'New measurement' },
        },
        {
          path: 'settings/measurement-fields',
          name: 'measurement-fields',
          component: () => import('@/views/measurements/MeasurementFieldsView.vue'),
          meta: { superAdmin: true, title: 'Measurement fields' },
        },
        {
          path: 'orders',
          name: 'orders',
          component: () => import('@/views/orders/OrderListView.vue'),
          meta: { permission: 'orders.view', title: 'Orders' },
        },
        {
          path: 'orders/new',
          name: 'order-create',
          component: () => import('@/views/orders/OrderFormView.vue'),
          meta: { permission: 'orders.create', title: 'New order' },
        },
        {
          path: 'orders/:id(\\d+)',
          name: 'order-detail',
          component: () => import('@/views/orders/OrderDetailView.vue'),
          meta: { permission: 'orders.view', title: 'Order' },
        },
        {
          path: 'orders/:id(\\d+)/edit',
          name: 'order-edit',
          component: () => import('@/views/orders/OrderFormView.vue'),
          meta: { permission: 'orders.update', title: 'Edit order' },
        },
        {
          path: 'inventory',
          name: 'inventory',
          component: () => import('@/views/inventory/InventoryListView.vue'),
          meta: { permission: 'inventory.view', title: 'Inventory' },
        },
        {
          path: 'inventory/new',
          name: 'inventory-create',
          component: () => import('@/views/inventory/InventoryFormView.vue'),
          meta: { permission: 'inventory.create', title: 'New item' },
        },
        {
          path: 'inventory/:id(\\d+)',
          name: 'inventory-detail',
          component: () => import('@/views/inventory/InventoryDetailView.vue'),
          meta: { permission: 'inventory.view', title: 'Stock item' },
        },
        {
          path: 'inventory/:id(\\d+)/edit',
          name: 'inventory-edit',
          component: () => import('@/views/inventory/InventoryFormView.vue'),
          meta: { permission: 'inventory.update', title: 'Edit item' },
        },
        {
          path: 'settings',
          name: 'settings',
          component: () => import('@/views/SettingsView.vue'),
          meta: { superAdmin: true, title: 'Settings' },
        },
        {
          path: 'admins',
          name: 'admins',
          component: () => import('@/views/AdminsView.vue'),
          meta: { permission: 'admins.view', title: 'Admin management' },
        },
        {
          path: 'roles',
          name: 'roles',
          component: () => import('@/views/RolesView.vue'),
          meta: { superAdmin: true, title: 'Staff roles' },
        },
      ],
    },
    { path: '/:pathMatch(.*)*', redirect: '/' },
  ],
})

/** True while a screen and its data check are loading. */
export const navigating = ref(false)

router.beforeEach(() => {
  navigating.value = true
})

router.afterEach((to) => {
  navigating.value = false
  document.title = to.meta.title ? `${to.meta.title} · Skumar Tailors` : 'Skumar Tailors'
})

router.onError((error) => {
  navigating.value = false
  // After an update, an open tab asks for page files that no longer exist.
  if (/dynamically imported module|module script failed/i.test(String(error))) {
    useToast().warning('The app was updated. Reload the page to continue.')
  } else {
    useToast().error('That page could not be opened.')
  }
})

router.beforeEach(async (to) => {
  const auth = useAuthStore()

  if (!auth.initialized) {
    await auth.loadAdmin()
  }

  if (to.meta.requiresAuth && !auth.isAuthenticated) {
    return { name: 'login', query: { redirect: to.fullPath } }
  }

  if (to.meta.guestOnly && auth.isAuthenticated) {
    return { name: 'home' }
  }

  // Roles without the dashboard start on the first page they can use.
  if (to.name === 'home' && !auth.can('dashboard.view')) {
    const first = (['orders', 'customers', 'groups', 'measurements', 'inventory'] as const).find(
      (name) => auth.can(`${name}.view`),
    )
    if (first) return { name: first }
  }

  const denied =
    (to.meta.permission && !auth.can(to.meta.permission)) ||
    (to.meta.superAdmin && !auth.isSuperAdmin)

  return denied ? { name: 'home' } : true
})

export default router
