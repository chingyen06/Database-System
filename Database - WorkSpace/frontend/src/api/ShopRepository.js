import { api } from './ApiClient'
import { Game } from '../models/Game'

function mapCart(data) {
  return {
    ...data,
    games: data.games.map(({ price, ...game }) => ({
      game: Game.fromApi({ ...game, price }),
      price,
    })),
  }
}

export class ShopRepository {
  constructor(client = api) {
    this.client = client
  }

  register(details) {
    return this.client.request('/api/register', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(details),
    })
  }

  async signIn(credentials) {
    const response = await this.client.request('/api/shop/session', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(credentials),
    })
    return response.data
  }

  request(path, token, { method = 'GET', body, signal } = {}) {
    const headers = { Authorization: `Bearer ${token}` }
    if (body) headers['Content-Type'] = 'application/json'
    return this.client.request(path, { method, headers, body: JSON.stringify(body), signal })
  }

  signOut(token) {
    return this.request('/api/shop/session', token, { method: 'DELETE' })
  }

  async getRecommendations(token, friends, signal) {
    const path = friends ? '/api/recommendations/friends' : '/api/recommendations'
    const { data } = await this.request(path, token, { signal })
    return data.map((item) => ({ game: Game.fromApi(item), friendCount: item.friend_count }))
  }

  async getCart(token, signal) {
    const { data } = await this.request('/api/cart', token, { signal })
    return mapCart(data)
  }

  getPreferences(token, signal) {
    return this.request('/api/preferences', token, { signal })
  }

  async updateCart(token, gameId, method) {
    const { data } = await this.request(`/api/cart/games/${gameId}`, token, { method })
    return mapCart(data)
  }

  async getGameName(gameId, signal) {
    const { data } = await this.client.get(`/api/games/${gameId}`, { signal })
    return data.name
  }

  async checkout(token, cart) {
    const response = await this.request('/api/cart/checkout', token, {
      method: 'POST',
      body: { games: cart.games.map(({ game, price }) => ({ id: game.id, price })) },
    })
    return response.data
  }

  getOrders(token, page, signal) {
    return this.request(`/api/orders?page=${page}`, token, { signal })
  }
}
