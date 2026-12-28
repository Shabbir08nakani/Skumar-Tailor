import './assets/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { usePasswordPrompt } from './composables/usePasswordPrompt'
import { initTheme } from './composables/useTheme'
import { useToast } from './composables/useToast'
import { api, initializeCsrf } from './services/api'
import { useAuthStore } from './stores/auth'

initTheme()

const app = createApp(App)

app.use(createPinia())
app.use(router)

const { ask } = usePasswordPrompt()
const toast = useToast()

api.interceptors.response.use(undefined, async (error) => {
  // A sensitive change: ask for the password, then send the same request again.
  if (error.response?.status === 423 && (await ask())) {
    return api.request(error.config)
  }

  // An expired session has a stale token: fetch a new one and try once more.
  // If the sign-in is gone too, the retry answers 401 and is handled below.
  if (error.response?.status === 419 && !error.config.retried) {
    await initializeCsrf()
    return api.request({ ...error.config, retried: true })
  }

  // A session that ends while a screen is open sends the admin back to sign in.
  const auth = useAuthStore()
  if (error.response?.status === 401 && auth.isAuthenticated) {
    auth.admin = null
    toast.info('Your session ended. Please sign in again.')
    await router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } })
  }
  return Promise.reject(error)
})

app.mount('#app')
