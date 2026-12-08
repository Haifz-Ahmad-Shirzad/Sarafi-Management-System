import axios from 'axios'

const TOKEN_KEY = 'sarafi.management.token'
const baseURL = import.meta.env.VITE_API_BASE_URL || '/api/v1'

export const api = axios.create({ baseURL, headers: { Accept: 'application/json' } })

api.interceptors.request.use((config) => {
  const token = sessionStorage.getItem(TOKEN_KEY)
  if (token) config.headers.Authorization = "Bearer " + token
  config.headers['Accept-Language'] = localStorage.getItem('sarafi.locale') || 'en'
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401 && sessionStorage.getItem(TOKEN_KEY)) {
      sessionStorage.removeItem(TOKEN_KEY)
      window.dispatchEvent(new Event('sarafi:unauthorized'))
    }
    return Promise.reject(error)
  },
)

export function getApiError(error, fallback = 'Something went wrong.') {
  if (axios.isAxiosError(error)) {
    const data = error.response?.data
    const firstError = data?.errors ? Object.values(data.errors).flat()[0] : undefined
    return firstError || data?.message || fallback
  }
  return error instanceof Error ? error.message : fallback
}

export const authApi = {
  async login(email, password) {
    const { data } = await api.post('/auth/login', {
      email,
      password,
      token_name: 'sarafi-management-client',
    })
    sessionStorage.setItem(TOKEN_KEY, data.token)
    return data.user
  },
  async me() {
    const { data } = await api.get('/auth/me')
    return data.data
  },
  async logout() {
    try {
      await api.post('/auth/logout')
    } finally {
      sessionStorage.removeItem(TOKEN_KEY)
    }
  },
}

export const managementApi = {
  async dashboard() {
    const { data } = await api.get('/dashboard')
    return data.data
  },
  async customers(params = {}) {
    const { data } = await api.get('/customers', { params })
    return data
  },
  async saveCustomer(payload, id) {
    const config = { headers: { 'Content-Type': 'application/json' } }
    const { data } = id
      ? await api.put(`/customers/${id}`, payload, config)
      : await api.post('/customers', payload, config)
    return data.data
  },
  async deleteCustomer(id) {
    await api.delete(`/customers/${id}`)
  },
  async transactions(params = {}) {
    const { data } = await api.get('/transactions', { params })
    return data
  },
  async saveTransaction(payload) {
    const { data } = await api.post('/transactions', payload)
    return data.data
  },
  async deleteTransaction(id) {
    await api.delete(`/transactions/${id}`)
  },
  async users() {
    const { data } = await api.get('/users')
    return data
  },
  async updateRole(userId, roleId) {
    const { data } = await api.put(`/users/${userId}/role`, { role_id: roleId })
    return data.data
  },
  async markAllNotificationsRead() {
    const { data } = await api.post('/notifications/read-all')
    return data
  },
  async downloadReport(format) {
    const { data } = await api.get(`/reports/${format}`, { responseType: 'blob' })
    const url = URL.createObjectURL(data)
    const link = document.createElement('a')
    link.href = url
    link.download = format === 'pdf' ? 'exchange-report.pdf' : 'exchange-report.csv'
    link.click()
    URL.revokeObjectURL(url)
  },
}

export function hasStoredToken() {
  return sessionStorage.getItem(TOKEN_KEY) !== null
}
