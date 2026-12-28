<script setup lang="ts">
import { RouterView } from 'vue-router'
import { navigating } from '@/router'
import ConfirmDialog from '@/components/ui/ConfirmDialog.vue'
import PasswordDialog from '@/components/ui/PasswordDialog.vue'
import ToastHost from '@/components/ui/ToastHost.vue'
</script>

<template>
  <div
    v-if="navigating"
    class="fixed inset-x-0 top-0 z-50 h-0.5 animate-pulse bg-accent"
    role="progressbar"
    aria-label="Loading page"
  />
  <RouterView />
  <ConfirmDialog />
  <PasswordDialog />
  <ToastHost />
</template>
