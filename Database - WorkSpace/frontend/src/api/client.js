export class ApiClient {
  constructor(baseUrl) {
    this.baseUrl = baseUrl.replace(/\/+$/, '')
  }

  get(path) {
    return this.request(path, { method: 'GET' })
  }

  /**
   * 回傳解析後的 JSON；非 2xx 時丟出 Error。
   */
  async request(path, options = {}) {
    const response = await fetch(`${this.baseUrl}${path}`, {
      ...options,
      headers: { Accept: 'application/json', ...options.headers },
    })

    if (!response.ok) {
      throw new Error(`HTTP Error: ${response.status}`)
    }

    return response.json()
  }
}

export const api = new ApiClient(import.meta.env.VITE_API_URL ?? 'http://localhost:8000')
