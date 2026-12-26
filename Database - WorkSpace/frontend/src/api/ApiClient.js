export const isDemoDbMode = import.meta.env.VITE_DEMO_DB === 'pglite'

let localHandlerPromise = null

function getLocalHandler() {
  if (!localHandlerPromise) {
    localHandlerPromise = Promise.all([
      import('../demo/pgliteDb'),
      import('../demo/localApiRouter'),
    ]).then(([{ getDemoDb }, { createLocalApiHandler }]) => createLocalApiHandler(getDemoDb))
  }
  return localHandlerPromise
}

export class ApiClient {
  constructor(baseUrl) {
    this.baseUrl = baseUrl.replace(/\/+$/, '')
  }

  get(path, options = {}) {
    return this.request(path, { ...options, method: 'GET' })
  }

  /**
   * 回傳解析後的 JSON；非 2xx 時丟出 Error。
   */
  async request(path, options = {}) {
    if (isDemoDbMode) {
      const handleRequest = await getLocalHandler()
      return handleRequest(path, options)
    }

    const response = await fetch(`${this.baseUrl}${path}`, {
      ...options,
      headers: { Accept: 'application/json', ...options.headers },
    })

    if (!response.ok) {
      const error = new Error(`HTTP Error: ${response.status}`)
      error.status = response.status
      const payload = await response.json().catch(() => null)
      error.apiCode = payload?.code
      error.apiMessage = payload?.message
      throw error
    }

    return response.status === 204 ? null : response.json()
  }
}

export const api = new ApiClient(import.meta.env.VITE_API_URL ?? 'http://localhost:8000')
