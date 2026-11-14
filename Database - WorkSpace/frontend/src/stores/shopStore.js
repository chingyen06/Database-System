import { defineStore } from 'pinia'
import { ShopRepository } from '../api/ShopRepository'

const repository = new ShopRepository()
const tokenKey = 'forge.shop.token'
const actionableStatuses = [401, 409, 422, 429]

export const useShopStore = defineStore('shop', {
  state: () => ({ token: sessionStorage.getItem(tokenKey) || '' }),

  actions: {
    async signIn(credentials) {
      const { token } = await repository.signIn(credentials)
      this.token = token
      sessionStorage.setItem(tokenKey, token)
    },

    clearSession() {
      this.token = ''
      sessionStorage.removeItem(tokenKey)
    },

    async signOut() {
      const token = this.token
      try {
        await this.run((token) => repository.signOut(token))
      } finally {
        if (this.token === token) this.clearSession()
      }
    },

    async run(task) {
      const token = this.token
      try {
        return await task(token)
      } catch (error) {
        if (error.status === 401 && this.token === token) this.clearSession()
        throw error
      }
    },
  },
})

export function shopErrorMessage(error, fallback) {
  return actionableStatuses.includes(error.status) && error.apiMessage ? error.apiMessage : fallback
}
