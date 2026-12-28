import axios from 'axios'

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000',
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
  },
})

export async function initializeCsrf(): Promise<void> {
  await api.get('/sanctum/csrf-cookie')
}

declare module 'axios' {
  interface AxiosRequestConfig {
    /** Set once a request has been sent again with a new token. */
    retried?: boolean
  }
}
