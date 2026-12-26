import { PGlite } from '@electric-sql/pglite'
import pgliteWasmUrl from '@electric-sql/pglite/pglite.wasm?url'
import initdbWasmUrl from '@electric-sql/pglite/initdb.wasm?url'
import pgliteDataUrl from '@electric-sql/pglite/pglite.data?url'
import { ensureSchemaReady, initializeAndSeedDatabase } from './seedDatabase.js'

const IDB_DATA_DIR = 'idb://forge-database-system-demo-v1'

let dbPromise = null
let activeStorageMode = 'initializing'
let cachedAssetsPromise = null

async function compileWasm(url) {
  const response = await fetch(url)
  if (!response.ok) {
    throw new Error(`Failed to fetch WebAssembly asset (${response.status}): ${url}`)
  }
  if (typeof WebAssembly.compileStreaming === 'function') {
    try {
      return await WebAssembly.compileStreaming(response.clone())
    } catch {
      // Fallback if server MIME type is not application/wasm
    }
  }
  return WebAssembly.compile(await response.arrayBuffer())
}

async function fetchBlob(url) {
  const response = await fetch(url)
  if (!response.ok) {
    throw new Error(`Failed to fetch PGlite bundle (${response.status}): ${url}`)
  }
  return response.blob()
}

function loadBrowserAssets() {
  if (!cachedAssetsPromise) {
    cachedAssetsPromise = Promise.all([
      compileWasm(pgliteWasmUrl),
      compileWasm(initdbWasmUrl),
      fetchBlob(pgliteDataUrl),
    ]).then(([pgliteWasmModule, initdbWasmModule, fsBundle]) => ({
      pgliteWasmModule,
      initdbWasmModule,
      fsBundle,
    }))
  }
  return cachedAssetsPromise
}

async function createPGliteInstance() {
  const isBrowser = typeof window !== 'undefined'
  const assets = isBrowser ? await loadBrowserAssets() : {}

  if (isBrowser && typeof indexedDB !== 'undefined') {
    try {
      const db = await PGlite.create({
        dataDir: IDB_DATA_DIR,
        ...assets,
      })
      activeStorageMode = 'indexeddb'
      return db
    } catch (error) {
      console.warn('[Forge PGlite] IndexedDB 無法使用，改用記憶體模式執行 PostgreSQL：', error)
    }
  }

  const db = await PGlite.create({
    dataDir: 'memory://',
    ...assets,
  })
  activeStorageMode = 'memory'
  return db
}

export function getDemoDb() {
  if (!dbPromise) {
    dbPromise = createPGliteInstance()
      .then(async (db) => {
        await ensureSchemaReady(db)
        return db
      })
      .catch((error) => {
        dbPromise = null
        throw error
      })
  }
  return dbPromise
}

export async function resetDemoDatabase() {
  const db = await getDemoDb()
  await db.exec('DROP SCHEMA public CASCADE; CREATE SCHEMA public;')
  await initializeAndSeedDatabase(db)
  if (typeof sessionStorage !== 'undefined') {
    sessionStorage.removeItem('forge.shop.token')
    sessionStorage.removeItem('forge.shop.player')
    sessionStorage.removeItem('forge.merchant.token')
    sessionStorage.removeItem('forge.admin.support.token')
  }
}

export function getDemoStorageMode() {
  return activeStorageMode
}
