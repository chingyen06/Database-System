import { hashPassword, randomHex, sha256Hex, verifyPassword } from './crypto.js'

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
const DECIMAL_2_PATTERN = /^\d{1,10}\.\d{2}$/
const PRICE_INPUT_PATTERN = /^\d{1,10}(?:\.\d{1,2})?$/

export class HttpError extends Error {
  constructor(status, message, { code, errors } = {}) {
    super(`HTTP Error: ${status}`)
    this.status = status
    this.apiMessage = message
    this.apiCode = code
    this.errors = errors
  }
}

function abort(status, message, extra) {
  throw new HttpError(status, message, extra)
}

function validationError(message, field) {
  const errors = field ? { [field]: [message] } : undefined
  abort(422, message, { errors })
}

function toIso(value) {
  if (value == null) return null
  if (value instanceof Date) return value.toISOString()
  const parsed = new Date(value)
  return Number.isNaN(parsed.getTime()) ? String(value) : parsed.toISOString()
}

function toDateOnly(value) {
  if (value == null) return null
  if (value instanceof Date) return value.toISOString().slice(0, 10)
  return String(value).slice(0, 10)
}

function toDecimalString(value) {
  if (typeof value === 'number') return value.toFixed(2)
  const str = String(value ?? '0').trim()
  if (/^-?\d+$/.test(str)) return `${str}.00`
  if (/^-?\d+\.\d$/.test(str)) return `${str}0`
  if (/^-?\d+\.\d{2}$/.test(str)) return str
  const parsed = Number(str)
  return Number.isFinite(parsed) ? parsed.toFixed(2) : '0.00'
}

function toCents(decimalValue) {
  const normalized = toDecimalString(decimalValue)
  const negative = normalized.startsWith('-')
  const clean = negative ? normalized.slice(1) : normalized
  const [whole, frac] = clean.split('.')
  const cents = BigInt(whole) * 100n + BigInt(frac)
  return negative ? -cents : cents
}

function centsToDecimal(cents) {
  const negative = cents < 0n
  const abs = negative ? -cents : cents
  const whole = abs / 100n
  const frac = (abs % 100n).toString().padStart(2, '0')
  return `${negative ? '-' : ''}${whole}.${frac}`
}

function computeStoreStatus(row) {
  if (!row.is_listed) return 'unlisted'
  const publishTime = new Date(row.publish_at).getTime()
  return publishTime > Date.now() ? 'upcoming' : 'listed'
}

function parsePositiveInt(raw, fallback, { max = Number.MAX_SAFE_INTEGER, paramName = 'value' } = {}) {
  if (raw == null || raw === '') return fallback
  if (!/^\d+$/.test(String(raw))) {
    validationError(`${paramName} 必須是正整數。`)
  }
  const value = Number(raw)
  if (!Number.isSafeInteger(value) || value < 1 || value > max) {
    validationError(`${paramName} 超出允許範圍。`)
  }
  return value
}

function parseNonNegativeNumber(raw, paramName) {
  if (raw == null || raw === '') return null
  const value = Number(raw)
  if (!Number.isFinite(value) || value < 0) {
    validationError(`${paramName} 必須大於或等於 0。`)
  }
  return value
}

function parseBooleanQuery(raw) {
  if (raw == null || raw === '') return false
  const lower = String(raw).toLowerCase()
  if (['true', '1', 'yes', 'on'].includes(lower)) return true
  if (['false', '0', 'no', 'off'].includes(lower)) return false
  validationError('布林參數格式不正確。')
}

function buildMeta(total, page, perPage, rowCount) {
  const lastPage = Math.max(1, Math.ceil(total / perPage))
  const from = rowCount > 0 ? (page - 1) * perPage + 1 : null
  const to = rowCount > 0 ? from + rowCount - 1 : null
  return {
    current_page: page,
    from,
    last_page: lastPage,
    per_page: perPage,
    to,
    total,
  }
}

function isValidHttpUrl(value) {
  if (typeof value !== 'string' || value.length > 2048) return false
  try {
    const parsed = new URL(value)
    return parsed.protocol === 'http:' || parsed.protocol === 'https:'
  } catch {
    return false
  }
}

function parseJsonBody(rawBody) {
  if (rawBody == null || rawBody === '') return {}
  if (typeof rawBody === 'string') {
    try {
      return JSON.parse(rawBody)
    } catch {
      validationError('JSON 格式不正確。')
    }
  }
  return rawBody
}

function extractBearerToken(headers = {}) {
  for (const [key, value] of Object.entries(headers)) {
    if (key.toLowerCase() === 'authorization' && typeof value === 'string') {
      const match = value.match(/^Bearer\s+(.+)$/i)
      if (match) return match[1].trim()
    }
  }
  return ''
}

function utf8ByteLength(str) {
  return new TextEncoder().encode(str).length
}

function formatMediaRow(row) {
  return {
    game_id: Number(row.game_id),
    url_no: Number(row.url_no),
    type: row.type,
    url: row.url,
    created_at: toIso(row.created_at),
    updated_at: toIso(row.updated_at),
  }
}

function formatRequirementRow(row) {
  let others = row.others ?? null
  if (typeof others === 'string') {
    try {
      others = JSON.parse(others)
    } catch {
      // keep raw
    }
  }
  return {
    game_id: Number(row.game_id),
    requirement_id: Number(row.requirement_id),
    type: row.type,
    os: row.os,
    cpu: row.cpu,
    ram: row.ram,
    gpu: row.gpu,
    storage: row.storage,
    others,
    created_at: toIso(row.created_at),
    updated_at: toIso(row.updated_at),
  }
}

async function hydrateGames(db, gameRows, { includeDetails = false, includeRelations = true } = {}) {
  if (!gameRows.length) return []
  const ids = gameRows.map((row) => Number(row.id))

  const categoryIds = [...new Set(gameRows.map((r) => Number(r.category_id)).filter(Boolean))]
  const merchantIds = [...new Set(gameRows.map((r) => Number(r.merchant_id)).filter(Boolean))]

  const categoriesMap = new Map()
  const merchantsMap = new Map()
  const tagsMap = new Map()
  const mediaMap = new Map()
  const requirementsMap = new Map()
  const languagesMap = new Map()
  const platformsMap = new Map()

  if (includeRelations) {
    if (categoryIds.length) {
      const res = await db.query('SELECT id, name FROM categories WHERE id = ANY($1::bigint[])', [
        categoryIds,
      ])
      for (const row of res.rows) categoriesMap.set(Number(row.id), { id: Number(row.id), name: row.name })
    }

    if (merchantIds.length) {
      const res = await db.query('SELECT id, name FROM merchants WHERE id = ANY($1::bigint[])', [
        merchantIds,
      ])
      for (const row of res.rows) merchantsMap.set(Number(row.id), { id: Number(row.id), name: row.name })
    }

    const tagRes = await db.query(
      `SELECT gt.game_id, t.id, t.name
       FROM game_tag gt
       JOIN tags t ON t.id = gt.tag_id
       WHERE gt.game_id = ANY($1::bigint[])
       ORDER BY t.id ASC`,
      [ids],
    )
    for (const row of tagRes.rows) {
      const gid = Number(row.game_id)
      if (!tagsMap.has(gid)) tagsMap.set(gid, [])
      tagsMap.get(gid).push({ id: Number(row.id), name: row.name })
    }

    const mediaRes = await db.query(
      `SELECT game_id, url_no, type, url, created_at, updated_at
       FROM media
       WHERE game_id = ANY($1::bigint[])
       ORDER BY url_no ASC`,
      [ids],
    )
    for (const row of mediaRes.rows) {
      const gid = Number(row.game_id)
      if (!mediaMap.has(gid)) mediaMap.set(gid, [])
      mediaMap.get(gid).push(formatMediaRow(row))
    }
  }

  if (includeDetails) {
    const reqRes = await db.query(
      `SELECT game_id, requirement_id, type, os, cpu, ram, gpu, storage, others, created_at, updated_at
       FROM requirements
       WHERE game_id = ANY($1::bigint[])
       ORDER BY requirement_id ASC`,
      [ids],
    )
    for (const row of reqRes.rows) {
      const gid = Number(row.game_id)
      if (!requirementsMap.has(gid)) requirementsMap.set(gid, [])
      requirementsMap.get(gid).push(formatRequirementRow(row))
    }

    const langRes = await db.query(
      `SELECT game_id, language FROM game_languages
       WHERE game_id = ANY($1::bigint[])
       ORDER BY language ASC`,
      [ids],
    )
    for (const row of langRes.rows) {
      const gid = Number(row.game_id)
      if (!languagesMap.has(gid)) languagesMap.set(gid, [])
      languagesMap.get(gid).push(row.language)
    }

    const platRes = await db.query(
      `SELECT game_id, platform FROM game_platforms
       WHERE game_id = ANY($1::bigint[])
       ORDER BY platform ASC`,
      [ids],
    )
    for (const row of platRes.rows) {
      const gid = Number(row.game_id)
      if (!platformsMap.has(gid)) platformsMap.set(gid, [])
      platformsMap.get(gid).push(row.platform)
    }
  }

  return gameRows.map((row) => {
    const id = Number(row.id)
    const item = {
      id,
      name: row.name,
      description: row.description ?? null,
      publish_at: toIso(row.publish_at),
      is_listed: Boolean(row.is_listed),
      store_status: computeStoreStatus(row),
      sell_num: Number(row.order_items_count ?? 0),
      version: row.version,
      price: toDecimalString(row.price),
      age_rate: row.age_rate,
      last_update: toIso(row.last_update),
    }

    if (row.friend_count !== undefined) {
      item.friend_count = Number(row.friend_count)
    }

    if (includeRelations) {
      item.category = categoriesMap.get(Number(row.category_id)) ?? null
      item.tags = tagsMap.get(id) ?? []
      item.media = mediaMap.get(id) ?? []
      item.merchant = merchantsMap.get(Number(row.merchant_id)) ?? null
    }

    if (includeDetails) {
      item.requirements = requirementsMap.get(id) ?? []
      item.languages = languagesMap.get(id) ?? []
      item.platforms = platformsMap.get(id) ?? []
    }

    return item
  })
}

async function createToken(tx, userId, name, abilities, ttlMs) {
  const plain = randomHex(20)
  const hashed = await sha256Hex(plain)
  const expiresAt = new Date(Date.now() + ttlMs).toISOString()
  const res = await tx.query(
    `INSERT INTO personal_access_tokens (tokenable_type, tokenable_id, name, token, abilities, expires_at)
     VALUES ('App\\Models\\User', $1, $2, $3, $4, $5)
     RETURNING id`,
    [userId, name, hashed, JSON.stringify(abilities), expiresAt],
  )
  return `${res.rows[0].id}|${plain}`
}

async function authenticate(db, headers, requiredAbilities = null, { requireAll = true } = {}) {
  const raw = extractBearerToken(headers)
  if (!raw) abort(401, '請先登入。')

  const sep = raw.indexOf('|')
  if (sep <= 0) abort(401, '無效的登入憑證。')
  const tokenIdStr = raw.slice(0, sep)
  const plain = raw.slice(sep + 1)
  if (!/^\d+$/.test(tokenIdStr) || !plain) abort(401, '無效的登入憑證。')

  const hashed = await sha256Hex(plain)
  const res = await db.query(
    `SELECT pat.id AS token_id, pat.name AS token_name, pat.abilities, pat.expires_at,
            u.id AS user_id, u.email, u.wallet
     FROM personal_access_tokens pat
     JOIN users u ON u.id = pat.tokenable_id
     WHERE pat.id = $1 AND pat.token = $2`,
    [Number(tokenIdStr), hashed],
  )

  const row = res.rows[0]
  if (!row) abort(401, '登入憑證無效或已登出。')
  if (row.expires_at && new Date(row.expires_at).getTime() <= Date.now()) {
    await db.query('DELETE FROM personal_access_tokens WHERE id = $1', [Number(row.token_id)])
    abort(401, '登入憑證已過期，請重新登入。')
  }

  await db.query('UPDATE personal_access_tokens SET last_used_at = CURRENT_TIMESTAMP WHERE id = $1', [
    Number(row.token_id),
  ])

  let abilities = []
  try {
    abilities = JSON.parse(row.abilities || '[]')
  } catch {
    abilities = []
  }

  if (requiredAbilities) {
    const ok = requireAll
      ? requiredAbilities.every((ab) => abilities.includes(ab))
      : requiredAbilities.some((ab) => abilities.includes(ab))
    if (!ok) abort(403, '權限不足。')
  }

  return {
    tokenId: Number(row.token_id),
    tokenName: row.token_name,
    abilities,
    user: {
      id: Number(row.user_id),
      email: row.email,
      wallet: toDecimalString(row.wallet),
    },
  }
}

async function requireAdmin(db, headers, requiredLevel = null) {
  const auth = await authenticate(db, headers)
  if (!auth.abilities.includes('admin')) {
    abort(403, '請先完成管理員登入。')
  }
  const res = await db.query(
    'SELECT user_id, name, level, is_active FROM admins WHERE user_id = $1',
    [auth.user.id],
  )
  const admin = res.rows[0]
  if (!admin || !admin.is_active) {
    abort(403, '管理員帳號無法使用。')
  }
  if (requiredLevel && admin.level !== requiredLevel) {
    abort(403, '此操作僅限最高管理員。')
  }
  return {
    ...auth,
    admin: {
      user_id: Number(admin.user_id),
      name: admin.name,
      level: admin.level,
      is_active: Boolean(admin.is_active),
    },
  }
}

async function requirePlayerId(db, userId, statusIfMissing = 403, message = '請先登入玩家帳號。') {
  const res = await db.query('SELECT user_id FROM players WHERE user_id = $1', [userId])
  if (!res.rows[0]) abort(statusIfMissing, message)
  return Number(res.rows[0].user_id)
}

async function requireMerchantMember(db, userId) {
  const res = await db.query(
    `SELECT mm.user_id, mm.merchant_id, mm.name, mm.level, m.manager_id
     FROM merchant_members mm
     JOIN merchants m ON m.id = mm.merchant_id
     WHERE mm.user_id = $1`,
    [userId],
  )
  const row = res.rows[0]
  if (!row) abort(403, '找不到帳號所屬的商家。')
  return {
    user_id: Number(row.user_id),
    merchant_id: Number(row.merchant_id),
    name: row.name,
    level: row.level,
    manager_id: Number(row.manager_id),
  }
}

async function buildCartResource(db, playerId, wallet) {
  const gamesRes = await db.query(
    `SELECT g.id, g.name, g.price, g.is_listed, g.publish_at
     FROM cart_game cg
     JOIN games g ON g.id = cg.game_id
     WHERE cg.player_id = $1
     ORDER BY g.id ASC`,
    [playerId],
  )
  const gameIds = gamesRes.rows.map((r) => Number(r.id))
  const mediaMap = new Map()
  if (gameIds.length) {
    const mediaRes = await db.query(
      `SELECT game_id, url_no, type, url, created_at, updated_at
       FROM media
       WHERE game_id = ANY($1::bigint[])
       ORDER BY url_no ASC`,
      [gameIds],
    )
    for (const row of mediaRes.rows) {
      const gid = Number(row.game_id)
      if (!mediaMap.has(gid)) mediaMap.set(gid, [])
      mediaMap.get(gid).push(formatMediaRow(row))
    }
  }

  let totalCents = 0n
  const games = gamesRes.rows.map((row) => {
    const price = toDecimalString(row.price)
    totalCents += toCents(price)
    const id = Number(row.id)
    return {
      id,
      name: row.name,
      price,
      store_status: computeStoreStatus(row),
      media: mediaMap.get(id) ?? [],
    }
  })

  return {
    data: {
      player_id: playerId,
      wallet: toDecimalString(wallet),
      total: centsToDecimal(totalCents),
      games,
    },
  }
}

async function buildOrderResources(db, orderRows) {
  if (!orderRows.length) return []
  const orderIds = orderRows.map((o) => Number(o.id))
  const itemsRes = await db.query(
    `SELECT oi.order_id, oi.id, oi.game_id, g.name
     FROM order_items oi
     JOIN games g ON g.id = oi.game_id
     WHERE oi.order_id = ANY($1::bigint[])
     ORDER BY oi.order_id ASC, oi.id ASC`,
    [orderIds],
  )
  const itemsMap = new Map()
  for (const row of itemsRes.rows) {
    const oid = Number(row.order_id)
    if (!itemsMap.has(oid)) itemsMap.set(oid, [])
    itemsMap.get(oid).push({
      id: Number(row.id),
      game_id: Number(row.game_id),
      name: row.name,
    })
  }

  return orderRows.map((order) => ({
    id: Number(order.id),
    player_id: Number(order.player_id),
    datetime: toIso(order.datetime),
    items: itemsMap.get(Number(order.id)) ?? [],
  }))
}

async function recordOperateViews(db, adminId, recordIds) {
  if (!recordIds.length) return
  for (const recordId of recordIds) {
    await db.query(
      `INSERT INTO admin_operate_record (admin_id, operate_record_id, viewed_at)
       VALUES ($1, $2, CURRENT_TIMESTAMP)
       ON CONFLICT (admin_id, operate_record_id)
       DO UPDATE SET viewed_at = CURRENT_TIMESTAMP`,
      [adminId, recordId],
    )
  }
}

async function formatReports(db, reportRows, { includeHandlers = false, includeActivity = false } = {}) {
  if (!reportRows.length) return []
  const reportIds = reportRows.map((r) => Number(r.id))
  const handlersMap = new Map()
  const activityMap = new Map()

  if (includeHandlers) {
    const res = await db.query(
      `SELECT ar.report_id, a.user_id, a.name
       FROM admin_report ar
       JOIN admins a ON a.user_id = ar.admin_id
       WHERE ar.report_id = ANY($1::bigint[])
       ORDER BY a.user_id ASC`,
      [reportIds],
    )
    for (const row of res.rows) {
      const rid = Number(row.report_id)
      if (!handlersMap.has(rid)) handlersMap.set(rid, [])
      handlersMap.get(rid).push({ user_id: Number(row.user_id), name: row.name })
    }
  }

  if (includeActivity) {
    const res = await db.query(
      `SELECT id, report_id, user_id, datetime, log
       FROM operate_records
       WHERE report_id = ANY($1::bigint[])
       ORDER BY datetime ASC, id ASC`,
      [reportIds],
    )
    for (const row of res.rows) {
      const rid = Number(row.report_id)
      if (!activityMap.has(rid)) activityMap.set(rid, [])
      activityMap.get(rid).push({
        id: Number(row.id),
        datetime: toIso(row.datetime),
        admin_id: Number(row.user_id),
        log: row.log,
      })
    }
  }

  return reportRows.map((row) => {
    const rid = Number(row.id)
    const obj = {
      id: rid,
      datetime: toIso(row.datetime),
      updated_at: toIso(row.updated_at),
      status: row.status,
      reporter_role: row.player_id != null ? 'player' : 'merchant_member',
      content: row.content,
      result: row.result ?? null,
    }
    if (includeHandlers) obj.handlers = handlersMap.get(rid) ?? []
    if (includeActivity) obj.activity = activityMap.get(rid) ?? []
    return obj
  })
}

async function validateMerchantGamePayload(db, body, editing = false) {
  if ('merchant_id' in body) validationError('商家歸屬由登入身分決定。', 'merchant_id')
  if ('seller_id' in body) validationError('請勿傳入 seller_id。', 'seller_id')
  if ('last_update' in body) validationError('更新時間由系統設定。', 'last_update')

  const result = {}
  const checkRequired = (field, label) => {
    if (!editing && (body[field] === undefined || body[field] === null || body[field] === '')) {
      validationError(label, field)
    }
  }

  checkRequired('category_id', '請選擇遊戲分類。')
  if (body.category_id !== undefined) {
    const catId = Number(body.category_id)
    if (!Number.isInteger(catId) || catId < 1) validationError('指定的遊戲分類不存在。', 'category_id')
    const exists = await db.query('SELECT 1 FROM categories WHERE id = $1', [catId])
    if (!exists.rows[0]) validationError('指定的遊戲分類不存在。', 'category_id')
    result.category_id = catId
  }

  checkRequired('name', '請輸入遊戲名稱。')
  if (body.name !== undefined) {
    if (typeof body.name !== 'string' || body.name.length > 255 || !/\S/.test(body.name)) {
      validationError('遊戲名稱不能只有空白。', 'name')
    }
    result.name = body.name
  }

  if (body.description !== undefined) {
    if (body.description !== null && (typeof body.description !== 'string' || body.description.length > 20000)) {
      validationError('遊戲介紹格式不正確。', 'description')
    }
    result.description = body.description
  }

  checkRequired('publish_at', '請輸入發行時間。')
  if (body.publish_at !== undefined) {
    const parsed = new Date(body.publish_at)
    if (Number.isNaN(parsed.getTime())) validationError('發行時間格式不正確。', 'publish_at')
    result.publish_at = parsed.toISOString()
  }

  checkRequired('version', '請輸入版本。')
  if (body.version !== undefined) {
    if (typeof body.version !== 'string' || body.version.length > 50 || !/\S/.test(body.version)) {
      validationError('版本不能只有空白。', 'version')
    }
    result.version = body.version
  }

  checkRequired('price', '請輸入價格。')
  if (body.price !== undefined) {
    const priceStr = String(body.price).trim()
    const num = Number(priceStr)
    if (!Number.isFinite(num) || num < 0) validationError('價格不得小於 0。', 'price')
    if (num > 9999999999.99) validationError('價格超過資料庫可儲存的範圍。', 'price')
    if (!PRICE_INPUT_PATTERN.test(priceStr)) validationError('價格最多只能有兩位小數。', 'price')
    result.price = toDecimalString(priceStr)
  }

  checkRequired('age_rate', '請輸入年齡分級。')
  if (body.age_rate !== undefined) {
    if (typeof body.age_rate !== 'string' || body.age_rate.length > 20 || !/\S/.test(body.age_rate)) {
      validationError('年齡分級不能只有空白。', 'age_rate')
    }
    result.age_rate = body.age_rate
  }

  if (body.is_listed !== undefined) {
    if (typeof body.is_listed !== 'boolean') validationError('上架狀態格式不正確。', 'is_listed')
    result.is_listed = body.is_listed
  }

  if (body.tag_ids !== undefined) {
    if (!Array.isArray(body.tag_ids) || body.tag_ids.length > 50) {
      validationError('標籤列表格式不正確。', 'tag_ids')
    }
    const seen = new Set()
    const tagIds = []
    for (const rawId of body.tag_ids) {
      const tid = Number(rawId)
      if (!Number.isInteger(tid) || tid < 1) validationError('指定的標籤不存在。', 'tag_ids')
      if (seen.has(tid)) validationError('標籤不可重複。', 'tag_ids')
      seen.add(tid)
      tagIds.push(tid)
    }
    if (tagIds.length) {
      const res = await db.query('SELECT id FROM tags WHERE id = ANY($1::bigint[])', [tagIds])
      if (res.rows.length !== tagIds.length) validationError('指定的標籤不存在。', 'tag_ids')
    }
    result.tag_ids = tagIds
  }

  if ('cover_url' in body) {
    if (body.cover_url !== null && !isValidHttpUrl(body.cover_url)) {
      validationError('請輸入有效的 HTTP 或 HTTPS 封面網址。', 'cover_url')
    }
    result.cover_url = body.cover_url
  }

  if (body.languages !== undefined) {
    if (!Array.isArray(body.languages) || body.languages.length > 50) {
      validationError('語言列表格式不正確。', 'languages')
    }
    const seen = new Set()
    for (const lang of body.languages) {
      if (typeof lang !== 'string' || !lang || lang.length > 50 || seen.has(lang)) {
        validationError('語言項目格式不正確或重複。', 'languages')
      }
      seen.add(lang)
    }
    result.languages = body.languages
  }

  if (body.platforms !== undefined) {
    if (!Array.isArray(body.platforms) || body.platforms.length > 30) {
      validationError('平台列表格式不正確。', 'platforms')
    }
    const seen = new Set()
    for (const plat of body.platforms) {
      if (typeof plat !== 'string' || !plat || plat.length > 50 || seen.has(plat)) {
        validationError('平台項目格式不正確或重複。', 'platforms')
      }
      seen.add(plat)
    }
    result.platforms = body.platforms
  }

  if (body.requirements !== undefined) {
    if (!Array.isArray(body.requirements) || body.requirements.length > 20) {
      validationError('系統配備列表格式不正確。', 'requirements')
    }
    result.requirements = body.requirements.map((row) => {
      if (!row || typeof row !== 'object') validationError('系統配備項目格式不正確。', 'requirements')
      if (!['minimum', 'recommended'].includes(row.type)) {
        validationError('配備等級須為 minimum 或 recommended。', 'requirements')
      }
      for (const field of ['os', 'cpu', 'ram', 'gpu', 'storage']) {
        if (typeof row[field] !== 'string' || !row[field] || row[field].length > 255) {
          validationError(`系統配備缺少有效欄位 ${field}。`, 'requirements')
        }
      }
      if (row.others != null && typeof row.others !== 'object') {
        validationError('系統配備額外資訊格式不正確。', 'requirements')
      }
      return {
        type: row.type,
        os: row.os,
        cpu: row.cpu,
        ram: row.ram,
        gpu: row.gpu,
        storage: row.storage,
        others: row.others ?? null,
      }
    })
  }

  return result
}

async function saveMerchantGameRelations(tx, gameId, validated) {
  if (validated.tag_ids !== undefined) {
    await tx.query('DELETE FROM game_tag WHERE game_id = $1', [gameId])
    for (const tagId of validated.tag_ids) {
      await tx.query('INSERT INTO game_tag (game_id, tag_id) VALUES ($1, $2)', [gameId, tagId])
    }
  }

  if ('cover_url' in validated) {
    const coverRes = await tx.query(
      "SELECT MIN(url_no) AS url_no FROM media WHERE game_id = $1 AND type = 'image'",
      [gameId],
    )
    const existingNo = coverRes.rows[0]?.url_no != null ? Number(coverRes.rows[0].url_no) : null
    if (existingNo !== null) {
      if (validated.cover_url === null) {
        await tx.query('DELETE FROM media WHERE game_id = $1 AND url_no = $2', [gameId, existingNo])
      } else {
        await tx.query(
          'UPDATE media SET url = $3, updated_at = CURRENT_TIMESTAMP WHERE game_id = $1 AND url_no = $2',
          [gameId, existingNo, validated.cover_url],
        )
      }
    } else if (validated.cover_url !== null) {
      const maxRes = await tx.query('SELECT COALESCE(MAX(url_no), 0) AS max_no FROM media WHERE game_id = $1', [
        gameId,
      ])
      const nextNo = Number(maxRes.rows[0].max_no) + 1
      await tx.query(
        "INSERT INTO media (game_id, url_no, type, url) VALUES ($1, $2, 'image', $3)",
        [gameId, nextNo, validated.cover_url],
      )
    }
  }

  if (validated.languages !== undefined) {
    await tx.query('DELETE FROM game_languages WHERE game_id = $1', [gameId])
    for (const lang of validated.languages) {
      await tx.query('INSERT INTO game_languages (game_id, language) VALUES ($1, $2)', [gameId, lang])
    }
  }

  if (validated.platforms !== undefined) {
    await tx.query('DELETE FROM game_platforms WHERE game_id = $1', [gameId])
    for (const plat of validated.platforms) {
      await tx.query('INSERT INTO game_platforms (game_id, platform) VALUES ($1, $2)', [gameId, plat])
    }
  }

  if (validated.requirements !== undefined) {
    await tx.query('DELETE FROM requirements WHERE game_id = $1', [gameId])
    for (let i = 0; i < validated.requirements.length; i += 1) {
      const r = validated.requirements[i]
      await tx.query(
        `INSERT INTO requirements (game_id, requirement_id, type, os, cpu, ram, gpu, storage, others)
         VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9::jsonb)`,
        [gameId, i + 1, r.type, r.os, r.cpu, r.ram, r.gpu, r.storage, r.others ? JSON.stringify(r.others) : null],
      )
    }
  }
}

export function createLocalApiHandler(getDb) {
  return async function handleLocalApiRequest(rawPath, options = {}) {
    if (options.signal?.aborted) {
      throw new DOMException('The operation was aborted.', 'AbortError')
    }

    const method = String(options.method ?? 'GET').toUpperCase()
    const headers = options.headers ?? {}
    const url = new URL(rawPath, 'https://forge.local')
    const pathname = url.pathname.replace(/\/+$/, '') || '/'
    const query = url.searchParams
    const body = parseJsonBody(options.body)

    const db = await getDb()
    if (options.signal?.aborted) {
      throw new DOMException('The operation was aborted.', 'AbortError')
    }

    // --- Health & About ---
    if (method === 'GET' && pathname === '/api/health') {
      return { status: 'ok', message: 'Forge PostgreSQL (PGlite) 瀏覽器資料庫運行中' }
    }

    if (method === 'GET' && pathname === '/api/about') {
      return {
        data: {
          title: 'Forge 數位遊戲發行與商城平台',
          course: '國立臺北科技大學「資料庫系統」課程專題',
          presentation_url: 'https://www.canva.com/design/DAHZ7m8we-s/UCwd-Tq2_54Wka3b3HwM9A/edit',
          description:
            'Forge 把遊戲發行、購買和庫藏管理串在同一個平台。我們依 EER 圖設計玩家、商家、遊戲和訂單的資料關聯。玩家結帳後，系統會從錢包扣款、建立訂單，並把遊戲加入庫藏。',
          features: [
            { role: '玩家', description: '瀏覽與購買遊戲、管理庫藏、加入好友並發表評論。' },
            { role: '商家', description: '管理遊戲發行資訊、上下架狀態、圖片與影片。' },
            { role: '管理員', description: '處理客服檢舉並查閱操作紀錄。' },
          ],
          technologies: ['Vue 3', 'Laravel 13', 'PostgreSQL 18 (PGlite WASM)', 'Docker Compose'],
          members: [
            { student_id: '113820016', name: '林稚蓁' },
            { student_id: '113820019', name: '張宏愷' },
            { student_id: '113820024', name: '蘇珊' },
            { student_id: '113820032', name: '曾靖諺' },
            { student_id: '113820033', name: '謝奕宏' },
          ],
        },
      }
    }

    // --- Categories & Tags ---
    if (method === 'GET' && pathname === '/api/categories') {
      const res = await db.query('SELECT id, name FROM categories ORDER BY id ASC')
      return { data: res.rows.map((r) => ({ id: Number(r.id), name: r.name })) }
    }

    if (method === 'GET' && pathname === '/api/tags') {
      const res = await db.query('SELECT id, name FROM tags ORDER BY name ASC')
      return { data: res.rows.map((r) => ({ id: Number(r.id), name: r.name })) }
    }

    // --- Games ---
    if (method === 'GET' && pathname === '/api/games/featured') {
      const res = await db.query(
        `SELECT g.*, COALESCE(oi.cnt, 0) AS order_items_count
         FROM games g
         LEFT JOIN (
           SELECT game_id, COUNT(*)::int AS cnt FROM order_items GROUP BY game_id
         ) oi ON oi.game_id = g.id
         WHERE g.is_listed = TRUE AND g.publish_at <= CURRENT_TIMESTAMP
         ORDER BY order_items_count DESC, g.id ASC
         LIMIT 5`,
      )
      return { data: await hydrateGames(db, res.rows) }
    }

    if (method === 'GET' && pathname === '/api/games/rankings') {
      const daysRaw = query.get('days')
      let days = null
      if (daysRaw != null && daysRaw !== '') {
        if (!['7', '30', '365'].includes(daysRaw)) validationError('days 只允許 7、30 或 365。')
        days = Number(daysRaw)
      }
      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = parsePositiveInt(query.get('per_page'), 20, { max: 100, paramName: 'per_page' })

      const params = [new Date().toISOString()]
      let dateFilter = 'o.datetime <= $1'
      if (days !== null) {
        const since = new Date(Date.now() - days * 86_400_000).toISOString()
        params.push(since)
        dateFilter += ` AND o.datetime >= $${params.length}`
      }

      const countRes = await db.query(
        `SELECT COUNT(*)::int AS total
         FROM games g
         JOIN (
           SELECT oi.game_id, COUNT(*)::int AS sales_count
           FROM order_items oi
           JOIN orders o ON o.id = oi.order_id
           WHERE ${dateFilter}
           GROUP BY oi.game_id
         ) sales ON sales.game_id = g.id
         WHERE g.is_listed = TRUE AND g.publish_at <= CURRENT_TIMESTAMP`,
        params,
      )
      const total = Number(countRes.rows[0].total)

      const offset = (page - 1) * perPage
      const rowsRes = await db.query(
        `SELECT g.id, g.name, sales.sales_count
         FROM games g
         JOIN (
           SELECT oi.game_id, COUNT(*)::int AS sales_count
           FROM order_items oi
           JOIN orders o ON o.id = oi.order_id
           WHERE ${dateFilter}
           GROUP BY oi.game_id
         ) sales ON sales.game_id = g.id
         WHERE g.is_listed = TRUE AND g.publish_at <= CURRENT_TIMESTAMP
         ORDER BY sales.sales_count DESC, g.id ASC
         LIMIT $${params.length + 1} OFFSET $${params.length + 2}`,
        [...params, perPage, offset],
      )

      return {
        data: rowsRes.rows.map((r) => ({
          id: Number(r.id),
          name: r.name,
          sales_count: Number(r.sales_count),
        })),
        meta: buildMeta(total, page, perPage, rowsRes.rows.length),
      }
    }

    if (method === 'GET' && pathname === '/api/games') {
      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = parsePositiveInt(query.get('per_page'), 10, { max: 100, paramName: 'per_page' })
      const minPrice = parseNonNegativeNumber(query.get('min_price'), 'min_price')
      const maxPrice = parseNonNegativeNumber(query.get('max_price'), 'max_price')
      if (minPrice !== null && maxPrice !== null && maxPrice < minPrice) {
        validationError('max_price 不可小於 min_price。')
      }
      const excludeFree = parseBooleanQuery(query.get('exclude_free'))
      const release = query.get('release') || ''
      if (release && release !== 'upcoming') validationError('release 參數無效。')
      const upcoming = release === 'upcoming'
      const sort = query.get('sort') || (upcoming ? 'oldest' : 'latest')
      if (!['latest', 'oldest', 'price_asc', 'price_desc', 'popular'].includes(sort)) {
        validationError('sort 參數無效。')
      }

      const conditions = [
        'g.is_listed = TRUE',
        upcoming ? 'g.publish_at > CURRENT_TIMESTAMP' : 'g.publish_at <= CURRENT_TIMESTAMP',
      ]
      const params = []

      const search = query.get('search')?.trim()
      if (search) {
        if (search.length > 255) validationError('search 過長。')
        params.push(`%${search}%`)
        conditions.push(`g.name ILIKE $${params.length}`)
      }

      const categoryId = parsePositiveInt(query.get('category_id'), null, { paramName: 'category_id' })
      if (categoryId !== null) {
        params.push(categoryId)
        conditions.push(`g.category_id = $${params.length}`)
      }

      const tagId = parsePositiveInt(query.get('tag_id'), null, { paramName: 'tag_id' })
      if (tagId !== null) {
        params.push(tagId)
        conditions.push(
          `EXISTS (SELECT 1 FROM game_tag gt WHERE gt.game_id = g.id AND gt.tag_id = $${params.length})`,
        )
      }

      if (minPrice !== null) {
        params.push(minPrice)
        conditions.push(`g.price >= $${params.length}`)
      }

      if (maxPrice !== null) {
        params.push(maxPrice)
        conditions.push(`g.price <= $${params.length}`)
      }

      if (excludeFree) {
        conditions.push('g.price > 0')
      }

      const language = query.get('language')?.trim()
      if (language) {
        params.push(language)
        conditions.push(
          `EXISTS (SELECT 1 FROM game_languages gl WHERE gl.game_id = g.id AND gl.language = $${params.length})`,
        )
      }

      const platform = query.get('platform')?.trim()
      if (platform) {
        params.push(platform)
        conditions.push(
          `EXISTS (SELECT 1 FROM game_platforms gp WHERE gp.game_id = g.id AND gp.platform = $${params.length})`,
        )
      }

      const merchantId = parsePositiveInt(query.get('merchant_id'), null, { paramName: 'merchant_id' })
      if (merchantId !== null) {
        const mRes = await db.query('SELECT 1 FROM merchants WHERE id = $1', [merchantId])
        if (!mRes.rows[0]) validationError('指定的商家不存在。')
        params.push(merchantId)
        conditions.push(`g.merchant_id = $${params.length}`)
      }

      const whereSql = conditions.join(' AND ')
      const orderSql =
        {
          price_asc: 'g.price ASC',
          price_desc: 'g.price DESC',
          latest: 'g.publish_at DESC',
          oldest: 'g.publish_at ASC',
          popular: 'order_items_count DESC',
        }[sort] + ', g.id ASC'

      const countRes = await db.query(`SELECT COUNT(*)::int AS total FROM games g WHERE ${whereSql}`, params)
      const total = Number(countRes.rows[0].total)
      const offset = (page - 1) * perPage

      const rowsRes = await db.query(
        `SELECT g.*, COALESCE(oi.cnt, 0) AS order_items_count
         FROM games g
         LEFT JOIN (
           SELECT game_id, COUNT(*)::int AS cnt FROM order_items GROUP BY game_id
         ) oi ON oi.game_id = g.id
         WHERE ${whereSql}
         ORDER BY ${orderSql}
         LIMIT $${params.length + 1} OFFSET $${params.length + 2}`,
        [...params, perPage, offset],
      )

      return {
        data: await hydrateGames(db, rowsRes.rows),
        meta: buildMeta(total, page, perPage, rowsRes.rows.length),
      }
    }

    let match = pathname.match(/^\/api\/games\/(\d+)$/)
    if (method === 'GET' && match) {
      const gameId = Number(match[1])
      const res = await db.query(
        `SELECT g.*, COALESCE(oi.cnt, 0) AS order_items_count
         FROM games g
         LEFT JOIN (
           SELECT game_id, COUNT(*)::int AS cnt FROM order_items GROUP BY game_id
         ) oi ON oi.game_id = g.id
         WHERE g.id = $1`,
        [gameId],
      )
      if (!res.rows[0]) abort(404, '找不到這款遊戲。')
      const [hydrated] = await hydrateGames(db, res.rows, { includeDetails: true })
      return { data: hydrated }
    }

    // --- Public Merchants ---
    if (method === 'GET' && pathname === '/api/merchants') {
      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = parsePositiveInt(query.get('per_page'), 10, { max: 100, paramName: 'per_page' })
      const search = query.get('search')
      const params = []
      let where = ''
      if (search != null && search !== '') {
        params.push(`%${search}%`)
        where = 'WHERE m.name ILIKE $1'
      }

      const countRes = await db.query(`SELECT COUNT(*)::int AS total FROM merchants m ${where}`, params)
      const total = Number(countRes.rows[0].total)
      const offset = (page - 1) * perPage

      const res = await db.query(
        `SELECT m.id, m.name, m.description, m.region, m.found_date,
                COALESCE(gc.cnt, 0) AS games_count
         FROM merchants m
         LEFT JOIN (
           SELECT merchant_id, COUNT(*)::int AS cnt
           FROM games
           WHERE is_listed = TRUE AND publish_at <= CURRENT_TIMESTAMP
           GROUP BY merchant_id
         ) gc ON gc.merchant_id = m.id
         ${where}
         ORDER BY m.id ASC
         LIMIT $${params.length + 1} OFFSET $${params.length + 2}`,
        [...params, perPage, offset],
      )

      return {
        data: res.rows.map((r) => ({
          id: Number(r.id),
          name: r.name,
          description: r.description,
          region: r.region ?? null,
          found_date: toDateOnly(r.found_date),
          games_count: Number(r.games_count),
        })),
        meta: buildMeta(total, page, perPage, res.rows.length),
      }
    }

    match = pathname.match(/^\/api\/merchants\/(\d+)$/)
    if (method === 'GET' && match) {
      const id = Number(match[1])
      const res = await db.query(
        `SELECT m.id, m.name, m.description, m.region, m.found_date,
                COALESCE(gc.cnt, 0) AS games_count
         FROM merchants m
         LEFT JOIN (
           SELECT merchant_id, COUNT(*)::int AS cnt
           FROM games
           WHERE is_listed = TRUE AND publish_at <= CURRENT_TIMESTAMP
           GROUP BY merchant_id
         ) gc ON gc.merchant_id = m.id
         WHERE m.id = $1`,
        [id],
      )
      const r = res.rows[0]
      if (!r) abort(404, '找不到這個商家。')
      return {
        data: {
          id: Number(r.id),
          name: r.name,
          description: r.description,
          region: r.region ?? null,
          found_date: toDateOnly(r.found_date),
          games_count: Number(r.games_count),
        },
      }
    }

    // --- Public Players ---
    if (method === 'GET' && pathname === '/api/players') {
      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = parsePositiveInt(query.get('per_page'), 10, { max: 100, paramName: 'per_page' })
      const search = query.get('search')
      const params = []
      let where = ''
      if (search != null && search !== '') {
        params.push(`%${search}%`)
        where = 'WHERE name ILIKE $1'
      }

      const countRes = await db.query(`SELECT COUNT(*)::int AS total FROM players ${where}`, params)
      const total = Number(countRes.rows[0].total)
      const offset = (page - 1) * perPage

      const res = await db.query(
        `SELECT user_id, name FROM players ${where} ORDER BY user_id ASC LIMIT $${params.length + 1} OFFSET $${params.length + 2}`,
        [...params, perPage, offset],
      )

      return {
        data: res.rows.map((r) => ({ user_id: Number(r.user_id), name: r.name })),
        meta: buildMeta(total, page, perPage, res.rows.length),
      }
    }

    match = pathname.match(/^\/api\/players\/(\d+)$/)
    if (method === 'GET' && match) {
      const id = Number(match[1])
      const res = await db.query('SELECT user_id, name FROM players WHERE user_id = $1', [id])
      if (!res.rows[0]) abort(404, '找不到這位玩家。')
      return { data: { user_id: Number(res.rows[0].user_id), name: res.rows[0].name } }
    }

    // --- Public Reviews ---
    if (method === 'GET' && pathname === '/api/reviews') {
      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = parsePositiveInt(query.get('per_page'), 10, { max: 100, paramName: 'per_page' })
      const countRes = await db.query('SELECT COUNT(*)::int AS total FROM reviews')
      const total = Number(countRes.rows[0].total)
      const offset = (page - 1) * perPage
      const res = await db.query(
        `SELECT r.id, r.game_id, r.player_id, r.content, r.datetime, r.updated_at,
                g.name AS game_name, p.name AS player_name
         FROM reviews r
         JOIN games g ON g.id = r.game_id
         JOIN players p ON p.user_id = r.player_id
         ORDER BY r.datetime DESC, r.id DESC
         LIMIT $1 OFFSET $2`,
        [perPage, offset],
      )

      return {
        data: res.rows.map((r) => ({
          id: Number(r.id),
          game_id: Number(r.game_id),
          game: { id: Number(r.game_id), name: r.game_name },
          player: { user_id: Number(r.player_id), name: r.player_name },
          content: r.content,
          datetime: toIso(r.datetime),
          updated_at: toIso(r.updated_at),
        })),
        meta: buildMeta(total, page, perPage, res.rows.length),
      }
    }

    match = pathname.match(/^\/api\/games\/(\d+)\/reviews$/)
    if (method === 'GET' && match) {
      const gameId = Number(match[1])
      const gameRes = await db.query('SELECT id FROM games WHERE id = $1', [gameId])
      if (!gameRes.rows[0]) abort(404, '找不到這款遊戲。')

      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = parsePositiveInt(query.get('per_page'), 10, { max: 100, paramName: 'per_page' })
      const countRes = await db.query('SELECT COUNT(*)::int AS total FROM reviews WHERE game_id = $1', [
        gameId,
      ])
      const total = Number(countRes.rows[0].total)
      const offset = (page - 1) * perPage
      const res = await db.query(
        `SELECT r.id, r.game_id, r.player_id, r.content, r.datetime, r.updated_at, p.name AS player_name
         FROM reviews r
         JOIN players p ON p.user_id = r.player_id
         WHERE r.game_id = $1
         ORDER BY r.datetime DESC, r.id DESC
         LIMIT $2 OFFSET $3`,
        [gameId, perPage, offset],
      )

      return {
        data: res.rows.map((r) => ({
          id: Number(r.id),
          game_id: Number(r.game_id),
          player: { user_id: Number(r.player_id), name: r.player_name },
          content: r.content,
          datetime: toIso(r.datetime),
          updated_at: toIso(r.updated_at),
        })),
        meta: buildMeta(total, page, perPage, res.rows.length),
      }
    }

    // --- Register ---
    if (method === 'POST' && pathname === '/api/register') {
      const name = typeof body.name === 'string' ? body.name.trim() : ''
      const email = typeof body.email === 'string' ? body.email.trim() : ''
      const password = typeof body.password === 'string' ? body.password : ''
      const passwordConfirmation =
        typeof body.password_confirmation === 'string' ? body.password_confirmation : ''

      if (!email) validationError('請輸入電子郵件', 'email')
      if (!EMAIL_PATTERN.test(email)) validationError('電子郵件格式錯誤', 'email')
      if (email.length > 255) validationError('電子郵件不得超過 255 字', 'email')
      if (!name) validationError('請輸入玩家名稱', 'name')
      if (name.length > 255) validationError('玩家名稱不得超過 255 字', 'name')
      if (!password) validationError('請輸入密碼', 'password')
      if (password.length < 8) validationError('密碼至少需要 8 字', 'password')
      if (password.length > 72) validationError('密碼不得超過 72 字', 'password')
      if (utf8ByteLength(password) > 72) validationError('密碼不得超過 72 bytes', 'password')
      if (!passwordConfirmation) validationError('請再次輸入密碼', 'password_confirmation')
      if (password !== passwordConfirmation) validationError('兩次輸入密碼不一致', 'password')

      const existing = await db.query('SELECT 1 FROM users WHERE email = $1', [email])
      if (existing.rows[0]) validationError('此電子郵件已被註冊', 'email')

      const hashed = await hashPassword(password)
      const created = await db.transaction(async (tx) => {
        const userRes = await tx.query(
          `INSERT INTO users (email, password, wallet, register_date)
           VALUES ($1, $2, 0.00, CURRENT_TIMESTAMP)
           RETURNING id, email, register_date`,
          [email, hashed],
        )
        const user = userRes.rows[0]
        await tx.query('INSERT INTO players (user_id, name) VALUES ($1, $2)', [
          Number(user.id),
          name,
        ])
        return {
          user_id: Number(user.id),
          email: user.email,
          player: { user_id: Number(user.id), name },
          register_date: toIso(user.register_date),
        }
      })

      return { message: '註冊成功', data: created }
    }

    // --- Sessions (Player / Merchant / Admin) ---
    if (method === 'POST' && pathname === '/api/shop/session') {
      const email = typeof body.email === 'string' ? body.email.trim() : ''
      const password = typeof body.password === 'string' ? body.password : ''
      if (!email || !EMAIL_PATTERN.test(email) || !password) {
        validationError('請輸入有效的電子郵件與密碼。')
      }

      const userRes = await db.query(
        `SELECT u.id, u.password
         FROM users u
         JOIN players p ON p.user_id = u.id
         WHERE u.email = $1`,
        [email],
      )
      const user = userRes.rows[0]
      if (!user || !(await verifyPassword(password, user.password))) {
        abort(401, '玩家帳號或密碼不正確。')
      }

      const userId = Number(user.id)
      const token = await db.transaction(async (tx) => {
        const createdToken = await createToken(tx, userId, 'forge-shop', ['shop'], 8 * 3_600_000)
        await tx.query('INSERT INTO operate_records (user_id, log) VALUES ($1, $2)', [
          userId,
          '玩家登入。',
        ])
        return createdToken
      })

      return { data: { player_id: userId, token } }
    }

    if (method === 'POST' && pathname === '/api/merchant/session') {
      const email = typeof body.email === 'string' ? body.email.trim() : ''
      const password = typeof body.password === 'string' ? body.password : ''
      if (!email || !EMAIL_PATTERN.test(email) || !password) {
        validationError('請輸入有效的電子郵件與密碼。')
      }

      const res = await db.query(
        `SELECT u.id, u.password, mm.merchant_id, mm.name, mm.level
         FROM users u
         JOIN merchant_members mm ON mm.user_id = u.id
         JOIN merchants m ON m.id = mm.merchant_id
         WHERE u.email = $1`,
        [email],
      )
      const row = res.rows[0]
      if (!row || !(await verifyPassword(password, row.password))) {
        abort(401, '賣家帳號或密碼不正確')
      }

      const userId = Number(row.id)
      const token = await db.transaction(async (tx) => {
        const createdToken = await createToken(tx, userId, 'forge-merchant', ['merchant'], 8 * 3_600_000)
        await tx.query('INSERT INTO operate_records (user_id, log) VALUES ($1, $2)', [
          userId,
          '賣家登入。',
        ])
        return createdToken
      })

      return {
        data: {
          user_id: userId,
          merchant_id: Number(row.merchant_id),
          name: row.name,
          level: row.level,
          token,
        },
      }
    }

    if (method === 'POST' && pathname === '/api/admin/session') {
      const email = typeof body.email === 'string' ? body.email.trim() : ''
      const password = typeof body.password === 'string' ? body.password : ''
      if (!email || !EMAIL_PATTERN.test(email) || !password) {
        validationError('請輸入有效的電子郵件與密碼。')
      }

      const res = await db.query(
        `SELECT u.id, u.password, a.is_active
         FROM users u
         JOIN admins a ON a.user_id = u.id
         WHERE u.email = $1`,
        [email],
      )
      const row = res.rows[0]
      if (!row || !row.is_active || !(await verifyPassword(password, row.password))) {
        abort(401, '管理員帳號或密碼不正確。')
      }

      const userId = Number(row.id)
      const token = await db.transaction(async (tx) => {
        await tx.query(
          "DELETE FROM personal_access_tokens WHERE tokenable_id = $1 AND name = 'admin-support'",
          [userId],
        )
        const createdToken = await createToken(tx, userId, 'admin-support', ['admin'], 30 * 60_000)
        await tx.query('INSERT INTO operate_records (user_id, log) VALUES ($1, $2)', [
          userId,
          '管理員登入。',
        ])
        return createdToken
      })

      return { data: { token } }
    }

    if (method === 'DELETE' && pathname === '/api/shop/session') {
      const auth = await authenticate(db, headers, ['shop'])
      await db.query('DELETE FROM personal_access_tokens WHERE id = $1', [auth.tokenId])
      return { data: null }
    }

    if (method === 'DELETE' && pathname === '/api/merchant/session') {
      const auth = await authenticate(db, headers, ['merchant'])
      await db.query('DELETE FROM personal_access_tokens WHERE id = $1', [auth.tokenId])
      return { data: null }
    }

    if (method === 'DELETE' && pathname === '/api/admin/session') {
      const auth = await requireAdmin(db, headers)
      await db.query('DELETE FROM personal_access_tokens WHERE id = $1', [auth.tokenId])
      return { data: null }
    }

    // --- Friends (Player) ---
    if (method === 'GET' && pathname === '/api/friends') {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id)

      const res = await db.query(
        `SELECT f.requester_id, f.receiver_id,
                req.name AS requester_name, rec.name AS receiver_name
         FROM friend f
         JOIN players req ON req.user_id = f.requester_id
         JOIN players rec ON rec.user_id = f.receiver_id
         WHERE f.requester_id = $1 OR f.receiver_id = $1`,
        [playerId],
      )

      const sent = new Map()
      const received = new Map()
      for (const row of res.rows) {
        const reqId = Number(row.requester_id)
        const recId = Number(row.receiver_id)
        if (reqId === playerId) sent.set(recId, { user_id: recId, name: row.receiver_name })
        if (recId === playerId) received.set(reqId, { user_id: reqId, name: row.requester_name })
      }

      const friends = []
      const outgoing = []
      const incoming = []
      for (const [id, info] of sent) {
        if (received.has(id)) friends.push(info)
        else outgoing.push(info)
      }
      for (const [id, info] of received) {
        if (!sent.has(id)) incoming.push(info)
      }

      return { data: { friends, incoming, outgoing } }
    }

    match = pathname.match(/^\/api\/friends\/(\d+)$/)
    if (match && ['POST', 'PATCH', 'DELETE'].includes(method)) {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id)
      const otherId = Number(match[1])
      if (playerId === otherId) abort(422, '無法對自己執行好友操作。')

      await db.transaction(async (tx) => {
        const playersRes = await tx.query(
          'SELECT user_id FROM players WHERE user_id = ANY($1::bigint[]) ORDER BY user_id ASC',
          [[playerId, otherId]],
        )
        if (playersRes.rows.length !== 2) abort(404, '找不到這位玩家。')

        if (method === 'POST') {
          const relRes = await tx.query(
            `SELECT requester_id FROM friend
             WHERE (requester_id = $1 AND receiver_id = $2) OR (requester_id = $2 AND receiver_id = $1)`,
            [playerId, otherId],
          )
          const requesters = relRes.rows.map((r) => Number(r.requester_id))
          if (requesters.includes(playerId)) return
          if (requesters.includes(otherId)) abort(409, '對方已邀請你，請到收到的邀請中接受。')
          await tx.query('INSERT INTO friend (requester_id, receiver_id) VALUES ($1, $2)', [
            playerId,
            otherId,
          ])
        } else if (method === 'PATCH') {
          const incomingRes = await tx.query(
            'SELECT 1 FROM friend WHERE requester_id = $1 AND receiver_id = $2',
            [otherId, playerId],
          )
          if (!incomingRes.rows[0]) abort(409, '目前沒有可接受的好友邀請。')
          await tx.query(
            'INSERT INTO friend (requester_id, receiver_id) VALUES ($1, $2) ON CONFLICT DO NOTHING',
            [playerId, otherId],
          )
        } else if (method === 'DELETE') {
          await tx.query(
            `DELETE FROM friend
             WHERE (requester_id = $1 AND receiver_id = $2) OR (requester_id = $2 AND receiver_id = $1)`,
            [playerId, otherId],
          )
        }
      })

      return { data: null }
    }

    // --- Library (Player) ---
    match = pathname.match(/^\/api\/players\/(\d+)\/library(\/games)?$/)
    if (method === 'GET' && match) {
      const auth = await authenticate(db, headers, ['shop'])
      const viewerId = await requirePlayerId(db, auth.user.id)
      const ownerId = Number(match[1])
      const isGamesList = Boolean(match[2])

      if (viewerId !== ownerId) {
        const friendRes = await db.query(
          `SELECT COUNT(*)::int AS cnt FROM friend
           WHERE (requester_id = $1 AND receiver_id = $2) OR (requester_id = $2 AND receiver_id = $1)`,
          [viewerId, ownerId],
        )
        if (Number(friendRes.rows[0].cnt) !== 2) {
          abort(403, '只有本人及已接受邀請的好友可以查看這個遊戲庫。')
        }
      }

      const libRes = await db.query(
        `SELECT l.player_id, p.name AS player_name,
                (SELECT COUNT(*)::int FROM library_game lg WHERE lg.player_id = l.player_id) AS games_count
         FROM libraries l
         JOIN players p ON p.user_id = l.player_id
         WHERE l.player_id = $1`,
        [ownerId],
      )
      const lib = libRes.rows[0]
      if (!lib) abort(404, '找不到此玩家的遊戲庫。')

      if (!isGamesList) {
        return {
          data: {
            player_id: Number(lib.player_id),
            player_name: lib.player_name,
            games_count: Number(lib.games_count),
          },
        }
      }

      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = parsePositiveInt(query.get('per_page'), 10, { max: 100, paramName: 'per_page' })
      const search = query.get('search')
      const params = [ownerId]
      let searchWhere = ''
      if (search != null && search !== '') {
        if (search.length > 255) validationError('search 過長。')
        params.push(`%${search}%`)
        searchWhere = 'AND g.name ILIKE $2'
      }

      const countRes = await db.query(
        `SELECT COUNT(*)::int AS total
         FROM library_game lg
         JOIN games g ON g.id = lg.game_id
         WHERE lg.player_id = $1 ${searchWhere}`,
        params,
      )
      const total = Number(countRes.rows[0].total)
      const offset = (page - 1) * perPage

      const rowsRes = await db.query(
        `SELECT g.*, COALESCE(oi.cnt, 0) AS order_items_count
         FROM library_game lg
         JOIN games g ON g.id = lg.game_id
         LEFT JOIN (
           SELECT game_id, COUNT(*)::int AS cnt FROM order_items GROUP BY game_id
         ) oi ON oi.game_id = g.id
         WHERE lg.player_id = $1 ${searchWhere}
         ORDER BY g.id ASC
         LIMIT $${params.length + 1} OFFSET $${params.length + 2}`,
        [...params, perPage, offset],
      )

      return {
        data: await hydrateGames(db, rowsRes.rows),
        meta: buildMeta(total, page, perPage, rowsRes.rows.length),
      }
    }

    // --- Recommendations & Preferences (Player) ---
    if (method === 'GET' && pathname === '/api/recommendations') {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id)

      const res = await db.query(
        `WITH owned AS (
           SELECT game_id FROM library_game WHERE player_id = $1
         ),
         preferred_categories AS (
           SELECT category_id, COUNT(*)::int AS matches
           FROM games
           WHERE id IN (SELECT game_id FROM owned)
           GROUP BY category_id
         ),
         owned_tags AS (
           SELECT tag_id, COUNT(*)::int AS matches
           FROM game_tag
           WHERE game_id IN (SELECT game_id FROM owned)
           GROUP BY tag_id
         ),
         matching_tags AS (
           SELECT gt.game_id, SUM(ot.matches)::int AS matches
           FROM game_tag gt
           JOIN owned_tags ot ON ot.tag_id = gt.tag_id
           GROUP BY gt.game_id
         )
         SELECT g.*, COALESCE(oi.cnt, 0) AS order_items_count
         FROM games g
         LEFT JOIN preferred_categories pc ON pc.category_id = g.category_id
         LEFT JOIN matching_tags mt ON mt.game_id = g.id
         LEFT JOIN (
           SELECT game_id, COUNT(*)::int AS cnt FROM order_items GROUP BY game_id
         ) oi ON oi.game_id = g.id
         WHERE g.is_listed = TRUE
           AND g.publish_at <= CURRENT_TIMESTAMP
           AND g.id NOT IN (SELECT game_id FROM owned)
           AND (pc.matches IS NOT NULL OR mt.matches IS NOT NULL)
         ORDER BY (COALESCE(pc.matches, 0) + COALESCE(mt.matches, 0)) DESC, g.id ASC
         LIMIT 12`,
        [playerId],
      )

      return { data: await hydrateGames(db, res.rows) }
    }

    if (method === 'GET' && pathname === '/api/recommendations/friends') {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id)

      const res = await db.query(
        `WITH mutual_friends AS (
           SELECT sent.receiver_id AS friend_id
           FROM friend sent
           JOIN friend received
             ON received.requester_id = sent.receiver_id
            AND received.receiver_id = sent.requester_id
           WHERE sent.requester_id = $1
         ),
         friend_ownership AS (
           SELECT game_id, COUNT(*)::int AS friend_count
           FROM library_game
           WHERE player_id IN (SELECT friend_id FROM mutual_friends)
           GROUP BY game_id
         )
         SELECT g.*, fo.friend_count, COALESCE(oi.cnt, 0) AS order_items_count
         FROM games g
         JOIN friend_ownership fo ON fo.game_id = g.id
         LEFT JOIN (
           SELECT game_id, COUNT(*)::int AS cnt FROM order_items GROUP BY game_id
         ) oi ON oi.game_id = g.id
         WHERE g.is_listed = TRUE AND g.publish_at <= CURRENT_TIMESTAMP
         ORDER BY fo.friend_count DESC, g.id ASC
         LIMIT 12`,
        [playerId],
      )

      return { data: await hydrateGames(db, res.rows) }
    }

    if (method === 'GET' && pathname === '/api/preferences') {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id)

      const catRes = await db.query(
        `SELECT c.id, c.name, COUNT(*)::int AS game_count
         FROM library_game lg
         JOIN games g ON g.id = lg.game_id
         JOIN categories c ON c.id = g.category_id
         WHERE lg.player_id = $1
         GROUP BY c.id, c.name
         ORDER BY game_count DESC, c.id ASC
         LIMIT 5`,
        [playerId],
      )

      const tagRes = await db.query(
        `SELECT t.id, t.name, COUNT(*)::int AS game_count
         FROM library_game lg
         JOIN game_tag gt ON gt.game_id = lg.game_id
         JOIN tags t ON t.id = gt.tag_id
         WHERE lg.player_id = $1
         GROUP BY t.id, t.name
         ORDER BY game_count DESC, t.id ASC
         LIMIT 5`,
        [playerId],
      )

      return {
        data: {
          categories: catRes.rows.map((r) => ({
            id: Number(r.id),
            name: r.name,
            game_count: Number(r.game_count),
          })),
          tags: tagRes.rows.map((r) => ({
            id: Number(r.id),
            name: r.name,
            game_count: Number(r.game_count),
          })),
        },
      }
    }

    // --- Cart & Checkout (Player) ---
    if (method === 'GET' && pathname === '/api/cart') {
      const auth = await authenticate(db, headers, ['shop'])
      await requirePlayerId(db, auth.user.id, 401, '請先登入玩家帳號。')
      return buildCartResource(db, auth.user.id, auth.user.wallet)
    }

    match = pathname.match(/^\/api\/cart\/games\/(\d+)$/)
    if (match && (method === 'PUT' || method === 'DELETE')) {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id, 401, '請先登入玩家帳號。')
      const gameId = Number(match[1])

      if (method === 'PUT') {
        await db.transaction(async (tx) => {
          const gameRes = await tx.query('SELECT id, is_listed, publish_at FROM games WHERE id = $1', [
            gameId,
          ])
          const game = gameRes.rows[0]
          if (!game) abort(404, '找不到這款遊戲。')
          if (computeStoreStatus(game) !== 'listed') abort(409, '這款遊戲目前無法購買。')

          const ownedRes = await tx.query(
            'SELECT 1 FROM library_game WHERE player_id = $1 AND game_id = $2',
            [playerId, gameId],
          )
          if (ownedRes.rows[0]) abort(409, '這款遊戲已在遊戲庫中。')

          await tx.query(
            'INSERT INTO cart_game (player_id, game_id) VALUES ($1, $2) ON CONFLICT DO NOTHING',
            [playerId, gameId],
          )
        })
      } else {
        await db.query('DELETE FROM cart_game WHERE player_id = $1 AND game_id = $2', [
          playerId,
          gameId,
        ])
      }

      return buildCartResource(db, playerId, auth.user.wallet)
    }

    if (method === 'POST' && pathname === '/api/cart/checkout') {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id, 401, '請先登入玩家帳號。')

      if (!Array.isArray(body.games) || body.games.length < 1) {
        validationError('購物車結帳清單不可為空。', 'games')
      }

      const expectedPrices = new Map()
      for (const entry of body.games) {
        if (!entry || typeof entry !== 'object') validationError('結帳品項格式不正確。', 'games')
        const id = Number(entry.id)
        if (!Number.isInteger(id) || id < 1 || expectedPrices.has(id)) {
          validationError('結帳遊戲 ID 不正確或重複。', 'games')
        }
        if (typeof entry.price !== 'string' || !DECIMAL_2_PATTERN.test(entry.price)) {
          validationError('結帳價格格式不正確。', 'games')
        }
        expectedPrices.set(id, entry.price)
      }

      const orderResource = await db.transaction(async (tx) => {
        const userRes = await tx.query('SELECT id, wallet FROM users WHERE id = $1 FOR UPDATE', [
          playerId,
        ])
        const user = userRes.rows[0]
        const cartGamesRes = await tx.query(
          `SELECT g.id, g.name, g.price, g.is_listed, g.publish_at
           FROM cart_game cg
           JOIN games g ON g.id = cg.game_id
           WHERE cg.player_id = $1
           ORDER BY g.id ASC`,
          [playerId],
        )
        const cartGames = cartGamesRes.rows

        if (cartGames.some((g) => computeStoreStatus(g) !== 'listed')) {
          abort(409, '購物車包含目前無法購買的遊戲，請移除後再結帳。')
        }

        const expectedSortedIds = [...expectedPrices.keys()].sort((a, b) => a - b)
        const actualIds = cartGames.map((g) => Number(g.id))
        const sameItems =
          expectedSortedIds.length === actualIds.length &&
          actualIds.every((id, idx) => id === expectedSortedIds[idx] && toDecimalString(cartGames[idx].price) === expectedPrices.get(id))

        if (!sameItems) {
          abort(409, '購物車或價格已變更，請確認後再結帳。')
        }

        const ownedRes = await tx.query(
          'SELECT 1 FROM library_game WHERE player_id = $1 AND game_id = ANY($2::bigint[]) LIMIT 1',
          [playerId, actualIds],
        )
        if (ownedRes.rows[0]) {
          abort(409, '購物車包含已擁有的遊戲，請移除後再結帳。')
        }

        let totalCents = 0n
        for (const g of cartGames) totalCents += toCents(g.price)
        const walletCents = toCents(user.wallet)
        if (walletCents < totalCents) {
          abort(422, '錢包餘額不足。')
        }

        const orderRes = await tx.query(
          'INSERT INTO orders (player_id, datetime) VALUES ($1, CURRENT_TIMESTAMP) RETURNING id, player_id, datetime',
          [playerId],
        )
        const order = orderRes.rows[0]
        const orderId = Number(order.id)

        const items = []
        for (let i = 0; i < cartGames.length; i += 1) {
          const g = cartGames[i]
          const gameId = Number(g.id)
          await tx.query('INSERT INTO order_items (order_id, id, game_id) VALUES ($1, $2, $3)', [
            orderId,
            i + 1,
            gameId,
          ])
          await tx.query(
            'INSERT INTO library_game (player_id, game_id) VALUES ($1, $2) ON CONFLICT DO NOTHING',
            [playerId, gameId],
          )
          items.push({ id: i + 1, game_id: gameId, name: g.name })
        }

        await tx.query('UPDATE users SET wallet = $2, updated_at = CURRENT_TIMESTAMP WHERE id = $1', [
          playerId,
          centsToDecimal(walletCents - totalCents),
        ])
        await tx.query('DELETE FROM cart_game WHERE player_id = $1 AND game_id = ANY($2::bigint[])', [
          playerId,
          actualIds,
        ])
        await tx.query('INSERT INTO operate_records (user_id, log) VALUES ($1, $2)', [
          playerId,
          `完成結帳，訂單 #${orderId}。`,
        ])

        return {
          id: orderId,
          player_id: playerId,
          datetime: toIso(order.datetime),
          items,
        }
      })

      return { data: orderResource }
    }

    // --- Orders (Player) ---
    if (method === 'GET' && pathname === '/api/orders') {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id)
      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = parsePositiveInt(query.get('per_page'), 10, { max: 100, paramName: 'per_page' })

      const countRes = await db.query('SELECT COUNT(*)::int AS total FROM orders WHERE player_id = $1', [
        playerId,
      ])
      const total = Number(countRes.rows[0].total)
      const offset = (page - 1) * perPage
      const res = await db.query(
        `SELECT id, player_id, datetime
         FROM orders
         WHERE player_id = $1
         ORDER BY datetime DESC, id DESC
         LIMIT $2 OFFSET $3`,
        [playerId, perPage, offset],
      )

      return {
        data: await buildOrderResources(db, res.rows),
        meta: buildMeta(total, page, perPage, res.rows.length),
      }
    }

    match = pathname.match(/^\/api\/orders\/(\d+)$/)
    if (method === 'GET' && match) {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id)
      const orderId = Number(match[1])
      const res = await db.query(
        'SELECT id, player_id, datetime FROM orders WHERE id = $1 AND player_id = $2',
        [orderId, playerId],
      )
      if (!res.rows[0]) abort(404, '找不到這筆訂單。')
      const [order] = await buildOrderResources(db, res.rows)
      return { data: order }
    }

    // --- Player Reviews ---
    if (method === 'GET' && pathname === '/api/reviews/mine') {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id, 403, '此帳號沒有玩家身分')
      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = parsePositiveInt(query.get('per_page'), 10, { max: 100, paramName: 'per_page' })

      const countRes = await db.query(
        'SELECT COUNT(*)::int AS total FROM reviews WHERE player_id = $1',
        [playerId],
      )
      const total = Number(countRes.rows[0].total)
      const offset = (page - 1) * perPage
      const res = await db.query(
        `SELECT r.id, r.game_id, r.player_id, r.content, r.datetime, r.updated_at,
                g.name AS game_name, p.name AS player_name
         FROM reviews r
         JOIN games g ON g.id = r.game_id
         JOIN players p ON p.user_id = r.player_id
         WHERE r.player_id = $1
         ORDER BY r.datetime DESC, r.id DESC
         LIMIT $2 OFFSET $3`,
        [playerId, perPage, offset],
      )

      return {
        data: res.rows.map((r) => ({
          id: Number(r.id),
          game_id: Number(r.game_id),
          game: { id: Number(r.game_id), name: r.game_name },
          player: { user_id: Number(r.player_id), name: r.player_name },
          content: r.content,
          datetime: toIso(r.datetime),
          updated_at: toIso(r.updated_at),
        })),
        meta: buildMeta(total, page, perPage, res.rows.length),
      }
    }

    match = pathname.match(/^\/api\/games\/(\d+)\/reviews$/)
    if (method === 'POST' && match) {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id, 403, '此帳號沒有玩家身分')
      const gameId = Number(match[1])

      const gameRes = await db.query('SELECT id FROM games WHERE id = $1', [gameId])
      if (!gameRes.rows[0]) abort(404, '找不到這款遊戲。')

      if (typeof body.content !== 'string') validationError('評論內容得是文字', 'content')
      const content = body.content.trim()
      if (!content) validationError('請輸入內容', 'content')
      if (content.length > 2000) validationError('內容不得超過2000字', 'content')

      const ownRes = await db.query(
        'SELECT 1 FROM library_game WHERE player_id = $1 AND game_id = $2',
        [playerId, gameId],
      )
      if (!ownRes.rows[0]) abort(403, '需擁有此遊戲才能發布評論')

      const existsRes = await db.query(
        'SELECT 1 FROM reviews WHERE player_id = $1 AND game_id = $2',
        [playerId, gameId],
      )
      if (existsRes.rows[0]) abort(409, '你已評論過此遊戲，請直接修改原有評論')

      const inserted = await db.query(
        `INSERT INTO reviews (player_id, game_id, content, datetime)
         VALUES ($1, $2, $3, CURRENT_TIMESTAMP)
         RETURNING id, game_id, player_id, content, datetime, updated_at`,
        [playerId, gameId, content],
      )
      const pRes = await db.query('SELECT name FROM players WHERE user_id = $1', [playerId])
      const r = inserted.rows[0]
      return {
        data: {
          id: Number(r.id),
          game_id: Number(r.game_id),
          player: { user_id: playerId, name: pRes.rows[0].name },
          content: r.content,
          datetime: toIso(r.datetime),
          updated_at: toIso(r.updated_at),
        },
      }
    }

    match = pathname.match(/^\/api\/reviews\/(\d+)$/)
    if (match && (method === 'PATCH' || method === 'DELETE')) {
      const auth = await authenticate(db, headers, ['shop'])
      const playerId = await requirePlayerId(db, auth.user.id, 403, '此帳號沒有玩家身分')
      const reviewId = Number(match[1])

      const reviewRes = await db.query(
        'SELECT id, player_id, game_id FROM reviews WHERE id = $1',
        [reviewId],
      )
      const review = reviewRes.rows[0]
      if (!review) abort(404, '找不到這則評論。')

      if (method === 'PATCH') {
        if (Number(review.player_id) !== playerId) abort(403, '你只能修改自己的評論')
        if (typeof body.content !== 'string') validationError('評論內容得是文字', 'content')
        const content = body.content.trim()
        if (!content) validationError('請輸入內容', 'content')
        if (content.length > 2000) validationError('內容不得超過2000字', 'content')

        const updated = await db.query(
          `UPDATE reviews SET content = $2, updated_at = CURRENT_TIMESTAMP
           WHERE id = $1
           RETURNING id, game_id, player_id, content, datetime, updated_at`,
          [reviewId, content],
        )
        const pRes = await db.query('SELECT name FROM players WHERE user_id = $1', [playerId])
        const r = updated.rows[0]
        return {
          data: {
            id: Number(r.id),
            game_id: Number(r.game_id),
            player: { user_id: playerId, name: pRes.rows[0].name },
            content: r.content,
            datetime: toIso(r.datetime),
            updated_at: toIso(r.updated_at),
          },
        }
      }

      if (Number(review.player_id) !== playerId) abort(403, '你只能刪除自己的評論')
      await db.query('DELETE FROM reviews WHERE id = $1', [reviewId])
      return null
    }

    // --- Merchant Management ---
    if (method === 'GET' && pathname === '/api/merchant/manager') {
      const auth = await authenticate(db, headers, ['merchant'])
      const member = await requireMerchantMember(db, auth.user.id)
      const membersRes = await db.query(
        `SELECT user_id, name, level
         FROM merchant_members
         WHERE merchant_id = $1
         ORDER BY user_id ASC`,
        [member.merchant_id],
      )
      const members = membersRes.rows.map((r) => ({
        user_id: Number(r.user_id),
        name: r.name,
        level: r.level,
      }))
      const manager = members.find((m) => m.user_id === member.manager_id)

      return {
        data: {
          merchant_id: member.merchant_id,
          manager,
          can_transfer: member.manager_id === member.user_id,
          members,
        },
      }
    }

    if (method === 'PATCH' && pathname === '/api/merchant/manager') {
      const auth = await authenticate(db, headers, ['merchant'])
      const member = await requireMerchantMember(db, auth.user.id)
      const targetId = parsePositiveInt(body.manager_id, null, { paramName: 'manager_id' })
      if (targetId === null) validationError('請選擇接任主管。', 'manager_id')

      const data = await db.transaction(async (tx) => {
        const mRes = await tx.query('SELECT id, manager_id FROM merchants WHERE id = $1 FOR UPDATE', [
          member.merchant_id,
        ])
        if (Number(mRes.rows[0].manager_id) !== member.user_id) {
          abort(403, '只有目前的商家主管可以交接。')
        }
        const targetRes = await tx.query(
          'SELECT user_id, name, level FROM merchant_members WHERE merchant_id = $1 AND user_id = $2',
          [member.merchant_id, targetId],
        )
        const target = targetRes.rows[0]
        if (!target) abort(404, '找不到所選商家成員。')

        await tx.query(
          'UPDATE merchants SET manager_id = $2, updated_at = CURRENT_TIMESTAMP WHERE id = $1',
          [member.merchant_id, targetId],
        )
        return {
          merchant_id: member.merchant_id,
          manager: {
            user_id: Number(target.user_id),
            name: target.name,
            level: target.level,
          },
        }
      })

      return { data }
    }

    if (method === 'GET' && pathname === '/api/merchant/games') {
      const auth = await authenticate(db, headers, ['merchant'])
      const member = await requireMerchantMember(db, auth.user.id)
      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = 10

      const countRes = await db.query(
        'SELECT COUNT(*)::int AS total FROM games WHERE merchant_id = $1',
        [member.merchant_id],
      )
      const total = Number(countRes.rows[0].total)
      const offset = (page - 1) * perPage
      const res = await db.query(
        `SELECT g.*, COALESCE(oi.cnt, 0) AS order_items_count
         FROM games g
         LEFT JOIN (
           SELECT game_id, COUNT(*)::int AS cnt FROM order_items GROUP BY game_id
         ) oi ON oi.game_id = g.id
         WHERE g.merchant_id = $1
         ORDER BY g.id DESC
         LIMIT $2 OFFSET $3`,
        [member.merchant_id, perPage, offset],
      )

      return {
        data: await hydrateGames(db, res.rows, { includeRelations: false }),
        meta: buildMeta(total, page, perPage, res.rows.length),
      }
    }

    if (method === 'POST' && pathname === '/api/merchant/games') {
      const auth = await authenticate(db, headers, ['merchant'])
      const member = await requireMerchantMember(db, auth.user.id)
      const validated = await validateMerchantGamePayload(db, body, false)

      const gameId = await db.transaction(async (tx) => {
        const res = await tx.query(
          `INSERT INTO games (
             category_id, merchant_id, name, description, publish_at,
             is_listed, version, price, age_rate, last_update
           )
           VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9, CURRENT_TIMESTAMP)
           RETURNING id`,
          [
            validated.category_id,
            member.merchant_id,
            validated.name,
            validated.description ?? null,
            validated.publish_at,
            validated.is_listed ?? true,
            validated.version,
            validated.price,
            validated.age_rate,
          ],
        )
        const id = Number(res.rows[0].id)
        await saveMerchantGameRelations(tx, id, validated)
        await tx.query('INSERT INTO operate_records (user_id, log) VALUES ($1, $2)', [
          auth.user.id,
          `新增遊戲 #${id}。`,
        ])
        return id
      })

      const rowRes = await db.query(
        `SELECT g.*, COALESCE(oi.cnt, 0) AS order_items_count
         FROM games g
         LEFT JOIN (SELECT game_id, COUNT(*)::int AS cnt FROM order_items GROUP BY game_id) oi
           ON oi.game_id = g.id
         WHERE g.id = $1`,
        [gameId],
      )
      const [hydrated] = await hydrateGames(db, rowRes.rows, { includeDetails: true })
      return { data: hydrated }
    }

    match = pathname.match(/^\/api\/merchant\/games\/(\d+)$/)
    if (method === 'PATCH' && match) {
      const auth = await authenticate(db, headers, ['merchant'])
      const member = await requireMerchantMember(db, auth.user.id)
      const gameId = Number(match[1])
      const validated = await validateMerchantGamePayload(db, body, true)

      await db.transaction(async (tx) => {
        const existingRes = await tx.query(
          'SELECT id, is_listed FROM games WHERE id = $1 AND merchant_id = $2 FOR UPDATE',
          [gameId, member.merchant_id],
        )
        const existing = existingRes.rows[0]
        if (!existing) abort(404, '找不到這款遊戲。')

        const sets = ['last_update = CURRENT_TIMESTAMP', 'updated_at = CURRENT_TIMESTAMP']
        const params = []
        for (const field of ['category_id', 'name', 'description', 'publish_at', 'version', 'price', 'age_rate', 'is_listed']) {
          if (field in validated) {
            params.push(validated[field])
            sets.push(`${field} = $${params.length}`)
          }
        }
        params.push(gameId)
        await tx.query(`UPDATE games SET ${sets.join(', ')} WHERE id = $${params.length}`, params)

        await saveMerchantGameRelations(tx, gameId, validated)

        const newListed = 'is_listed' in validated ? validated.is_listed : Boolean(existing.is_listed)
        const listedChanged = newListed !== Boolean(existing.is_listed)
        const action = !listedChanged ? '編輯遊戲' : newListed ? '啟用遊戲上架' : '下架遊戲'
        await tx.query('INSERT INTO operate_records (user_id, log) VALUES ($1, $2)', [
          auth.user.id,
          `${action} #${gameId}。`,
        ])
      })

      const rowRes = await db.query(
        `SELECT g.*, COALESCE(oi.cnt, 0) AS order_items_count
         FROM games g
         LEFT JOIN (SELECT game_id, COUNT(*)::int AS cnt FROM order_items GROUP BY game_id) oi
           ON oi.game_id = g.id
         WHERE g.id = $1`,
        [gameId],
      )
      const [hydrated] = await hydrateGames(db, rowRes.rows, { includeDetails: true })
      return { data: hydrated }
    }

    match = pathname.match(/^\/api\/merchant\/games\/(\d+)\/media$/)
    if (match && (method === 'GET' || method === 'POST')) {
      const auth = await authenticate(db, headers, ['merchant'])
      const member = await requireMerchantMember(db, auth.user.id)
      const gameId = Number(match[1])

      if (method === 'GET') {
        const gRes = await db.query('SELECT id FROM games WHERE id = $1 AND merchant_id = $2', [
          gameId,
          member.merchant_id,
        ])
        if (!gRes.rows[0]) abort(404, '找不到這款遊戲。')
        const mRes = await db.query(
          'SELECT game_id, url_no, type, url, created_at, updated_at FROM media WHERE game_id = $1 ORDER BY url_no ASC',
          [gameId],
        )
        return { data: mRes.rows.map(formatMediaRow) }
      }

      if (!['image', 'video'].includes(body.type)) validationError('媒體類型須為圖片或影片。', 'type')
      if (!isValidHttpUrl(body.url)) validationError('請輸入有效的 HTTP 或 HTTPS 媒體網址。', 'url')

      const created = await db.transaction(async (tx) => {
        const gRes = await tx.query(
          'SELECT id FROM games WHERE id = $1 AND merchant_id = $2 FOR UPDATE',
          [gameId, member.merchant_id],
        )
        if (!gRes.rows[0]) abort(404, '找不到這款遊戲。')

        const maxRes = await tx.query('SELECT COALESCE(MAX(url_no), 0) AS max_no FROM media WHERE game_id = $1', [
          gameId,
        ])
        const urlNo = Number(maxRes.rows[0].max_no) + 1
        const inserted = await tx.query(
          `INSERT INTO media (game_id, url_no, type, url)
           VALUES ($1, $2, $3, $4)
           RETURNING game_id, url_no, type, url, created_at, updated_at`,
          [gameId, urlNo, body.type, body.url],
        )
        await tx.query('UPDATE games SET last_update = CURRENT_TIMESTAMP WHERE id = $1', [gameId])
        await tx.query('INSERT INTO operate_records (user_id, log) VALUES ($1, $2)', [
          auth.user.id,
          `新增遊戲 #${gameId} 的媒體 #${urlNo}。`,
        ])
        return formatMediaRow(inserted.rows[0])
      })

      return { data: created }
    }

    match = pathname.match(/^\/api\/merchant\/games\/(\d+)\/media\/(\d+)$/)
    if (match && (method === 'PATCH' || method === 'DELETE')) {
      const auth = await authenticate(db, headers, ['merchant'])
      const member = await requireMerchantMember(db, auth.user.id)
      const gameId = Number(match[1])
      const urlNo = Number(match[2])

      if (method === 'PATCH') {
        if (body.type === undefined && body.url === undefined) {
          validationError('請至少提供媒體類型或網址。')
        }
        if (body.type !== undefined && !['image', 'video'].includes(body.type)) {
          validationError('媒體類型須為圖片或影片。', 'type')
        }
        if (body.url !== undefined && !isValidHttpUrl(body.url)) {
          validationError('請輸入有效的 HTTP 或 HTTPS 媒體網址。', 'url')
        }

        const updated = await db.transaction(async (tx) => {
          const gRes = await tx.query(
            'SELECT id FROM games WHERE id = $1 AND merchant_id = $2 FOR UPDATE',
            [gameId, member.merchant_id],
          )
          if (!gRes.rows[0]) abort(404, '找不到這款遊戲。')

          const sets = ['updated_at = CURRENT_TIMESTAMP']
          const params = []
          if (body.type !== undefined) {
            params.push(body.type)
            sets.push(`type = $${params.length}`)
          }
          if (body.url !== undefined) {
            params.push(body.url)
            sets.push(`url = $${params.length}`)
          }
          params.push(gameId, urlNo)
          const res = await tx.query(
            `UPDATE media SET ${sets.join(', ')}
             WHERE game_id = $${params.length - 1} AND url_no = $${params.length}
             RETURNING game_id, url_no, type, url, created_at, updated_at`,
            params,
          )
          if (!res.rows[0]) abort(404, '找不到這筆媒體。')
          await tx.query('UPDATE games SET last_update = CURRENT_TIMESTAMP WHERE id = $1', [gameId])
          await tx.query('INSERT INTO operate_records (user_id, log) VALUES ($1, $2)', [
            auth.user.id,
            `修改遊戲 #${gameId} 的媒體 #${urlNo}。`,
          ])
          return formatMediaRow(res.rows[0])
        })

        return { data: updated }
      }

      await db.transaction(async (tx) => {
        const gRes = await tx.query(
          'SELECT id FROM games WHERE id = $1 AND merchant_id = $2 FOR UPDATE',
          [gameId, member.merchant_id],
        )
        if (!gRes.rows[0]) abort(404, '找不到這款遊戲。')
        const delRes = await tx.query(
          'DELETE FROM media WHERE game_id = $1 AND url_no = $2 RETURNING url_no',
          [gameId, urlNo],
        )
        if (!delRes.rows[0]) abort(404, '找不到這筆媒體。')
        await tx.query('UPDATE games SET last_update = CURRENT_TIMESTAMP WHERE id = $1', [gameId])
        await tx.query('INSERT INTO operate_records (user_id, log) VALUES ($1, $2)', [
          auth.user.id,
          `刪除遊戲 #${gameId} 的媒體 #${urlNo}。`,
        ])
      })

      return null
    }

    // --- Support Reports (Player or Merchant) ---
    if ((method === 'GET' || method === 'POST') && pathname === '/api/support/reports') {
      const auth = await authenticate(db, headers, ['shop', 'merchant'], { requireAll: false })
      let reporterCol = null
      if (auth.abilities.includes('shop')) {
        const pRes = await db.query('SELECT 1 FROM players WHERE user_id = $1', [auth.user.id])
        if (pRes.rows[0]) reporterCol = 'player_id'
      }
      if (!reporterCol && auth.abilities.includes('merchant')) {
        const mRes = await db.query('SELECT 1 FROM merchant_members WHERE user_id = $1', [
          auth.user.id,
        ])
        if (mRes.rows[0]) reporterCol = 'merchant_member_id'
      }
      if (!reporterCol) abort(403, '此帳號無法提交回報。')

      if (method === 'GET') {
        const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
        const perPage = 10
        const countRes = await db.query(
          `SELECT COUNT(*)::int AS total
           FROM reports r
           JOIN reporters rep ON rep.id = r.reporter_id
           WHERE rep.${reporterCol} = $1`,
          [auth.user.id],
        )
        const total = Number(countRes.rows[0].total)
        const offset = (page - 1) * perPage
        const res = await db.query(
          `SELECT r.*, rep.player_id, rep.merchant_member_id
           FROM reports r
           JOIN reporters rep ON rep.id = r.reporter_id
           WHERE rep.${reporterCol} = $1
           ORDER BY r.id DESC
           LIMIT $2 OFFSET $3`,
          [auth.user.id, perPage, offset],
        )

        return {
          data: await formatReports(db, res.rows),
          meta: buildMeta(total, page, perPage, res.rows.length),
        }
      }

      const content = typeof body.content === 'string' ? body.content.trim() : ''
      if (!content || content.length > 4000) validationError('請輸入 1 至 4000 字的回報內容。', 'content')

      const created = await db.transaction(async (tx) => {
        const handlerRes = await tx.query(
          'SELECT user_id FROM admins WHERE is_active = TRUE ORDER BY user_id ASC LIMIT 1',
        )
        if (!handlerRes.rows[0]) abort(503, '目前沒有可分派的管理員，請稍後再試。')
        const handlerId = Number(handlerRes.rows[0].user_id)

        let repRes = await tx.query(`SELECT id FROM reporters WHERE ${reporterCol} = $1`, [
          auth.user.id,
        ])
        if (!repRes.rows[0]) {
          repRes = await tx.query(
            `INSERT INTO reporters (${reporterCol}) VALUES ($1) RETURNING id`,
            [auth.user.id],
          )
        }
        const reporterId = Number(repRes.rows[0].id)

        const reportRes = await tx.query(
          `INSERT INTO reports (reporter_id, datetime, status, content)
           VALUES ($1, CURRENT_TIMESTAMP, 'pending', $2)
           RETURNING *`,
          [reporterId, content],
        )
        const report = reportRes.rows[0]
        await tx.query('INSERT INTO admin_report (admin_id, report_id) VALUES ($1, $2)', [
          handlerId,
          Number(report.id),
        ])

        return {
          ...report,
          player_id: reporterCol === 'player_id' ? auth.user.id : null,
          merchant_member_id: reporterCol === 'merchant_member_id' ? auth.user.id : null,
        }
      })

      const [formatted] = await formatReports(db, [created])
      return { data: formatted }
    }

    // --- Admin Reports ---
    if (method === 'GET' && pathname === '/api/admin/reports') {
      const auth = await requireAdmin(db, headers)
      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = 10
      const status = query.get('status') || ''
      if (status && !['pending', 'in_progress', 'resolved'].includes(status)) {
        validationError('無效的案件狀態。')
      }

      const params = []
      let where = ''
      if (status) {
        params.push(status)
        where = 'WHERE r.status = $1'
      }

      const countRes = await db.query(`SELECT COUNT(*)::int AS total FROM reports r ${where}`, params)
      const total = Number(countRes.rows[0].total)
      const offset = (page - 1) * perPage
      const res = await db.query(
        `SELECT r.*, rep.player_id, rep.merchant_member_id
         FROM reports r
         JOIN reporters rep ON rep.id = r.reporter_id
         ${where}
         ORDER BY r.id DESC
         LIMIT $${params.length + 1} OFFSET $${params.length + 2}`,
        [...params, perPage, offset],
      )

      return {
        data: await formatReports(db, res.rows, { includeHandlers: true }),
        meta: {
          ...buildMeta(total, page, perPage, res.rows.length),
          can_manage_admins: auth.admin.level === 'super_admin',
        },
      }
    }

    match = pathname.match(/^\/api\/admin\/reports\/(\d+)$/)
    if (match && (method === 'GET' || method === 'PATCH')) {
      const auth = await requireAdmin(db, headers)
      const reportId = Number(match[1])

      if (method === 'GET') {
        const res = await db.query(
          `SELECT r.*, rep.player_id, rep.merchant_member_id
           FROM reports r
           JOIN reporters rep ON rep.id = r.reporter_id
           WHERE r.id = $1`,
          [reportId],
        )
        if (!res.rows[0]) abort(404, '找不到這筆案件。')
        const [formatted] = await formatReports(db, res.rows, {
          includeHandlers: true,
          includeActivity: true,
        })
        await recordOperateViews(
          db,
          auth.admin.user_id,
          formatted.activity.map((item) => item.id),
        )
        return { data: formatted }
      }

      const nextStatus = body.status
      if (!['in_progress', 'resolved'].includes(nextStatus)) {
        validationError('狀態只允許 in_progress 或 resolved。', 'status')
      }
      const resultText = body.result != null ? String(body.result).trim() : null
      if (nextStatus === 'resolved' && (!resultText || resultText.length > 4000)) {
        validationError('結案時請填寫 1 至 4000 字的處理結果。', 'result')
      }

      await db.transaction(async (tx) => {
        const adminRes = await tx.query(
          'SELECT user_id, is_active FROM admins WHERE user_id = $1 FOR UPDATE',
          [auth.admin.user_id],
        )
        if (!adminRes.rows[0]?.is_active) abort(403, '管理員帳號無法使用。')

        const repRes = await tx.query('SELECT id, status FROM reports WHERE id = $1 FOR UPDATE', [
          reportId,
        ])
        const rep = repRes.rows[0]
        if (!rep) abort(404, '找不到這筆案件。')

        const expectedNext =
          rep.status === 'pending'
            ? 'in_progress'
            : rep.status === 'in_progress'
              ? 'resolved'
              : null
        if (nextStatus !== expectedNext) {
          abort(409, '案件狀態已變更，請重新載入。')
        }

        await tx.query(
          'UPDATE reports SET status = $2, result = $3, updated_at = CURRENT_TIMESTAMP WHERE id = $1',
          [reportId, nextStatus, nextStatus === 'resolved' ? resultText : null],
        )
        await tx.query(
          'INSERT INTO admin_report (admin_id, report_id) VALUES ($1, $2) ON CONFLICT DO NOTHING',
          [auth.admin.user_id, reportId],
        )
        await tx.query(
          'INSERT INTO operate_records (user_id, report_id, datetime, log) VALUES ($1, $2, CURRENT_TIMESTAMP, $3)',
          [auth.admin.user_id, reportId, nextStatus === 'resolved' ? '已結案。' : '已受理案件。'],
        )
      })

      const res = await db.query(
        `SELECT r.*, rep.player_id, rep.merchant_member_id
         FROM reports r
         JOIN reporters rep ON rep.id = r.reporter_id
         WHERE r.id = $1`,
        [reportId],
      )
      const [formatted] = await formatReports(db, res.rows, {
        includeHandlers: true,
        includeActivity: true,
      })
      return { data: formatted }
    }

    // --- Admin Operate Records ---
    if (method === 'GET' && pathname === '/api/admin/operate-records') {
      const auth = await requireAdmin(db, headers)
      const page = parsePositiveInt(query.get('page'), 1, { paramName: 'page' })
      const perPage = parsePositiveInt(query.get('per_page'), 10, { max: 100, paramName: 'per_page' })
      const userIdFilter = parsePositiveInt(query.get('user_id'), null, { paramName: 'user_id' })
      const scope = query.get('scope') || ''
      if (scope && !['general', 'report'].includes(scope)) validationError('scope 參數無效。')

      const conditions = []
      const params = []
      if (userIdFilter !== null) {
        params.push(userIdFilter)
        conditions.push(`user_id = $${params.length}`)
      }
      if (scope === 'general') conditions.push('report_id IS NULL')
      if (scope === 'report') conditions.push('report_id IS NOT NULL')

      const where = conditions.length ? `WHERE ${conditions.join(' AND ')}` : ''
      const countRes = await db.query(
        `SELECT COUNT(*)::int AS total FROM operate_records ${where}`,
        params,
      )
      const total = Number(countRes.rows[0].total)
      const offset = (page - 1) * perPage

      const res = await db.query(
        `SELECT id, user_id, datetime, log, report_id
         FROM operate_records
         ${where}
         ORDER BY datetime DESC, id DESC
         LIMIT $${params.length + 1} OFFSET $${params.length + 2}`,
        [...params, perPage, offset],
      )

      const ids = res.rows.map((r) => Number(r.id))
      await recordOperateViews(db, auth.admin.user_id, ids)

      return {
        data: res.rows.map((r) => ({
          id: Number(r.id),
          user_id: Number(r.user_id),
          datetime: toIso(r.datetime),
          log: r.log,
          report_id: r.report_id != null ? Number(r.report_id) : null,
        })),
        meta: buildMeta(total, page, perPage, res.rows.length),
      }
    }

    match = pathname.match(/^\/api\/admin\/operate-records\/(\d+)$/)
    if (method === 'GET' && match) {
      const auth = await requireAdmin(db, headers)
      const recordId = Number(match[1])
      const res = await db.query(
        'SELECT id, user_id, datetime, log, report_id FROM operate_records WHERE id = $1',
        [recordId],
      )
      const row = res.rows[0]
      if (!row) abort(404, '找不到這筆操作紀錄。')

      await recordOperateViews(db, auth.admin.user_id, [recordId])
      const viewersRes = await db.query(
        `SELECT aor.admin_id, a.name, aor.viewed_at
         FROM admin_operate_record aor
         JOIN admins a ON a.user_id = aor.admin_id
         WHERE aor.operate_record_id = $1 AND aor.viewed_at IS NOT NULL
         ORDER BY aor.viewed_at DESC, aor.admin_id ASC`,
        [recordId],
      )

      return {
        data: {
          id: Number(row.id),
          user_id: Number(row.user_id),
          datetime: toIso(row.datetime),
          log: row.log,
          report_id: row.report_id != null ? Number(row.report_id) : null,
          viewers: viewersRes.rows.map((v) => ({
            admin_id: Number(v.admin_id),
            name: v.name,
            viewed_at: toIso(v.viewed_at),
          })),
        },
      }
    }

    // --- Admin Accounts (super_admin) ---
    if (method === 'GET' && pathname === '/api/admin/accounts') {
      await requireAdmin(db, headers, 'super_admin')
      const res = await db.query(
        `SELECT user_id, name, level, is_active
         FROM admins
         WHERE level <> 'super_admin'
         ORDER BY user_id ASC`,
      )
      return {
        data: res.rows.map((r) => ({
          user_id: Number(r.user_id),
          name: r.name,
          level: r.level,
          is_active: Boolean(r.is_active),
        })),
      }
    }

    match = pathname.match(/^\/api\/admin\/accounts\/(\d+)$/)
    if (method === 'PATCH' && match) {
      const auth = await requireAdmin(db, headers, 'super_admin')
      const targetId = Number(match[1])
      if (typeof body.is_active !== 'boolean') validationError('is_active 須為布林值。', 'is_active')

      await db.transaction(async (tx) => {
        const res = await tx.query(
          "SELECT user_id, is_active FROM admins WHERE user_id = $1 AND level <> 'super_admin' FOR UPDATE",
          [targetId],
        )
        const target = res.rows[0]
        if (!target) abort(404, '找不到這個管理員帳號。')

        const prev = Boolean(target.is_active)
        await tx.query('UPDATE admins SET is_active = $2, updated_at = CURRENT_TIMESTAMP WHERE user_id = $1', [
          targetId,
          body.is_active,
        ])

        if (!body.is_active) {
          await tx.query(
            "DELETE FROM personal_access_tokens WHERE tokenable_id = $1 AND name = 'admin-support'",
            [targetId],
          )
        }

        if (prev !== body.is_active) {
          const action = body.is_active ? '啟用' : '停用'
          await tx.query('INSERT INTO operate_records (user_id, log) VALUES ($1, $2)', [
            auth.admin.user_id,
            `${action}管理員 #${targetId}。`,
          ])
        }
      })

      return { data: { user_id: targetId, is_active: body.is_active } }
    }

    abort(404, `找不到 API 端點：${method} ${pathname}`)
  }
}
