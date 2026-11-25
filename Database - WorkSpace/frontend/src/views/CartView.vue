<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ShopRepository } from '../api/ShopRepository'
import { STORE_STATUS_LABELS } from '../models/Game'
import { shopErrorMessage, useShopStore } from '../stores/shopStore'
import StatusMessage from '../components/common/StatusMessage.vue'
import GameCover from '../components/game/GameCover.vue'
import ShopHeader from '../components/shop/ShopHeader.vue'
import ShopSignIn from '../components/shop/ShopSignIn.vue'
import '../assets/shop.css'

const repository = new ShopRepository()
const shop = useShopStore()
const route = useRoute()
const router = useRouter()
const cart = ref(null)
const unavailableGames = computed(() => cart.value?.games.some(({ game }) => !game.isPurchasable))
const loading = ref(false)
const busy = ref(false)
const error = ref('')
const notice = ref('')
const refresh = ref(0)
const selectedGame = computed(() =>
  typeof route.query.game === 'string' && /^[1-9]\d{0,17}$/.test(route.query.game)
    ? route.query.game
    : '',
)
const selectedName = ref('')
const money = new Intl.NumberFormat('zh-TW', {
  style: 'currency',
  currency: 'TWD',
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
})

watch(
  selectedGame,
  async (id, _, onCleanup) => {
    selectedName.value = ''
    if (!id) return
    const request = new AbortController()
    onCleanup(() => request.abort())
    try {
      const name = await repository.getGameName(id, request.signal)
      if (!request.signal.aborted) selectedName.value = name
    } catch {
      if (!request.signal.aborted) selectedName.value = ''
    }
  },
  { immediate: true },
)

watch(
  [() => shop.token, refresh],
  async ([token], _, onCleanup) => {
    cart.value = null
    error.value = ''
    loading.value = Boolean(token)
    if (!token) return
    const request = new AbortController()
    onCleanup(() => request.abort())
    try {
      const data = await shop.run((token) => repository.getCart(token, request.signal))
      if (!request.signal.aborted) cart.value = data
    } catch (failure) {
      if (request.signal.aborted) return
      if (failure.apiCode === 'cart_schema_update_required') {
        error.value = failure.apiMessage
      } else {
        const detail = failure.status ? `（HTTP ${failure.status}）` : '，請確認後端服務可連線'
        error.value = shopErrorMessage(failure, `無法載入購物車${detail}。`)
      }
    } finally {
      if (!request.signal.aborted) loading.value = false
    }
  },
  { immediate: true },
)

async function updateGame(id, method) {
  busy.value = true
  error.value = ''
  notice.value = ''
  try {
    cart.value = await shop.run((token) => repository.updateCart(token, id, method))
    if (method === 'PUT') {
      notice.value = '已加入購物車。'
      await router.replace({ name: 'cart' })
    }
  } catch (failure) {
    error.value = shopErrorMessage(failure, '無法更新購物車。')
  } finally {
    busy.value = false
  }
}

async function checkout() {
  busy.value = true
  error.value = ''
  notice.value = ''
  try {
    const order = await shop.run((token) => repository.checkout(token, cart.value))
    await router.push({ name: 'orders', query: { order: order.id } })
  } catch (failure) {
    if (failure.status === 409 || failure.status === 422) {
      try {
        cart.value = await shop.run((token) => repository.getCart(token))
      } catch {
        cart.value = null
      }
    }
    error.value = shopErrorMessage(failure, '無法完成結帳，請重新整理購物車與訂單紀錄。')
  } finally {
    busy.value = false
  }
}
</script>

<template>
  <div class="page">
    <ShopHeader title="購物車" />
    <div v-if="selectedGame" class="shop-panel pending-game">
      <p>{{ selectedName || `遊戲 #${selectedGame}` }}</p>
      <button
        v-if="shop.token"
        class="shop-button"
        type="button"
        :disabled="busy || loading"
        @click="updateGame(selectedGame, 'PUT')"
      >
        加入購物車
      </button>
      <RouterLink :to="{ name: 'cart' }">取消加入</RouterLink>
    </div>

    <ShopSignIn v-if="!shop.token" />
    <template v-else>
      <StatusMessage :loading="loading" :error="!cart ? error : ''" />
      <button v-if="!cart && error" class="shop-button" type="button" @click="refresh += 1">
        重新載入
      </button>
      <template v-if="cart">
        <ul v-if="cart.games.length" class="cart-games">
          <li v-for="{ game, price } in cart.games" :key="game.id" class="shop-panel cart-game">
            <RouterLink :to="{ name: 'game-detail', params: { id: game.id } }">
              <span class="cart-cover"
                ><GameCover :name="game.name" :src="game.headerImage"
              /></span>
              <span>{{ game.name }}</span>
            </RouterLink>
            <div class="shop-actions">
              <span v-if="!game.isPurchasable" class="shop-error">
                {{ STORE_STATUS_LABELS[game.storeStatus] }}
              </span>
              <span>{{ money.format(price) }}</span>
              <button
                class="shop-button"
                type="button"
                :aria-label="`移除 ${game.name}`"
                :disabled="busy"
                @click="updateGame(game.id, 'DELETE')"
              >
                移除
              </button>
            </div>
          </li>
        </ul>
        <StatusMessage v-else empty empty-text="購物車目前沒有遊戲" />
        <dl class="cart-total">
          <dt>錢包餘額</dt>
          <dd>{{ money.format(cart.wallet) }}</dd>
          <dt>合計</dt>
          <dd>{{ money.format(cart.total) }}</dd>
        </dl>
        <p v-if="unavailableGames" class="shop-error">請先移除目前無法購買的遊戲，再結帳。</p>
        <div class="shop-actions">
          <RouterLink :to="{ name: 'games' }">瀏覽遊戲</RouterLink>
          <button
            v-if="cart.games.length"
            class="shop-button"
            type="button"
            :disabled="busy || unavailableGames"
            @click="checkout"
          >
            使用錢包結帳
          </button>
        </div>
      </template>
      <p v-if="cart && error" class="shop-error" role="alert">{{ error }}</p>
      <p v-if="notice" role="status">{{ notice }}</p>
    </template>
  </div>
</template>

<style scoped>
.pending-game,
.cart-game,
.cart-game a {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  gap: 12px;
}

.pending-game {
  margin-bottom: 16px;
}

.pending-game p {
  margin: 0 auto 0 0;
}

.cart-games {
  display: grid;
  gap: 8px;
  padding: 0;
  list-style: none;
}

.cart-game {
  justify-content: space-between;
}

.cart-cover {
  width: 104px;
  aspect-ratio: 16 / 9;
  overflow: hidden;
}

.cart-total {
  display: grid;
  grid-template-columns: auto auto;
  justify-content: end;
  gap: 6px 16px;
  text-align: right;
}

.cart-total dd {
  margin: 0;
  color: var(--text-bright);
}
</style>
