<script setup>
import { ref } from 'vue'
import { shopErrorMessage, useShopStore } from '../../stores/shopStore'

defineProps({ title: { type: String, required: true } })
const shop = useShopStore()
const error = ref('')
const signingOut = ref(false)

async function signOut() {
  signingOut.value = true
  try {
    await shop.signOut()
  } catch (failure) {
    error.value = shopErrorMessage(failure, '連線中斷，已清除這個分頁的登入狀態。')
  } finally {
    signingOut.value = false
  }
}
</script>

<template>
  <header class="shop-heading">
    <h1>{{ title }}</h1>
    <nav aria-label="交易導覽">
      <RouterLink :to="{ name: 'cart' }">購物車</RouterLink>
      <RouterLink :to="{ name: 'orders' }">訂單紀錄</RouterLink>
      <button
        v-if="shop.token"
        class="shop-button"
        type="button"
        :disabled="signingOut"
        @click="signOut"
      >
        登出
      </button>
    </nav>
  </header>
  <p v-if="error" class="shop-error" role="alert">{{ error }}</p>
</template>
