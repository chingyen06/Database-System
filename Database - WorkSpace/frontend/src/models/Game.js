import { Requirement } from './Requirement'
import { Media } from './Media'

export const LANGUAGE_LABELS = {
  English: '英文',
  French: '法文',
  German: '德文',
  Italian: '義大利文',
  Japanese: '日文',
  Korean: '韓文',
  Russian: '俄文',
  Simplified_Chinese: '簡體中文',
  Traditional_Chinese: '繁體中文',
  Spanish_Spain: '西班牙文 - 西班牙',
  Spanish_LatinAmerica: '西班牙文 - 拉丁美洲',
  Portuguese_Brazil: '葡萄牙文 - 巴西',
  Portuguese_Portugal: '葡萄牙文 - 葡萄牙',
}

export const PLATFORM_LABELS = {
  windows: 'Windows',
  macOS: 'macOS',
  linux: 'Linux',
  nintendo_switch: 'Nintendo Switch',
  ps4: 'PlayStation 4',
  ps5: 'PlayStation 5',
  xbox_one: 'Xbox One',
  xbox_series: 'Xbox Series X|S',
}

export const STORE_STATUS_LABELS = {
  listed: '已上架',
  upcoming: '未發行',
  unlisted: '已下架',
}

const PLATFORM_ORDER = ['Windows', 'macOS', 'Linux', '其他']

const readable = (value) => String(value).replace(/_/g, ' ')

/**
 * 遊戲領域物件：封裝後端資料與顯示用邏輯。
 */
export class Game {
  constructor(data) {
    this.id = data.id
    this.name = data.name
    this.description = data.description ?? ''
    this.publishAt = data.publish_at ?? null
    this.storeStatus = data.store_status ?? 'listed'
    this.sellNum = Number(data.sell_num ?? 0)
    this.version = data.version ?? ''
    this.price = Number(data.price ?? 0)
    this.ageRate = data.age_rate ?? ''
    this.lastUpdate = data.last_update ?? null
    this.category = data.category ?? null
    this.merchant = data.merchant ?? null
    this.tags = data.tags ?? []
    this.requirements = (data.requirements ?? []).map((r) => new Requirement(r))
    this.media = (data.media ?? []).map((m) => new Media(m)).sort((a, b) => a.order - b.order)
    this.languages = data.languages ?? []
    this.platforms = data.platforms ?? []
  }

  static fromApi(data) {
    return new Game(data)
  }

  get headerImage() {
    return this.media.find((m) => !m.isVideo)?.url ?? ''
  }

  get isPurchasable() {
    return this.storeStatus === 'listed'
  }

  get gallery() {
    return this.media.filter((m) => m.isVideo || m.thumbnail)
  }

  get categoryName() {
    return this.category?.name ?? ''
  }

  get merchantName() {
    return this.merchant?.name ?? '尚未提供'
  }

  get tagNames() {
    return this.tags.map((tag) => tag.name)
  }

  get languageNames() {
    return this.languages.map((lang) => LANGUAGE_LABELS[lang] ?? readable(lang))
  }

  get platformNames() {
    return this.platforms.map((platform) => PLATFORM_LABELS[platform] ?? readable(platform))
  }

  get requirementGroups() {
    const platforms = [...new Set(this.requirements.map((req) => req.platform))]
    platforms.sort((a, b) => PLATFORM_ORDER.indexOf(a) - PLATFORM_ORDER.indexOf(b))
    return platforms.map((platform) => {
      const items = this.requirements.filter((req) => req.platform === platform)
      return {
        platform,
        minimum: items.find((req) => req.isMinimum) ?? null,
        recommended: items.find((req) => req.isRecommended) ?? null,
      }
    })
  }

  get isFree() {
    return this.price === 0
  }

  get priceText() {
    return this.isFree ? '免費遊玩' : `NT$ ${this.price.toLocaleString()}`
  }

  get publishDateText() {
    return Game.formatDate(this.publishAt)
  }

  get lastUpdateText() {
    return Game.formatDate(this.lastUpdate)
  }

  shortDescription(max = 80) {
    if (!this.description) return '暫無遊戲介紹'
    return this.description.length > max
      ? `${this.description.slice(0, max)}…`
      : this.description
  }

  static formatDate(value) {
    if (!value) return '—'
    const date = new Date(value)
    return Number.isNaN(date.getTime()) ? String(value) : date.toLocaleDateString('zh-TW')
  }
}
