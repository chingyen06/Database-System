<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  management: { type: Object, required: true },
  busy: Boolean,
})
const emit = defineEmits(['transfer', 'reload', 'close'])
const managerId = ref(null)
const candidates = computed(() =>
  props.management.members.filter((member) => member.user_id !== props.management.manager.user_id),
)

watch(() => props.management, () => { managerId.value = null })
</script>

<template>
  <section class="shop-panel" :aria-busy="busy">
    <header class="shop-heading">
      <h2>主管交接</h2>
      <div class="shop-actions">
        <button class="shop-button" type="button" :disabled="busy" @click="emit('reload')">重新載入成員</button>
        <button class="shop-button" type="button" :disabled="busy" @click="emit('close')">返回遊戲列表</button>
      </div>
    </header>

    <p>現任主管 <strong>{{ management.manager.name }}</strong> #{{ management.manager.user_id }}</p>
    <h3>商家成員</h3>
    <ul class="member-list">
      <li v-for="member in management.members" :key="member.user_id">
        {{ member.name }} #{{ member.user_id }}
        <span v-if="member.user_id === management.manager.user_id">· 現任主管</span>
      </li>
    </ul>

    <p v-if="!management.can_transfer">只有現任主管可以交接。</p>
    <p v-else-if="!candidates.length">目前沒有其他成員可接任主管。</p>
    <form v-else class="transfer-form" @submit.prevent="emit('transfer', managerId)">
      <label>接任成員
        <select v-model="managerId" :disabled="busy" required>
          <option :value="null" disabled>請選擇成員</option>
          <option v-for="member in candidates" :key="member.user_id" :value="member.user_id">
            {{ member.name }} #{{ member.user_id }}
          </option>
        </select>
      </label>
      <p>交接完成後，由接任者管理下一次交接。</p>
      <button class="shop-button" type="submit" :disabled="busy || managerId == null">確認交接</button>
    </form>
  </section>
</template>

<style scoped>
.member-list { margin: 8px 0 16px; padding-left: 20px; }
.member-list li + li { margin-top: 6px; }
.transfer-form label { display: grid; gap: 6px; max-width: 420px; }
.transfer-form select { padding: 8px; border: 1px solid var(--border); background: var(--bg); color: var(--text-bright); font: inherit; }
</style>
