const TYPE_LABELS = {
  minimum: '最低配備',
  recommended: '建議配備',
}

const PLATFORM_PATTERNS = [
  ['Windows', /windows/i],
  ['macOS', /mac|os x|big sur|monterey|ventura|sonoma|sequoia/i],
  ['Linux', /linux|ubuntu|debian|steamos|fedora/i],
]

/**
 * 系統需求（最低 / 建議）。後端沒有平台欄位，平台由作業系統文字推斷。
 */
export class Requirement {
  constructor(data) {
    this.type = data.type
    this.os = data.os
    this.cpu = data.cpu
    this.ram = data.ram
    this.gpu = data.gpu
    this.storage = data.storage
    this.others = data.others ?? null
  }

  get platform() {
    const match = PLATFORM_PATTERNS.find(([, pattern]) => pattern.test(this.os ?? ''))
    return match ? match[0] : '其他'
  }

  get isMinimum() {
    return String(this.type).toLowerCase() === 'minimum'
  }

  get isRecommended() {
    return String(this.type).toLowerCase() === 'recommended'
  }

  get typeLabel() {
    return TYPE_LABELS[String(this.type).toLowerCase()] ?? this.type
  }

  get rows() {
    return [
      ['作業系統', this.os],
      ['處理器', this.cpu],
      ['記憶體', this.ram],
      ['顯示卡', this.gpu],
      ['儲存空間', this.storage],
    ]
  }
}
