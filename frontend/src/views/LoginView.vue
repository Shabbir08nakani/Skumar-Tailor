<script setup lang="ts">
import { ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import BrandLogo from '@/components/brand/BrandLogo.vue'
import ThemePicker from '@/components/ui/ThemePicker.vue'
import { parseError } from '@/services/errors'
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
  } catch (thrown) {
    const failure = parseError(thrown)
    error.value =
      failure.status === 429
        ? 'Too many sign-in attempts. Wait a minute and try again.'
        : (failure.fields.email ?? failure.message)
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <main class="grid min-h-screen lg:grid-cols-2">
    <section
      class="hidden flex-col justify-between bg-brand p-12 text-on-brand lg:flex"
      aria-hidden="true"
    >
      <BrandLogo inverted class="h-14 self-start" />
      <div>
        <p class="font-display text-4xl leading-tight">Every measure,<br />every order.</p>
        <p class="mt-4 max-w-sm text-on-brand/70">
          Customers, measurements, orders and cloth stock for the shop, in one place.
        </p>
      </div>
      <p class="border-t border-dashed border-gold/60" />
    </section>
    <div class="flex flex-col items-center justify-center gap-6 p-4">
      <BrandLogo class="h-14 lg:hidden" />
      <form class="card w-full max-w-sm p-8" @submit.prevent="submit">
        <h1 class="text-2xl font-semibold">Welcome back</h1>
        <p class="mt-1 text-sm text-muted">Sign in to Skumar Tailors</p>

        <label class="mt-8 mb-1 block text-sm font-medium" for="email">Email</label>
        <input
          id="email"
          v-model="email"
          type="email"
          required
          class="input"
          autocomplete="username"
        />

        <label class="mt-4 mb-1 block text-sm font-medium" for="password">Password</label>
        <input
          id="password"
          v-model="password"
          type="password"
          required
          class="input"
          autocomplete="current-password"
        />

        <p
          v-if="error"
          role="alert"
          class="mt-4 rounded-control bg-danger-soft px-3 py-2 text-sm text-danger"
        >
          {{ error }}
        </p>

        <button type="submit" :disabled="loading" class="btn-primary mt-6 w-full">
          {{ loading ? 'Signing in...' : 'Sign in' }}
        </button>
      </form>
      <ThemePicker />
    </div>
  </main>
</template>
