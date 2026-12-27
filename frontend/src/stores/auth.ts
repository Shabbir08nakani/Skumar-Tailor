import { defineStore } from 'pinia'
import { api, initializeCsrf } from '@/services/api'

export interface Admin {
  id: number
  name: string
  email: string
  is_active: boolean
  roles: string[]
}

export const useAuthStore = defineStore('auth', {
  state: () => ({
    admin: null as Admin | null,
    initialized: false,
  }),
  getters: {
    isAuthenticated: (state) => state.admin !== null,
  },
  actions: {
    async login(email: string, password: string): Promise<void> {
      await initializeCsrf()
      const response = await api.post<{ admin: Admin }>('/api/v1/auth/login', {
        email,
        password,
      })
      this.admin = response.data.admin
    },
    async loadAdmin(): Promise<void> {
      try {
        const response = await api.get<{ data: Admin }>('/api/v1/auth/me')
        this.admin = response.data.data
      } catch {
        this.admin = null
      } finally {
        this.initialized = true
      }
    },
    async logout(): Promise<void> {
      await api.post('/api/v1/auth/logout')
      this.admin = null
    },
  },
})
