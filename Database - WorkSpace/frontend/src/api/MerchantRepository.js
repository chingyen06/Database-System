import { api } from './ApiClient'

export class MerchantRepository {
  constructor(client = api) {
    this.client = client
  }

  async getAll(signal) {
    const merchants = []
    let page = 1
    let lastPage

    do {
      const response = await this.client.get(`/api/merchants?per_page=100&page=${page}`, { signal })
      merchants.push(...response.data)
      lastPage = response.meta.last_page
      page += 1
    } while (page <= lastPage)

    return merchants
  }

  async getById(id, signal) {
    const response = await this.client.get(`/api/merchants/${id}`, { signal })
    return response.data
  }
}
