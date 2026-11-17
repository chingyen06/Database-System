<script setup>
import { computed, ref, watch } from 'vue'
import { ReviewRepository } from '../../api/ReviewRepository'
import { shopErrorMessage, useShopStore } from '../../stores/shopStore'
import StatusMessage from '../common/StatusMessage.vue'

const props = defineProps({
  gameId: { type: [String, Number], required: true },
  gameName: { type: String, required: true },
})

const repository = new ReviewRepository()
const shop = useShopStore()

const reviews = ref([])
const page = ref(1)
const lastPage = ref(1)
const total = ref(0)
const loading = ref(false)
const error = ref('')
const refresh = ref(0)

const draft = ref('')
const editingId = ref(null)
const busy = ref(false)
const formError = ref('')

const mine = computed(() => reviews.value.find((r) => r.player?.user_id === shop.playerId))

watch(
  () => props.gameId,
  () => {
    page.value = 1
    refresh.value += 1
  },
)

watch(
  [page, refresh],
  async ([pageNumber], _, onCleanup) => {
    const request = new AbortController()
    onCleanup(() => request.abort())
    loading.value = true
    error.value = ''
    try {
      const result = await repository.getByGame(props.gameId, pageNumber, request.signal)
      reviews.value = result.reviews
      lastPage.value = result.lastPage
      total.value = result.total
    } catch {
      if (!request.signal.aborted) error.value = '無法載入評論，請稍後再試。'
    } finally {
      if (!request.signal.aborted) loading.value = false
    }
  },
  { immediate: true },
)

function startEdit(review) {
  editingId.value = review.id
  draft.value = review.content
  formError.value = ''
}

function cancelEdit() {
  editingId.value = null
  draft.value = ''
  formError.value = ''
}

async function submit() {
  busy.value = true
  formError.value = ''
  try {
    if (editingId.value) {
      await shop.run((token) => repository.update(token, editingId.value, draft.value))
    } else {
      await shop.run((token) => repository.create(token, props.gameId, draft.value))
    }
    cancelEdit()
    page.value = 1
    refresh.value += 1
  } catch (failure) {
    formError.value = shopErrorMessage(failure, '無法儲存評論，請稍後再試。')
  } finally {
    busy.value = false
  }
}

async function remove(review) {
  busy.value = true
  formError.value = ''
  try {
    await shop.run((token) => repository.remove(token, review.id))
    refresh.value += 1
  } catch (failure) {
    formError.value = shopErrorMessage(failure, '無法刪除評論，請稍後再試。')
  } finally {
    busy.value = false
  }
}

function formatDate(value) {
  return value ? new Date(value).toLocaleDateString('zh-TW', { year: 'numeric', month: 'long', day: 'numeric' }) : ''
}
</script>

<template>
  <section class="reviews">
    <h2 class="section-title ruled">{{ gameName }} 的顧客評論</h2>

    <form v-if="shop.token && (!mine || editingId)" class="editor" @submit.prevent="submit">
      <label for="review-content">{{ editingId ? '修改你的評論' : '撰寫評論' }}</label>
      <textarea id="review-content" v-model="draft" maxlength="2000" rows="5" required />
      <div class="editor-actions">
        <button class="btn" type="submit" :disabled="busy || !draft.trim()">
          {{ editingId ? '儲存修改' : '發佈評論' }}
        </button>
        <button v-if="editingId" class="btn ghost" type="button" @click="cancelEdit">取消</button>
        <span class="count">{{ draft.length }} / 2000</span>
      </div>
      <p v-if="formError" class="error" role="alert">{{ formError }}</p>
    </form>
    <p v-else-if="!shop.token" class="hint">
      <RouterLink :to="{ name: 'cart' }">登入</RouterLink> 後，擁有此遊戲的玩家可撰寫評論。
    </p>
    <p v-else-if="formError" class="error" role="alert">{{ formError }}</p>

    <div class="summary">共 {{ total }} 篇評論</div>

    <StatusMessage
      :loading="loading"
      :error="error"
      :empty="!loading && !error && reviews.length === 0"
      empty-text="目前還沒有人評論這款遊戲"
    />

    <template v-if="!loading && !error">
      <article v-for="review in reviews" :key="review.id" class="review">
        <div class="author">
          <div class="avatar" aria-hidden="true">{{ (review.player?.name ?? '?').slice(0, 1) }}</div>
          <div class="name">{{ review.player?.name ?? '已刪除的玩家' }}</div>
        </div>
        <div class="body">
          <div class="posted">發佈於：{{ formatDate(review.datetime) }}</div>
          <p class="content">{{ review.content }}</p>
          <div v-if="review.player?.user_id === shop.playerId" class="own">
            <button class="link" type="button" :disabled="busy" @click="startEdit(review)">編輯</button>
            <button class="link" type="button" :disabled="busy" @click="remove(review)">刪除</button>
          </div>
        </div>
      </article>

      <div v-if="lastPage > 1" class="pager">
        <button class="btn ghost" type="button" :disabled="page <= 1" @click="page -= 1">上一頁</button>
        <span>{{ page }} / {{ lastPage }}</span>
        <button class="btn ghost" type="button" :disabled="page >= lastPage" @click="page += 1">下一頁</button>
      </div>
    </template>
  </section>
</template>

<style scoped>
.summary {
  margin: 12px 0 8px;
  color: #8f98a0;
  font-size: 12px;
}

.hint {
  margin: 0 0 8px;
  font-size: 12px;
  color: #8f98a0;
}

.editor {
  display: grid;
  gap: 8px;
  margin-bottom: 8px;
  padding: 12px;
  background: rgba(0, 0, 0, 0.2);
  font-size: 12px;
}

.editor textarea {
  padding: 8px;
  border: 1px solid #000;
  border-radius: 2px;
  background: rgba(103, 193, 245, 0.1);
  color: #c6d4df;
  font: inherit;
  font-size: 13px;
  resize: vertical;
}

.editor-actions {
  display: flex;
  align-items: center;
  gap: 8px;
}

.count {
  margin-left: auto;
  color: #8f98a0;
}

.btn {
  padding: 0 14px;
  line-height: 26px;
  border: 0;
  border-radius: 2px;
  background: linear-gradient(to right, #47bfff, #1a44c2);
  color: #fff;
  font-size: 12px;
  cursor: pointer;
}

.btn.ghost {
  background: rgba(103, 193, 245, 0.2);
  color: #67c1f5;
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.error {
  margin: 0;
  color: #e57a7a;
}

.review {
  display: grid;
  grid-template-columns: 170px minmax(0, 1fr);
  gap: 16px;
  margin-bottom: 8px;
  padding: 12px;
  background: rgba(0, 0, 0, 0.2);
}

.author {
  display: flex;
  align-items: center;
  gap: 10px;
  min-width: 0;
}

.avatar {
  flex: 0 0 32px;
  width: 32px;
  height: 32px;
  display: grid;
  place-items: center;
  background: #2a475e;
  color: #c6d4df;
  font-weight: bold;
}

.name {
  min-width: 0;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
  color: #c6d4df;
  font-size: 12px;
}

.posted {
  color: #8f98a0;
  font-size: 11px;
}

.content {
  margin: 8px 0 0;
  font-size: 13px;
  line-height: 1.5;
  white-space: pre-line;
  overflow-wrap: anywhere;
}

.own {
  display: flex;
  gap: 12px;
  margin-top: 8px;
}

.link {
  padding: 0;
  border: 0;
  background: none;
  color: #67c1f5;
  font-size: 12px;
  cursor: pointer;
}

.pager {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  margin-top: 12px;
  font-size: 12px;
}

@media (max-width: 700px) {
  .review {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
