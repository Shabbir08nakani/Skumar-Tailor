import './assets/main.css'

import { createApp } from 'vue'
import { createPinia } from 'pinia'
import PrimeVue from 'primevue/config'

import App from './App.vue'
import router from './router'
import { api } from './services/api'
import { useAuthStore } from './stores/auth'

const app = createApp(App)

app.use(createPinia())
app.use(router)
app.use(PrimeVue)

// A session that ends while a screen is open sends the admin back to sign in.
api.interceptors.response.use(undefined, async (error) => {
  const auth = useAuthStore()
  if (error.response?.status === 401 && auth.isAuthenticated) {
    auth.admin = null
    await router.push({ name: 'login', query: { redirect: router.currentRoute.value.fullPath } })
  }
  return Promise.reject(error)
})

app.mount('#app')
