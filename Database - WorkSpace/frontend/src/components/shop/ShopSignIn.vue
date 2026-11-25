<script setup>
import { ref } from 'vue'
import { shopErrorMessage, useShopStore } from '../../stores/shopStore'

const shop = useShopStore()
const email = ref('')
const password = ref('')
const error = ref('')
const loading = ref(false)

async function submit() {
  if (loading.value) return
  loading.value = true
  error.value = ''
  try {
    await shop.signIn({ email: email.value, password: password.value })
  } catch (failure) {
    error.value = shopErrorMessage(failure, '無法登入，請稍後再試。')
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <form class="shop-sign-in" @submit.prevent="submit">
    <h2 class="section-title">玩家登入</h2>
    <label>
      電子郵件
      <input v-model.trim="email" type="email" autocomplete="username" required maxlength="255" />
    </label>
    <label>
      密碼
      <input
        v-model="password"
        type="password"
        autocomplete="current-password"
        required
        maxlength="255"
      />
    </label>
    <p v-if="error" class="shop-error" role="alert">{{ error }}</p>
    <button class="shop-button" type="submit" :disabled="loading">
      {{ loading ? '登入中…' : '登入' }}
    </button>
    <RouterLink class="register-link" :to="{ name: 'register' }">註冊玩家帳號</RouterLink>
  </form>
</template>

<style scoped>
.register-link {
  margin-left: 12px;
}
</style>
