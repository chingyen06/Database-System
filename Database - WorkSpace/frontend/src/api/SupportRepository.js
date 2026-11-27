import { api } from './ApiClient'

export class SupportRepository {
  constructor(client = api) {
    this.client = client
  }

  request(path, { token, method = 'GET', data } = {}) {
    const headers = token ? { Authorization: `Bearer ${token}` } : {}
    if (data) headers['Content-Type'] = 'application/json'
    return this.client.request(`/api${path}`, { method, headers, body: JSON.stringify(data) })
  }

  getMine(token, page = 1) {
    return this.request(`/support/reports?page=${page}`, { token })
  }

  submitReport(token, content) {
    return this.request('/support/reports', { token, method: 'POST', data: { content } })
  }

  signInAdmin(credentials) {
    return this.request('/admin/session', { method: 'POST', data: credentials })
  }

  signOutAdmin(token) {
    return this.request('/admin/session', { token, method: 'DELETE' })
  }

  getReports(token, page, status) {
    const params = new URLSearchParams({ page })
    if (status) params.set('status', status)
    return this.request(`/admin/reports?${params}`, { token })
  }

  getReport(token, id) {
    return this.request(`/admin/reports/${id}`, { token })
  }

  updateReport(token, id, data) {
    return this.request(`/admin/reports/${id}`, { token, method: 'PATCH', data })
  }

  getAdminAccounts(token) {
    return this.request('/admin/accounts', { token })
  }

  updateAdminStatus(token, id, isActive) {
    return this.request(`/admin/accounts/${id}`, {
      token,
      method: 'PATCH',
      data: { is_active: isActive },
    })
  }
}
