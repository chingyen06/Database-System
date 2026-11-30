<script setup>
import { ref, watch } from 'vue'
import { ShopRepository } from '../api/ShopRepository'
import { useShopStore } from '../stores/shopStore'
import StatusMessage from '../components/common/StatusMessage.vue'
import ShopSignIn from '../components/shop/ShopSignIn.vue'
import '../assets/shop.css'

const sections = [
  { key: 'categories', filter: 'category_id', label: '常見分類' },
  { key: 'tags', filter: 'tag_id', label: '常見標籤' },
]
const repository = new ShopRepository()
const shop = useShopStore()
const preferences = ref(null)
const loading = ref(false)
const error = ref('')
const refresh = ref(0)

watch([() => shop.token, refresh], async ([token], _, onCleanup) => {
  preferences.value = null
  error.value = ''
  loading.value = Boolean(token)
  if (!token) return

  const request = new AbortController()
  onCleanup(() => request.abort())
  try {
    const { data } = await shop.run((session) => repository.getPreferences(session, request.signal))
    if (!request.signal.aborted) preferences.value = data
  } catch {
    if (!request.signal.aborted) error.value = '無法載入遊戲偏好。'
  } finally {
    if (!request.signal.aborted) loading.value = false
  }
}, { immediate: true })
</script>

<template>
  <div class="page">
    <header class="shop-heading">
      <h1>我的遊戲偏好</h1>
      <nav v-if="shop.token" aria-label="遊戲偏好導覽">
        <RouterLink :to="{ name: 'library' }">我的遊戲庫</RouterLink>
        <RouterLink :to="{ name: 'recommendations' }">為您推薦</RouterLink>
      </nav>
    </header>

    <ShopSignIn v-if="!shop.token" />
    <template v-else>
      <p>依你的庫藏統計，也用於「為您推薦」。</p>
      <StatusMessage
        :loading="loading"
        :error="error"
        :empty="!preferences?.categories.length && !preferences?.tags.length"
        empty-text="你的遊戲庫目前還沒有可統計的遊戲"
      />
      <button v-if="error" class="shop-button" type="button" @click="refresh += 1">重新載入</button>
      <div v-if="preferences?.categories.length || preferences?.tags.length" class="preference-groups">
        <section v-for="section in sections" :key="section.key" class="shop-panel">
          <h2 class="section-title">{{ section.label }}</h2>
          <ul v-if="preferences[section.key].length">
            <li v-for="item in preferences[section.key]" :key="item.id">
              <RouterLink :to="{ name: 'games', query: { [section.filter]: item.id } }">{{ item.name }}</RouterLink>
              <span>{{ item.game_count }} 款</span>
            </li>
          </ul>
          <p v-else>目前沒有{{ section.label }}</p>
        </section>
      </div>
    </template>
  </div>
</template>

<style scoped>
.preference-groups { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 16px; }
.preference-groups ul { list-style: none; margin: 0; padding: 0; }
.preference-groups li { display: flex; justify-content: space-between; gap: 12px; padding: 8px 0; }
.preference-groups li + li { border-top: 1px solid var(--border); }
.preference-groups li span { color: var(--text-dim); white-space: nowrap; }
</style>
