<script setup>
import { computed, reactive, watch } from 'vue'
import { Media } from '../../models/Media'

const props = defineProps({
  name: { type: String, required: true },
  items: { type: Array, required: true },
  busy: { type: Boolean, required: true },
})
const emit = defineEmits(['save', 'remove', 'close'])
const draft = reactive({ urlNo: null, type: 'image', url: '' })

const rows = computed(() => props.items.map((item) => ({ ...item, isVideo: new Media(item).isVideo })))
const coverNo = computed(() => rows.value.find((item) => !item.isVideo)?.url_no)

function edit(item = null) {
  draft.urlNo = item?.url_no ?? null
  draft.type = item?.isVideo ? 'video' : 'image'
  draft.url = item?.url ?? ''
}

watch(() => props.items, () => edit())
</script>

<template>
  <section class="shop-panel" :aria-busy="busy">
    <header class="shop-heading">
      <h2>{{ name }}的媒體</h2>
      <button class="shop-button" type="button" :disabled="busy" @click="emit('close')">返回遊戲列表</button>
    </header>
    <p v-if="!rows.length">目前沒有媒體。</p>
    <ul v-else class="media-list">
      <li v-for="item in rows" :key="item.url_no">
        <div class="media-address">
          <strong>#{{ item.url_no }} · {{ item.isVideo ? '影片' : item.url_no === coverNo ? '封面' : '圖片' }}</strong>
          <p>{{ item.url }}</p>
        </div>
        <div class="shop-actions">
          <button class="shop-button" type="button" :disabled="busy" @click="edit(item)">編輯媒體</button>
          <button class="shop-button" type="button" :disabled="busy" @click="emit('remove', item.url_no)">刪除媒體</button>
        </div>
      </li>
    </ul>
    <form class="shop-sign-in" @submit.prevent="emit('save', { ...draft })">
      <h3>{{ draft.urlNo == null ? '新增媒體' : `編輯媒體 #${draft.urlNo}` }}</h3>
      <label>媒體類型
        <select v-model="draft.type" :disabled="busy">
          <option value="image">圖片</option>
          <option value="video">影片</option>
        </select>
      </label>
      <label>媒體網址
        <input v-model.trim="draft.url" type="url" maxlength="2048" :disabled="busy" required />
      </label>
      <p v-if="draft.type === 'video'">支援 YouTube 或可直接播放的影片檔網址。</p>
      <div class="shop-actions">
        <button v-if="draft.urlNo != null" class="shop-button" type="button" :disabled="busy" @click="edit()">取消編輯</button>
        <button class="shop-button" type="submit" :disabled="busy">{{ draft.urlNo == null ? '新增' : '儲存修改' }}</button>
      </div>
    </form>
  </section>
</template>

<style scoped>
.media-list { list-style: none; margin: 0 0 16px; padding: 0; }
.media-list li { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; padding: 10px 0; border-bottom: 1px solid var(--border); }
.media-address { min-width: 0; overflow-wrap: anywhere; }
.media-address p { color: var(--text-dim); }
.shop-sign-in { max-width: 620px; }
</style>
