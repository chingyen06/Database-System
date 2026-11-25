<script setup>
import { reactive, ref } from 'vue'
import { ShopRepository } from '../api/ShopRepository'
import { shopErrorMessage } from '../stores/shopStore'
import '../assets/shop.css'

const repository = new ShopRepository()
const form = reactive({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
})
const error = ref('')
const submitting = ref(false)
const registered = ref(false)

async function submit() {
  if (submitting.value) return

  error.value = ''
  if (form.password !== form.password_confirmation) {
    error.value = '兩次輸入密碼不一致'
    return
  }

  submitting.value = true
  try {
    await repository.register(form)
    form.password = ''
    form.password_confirmation = ''
    registered.value = true
  } catch (failure) {
    error.value = shopErrorMessage(failure, '暫時無法註冊，請稍後再試。')
  } finally {
    submitting.value = false
  }
}
</script>

<template>
  <div class="page">
    <header class="shop-heading">
      <h1>玩家註冊</h1>
    </header>

    <div v-if="registered" class="shop-sign-in">
      <p role="status">註冊成功，請使用新帳號登入。</p>
      <RouterLink :to="{ name: 'cart' }">前往玩家登入</RouterLink>
    </div>

    <form v-else class="shop-sign-in" @submit.prevent="submit">
      <label>
        玩家名稱
        <input v-model.trim="form.name" name="name" autocomplete="nickname" required maxlength="255" />
      </label>
      <label>
        電子郵件
        <input
          v-model.trim="form.email"
          name="email"
          type="email"
          autocomplete="email"
          required
          maxlength="255"
        />
      </label>
      <label>
        密碼
        <input
          v-model="form.password"
          name="password"
          type="password"
          autocomplete="new-password"
          required
          minlength="8"
          maxlength="72"
          aria-describedby="registration-password-help"
        />
        <small id="registration-password-help">至少 8 字，最多 72 位元組。</small>
      </label>
      <label>
        確認密碼
        <input
          v-model="form.password_confirmation"
          name="password_confirmation"
          type="password"
          autocomplete="new-password"
          required
          maxlength="72"
        />
      </label>
      <p v-if="error" class="shop-error" role="alert">{{ error }}</p>
      <div class="shop-actions">
        <RouterLink :to="{ name: 'cart' }">已有帳號，前往登入</RouterLink>
        <button class="shop-button" type="submit" :disabled="submitting">
          {{ submitting ? '註冊中…' : '註冊' }}
        </button>
      </div>
    </form>
  </div>
</template>
