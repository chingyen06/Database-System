import { api } from './ApiClient'

export class FriendRepository {
  constructor(client = api) {
    this.client = client
  }

  searchPlayers(search, page) {
    const params = new URLSearchParams({ search, page })
    return this.client.get(`/api/players?${params}`)
  }

  async getRelations(token) {
    const response = await this.client.get('/api/friends', {
      headers: { Authorization: `Bearer ${token}` },
    })
    return response.data
  }

  changeRelation(token, playerId, method) {
    return this.client.request(`/api/friends/${playerId}`, {
      method,
      headers: { Authorization: `Bearer ${token}` },
    })
  }
}
