import { PLATFORM_LABELS } from '../models/Game'

const lacking = (label, extra = {}) => ({ label, backend: false, ...extra })
const platformLink = (platform, label = PLATFORM_LABELS[platform]) => ({
  label,
  to: { name: 'games', query: { platform } },
})

export const GLOBAL_MENU = [
  {
    label: '商店',
    to: '/',
    children: [
      { label: '首頁', to: '/', backend: true },
      { label: '榜單', to: { name: 'games', query: { sort: 'popular' } }, backend: true },
    ],
  },
  { label: '遊戲庫', to: { name: 'library' }, mobile: true },
  { label: '購物車', to: { name: 'cart' }, mobile: true },
  {
    label: '社群',
    to: { name: 'friends' },
    children: [
      { label: '我的好友', to: { name: 'friends' } },
      { label: '玩家評論', to: { name: 'reviews' } },
    ],
  },
  { label: '關於', to: { name: 'about' } },
  { label: '客服中心', to: { name: 'support' } },
]

export const BROWSE_MENU = {
  list: [
    { label: '商店首頁', to: { name: 'home' }, backend: true },
    {
      label: '新鮮出爐',
      desc: '探索 FORGE 上的新內容',
      to: { name: 'games', query: { sort: 'latest' } },
      backend: true,
    },
    {
      label: '即將發行',
      desc: '查看發行事程上的內容',
      to: { name: 'games', query: { release: 'upcoming' } },
      backend: true,
    },
    lacking('所有榜單和統計資料', { desc: '按週、月或年來搜索熱門作品' }),
  ],
  tiles: [{ label: '暢銷排行', to: { name: 'games', query: { sort: 'popular' } }, backend: true }],
  destinations: [{ label: '免費遊玩', to: { name: 'games', query: { max_price: 0 } } }],
  account: [
    lacking('我的偏好設定'),
    { label: '購物車', to: { name: 'cart' }, backend: true },
    { label: '訂單紀錄', to: { name: 'orders' }, backend: true },
    { label: '遊戲庫', to: { name: 'library' }, backend: true },
    { label: '我的評論', to: { name: 'my-reviews' } },
    { label: '我的好友', to: { name: 'friends' }, backend: true },
  ],
}

export const RECOMMEND_MENU = [
  { label: '為您推薦', to: { name: 'recommendations' } },
  { label: '好友間熱門', to: { name: 'friend-recommendations' } },
]

export const HARDWARE_MENU = [
  'nintendo_switch',
  'ps4',
  'ps5',
  'xbox_one',
  'xbox_series',
].map((platform) => platformLink(platform))

export const SPECIAL_MENU = [
  platformLink('windows'),
  platformLink('macOS'),
  platformLink('linux', 'SteamOS + Linux'),
]
