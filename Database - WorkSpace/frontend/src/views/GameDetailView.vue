<script setup>
import { computed, ref, watch } from 'vue'
import { useGameStore } from '../stores/gameStore'
import GameCover from '../components/game/GameCover.vue'
import TagChips from '../components/game/TagChips.vue'
import StatusMessage from '../components/common/StatusMessage.vue'

const props = defineProps({
  id: { type: String, required: true },
})

const store = useGameStore()

const selectedPlatform = ref('')

const groups = computed(() => store.current?.requirementGroups ?? [])
const activeGroup = computed(
  () => groups.value.find((group) => group.platform === selectedPlatform.value) ?? groups.value[0],
)

watch(() => props.id, (id) => store.fetchGame(id), { immediate: true })
watch(
  () => store.current,
  () => {
    selectedPlatform.value = groups.value[0]?.platform ?? ''
  },
)
</script>

<template>
  <div class="page">
    <nav class="breadcrumb">
      <RouterLink to="/">首頁</RouterLink>
      <span>&gt;</span>
      <RouterLink to="/games">遊戲列表</RouterLink>
      <template v-if="store.current">
        <span>&gt;</span>
        <span>{{ store.current.name }}</span>
      </template>
    </nav>

    <StatusMessage :loading="store.loading" :error="store.error" />

    <template v-if="!store.loading && !store.error && store.current">
      <h1>{{ store.current.name }}</h1>

      <div class="top">
        <div class="cover"><GameCover :name="store.current.name" /></div>

        <aside class="summary">
          <div class="header-img"><GameCover :name="store.current.name" /></div>
          <p class="snippet">{{ store.current.shortDescription(150) }}</p>

          <dl class="details">
            <dt>價格：</dt><dd>{{ store.current.priceText }}</dd>
            <dt>發行日期：</dt><dd>{{ store.current.publishDateText }}</dd>
            <dt>最後更新：</dt><dd>{{ store.current.lastUpdateText }}</dd>
            <dt>分類：</dt><dd>{{ store.current.categoryName || '—' }}</dd>
            <dt>版本：</dt><dd>{{ store.current.version || '—' }}</dd>
            <dt>年齡分級：</dt><dd>{{ store.current.ageRate || '—' }}</dd>
            <dt>銷售量：</dt><dd>{{ store.current.sellNum.toLocaleString() }}</dd>
            <template v-if="store.current.platforms.length">
              <dt>支援平台：</dt><dd>{{ store.current.platformNames.join('、') }}</dd>
            </template>
          </dl>

          <div v-if="store.current.tagNames.length" class="tags">
            <div class="tags-label">此遊戲的標籤：</div>
            <TagChips :tags="store.current.tagNames" />
          </div>
        </aside>
      </div>

      <div class="body">
        <div class="main">
          <section class="block">
            <h2 class="section-title ruled">關於此遊戲</h2>
            <p class="about">{{ store.current.description || '暫無遊戲介紹' }}</p>
          </section>

          <section v-if="groups.length" class="block">
            <h2 class="section-title ruled">系統需求</h2>
            <div class="tabs">
              <button
                v-for="group in groups"
                :key="group.platform"
                class="tab"
                :class="{ active: group.platform === activeGroup.platform }"
                @click="selectedPlatform = group.platform"
              >
                {{ group.platform }}
              </button>
            </div>
            <div class="req-grid">
              <div v-for="[label, req] in [['最低配備', activeGroup.minimum], ['建議配備', activeGroup.recommended]]" :key="label" class="req">
                <strong>{{ label }}:</strong>
                <ul v-if="req">
                  <li v-for="[name, value] in req.rows" :key="name">
                    <strong>{{ name }}:</strong> {{ value }}
                  </li>
                </ul>
                <p v-else class="req-empty">未提供</p>
              </div>
            </div>
          </section>
        </div>

        <aside v-if="store.current.languages.length" class="side">
          <div class="panel">
            <div class="panel-title">支援語言：</div>
            <ul class="lang-list">
              <li v-for="lang in store.current.languageNames" :key="lang">{{ lang }}</li>
            </ul>
          </div>
        </aside>
      </div>
    </template>
  </div>
</template>

<style scoped>
.breadcrumb {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  font-size: 12px;
  color: #56707f;
}

.breadcrumb a {
  color: #56707f;
}

.breadcrumb a:hover {
  color: var(--text-bright);
}

h1 {
  font-size: 26px;
  line-height: 32px;
  margin-bottom: 14px;
}

.top {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 375px;
  gap: 16px;
  margin-bottom: 28px;
  align-items: start;
}

.cover {
  aspect-ratio: 824 / 464;
  background: rgba(0, 0, 0, 0.2);
}

.summary {
  min-width: 0;
}

.header-img {
  aspect-ratio: 460 / 215;
}

.snippet {
  margin: 10px 0 14px;
  font-size: 13px;
  line-height: 1.4;
  overflow-wrap: anywhere;
}

.details {
  margin: 0 0 10px;
  display: grid;
  grid-template-columns: 94px minmax(0, 1fr);
  row-gap: 6px;
  font-size: 12px;
}

.details dt {
  color: #798a95;
  font-size: 11px;
  line-height: 18px;
}

.details dd {
  margin: 0;
  color: var(--text-dim);
  line-height: 18px;
  overflow-wrap: anywhere;
}

.tags-label {
  margin-bottom: 6px;
  font-size: 12px;
  color: #556772;
}

.body {
  display: grid;
  grid-template-columns: minmax(0, 1fr) 375px;
  gap: 16px;
  align-items: start;
}

.main {
  min-width: 0;
}

.block {
  margin-bottom: 28px;
}

.panel {
  padding: 10px 12px;
  background: rgba(0, 0, 0, 0.2);
}

.panel-title {
  margin-bottom: 6px;
  font-size: 12px;
  color: #798a95;
}

.lang-list {
  margin: 0;
  padding: 0;
  list-style: none;
}

.lang-list li {
  padding: 3px 0;
  font-size: 12px;
  border-top: 1px solid rgba(255, 255, 255, 0.06);
}

.lang-list li:first-child {
  border-top: 0;
}

.about {
  margin: 0;
  font-size: 14px;
  line-height: 1.5;
  white-space: pre-line;
  overflow-wrap: anywhere;
}

.req-grid {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 16px;
}

.tabs {
  display: flex;
  gap: 2px;
  margin-bottom: 12px;
}

.tab {
  padding: 0 14px;
  line-height: 28px;
  border: 0;
  background: rgba(255, 255, 255, 0.08);
  color: var(--text-dim);
  font-size: 12px;
  cursor: pointer;
}

.tab:hover {
  color: var(--text-bright);
}

.tab.active {
  background: rgba(103, 193, 245, 0.25);
  color: var(--text-bright);
}

.req-empty {
  margin: 4px 0 0;
  font-size: 12px;
  color: #acb2b8;
}

.req strong {
  font-weight: normal;
  color: #bcc6cd;
}

.req ul {
  margin: 4px 0 0;
  padding: 0;
  list-style: none;
}

.req li {
  line-height: 18px;
  font-size: 12px;
  color: #acb2b8;
}

@media (max-width: 1000px) {
  .top,
  .body {
    grid-template-columns: minmax(0, 1fr);
  }
}
</style>
