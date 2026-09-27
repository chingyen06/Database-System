<script setup>
import { ref, onMounted } from 'vue'

const status = ref('尚未連線')
const message = ref('')
const loading = ref(true)
const error = ref('')

async function checkBackend() {
  loading.value = true
  error.value = ''

  try {
    const response = await fetch('http://127.0.0.1:8000/api/health')

    if (!response.ok) {
      throw new Error(`HTTP Error: ${response.status}`)
    }

    const data = await response.json()

    status.value = data.status
    message.value = data.message
  } catch (err) {
    error.value = err.message
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  checkBackend()
})
</script>

<template>
  <main>
    <h1>Forge</h1>

    <h2>Backend Connection Test</h2>

    <p v-if="loading">
      正在連線到 Laravel...
    </p>

    <div v-else-if="error">
      <p>❌ 連線失敗</p>
      <p>{{ error }}</p>
    </div>

    <div v-else>
      <p>✅ Laravel API 連線成功</p>
      <p>Status: {{ status }}</p>
      <p>Message: {{ message }}</p>
    </div>
  </main>
</template>