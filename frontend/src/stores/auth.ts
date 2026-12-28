import { defineStore } from 'pinia'
import { api, initializeCsrf } from '@/services/api'
import type { Admin } from '@/types'

export const useAuthStore = defineStore('auth', {
  state: () => ({
    admin: null as Admin | null,
    initialized: false,
  }),
  getters: {
    isAuthenticated: (state) => state.admin !== null,
    isSuperAdmin: (state) => state.admin?.roles.includes('Super Admin') ?? false,
    // For showing and hiding controls only. The server enforces every permission.
    can: (state) => (permission: string) => state.admin?.permissions.includes(permission) ?? false,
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
