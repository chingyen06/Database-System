<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { ShopRepository } from '../api/ShopRepository'
import { shopErrorMessage, useShopStore } from '../stores/shopStore'
import StatusMessage from '../components/common/StatusMessage.vue'
import ShopHeader from '../components/shop/ShopHeader.vue'
import ShopSignIn from '../components/shop/ShopSignIn.vue'
import '../assets/shop.css'

const repository = new ShopRepository()
const shop = useShopStore()
const route = useRoute()
const orders = ref([])
const pagination = ref(null)
const loading = ref(false)
const error = ref('')
const refresh = ref(0)
const dateFormat = new Intl.DateTimeFormat('zh-TW', { dateStyle: 'medium', timeStyle: 'short' })
const page = computed(() => {
  const value = typeof route.query.page === 'string' ? Number(route.query.page) : 1
  return Number.isSafeInteger(value) && value > 0 ? value : 1
})

watch(
  [() => shop.token, page, refresh],
  async ([token, pageNumber], _, onCleanup) => {
    orders.value = []
    pagination.value = null
    error.value = ''
    if (!token) return
    const request = new AbortController()
    onCleanup(() => request.abort())
    loading.value = true
    try {
      const response = await shop.run((token) =>
        repository.getOrders(token, pageNumber, request.signal),
      )
      if (!request.signal.aborted) {
        orders.value = response.data
        pagination.value = response.meta
      }
    } catch (failure) {
      if (!request.signal.aborted) error.value = shopErrorMessage(failure, '無法載入訂單紀錄。')
    } finally {
      if (!request.signal.aborted) loading.value = false
    }
  },
  { immediate: true },
)
</script>

<template>
  <div class="page">
    <ShopHeader title="訂單紀錄" />
    <ShopSignIn v-if="!shop.token" />
    <template v-else>
      <StatusMessage
        :loading="loading"
        :error="error"
        :empty="!orders.length"
        empty-text="這一頁沒有訂單"
      />
      <button v-if="error" class="shop-button" type="button" @click="refresh += 1">重新載入</button>
      <article
        v-for="order in orders"
        :key="order.id"
        class="shop-panel order"
        :class="{ 'latest-order': String(order.id) === route.query.order }"
      >
        <header>
          <h2>訂單 #{{ order.id }}</h2>
          <time :datetime="order.datetime">{{ dateFormat.format(new Date(order.datetime)) }}</time>
        </header>
        <ol>
          <li v-for="item in order.items" :key="item.id">
            <RouterLink :to="{ name: 'game-detail', params: { id: item.game_id } }">
              {{ item.name }}
            </RouterLink>
          </li>
        </ol>
      </article>
      <nav v-if="pagination?.last_page > 1" class="shop-pagination" aria-label="訂單分頁">
        <RouterLink
          v-if="page > 1"
          :to="{ name: 'orders', query: { page: Math.min(page - 1, pagination.last_page) } }"
        >
          上一頁
        </RouterLink>
        <span v-if="page <= pagination.last_page"
          >第 {{ page }} / {{ pagination.last_page }} 頁</span
        >
        <RouterLink
          v-if="page < pagination.last_page"
          :to="{ name: 'orders', query: { page: page + 1 } }"
        >
          下一頁
        </RouterLink>
      </nav>
    </template>
  </div>
</template>

<style scoped>
.order {
  margin-bottom: 12px;
}

.latest-order {
  border-color: var(--accent);
}

.order header {
  display: flex;
  flex-wrap: wrap;
  align-items: center;
  justify-content: space-between;
  gap: 8px;
}

.order h2 {
  font-size: 16px;
}

.order time {
  color: var(--text-dim);
}

.order ol {
  margin-bottom: 0;
}
</style>
