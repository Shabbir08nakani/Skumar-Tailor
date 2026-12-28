import './assets/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'

import App from './App.vue'
import router from './router'
import { usePasswordPrompt } from './composables/usePasswordPrompt'
import { initTheme } from './composables/useTheme'
import { api } from './services/api'
import { useAuthStore } from './stores/auth'

initTheme()

const app = createApp(App)

app.use(createPinia())
app.use(router)

const { ask } = usePasswordPrompt()

api.interceptors.response.use(undefined, async (error) => {
  // A sensitive change: ask for the password, then send the same request again.
  if (error.response?.status === 423 && (await ask())) {
    return api.request(error.config)
  }

  // A session that ends while a screen is open sends the admin back to sign in.
  const auth = useAuthStore()
  if (error.response?.status === 401 && auth.isAuthenticated) {
    auth.admin = null
    await router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } })
  }
  return Promise.reject(error)
})

app.mount('#app')
