<script setup>
import { computed, ref, watch } from 'vue'
import { ShopRepository } from '../../api/ShopRepository'
import { useShopStore } from '../../stores/shopStore'
import StatusMessage from '../common/StatusMessage.vue'
import GameCard from '../game/GameCard.vue'
import ShopSignIn from './ShopSignIn.vue'
import '../../assets/shop.css'

const props = defineProps({ standalone: Boolean, friends: Boolean })
const title = computed(() => (props.friends ? '好友間熱門' : '為您推薦'))
const repository = new ShopRepository()
const shop = useShopStore()
const recommendations = ref([])
const loading = ref(false)
const error = ref('')
const refresh = ref(0)

watch(
  [() => shop.token, () => props.friends, refresh],
  async ([token, friends], _, onCleanup) => {
    recommendations.value = []
    loading.value = Boolean(token)
    error.value = ''
    if (!token) return

    const request = new AbortController()
    onCleanup(() => request.abort())
    try {
      const results = await shop.run((token) =>
        repository.getRecommendations(token, friends, request.signal),
      )
      if (!request.signal.aborted) recommendations.value = results
    } catch {
      if (!request.signal.aborted) error.value = '無法載入推薦遊戲。'
    } finally {
      if (!request.signal.aborted) loading.value = false
    }
  },
  { immediate: true },
)
</script>

<template>
  <section :class="{ page: standalone }">
    <component :is="standalone ? 'h1' : 'h2'" class="section-title">{{ title }}</component>
    <ShopSignIn v-if="!shop.token && standalone" />
    <p v-else-if="!shop.token" class="guest">
      <RouterLink :to="{ name: 'recommendations' }">登入玩家帳號</RouterLink>後即可查看推薦。
    </p>
    <template v-else>
      <StatusMessage
        :loading="loading"
        :error="error"
        :empty="!recommendations.length"
        :empty-text="friends ? '目前沒有好友收藏的上架遊戲' : '目前沒有符合庫藏偏好的推薦遊戲'"
      />
      <button v-if="error" type="button" class="shop-button" @click="refresh += 1">重新載入</button>
      <div v-if="recommendations.length" class="recommendation-grid">
        <article v-for="{ game, friendCount } in recommendations" :key="game.id">
          <GameCard :game="game" />
          <RouterLink class="game-name" :to="{ name: 'game-detail', params: { id: game.id } }">
            {{ game.name }}
          </RouterLink>
          <p v-if="friends" class="friend-count">{{ friendCount }} 位好友已收藏</p>
        </article>
      </div>
    </template>
  </section>
</template>

<style scoped>
.guest { color: var(--text-dim); }
.recommendation-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(min(100%, 210px), 1fr));
  gap: 16px;
}
.game-name { display: block; margin-top: 6px; }
.friend-count { margin: 4px 0 0; color: var(--text-dim); }
</style>
