<script setup>
import { computed, ref, watch } from 'vue'
import { FriendRepository } from '../api/FriendRepository'
import { shopErrorMessage, useShopStore } from '../stores/shopStore'
import '../assets/shop.css'

const repository = new FriendRepository()
const shop = useShopStore()
const sections = [
  { key: 'friends', title: '好友清單', status: '已是好友', remove: '解除好友' },
  { key: 'incoming', title: '收到的邀請', status: '對方已邀請你', remove: '拒絕' },
  { key: 'outgoing', title: '送出的邀請', status: '已送出邀請', remove: '取消邀請' },
]

const relations = ref(null)
const keyword = ref('')
const searchedKeyword = ref('')
const searchResult = ref(null)
const busy = ref(false)
const error = ref('')
const notice = ref('')

const players = computed(() =>
  searchResult.value?.data.filter((player) => player.user_id !== shop.playerId) ?? [],
)
const statusByPlayer = computed(() =>
  new Map(sections.flatMap(({ key, status }) =>
    (relations.value?.[key] ?? []).map(({ user_id }) => [user_id, status]),
  )),
)

async function perform(action, fallback) {
  if (busy.value || !shop.token) return
  busy.value = true
  notice.value = ''
  error.value = ''
  try {
    await shop.run(action)
  } catch (failure) {
    error.value = shopErrorMessage(failure, fallback)
  } finally {
    busy.value = false
  }
}

async function loadRelations(token) {
  const data = await repository.getRelations(token)
  if (shop.token === token) relations.value = data
}

function refresh() {
  return perform(loadRelations, '無法載入好友清單。')
}

function searchPlayers(page, term) {
  return perform(async (token) => {
    const result = await repository.searchPlayers(term, page)
    if (shop.token === token) {
      searchedKeyword.value = term
      searchResult.value = result
    }
  }, '無法搜尋玩家。')
}

function changeRelation(player, method, message) {
  return perform(async (token) => {
    await repository.changeRelation(token, player.user_id, method)
    await loadRelations(token)
    if (shop.token === token) notice.value = message
  }, '無法更新好友清單，請重新整理。')
}

watch(() => shop.token, (token) => {
  relations.value = null
  searchResult.value = null
  if (token) refresh()
}, { immediate: true })
</script>

<template>
  <div class="page friends">
    <header class="shop-heading">
      <h1>我的好友</h1>
      <nav v-if="shop.token" aria-label="好友導覽">
        <RouterLink :to="{ name: 'library' }">我的遊戲庫</RouterLink>
        <button class="shop-button" type="button" :disabled="busy" @click="refresh">重新整理</button>
      </nav>
    </header>

    <p v-if="!shop.token">請先<RouterLink :to="{ name: 'cart' }">登入玩家帳號</RouterLink>管理好友。</p>
    <template v-else>
      <p v-if="error" class="shop-error" role="alert">{{ error }}</p>
      <p v-if="notice" role="status">{{ notice }}</p>

      <section class="shop-panel">
        <h2>搜尋玩家</h2>
        <form class="search" @submit.prevent="searchPlayers(1, keyword.trim())">
          <input v-model="keyword" type="search" aria-label="玩家名稱" placeholder="玩家名稱" maxlength="255" required />
          <button class="shop-button" type="submit" :disabled="busy || !keyword.trim()">搜尋</button>
        </form>
        <template v-if="searchResult">
          <p v-if="!players.length">這一頁找不到其他玩家。</p>
          <ul v-else class="players">
            <li v-for="player in players" :key="player.user_id">
              <span>{{ player.name }} #{{ player.user_id }}</span>
              <span v-if="statusByPlayer.has(player.user_id)">{{ statusByPlayer.get(player.user_id) }}</span>
              <button v-else class="shop-button" type="button" :disabled="busy || !relations"
                @click="changeRelation(player, 'POST', '已送出好友邀請。')">送出邀請</button>
            </li>
          </ul>
          <nav v-if="searchResult.meta.last_page > 1" class="shop-pagination" aria-label="玩家搜尋分頁">
            <button class="shop-button" type="button" :disabled="busy || searchResult.meta.current_page <= 1"
              @click="searchPlayers(searchResult.meta.current_page - 1, searchedKeyword)">上一頁</button>
            <span>{{ searchResult.meta.current_page }} / {{ searchResult.meta.last_page }}</span>
            <button class="shop-button" type="button" :disabled="busy || searchResult.meta.current_page >= searchResult.meta.last_page"
              @click="searchPlayers(searchResult.meta.current_page + 1, searchedKeyword)">下一頁</button>
          </nav>
        </template>
      </section>

      <p v-if="busy && !relations" role="status">載入好友清單中。</p>
      <template v-if="relations">
        <section v-for="section in sections" :key="section.key" class="shop-panel">
          <h2>{{ section.title }}</h2>
          <p v-if="!relations[section.key].length">目前沒有{{ section.key === 'friends' ? '好友' : '邀請' }}。</p>
          <ul v-else class="players">
            <li v-for="player in relations[section.key]" :key="player.user_id">
              <span>{{ player.name }} #{{ player.user_id }}</span>
              <div class="player-actions">
                <RouterLink v-if="section.key === 'friends'" :to="{ name: 'library', query: { player: player.user_id } }">
                  查看遊戲庫
                </RouterLink>
                <button v-if="section.key === 'incoming'" class="shop-button" type="button" :disabled="busy"
                  @click="changeRelation(player, 'PATCH', '已接受好友邀請。')">接受</button>
                <button class="shop-button" type="button" :disabled="busy"
                  @click="changeRelation(player, 'DELETE', '好友清單已更新。')">{{ section.remove }}</button>
              </div>
            </li>
          </ul>
        </section>
      </template>
    </template>
  </div>
</template>

<style scoped>
.shop-panel { margin: 14px 0; }
h2 { margin-bottom: 12px; }
.search, .players li, .player-actions { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
.search input { padding: 8px; border: 1px solid var(--border); border-radius: 3px; background: var(--bg); color: var(--text-bright); font: inherit; }
.players { margin: 10px 0 0; padding: 0; list-style: none; }
.players li { justify-content: space-between; padding: 8px 0; border-bottom: 1px solid var(--border); }
.shop-pagination { margin-top: 12px; }
</style>
