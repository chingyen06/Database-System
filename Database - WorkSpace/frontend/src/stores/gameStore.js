import { defineStore } from 'pinia'
import { GameRepository } from '../api/GameRepository'

const repository = new GameRepository()

export const useGameStore = defineStore('games', {
  state: () => ({
    games: [],
    current: null,
    loading: false,
    error: '',
  }),

  getters: {
    featured: (state) => [...state.games].sort((a, b) => b.sellNum - a.sellNum).slice(0, 5),
    latest: (state) =>
      [...state.games]
        .sort((a, b) => new Date(b.publishAt ?? 0) - new Date(a.publishAt ?? 0))
        .slice(0, 8),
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

    fetchGames(search = '') {
      return this.run(async () => {
        this.games = await repository.getAll(search)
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
