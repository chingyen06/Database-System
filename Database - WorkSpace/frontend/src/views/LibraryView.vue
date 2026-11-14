<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { LibraryRepository } from '../api/LibraryRepository'
import StatusMessage from '../components/common/StatusMessage.vue'
import GameCover from '../components/game/GameCover.vue'

const repository = new LibraryRepository()
const route = useRoute()
const router = useRouter()
const players = ref([])
const games = ref([])
const summary = ref(null)
const pagination = ref(null)
const loadingPlayers = ref(true)
const loadingLibrary = ref(false)
const playerError = ref('')
const libraryError = ref('')
const retryCount = ref(0)
const playersRequest = new AbortController()

const playerId = computed(() => {
  const player = players.value.find(({ user_id }) => String(user_id) === route.query.player)
  return player?.user_id ?? players.value[0]?.user_id
})
const search = computed(() => (typeof route.query.search === 'string' ? route.query.search : ''))
const keyword = ref(search.value)
const page = computed(() => {
  const value = typeof route.query.page === 'string' ? Number(route.query.page) : 1
  return Number.isSafeInteger(value) && value > 0 ? value : 1
})

async function loadPlayers() {
  loadingPlayers.value = true
  playerError.value = ''

  try {
    players.value = await repository.getPlayers(playersRequest.signal)
  } catch {
    if (!playersRequest.signal.aborted) playerError.value = '無法載入玩家名單，請再試一次。'
  } finally {
    loadingPlayers.value = false
  }
}

onMounted(loadPlayers)
onUnmounted(() => playersRequest.abort())
watch(search, (value) => (keyword.value = value))

watch(
  [playerId, search, page, retryCount],
  async ([id, term, pageNumber], _, onCleanup) => {
    if (id == null) return

    const request = new AbortController()
    onCleanup(() => request.abort())

    loadingLibrary.value = true
    libraryError.value = ''

    try {
      const [details, result] = await Promise.all([
        repository.getSummary(id, request.signal),
        repository.getGames(id, { search: term, page: pageNumber }, request.signal),
      ])
      if (request.signal.aborted) return

      if (pageNumber > result.meta.last_page) {
        await router.replace(libraryLocation(id, term, result.meta.last_page))
        return
      }

      summary.value = details
      games.value = result.games
      pagination.value = result.meta
    } catch {
      if (!request.signal.aborted) libraryError.value = '無法載入遊戲庫，請再試一次。'
    } finally {
      if (!request.signal.aborted) loadingLibrary.value = false
    }
  },
  { immediate: true },
)

function libraryLocation(id, term = '', pageNumber = 1) {
  return {
    name: 'library',
    query: { player: id, search: term || undefined, page: pageNumber > 1 ? pageNumber : undefined },
  }
}

function submitSearch() {
  const term = keyword.value.trim()
  keyword.value = term
  router.push(libraryLocation(playerId.value, term))
}

function retry() {
  if (playerError.value) return loadPlayers()
  retryCount.value += 1
}
</script>

<template>
  <div class="page library">
    <header class="library-header">
      <h1>遊戲庫</h1>
      <div v-if="players.length" class="player-picker">
        <label for="library-player">玩家</label>
        <select
          id="library-player"
          :value="playerId"
          @change="router.push(libraryLocation($event.target.value))"
        >
          <option v-for="player in players" :key="player.user_id" :value="player.user_id">
            {{ player.name }} (#{{ player.user_id }})
          </option>
        </select>
      </div>
    </header>

    <form v-if="players.length" class="library-search" role="search" @submit.prevent="submitSearch">
      <input
        v-model="keyword"
        type="search"
        maxlength="255"
        aria-label="搜尋遊戲庫"
        placeholder="搜尋遊戲庫"
      />
      <button type="submit">搜尋</button>
    </form>

    <div aria-live="polite">
      <StatusMessage
        :loading="loadingPlayers || loadingLibrary"
        :error="playerError || libraryError"
        :empty="!players.length || !games.length"
        :empty-text="
          !players.length
            ? '目前沒有玩家資料'
            : search
              ? '找不到符合條件的遊戲'
              : '這個遊戲庫還沒有遊戲'
        "
      />
    </div>
    <button v-if="playerError || libraryError" class="retry" type="button" @click="retry">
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
        <RouterLink v-if="page > 1" :to="libraryLocation(playerId, search, page - 1)"
          >上一頁</RouterLink
        >
        <span>第 {{ page }} / {{ pagination.last_page }} 頁</span>
        <RouterLink
          v-if="page < pagination.last_page"
          :to="libraryLocation(playerId, search, page + 1)"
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

.player-picker,
.library-search {
  display: flex;
  align-items: center;
  gap: 8px;
}

.player-picker {
  min-width: 0;
  white-space: nowrap;
}

.player-picker select,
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
