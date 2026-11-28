<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { LibraryRepository } from '../api/LibraryRepository'
import { useShopStore } from '../stores/shopStore'
import StatusMessage from '../components/common/StatusMessage.vue'
import GameCover from '../components/game/GameCover.vue'

const repository = new LibraryRepository()
const route = useRoute()
const router = useRouter()
const shop = useShopStore()
const games = ref([])
const summary = ref(null)
const pagination = ref(null)
const loadingLibrary = ref(false)
const libraryError = ref('')
const retryCount = ref(0)

const requestedPlayer = computed(() => {
  const value = route.query.player
  return typeof value === 'string' && /^[1-9]\d*$/.test(value) ? value : null
})
const playerId = computed(() => requestedPlayer.value ?? shop.playerId)
const viewingFriend = computed(
  () => requestedPlayer.value !== null && requestedPlayer.value !== String(shop.playerId),
)
const search = computed(() => (typeof route.query.search === 'string' ? route.query.search : ''))
const keyword = ref(search.value)
const page = computed(() => {
  const value = typeof route.query.page === 'string' ? Number(route.query.page) : 1
  return Number.isSafeInteger(value) && value > 0 ? value : 1
})

watch(search, (value) => (keyword.value = value))

watch(
  [() => shop.token, playerId, search, page, retryCount],
  async ([token, id, term, pageNumber], _, onCleanup) => {
    summary.value = null
    games.value = []
    pagination.value = null
    libraryError.value = ''
    loadingLibrary.value = false
    if (!token || id == null) return

    const request = new AbortController()
    onCleanup(() => request.abort())

    loadingLibrary.value = true

    try {
      const [details, result] = await shop.run((session) =>
        Promise.all([
          repository.getSummary(session, id, request.signal),
          repository.getGames(session, id, { search: term, page: pageNumber }, request.signal),
        ]),
      )
      if (request.signal.aborted) return

      if (pageNumber > result.meta.last_page) {
        await router.replace(libraryLocation(term, result.meta.last_page))
        return
      }

      summary.value = details
      games.value = result.games
      pagination.value = result.meta
    } catch (failure) {
      if (!request.signal.aborted) {
        libraryError.value =
          failure.status === 403
            ? '只有本人及已接受邀請的好友可以查看這個遊戲庫。'
            : '無法載入遊戲庫，請再試一次。'
      }
    } finally {
      if (!request.signal.aborted) loadingLibrary.value = false
    }
  },
  { immediate: true },
)

function libraryLocation(term = '', pageNumber = 1) {
  return {
    name: 'library',
    query: {
      player: viewingFriend.value ? requestedPlayer.value : undefined,
      search: term || undefined,
      page: pageNumber > 1 ? pageNumber : undefined,
    },
  }
}

function submitSearch() {
  const term = keyword.value.trim()
  keyword.value = term
  router.push(libraryLocation(term))
}
</script>

<template>
  <div class="page library">
    <header class="library-header">
      <h1>{{ viewingFriend && summary ? `${summary.player_name}的遊戲庫` : '遊戲庫' }}</h1>
      <nav v-if="shop.token" class="library-links" aria-label="庫藏導覽">
        <RouterLink v-if="viewingFriend" :to="{ name: 'library' }">我的遊戲庫</RouterLink>
        <RouterLink :to="{ name: 'friends' }">我的好友</RouterLink>
      </nav>
    </header>

    <p v-if="!shop.token">請先<RouterLink :to="{ name: 'cart' }">登入玩家帳號</RouterLink>查看遊戲庫。</p>
    <form v-if="shop.token" class="library-search" role="search" @submit.prevent="submitSearch">
      <input
        v-model="keyword"
        type="search"
        maxlength="255"
        aria-label="搜尋遊戲庫"
        placeholder="搜尋遊戲庫"
      />
      <button type="submit">搜尋</button>
    </form>

    <div v-if="shop.token" aria-live="polite">
      <StatusMessage
        :loading="loadingLibrary"
        :error="libraryError"
        :empty="!games.length"
        :empty-text="search ? '找不到符合條件的遊戲' : '這個遊戲庫還沒有遊戲'"
      />
    </div>
    <button v-if="shop.token && libraryError" class="retry" type="button" @click="retryCount += 1">
      重新載入
    </button>

    <template v-if="!loadingLibrary && !libraryError && summary && pagination">
      <p class="summary">
        共 {{ summary.games_count }} 款遊戲<span v-if="search"
          >，{{ pagination.total }} 款符合搜尋</span
        >
      </p>
      <ul v-if="games.length" class="game-grid">
        <li v-for="game in games" :key="game.id">
          <RouterLink :to="{ name: 'game-detail', params: { id: game.id } }" class="library-game">
            <div class="cover"><GameCover :name="game.name" :src="game.headerImage" /></div>
            <div class="game-info">
              <h2>{{ game.name }}</h2>
              <p v-if="game.categoryName">{{ game.categoryName }}</p>
            </div>
          </RouterLink>
        </li>
      </ul>

      <nav v-if="pagination.last_page > 1" class="pagination" aria-label="遊戲庫分頁">
        <RouterLink v-if="page > 1" :to="libraryLocation(search, page - 1)"
          >上一頁</RouterLink
        >
        <span>第 {{ page }} / {{ pagination.last_page }} 頁</span>
        <RouterLink
          v-if="page < pagination.last_page"
          :to="libraryLocation(search, page + 1)"
          >下一頁</RouterLink
        >
      </nav>
    </template>
  </div>
</template>

<style scoped>
.library-header {
  display: flex;
  flex-wrap: wrap;
  align-items: end;
  justify-content: space-between;
  gap: 16px;
  margin-bottom: 18px;
  padding-bottom: 14px;
  border-bottom: 1px solid var(--border);
}

h1 {
  font-size: 28px;
}

.library-links,
.library-search {
  display: flex;
  align-items: center;
  gap: 8px;
}

.library-search input {
  min-width: 0;
  padding: 8px 10px;
  border: 1px solid var(--border);
  border-radius: 3px;
  background: #16202d;
  color: var(--text-bright);
  font: inherit;
}

.library-search {
  max-width: 400px;
  margin-bottom: 16px;
}

.library-search input {
  flex: 1;
}

button,
.pagination a {
  padding: 8px 14px;
  border: 0;
  border-radius: 3px;
  background: var(--bg-hover);
  color: var(--text-bright);
  font: inherit;
  cursor: pointer;
}

button:hover,
.pagination a:hover {
  background: #316282;
}

.summary {
  margin: 0 0 12px;
  color: var(--text-dim);
}

.game-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 290px), 1fr));
  gap: 12px;
  margin: 0;
  padding: 0;
  list-style: none;
}

.library-game {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 8px;
  background: var(--bg-panel);
}

.library-game:hover {
  background: var(--bg-hover);
}

.cover {
  flex: 0 0 112px;
  aspect-ratio: 16 / 9;
  overflow: hidden;
}

.game-info {
  min-width: 0;
  overflow-wrap: anywhere;
}

.game-info h2 {
  font-size: 15px;
}

.game-info p {
  margin: 4px 0 0;
  color: var(--text-dim);
}

.pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 16px;
  margin-top: 24px;
}
</style>
