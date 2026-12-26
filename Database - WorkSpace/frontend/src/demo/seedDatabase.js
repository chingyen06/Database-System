import { DEMO_SCHEMA_VERSION, SCHEMA_SQL } from './schema.js'
import {
  DEMO_ACCOUNT_LOG,
  SEED_ADMINS,
  SEED_CARTS,
  SEED_CATEGORIES,
  SEED_FRIENDS,
  SEED_GAMES,
  SEED_MEDIA,
  SEED_MERCHANTS,
  SEED_MERCHANT_MEMBERS,
  SEED_ORDERS,
  SEED_PLAYERS,
  SEED_REPORTS,
  SEED_REQUIREMENTS,
  SEED_REVIEWS,
  SEED_TAGS,
  SEED_USERS,
} from './seedData.js'
import { hashPassword } from './crypto.js'

export async function initializeAndSeedDatabase(db) {
  await db.exec(SCHEMA_SQL)

  const passwordHashes = new Map()
  for (const user of SEED_USERS) {
    passwordHashes.set(user.email, await hashPassword(user.password))
  }

  await db.transaction(async (tx) => {
    const categoryIds = new Map()
    for (const category of SEED_CATEGORIES) {
      const res = await tx.query(
        'INSERT INTO categories (name, description) VALUES ($1, $2) RETURNING id',
        [category.name, category.description],
      )
      categoryIds.set(category.name, Number(res.rows[0].id))
    }

    const tagIds = new Map()
    for (const tag of SEED_TAGS) {
      const res = await tx.query(
        'INSERT INTO tags (name, description) VALUES ($1, $2) RETURNING id',
        [tag.name, tag.description],
      )
      tagIds.set(tag.name, Number(res.rows[0].id))
    }

    const userIds = new Map()
    for (const user of SEED_USERS) {
      const res = await tx.query(
        `INSERT INTO users (email, wallet, password, register_date)
         VALUES ($1, $2, $3, $4)
         RETURNING id`,
        [user.email, user.wallet, passwordHashes.get(user.email), user.register_date],
      )
      userIds.set(user.email, Number(res.rows[0].id))
    }

    const merchantIds = new Map()
    for (const merchant of SEED_MERCHANTS) {
      const managerId = userIds.get(merchant.manager_email)
      const res = await tx.query(
        `INSERT INTO merchants (manager_id, name, description, region, found_date)
         VALUES ($1, $2, $3, $4, $5)
         RETURNING id`,
        [managerId, merchant.name, merchant.description, merchant.region, merchant.found_date],
      )
      merchantIds.set(merchant.name, Number(res.rows[0].id))
    }

    for (const member of SEED_MERCHANT_MEMBERS) {
      await tx.query(
        `INSERT INTO merchant_members (user_id, merchant_id, name, join_date, level)
         VALUES ($1, $2, $3, $4, $5)`,
        [
          userIds.get(member.email),
          merchantIds.get(member.merchant),
          member.name,
          member.join_date,
          member.level,
        ],
      )
    }

    const gameIds = new Map()
    for (const game of SEED_GAMES) {
      const res = await tx.query(
        `INSERT INTO games (
           category_id, merchant_id, name, description, publish_at,
           is_listed, version, price, age_rate, last_update
         )
         VALUES ($1, $2, $3, $4, $5, TRUE, $6, $7, $8, $9)
         RETURNING id`,
        [
          categoryIds.get(game.category),
          merchantIds.get(game.merchant),
          game.name,
          game.description,
          game.publish_at,
          game.version,
          game.price,
          game.age_rate,
          game.last_update,
        ],
      )
      const gameId = Number(res.rows[0].id)
      gameIds.set(game.name, gameId)

      for (const tagName of game.tags) {
        await tx.query(
          'INSERT INTO game_tag (game_id, tag_id) VALUES ($1, $2) ON CONFLICT DO NOTHING',
          [gameId, tagIds.get(tagName)],
        )
      }

      for (const language of game.languages) {
        await tx.query(
          'INSERT INTO game_languages (game_id, language) VALUES ($1, $2) ON CONFLICT DO NOTHING',
          [gameId, language],
        )
      }

      for (const platform of game.platforms) {
        await tx.query(
          'INSERT INTO game_platforms (game_id, platform) VALUES ($1, $2) ON CONFLICT DO NOTHING',
          [gameId, platform],
        )
      }
    }

    const reqCounters = new Map()
    for (const req of SEED_REQUIREMENTS) {
      const gameId = gameIds.get(req.game)
      const nextId = (reqCounters.get(gameId) ?? 0) + 1
      reqCounters.set(gameId, nextId)
      await tx.query(
        `INSERT INTO requirements (
           game_id, requirement_id, type, os, cpu, ram, gpu, storage, others
         )
         VALUES ($1, $2, $3, $4, $5, $6, $7, $8, $9::jsonb)`,
        [
          gameId,
          nextId,
          req.type,
          req.os,
          req.cpu,
          req.ram,
          req.gpu,
          req.storage,
          req.others ? JSON.stringify(req.others) : null,
        ],
      )
    }

    const mediaCounters = new Map()
    for (const item of SEED_MEDIA) {
      const gameId = gameIds.get(item.game)
      const nextNo = (mediaCounters.get(gameId) ?? 0) + 1
      mediaCounters.set(gameId, nextNo)
      await tx.query(
        `INSERT INTO media (game_id, url_no, type, url)
         VALUES ($1, $2, $3, $4)`,
        [gameId, nextNo, item.type, item.url],
      )
    }

    for (const player of SEED_PLAYERS) {
      await tx.query(
        'INSERT INTO players (user_id, name) VALUES ($1, $2)',
        [userIds.get(player.email), player.name],
      )
    }

    for (const [firstEmail, secondEmail] of SEED_FRIENDS) {
      const firstId = userIds.get(firstEmail)
      const secondId = userIds.get(secondEmail)
      await tx.query(
        'INSERT INTO friend (requester_id, receiver_id) VALUES ($1, $2), ($2, $1) ON CONFLICT DO NOTHING',
        [firstId, secondId],
      )
    }

    for (const admin of SEED_ADMINS) {
      await tx.query(
        'INSERT INTO admins (user_id, name, level, is_active) VALUES ($1, $2, $3, $4)',
        [userIds.get(admin.email), admin.name, admin.level, admin.is_active],
      )
    }

    const startedAt = new Date()
    for (const user of SEED_USERS) {
      await tx.query(
        'INSERT INTO operate_records (user_id, datetime, log) VALUES ($1, $2, $3)',
        [userIds.get(user.email), startedAt.toISOString(), DEMO_ACCOUNT_LOG],
      )
    }

    for (const orderEntry of SEED_ORDERS) {
      const playerId = userIds.get(orderEntry.email)
      const orderDate = new Date(startedAt.getTime() - orderEntry.days_ago * 86_400_000).toISOString()
      const orderRes = await tx.query(
        'INSERT INTO orders (player_id, datetime) VALUES ($1, $2) RETURNING id',
        [playerId, orderDate],
      )
      const orderId = Number(orderRes.rows[0].id)

      for (let i = 0; i < orderEntry.games.length; i += 1) {
        const gameId = gameIds.get(orderEntry.games[i])
        await tx.query(
          'INSERT INTO order_items (order_id, id, game_id) VALUES ($1, $2, $3)',
          [orderId, i + 1, gameId],
        )
        await tx.query(
          'INSERT INTO library_game (player_id, game_id) VALUES ($1, $2) ON CONFLICT DO NOTHING',
          [playerId, gameId],
        )
      }

      await tx.query(
        'INSERT INTO operate_records (user_id, datetime, log) VALUES ($1, $2, $3)',
        [playerId, orderDate, `【期末展示】已完成訂單 #${orderId}。`],
      )
    }

    for (const cartEntry of SEED_CARTS) {
      if (!cartEntry.games?.length) continue
      const playerId = userIds.get(cartEntry.email)
      const ownedRes = await tx.query('SELECT game_id FROM library_game WHERE player_id = $1', [playerId])
      const owned = new Set(ownedRes.rows.map((r) => Number(r.game_id)))
      for (const gameName of cartEntry.games) {
        const gameId = gameIds.get(gameName)
        if (!owned.has(gameId)) {
          await tx.query(
            'INSERT INTO cart_game (player_id, game_id) VALUES ($1, $2) ON CONFLICT DO NOTHING',
            [playerId, gameId],
          )
        }
      }
    }

    for (const review of SEED_REVIEWS) {
      await tx.query(
        'INSERT INTO reviews (player_id, game_id, datetime, content) VALUES ($1, $2, $3, $4)',
        [userIds.get(review.email), gameIds.get(review.game), startedAt.toISOString(), review.content],
      )
    }

    for (const report of SEED_REPORTS) {
      const userId = userIds.get(report.email)
      const isPlayer = report.role === 'player'
      const reporterRes = await tx.query(
        isPlayer
          ? 'INSERT INTO reporters (player_id) VALUES ($1) RETURNING id'
          : 'INSERT INTO reporters (merchant_member_id) VALUES ($1) RETURNING id',
        [userId],
      )
      const reporterId = Number(reporterRes.rows[0].id)
      const reportTime = new Date(startedAt.getTime() - report.days_ago * 86_400_000)
      const resolved = report.result !== null

      const reportRes = await tx.query(
        `INSERT INTO reports (reporter_id, datetime, status, result, content)
         VALUES ($1, $2, $3, $4, $5)
         RETURNING id`,
        [reporterId, reportTime.toISOString(), resolved ? 'resolved' : 'pending', report.result, report.content],
      )
      const reportId = Number(reportRes.rows[0].id)
      const handlerId = userIds.get(report.handler)

      await tx.query(
        'INSERT INTO admin_report (admin_id, report_id) VALUES ($1, $2)',
        [handlerId, reportId],
      )

      if (resolved) {
        await tx.query(
          `INSERT INTO operate_records (user_id, report_id, datetime, log)
           VALUES ($1, $2, $3, $4), ($1, $2, $5, $6)`,
          [
            handlerId,
            reportId,
            new Date(reportTime.getTime() + 3_600_000).toISOString(),
            '【期末展示】已受理案件。',
            new Date(reportTime.getTime() + 7_200_000).toISOString(),
            '【期末展示】已結案。',
          ],
        )
      }
    }

    await tx.query(
      `INSERT INTO demo_meta (key, value) VALUES ('schema_version', $1)
       ON CONFLICT (key) DO UPDATE SET value = EXCLUDED.value, updated_at = CURRENT_TIMESTAMP`,
      [DEMO_SCHEMA_VERSION],
    )
  })
}

export async function ensureSchemaReady(db) {
  try {
    const res = await db.query("SELECT value FROM demo_meta WHERE key = 'schema_version'")
    if (res.rows[0]?.value === DEMO_SCHEMA_VERSION) {
      return
    }
  } catch {
    // Table does not exist yet on fresh DB
  }

  await db.exec('DROP SCHEMA public CASCADE; CREATE SCHEMA public;')
  await initializeAndSeedDatabase(db)
}
