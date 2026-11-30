import { api } from './ApiClient'
import { Game } from '../models/Game'

/**
 * 遊戲資料存取層：所有資料皆來自後端 API。
 */
export class GameRepository {
  constructor(client = api) {
    this.client = client
  }

  async getPage({
    search = '',
    categoryId = '',
    tagId = '',
    release = '',
    sort = '',
    maxPrice = '',
    excludeFree = false,
    language = '',
    platform = '',
    merchantId = '',
    page = 1,
    perPage = 20,
  } = {}, signal) {
    const params = new URLSearchParams({ page: String(page), per_page: String(perPage) })

    if (search.trim()) params.append('search', search.trim())
    if (categoryId) params.append('category_id', categoryId)
    if (tagId) params.append('tag_id', tagId)
    if (release) params.append('release', release)
    if (sort) params.append('sort', sort)
    if (maxPrice !== '') {
      params.append('min_price', '0')
      params.append('max_price', maxPrice)
    }
    if (excludeFree) params.append('exclude_free', 'true')
    if (language) params.append('language', language)
    if (platform) params.append('platform', platform)
    if (merchantId) params.append('merchant_id', merchantId)

    const response = await this.client.get(`/api/games?${params}`, { signal })

    return {
      games: response.data.map((data) => Game.fromApi(data)),
      meta: response.meta,
    }
  }

  async getAll(filters = {}) {
    return (await this.getPage({ ...filters, perPage: 100 })).games
  }

  getRankings(days, page, signal) {
    const params = new URLSearchParams({ page: String(page) })
    if (days) params.set('days', days)
    return this.client.get(`/api/games/rankings?${params}`, { signal })
  }

  async getById(id) {
    const response = await this.client.get(`/api/games/${id}`)
    return Game.fromApi(response.data)
  }
}
