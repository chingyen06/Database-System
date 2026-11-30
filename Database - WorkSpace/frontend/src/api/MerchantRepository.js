import { api } from './ApiClient'

export class MerchantRepository {
  constructor(client = api) {
    this.client = client
  }

  async getAll(signal) {
    const merchants = []
    let page = 1
    let lastPage

    do {
      const response = await this.client.get(`/api/merchants?per_page=100&page=${page}`, { signal })
      merchants.push(...response.data)
      lastPage = response.meta.last_page
      page += 1
    } while (page <= lastPage)

    return merchants
  }

  async getById(id, signal) {
    const response = await this.client.get(`/api/merchants/${id}`, { signal })
    return response.data
  }

  request(path, token, { method = 'GET', body } = {}) {
    const headers = token ? { Authorization: `Bearer ${token}` } : {}
    if (body) headers['Content-Type'] = 'application/json'
    return this.client.request(path, { method, headers, body: JSON.stringify(body) })
  }

  signIn(credentials) {
    return this.request('/api/merchant/session', null, { method: 'POST', body: credentials })
  }

  signOut(token) {
    return this.request('/api/merchant/session', token, { method: 'DELETE' })
  }

  getManager(token) {
    return this.request('/api/merchant/manager', token)
  }

  transferManager(token, managerId) {
    return this.request('/api/merchant/manager', token, {
      method: 'PATCH',
      body: { manager_id: managerId },
    })
  }

  getManagedGames(token, page) {
    return this.request(`/api/merchant/games?page=${page}`, token)
  }

  saveGame(token, id, details) {
    return id == null
      ? this.request('/api/merchant/games', token, { method: 'POST', body: details })
      : this.request(`/api/merchant/games/${id}`, token, { method: 'PATCH', body: details })
  }

  getMedia(token, gameId) {
    return this.request(`/api/merchant/games/${gameId}/media`, token)
  }

  saveMedia(token, gameId, urlNo, media) {
    const path = `/api/merchant/games/${gameId}/media`
    return urlNo == null
      ? this.request(path, token, { method: 'POST', body: media })
      : this.request(`${path}/${urlNo}`, token, { method: 'PATCH', body: media })
  }

  deleteMedia(token, gameId, urlNo) {
    return this.request(`/api/merchant/games/${gameId}/media/${urlNo}`, token, { method: 'DELETE' })
  }
}
