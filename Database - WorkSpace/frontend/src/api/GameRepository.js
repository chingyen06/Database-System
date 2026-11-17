import { api } from './ApiClient'
import { Game } from '../models/Game'

/**
 * 遊戲資料存取層：所有資料皆來自後端 API。
 */
export class GameRepository {
  constructor(client = api) {
    this.client = client
  }

  async getAll({ search = '', categoryId = '', tagId = '', sort = '' } = {}) {
    const params = new URLSearchParams()

    if (search.trim()) params.append('search', search.trim())
    if (categoryId) params.append('category_id', categoryId)
    if (tagId) params.append('tag_id', tagId)
    if (sort) params.append('sort', sort)

    const query = params.toString()
    const response = await this.client.get(`/api/games${query ? `?${query}` : ''}`)

    return response.data.map((data) => Game.fromApi(data))
  }

  async getById(id) {
    const response = await this.client.get(`/api/games/${id}`)
    return Game.fromApi(response.data)
  }
}
