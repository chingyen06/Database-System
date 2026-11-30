<script setup>
import { onMounted, reactive, ref } from 'vue'
import { api } from '../api/ApiClient'
import { GameRepository } from '../api/GameRepository'
import { MerchantRepository } from '../api/MerchantRepository'
import MerchantGameForm from '../components/shop/MerchantGameForm.vue'
import MerchantManagerPanel from '../components/shop/MerchantManagerPanel.vue'
import MerchantMediaPanel from '../components/shop/MerchantMediaPanel.vue'
import { Game, STORE_STATUS_LABELS } from '../models/Game'
import '../assets/shop.css'

const merchants = new MerchantRepository()
const catalog = new GameRepository()
const tokenKey = 'forge.merchant.token'
const token = ref(sessionStorage.getItem(tokenKey) ?? '')
const credentials = reactive({ email: '', password: '' })
const games = ref([])
const pagination = ref(null)
const editor = ref(null)
const mediaEditor = ref(null)
const managerPanel = ref(null)
const busy = ref(false)
const error = ref('')
const notice = ref('')

function setToken(value) {
  token.value = value
  if (value) sessionStorage.setItem(tokenKey, value)
  else sessionStorage.removeItem(tokenKey)
}

async function perform(action, fallback) {
  if (busy.value) return

  busy.value = true
  error.value = ''
  notice.value = ''
  try {
    await action()
  } catch (failure) {
    if (token.value && failure.status === 401) {
      setToken('')
      editor.value = null
      mediaEditor.value = null
      managerPanel.value = null
      error.value = '賣家登入已失效，請重新登入。'
    } else {
      error.value = failure.status < 500 && failure.apiMessage ? failure.apiMessage : fallback
    }
  } finally {
    busy.value = false
  }
}

async function loadGames(page = 1) {
  const result = await merchants.getManagedGames(token.value, page)
  games.value = result.data
  pagination.value = result.meta
}

function signIn() {
  return perform(async () => {
    const { data } = await merchants.signIn(credentials)
    credentials.password = ''
    setToken(data.token)
    await loadGames()
  }, '無法登入或載入賣家遊戲。')
}

function signOut() {
  return perform(async () => {
    try {
      await merchants.signOut(token.value)
    } finally {
      setToken('')
      editor.value = null
      mediaEditor.value = null
      managerPanel.value = null
      games.value = []
      pagination.value = null
    }
  }, '無法連線到登出服務。')
}

function refresh(page = 1) {
  return perform(() => loadGames(page), '無法載入賣家遊戲。')
}

function openManager() {
  return perform(async () => {
    const { data } = await merchants.getManager(token.value)
    managerPanel.value = data
  }, '無法載入商家主管與成員資料。')
}

function transferManager(managerId) {
  return perform(async () => {
    const { data } = await merchants.transferManager(token.value, managerId)
    managerPanel.value = { ...managerPanel.value, manager: data.manager, can_transfer: false }
    notice.value = `主管已交接給 ${data.manager.name}。`
  }, '無法交接商家主管。')
}

function openEditor(id = null) {
  return perform(async () => {
    const [game, categories, tags] = await Promise.all([
      id == null ? null : catalog.getById(id),
      api.get('/api/categories'),
      api.get('/api/tags'),
    ])
    editor.value = { game, categories: categories.data, tags: tags.data }
  }, '無法載入編輯所需的資料。')
}

function save(details) {
  return perform(async () => {
    const id = editor.value.game?.id
    await merchants.saveGame(token.value, id, details)
    editor.value = null
    notice.value = '遊戲已儲存。'
    await loadGames(id == null ? 1 : pagination.value?.current_page)
  }, '無法儲存遊戲。')
}

function toggleListing(game) {
  return perform(async () => {
    await merchants.saveGame(token.value, game.id, { is_listed: !game.is_listed })
    await loadGames(pagination.value?.current_page)
  }, '無法更新上架狀態。')
}

function openMedia(game) {
  return perform(async () => {
    const { data } = await merchants.getMedia(token.value, game.id)
    mediaEditor.value = { gameId: game.id, name: game.name, items: data }
  }, '無法載入遊戲媒體。')
}

function saveMedia({ urlNo, type, url }) {
  return perform(async () => {
    const panel = mediaEditor.value
    const { data } = await merchants.saveMedia(token.value, panel.gameId, urlNo, { type, url })
    panel.items = [...panel.items.filter((item) => item.url_no !== data.url_no), data]
      .sort((a, b) => a.url_no - b.url_no)
    notice.value = '媒體已儲存。'
  }, '無法儲存媒體。')
}

function removeMedia(urlNo) {
  return perform(async () => {
    const panel = mediaEditor.value
    await merchants.deleteMedia(token.value, panel.gameId, urlNo)
    panel.items = panel.items.filter((item) => item.url_no !== urlNo)
    notice.value = '媒體已刪除。'
  }, '無法刪除媒體。')
}

onMounted(() => {
  if (token.value) refresh()
})
</script>

<template>
  <div class="page">
    <header class="shop-heading">
      <h1>賣家管理</h1>
      <button v-if="token" class="shop-button" type="button" :disabled="busy" @click="signOut">
        賣家登出
      </button>
    </header>

    <p v-if="error" class="shop-error" role="alert">{{ error }}</p>
    <p v-if="notice" role="status">{{ notice }}</p>

    <form v-if="!token" class="shop-sign-in" @submit.prevent="signIn">
      <h2>賣家登入</h2>
      <label>
        電子郵件
        <input v-model.trim="credentials.email" type="email" autocomplete="username" required maxlength="255" />
      </label>
      <label>
        密碼
        <input v-model="credentials.password" type="password" autocomplete="current-password" required maxlength="255" />
      </label>
      <button class="shop-button" type="submit" :disabled="busy">登入</button>
    </form>

    <MerchantGameForm
      v-else-if="editor"
      v-bind="editor"
      :busy="busy"
      @save="save"
      @cancel="editor = null; error = ''"
    />

    <MerchantMediaPanel
      v-else-if="mediaEditor"
      :name="mediaEditor.name"
      :items="mediaEditor.items"
      :busy="busy"
      @save="saveMedia"
      @remove="removeMedia"
      @close="mediaEditor = null"
    />

    <MerchantManagerPanel
      v-else-if="managerPanel"
      :management="managerPanel"
      :busy="busy"
      @transfer="transferManager"
      @reload="openManager"
      @close="managerPanel = null"
    />

    <section v-else class="shop-panel" :aria-busy="busy">
      <div class="list-heading">
        <h2>我的遊戲</h2>
        <div class="shop-actions">
          <button class="shop-button" type="button" :disabled="busy" @click="openManager">主管交接</button>
          <button class="shop-button" type="button" :disabled="busy" @click="openEditor()">新增遊戲</button>
        </div>
      </div>
      <button v-if="error" class="shop-button" type="button" :disabled="busy" @click="refresh(pagination?.current_page)">
        重新載入
      </button>
      <p v-if="!games.length && !busy && !error">這個商家還沒有遊戲。</p>
      <ul v-if="games.length" class="game-list">
        <li v-for="game in games" :key="game.id">
          <div>
            <RouterLink :to="{ name: 'game-detail', params: { id: game.id } }">{{ game.name }}</RouterLink>
            <p class="listing-info">
              {{ STORE_STATUS_LABELS[game.store_status] }} · {{ Game.formatDate(game.publish_at) }}
            </p>
          </div>
          <div class="shop-actions">
            <button class="shop-button" type="button" :disabled="busy" @click="openEditor(game.id)">編輯</button>
            <button class="shop-button" type="button" :disabled="busy" @click="openMedia(game)">管理媒體</button>
            <button class="shop-button" type="button" :disabled="busy" @click="toggleListing(game)">
              {{ game.is_listed ? '下架' : '重新上架' }}
            </button>
          </div>
        </li>
      </ul>
      <div v-if="pagination?.last_page > 1" class="shop-pagination">
        <button class="shop-button" type="button" :disabled="busy || pagination.current_page === 1" @click="refresh(pagination.current_page - 1)">
          上一頁
        </button>
        <span>{{ pagination.current_page }} / {{ pagination.last_page }}</span>
        <button class="shop-button" type="button" :disabled="busy || pagination.current_page === pagination.last_page" @click="refresh(pagination.current_page + 1)">
          下一頁
        </button>
      </div>
    </section>
  </div>
</template>

<style scoped>
.shop-sign-in h2,
.shop-error {
  margin-bottom: 12px;
}

.list-heading,
.game-list li {
  display: flex;
  flex-wrap: wrap;
  gap: 10px;
  align-items: center;
  justify-content: space-between;
}

.game-list {
  margin: 12px 0;
  padding: 0;
  list-style: none;
}

.game-list li {
  padding: 12px 0;
  border-top: 1px solid var(--border);
}

.listing-info {
  color: var(--text-dim);
}
</style>
