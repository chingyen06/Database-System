import { api } from './ApiClient'
import { ShopRepository } from './ShopRepository'

export class ReviewRepository {
  constructor(client = api) {
    this.client = client
    this.shop = new ShopRepository(client)
  }

  async getByGame(gameId, page = 1, signal) {
    const { data, meta } = await this.client.get(`/api/games/${gameId}/reviews?page=${page}`, {
      signal,
    })
    return { reviews: data, lastPage: meta?.last_page ?? 1, total: meta?.total ?? data.length }
  }

  getList(page, token, signal) {
    return token
      ? this.shop.request(`/api/reviews/mine?page=${page}`, token, { signal })
      : this.client.get(`/api/reviews?page=${page}`, { signal })
  }

  async create(token, gameId, content) {
    const { data } = await this.shop.request(`/api/games/${gameId}/reviews`, token, {
      method: 'POST',
      body: { content },
    })
    return data
  }

  async update(token, reviewId, content) {
    const { data } = await this.shop.request(`/api/reviews/${reviewId}`, token, {
      method: 'PATCH',
      body: { content },
    })
    return data
  }

  async remove(token, reviewId) {
    await this.shop.request(`/api/reviews/${reviewId}`, token, { method: 'DELETE' })
  }
}
