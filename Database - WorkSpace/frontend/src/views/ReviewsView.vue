<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ReviewRepository } from '../api/ReviewRepository'
import { Game } from '../models/Game'
import { shopErrorMessage, useShopStore } from '../stores/shopStore'
import StatusMessage from '../components/common/StatusMessage.vue'
import ShopSignIn from '../components/shop/ShopSignIn.vue'
import '../assets/shop.css'

const props = defineProps({ mine: Boolean })
const route = useRoute()
const router = useRouter()
const repository = new ReviewRepository()
const shop = useShopStore()

const reviews = ref([])
const lastPage = ref(1)
const refresh = ref(0)
const loading = ref(false)
const error = ref('')
const actionError = ref('')
const busy = ref(false)
const editingId = ref(null)
const draft = ref('')

const page = computed(() => {
  const value = typeof route.query.page === 'string' ? Number(route.query.page) : 1
  return Number.isSafeInteger(value) && value > 0 ? value : 1
})

watch(
  [() => props.mine, () => props.mine && shop.token, page, refresh],
  async ([mine, token, pageNumber], _, onCleanup) => {
    reviews.value = []
    lastPage.value = 1
    loading.value = false
    error.value = ''
    actionError.value = ''
    editingId.value = null
    draft.value = ''
    if (mine && !token) return

    const request = new AbortController()
    onCleanup(() => request.abort())
    loading.value = true
    try {
      const result = mine
        ? await shop.run((token) => repository.getList(pageNumber, token, request.signal))
        : await repository.getList(pageNumber, null, request.signal)
      if (request.signal.aborted) return
      reviews.value = result.data
      lastPage.value = result.meta.last_page
    } catch (failure) {
      if (!request.signal.aborted) error.value = shopErrorMessage(failure, '無法載入評論。')
    } finally {
      if (!request.signal.aborted) loading.value = false
    }
  },
  { immediate: true },
)

function pageLink(number) {
  return { name: props.mine ? 'my-reviews' : 'reviews', query: number > 1 ? { page: number } : {} }
}

function startEdit(review) {
  editingId.value = review.id
  draft.value = review.content
  actionError.value = ''
}

async function change(action, fallback, previousPage = false) {
  const token = shop.token
  const pageNumber = page.value
  if (!props.mine || !token || busy.value) return

  busy.value = true
  actionError.value = ''
  try {
    await shop.run(action)
    if (!props.mine || shop.token !== token || page.value !== pageNumber) return
    if (previousPage) await router.replace(pageLink(pageNumber - 1))
    else refresh.value += 1
  } catch (failure) {
    if (props.mine && shop.token === token && page.value === pageNumber) {
      actionError.value = shopErrorMessage(failure, fallback)
    }
  } finally {
    busy.value = false
  }
}

function save(review) {
  const content = draft.value.trim()
  if (content) return change((token) => repository.update(token, review.id, content), '無法儲存評論。')
}

function remove(review) {
  return change(
    (token) => repository.remove(token, review.id),
    '無法刪除評論。',
    reviews.value.length === 1 && page.value > 1,
  )
}
</script>

<template>
  <div class="page">
    <header class="shop-heading">
      <h1>{{ mine ? '我的評論' : '玩家評論' }}</h1>
      <nav aria-label="評論導覽">
        <RouterLink :to="{ name: 'reviews' }">玩家評論</RouterLink>
        <RouterLink :to="{ name: 'my-reviews' }">我的評論</RouterLink>
      </nav>
    </header>
    <ShopSignIn v-if="mine && !shop.token" />
    <template v-else>
      <StatusMessage
        :loading="loading"
        :error="error"
        :empty="!reviews.length"
        :empty-text="mine ? '這一頁沒有你的評論' : '這一頁沒有玩家評論'"
      />
      <button v-if="error" class="shop-button" type="button" @click="refresh += 1">重新載入</button>
      <p v-if="actionError" class="shop-error" role="alert">{{ actionError }}</p>
      <article v-for="review in reviews" :key="review.id" class="shop-panel review-item">
        <h2>
          <RouterLink :to="{ name: 'game-detail', params: { id: review.game_id } }">
            {{ review.game.name }}
          </RouterLink>
        </h2>
        <p class="review-meta">
          {{ review.player.name }} · <time :datetime="review.datetime">{{ Game.formatDate(review.datetime) }}</time>
        </p>
        <form v-if="mine && editingId === review.id" class="review-edit" @submit.prevent="save(review)">
          <label>評論內容
            <textarea v-model="draft" maxlength="2000" rows="4" required :disabled="busy" />
          </label>
          <div class="shop-actions">
            <button class="shop-button" type="button" :disabled="busy" @click="editingId = null">取消</button>
            <button class="shop-button" type="submit" :disabled="busy || !draft.trim()">儲存修改</button>
          </div>
        </form>
        <template v-else>
          <p class="review-content">{{ review.content }}</p>
          <div v-if="mine" class="shop-actions">
            <button class="shop-button" type="button" :disabled="busy" @click="startEdit(review)">編輯</button>
            <button class="shop-button" type="button" :disabled="busy" @click="remove(review)">刪除</button>
          </div>
        </template>
      </article>
      <nav v-if="!loading && !error && (lastPage > 1 || page > 1)" class="shop-pagination" aria-label="評論分頁">
        <RouterLink v-if="page > 1" :to="pageLink(Math.min(page - 1, lastPage))">上一頁</RouterLink>
        <span v-if="page <= lastPage">第 {{ page }} / {{ lastPage }} 頁</span>
        <RouterLink v-if="page < lastPage" :to="pageLink(page + 1)">下一頁</RouterLink>
      </nav>
    </template>
  </div>
</template>

<style scoped>
.review-item { margin-bottom: 12px; }
.review-meta { color: var(--text-dim); }
.review-content { white-space: pre-wrap; overflow-wrap: anywhere; }
.review-edit label { display: grid; gap: 6px; margin-bottom: 12px; }
.review-edit textarea {
  width: 100%;
  padding: 8px;
  border: 1px solid var(--border);
  background: var(--bg);
  color: var(--text-bright);
  font: inherit;
  resize: vertical;
}
</style>
