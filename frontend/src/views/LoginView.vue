<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'

const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)

async function submit(): Promise<void> {
  error.value = ''
  loading.value = true
  try {
    await auth.login(email.value, password.value)
    const redirect = typeof route.query.redirect === 'string' ? route.query.redirect : '/'
    await router.push(redirect)
  } catch {
    error.value = 'Login failed. Check your email, password, and account status.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="flex min-h-screen items-center justify-center bg-slate-100 p-4">
    <form class="w-full max-w-sm rounded-lg border border-slate-200 bg-white p-6 shadow-sm" @submit.prevent="submit">
      <h1 class="text-xl font-semibold text-slate-900">Sign in</h1>
      <p class="mt-1 text-sm text-slate-500">Skumar-Tailor administration</p>

      <label class="mt-6 block text-sm font-medium text-slate-700" for="email">Email</label>
      <input id="email" v-model="email" type="email" required class="mt-1 w-full rounded border border-slate-300 px-3 py-2" />

      <label class="mt-4 block text-sm font-medium text-slate-700" for="password">Password</label>
      <input id="password" v-model="password" type="password" required class="mt-1 w-full rounded border border-slate-300 px-3 py-2" />

      <p v-if="error" class="mt-4 rounded bg-red-50 px-3 py-2 text-sm text-red-700">{{ error }}</p>

      <button type="submit" :disabled="loading" class="mt-6 w-full rounded bg-slate-900 px-4 py-2 text-sm font-medium text-white disabled:opacity-60">
        {{ loading ? 'Signing in...' : 'Sign in' }}
      </button>
    </form>
  </main>
</template>
