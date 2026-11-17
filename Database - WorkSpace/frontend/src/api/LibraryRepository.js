import { api } from './ApiClient'
import { Game } from '../models/Game'

export class LibraryRepository {
  constructor(client = api) {
    this.client = client
  }

  async getPlayers(signal) {
    const players = []
    let page = 1
    let lastPage

    do {
      const response = await this.client.get(`/api/players?per_page=100&page=${page}`, { signal })
      players.push(...response.data)
      lastPage = response.meta.last_page
      page += 1
    } while (page <= lastPage)

    return players
  }

  async getSummary(playerId, signal) {
    const response = await this.client.get(`/api/players/${playerId}/library`, { signal })
    return response.data
  }

  async getGames(playerId, { search, page }, signal) {
    const params = new URLSearchParams({ page: String(page) })
    if (search) params.set('search', search)

    const response = await this.client.get(`/api/players/${playerId}/library/games?${params}`, {
      signal,
    })

    return {
      games: response.data.map((game) => Game.fromApi(game)),
      meta: response.meta,
    }
  }

  async getOwnedIds(playerId, signal) {
    const ids = new Set()
    let page = 1
    let lastPage

    do {
      const response = await this.client.get(
        `/api/players/${playerId}/library/games?per_page=100&page=${page}`,
        { signal },
      )
      response.data.forEach((game) => ids.add(game.id))
      lastPage = response.meta.last_page
      page += 1
    } while (page <= lastPage)

    return ids
  }
}
