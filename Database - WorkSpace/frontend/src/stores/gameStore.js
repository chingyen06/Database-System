import { defineStore } from 'pinia'
import { GameRepository } from '../api/GameRepository'

const repository = new GameRepository()

const uniqueById = (items) => [...new Map(items.map((item) => [item.id, item])).values()]

export const useGameStore = defineStore('games', {
  state: () => ({
    games: [],
    meta: null,
    catalog: [],
    current: null,
    loading: false,
    error: '',
  }),

  getters: {
    featured: (state) => [...state.catalog].sort((a, b) => b.sellNum - a.sellNum).slice(0, 5),
    popular: (state) => [...state.catalog].sort((a, b) => b.sellNum - a.sellNum),
    gamesAtMost: (state) => (price) => state.catalog.filter((g) => g.price <= price),
    latest: (state) =>
      [...state.catalog]
        .sort((a, b) => new Date(b.publishAt ?? 0) - new Date(a.publishAt ?? 0))
        .slice(0, 8),
    categories: (state) =>
      uniqueById(state.catalog.map((g) => g.category).filter(Boolean)).sort((a, b) =>
        a.name.localeCompare(b.name),
      ),
    tags: (state) =>
      uniqueById(state.catalog.flatMap((g) => g.tags)).sort((a, b) => a.name.localeCompare(b.name)),
    gamesOfCategory: (state) => (id) => state.catalog.filter((g) => g.category?.id === id),
  },

  actions: {
    async run(task, failMessage) {
      this.loading = true
      this.error = ''
      try {
        await task()
      } catch (err) {
        this.error = `${failMessage}：${err.message}`
      } finally {
        this.loading = false
      }
    },

    fetchCatalog() {
      if (this.catalog.length || this.loading) return Promise.resolve()
      return this.run(async () => {
        this.catalog = await repository.getAll()
      }, '取得遊戲列表失敗')
    },

    fetchGames(filters = {}) {
      return this.run(async () => {
        const result = await repository.getPage(filters)
        this.games = result.games
        this.meta = result.meta
      }, '取得遊戲列表失敗')
    },

    fetchGame(id) {
      this.current = null
      return this.run(async () => {
        this.current = await repository.getById(id)
      }, '取得遊戲資料失敗')
    },
  },
})
