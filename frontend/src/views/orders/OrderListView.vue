<script setup lang="ts">
import { RouterLink } from 'vue-router'
import OrderTable from '@/components/orders/OrderTable.vue'
import PageHeader from '@/components/ui/PageHeader.vue'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
</script>

<template>
  <PageHeader title="Orders">
    <RouterLink v-if="auth.can('orders.create')" class="btn-primary" to="/orders/new">
      New order
    </RouterLink>
  </PageHeader>
  <OrderTable url="/api/v1/orders" show-customer filters />
</template>
