import { api } from './ApiClient'
import { Game } from '../models/Game'

/**
 * 遊戲資料存取層：所有資料皆來自後端 API。
 */
export class GameRepository {
  constructor(client = api) {
    this.client = client
  }

  async getAll(search = '') {
    const params = new URLSearchParams()

    if (search.trim()) {
      params.append('search', search.trim())
    }

    const query = params.toString()
    const url = `/api/games${query ? `?${query}` : ''}`

    const response = await this.client.get(url)

    return response.data.map((data) => Game.fromApi(data))
  }

  async getById(id) {
    const response = await this.client.get(`/api/games/${id}`)
    return Game.fromApi(response.data)
  }
}
