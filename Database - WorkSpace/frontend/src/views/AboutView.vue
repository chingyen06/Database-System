<script setup>
import { onMounted, ref } from 'vue'
import { api } from '../api/ApiClient'
import logo from '../assets/forge-logo.png'
import StatusMessage from '../components/common/StatusMessage.vue'
import '../assets/shop.css'

const about = ref(null)
const loading = ref(true)
const error = ref('')

async function loadAbout() {
  loading.value = true
  error.value = ''
  try {
    const response = await api.get('/api/about')
    about.value = response.data
  } catch {
    error.value = '暫時無法載入專案介紹。'
  } finally {
    loading.value = false
  }
}

onMounted(loadAbout)
</script>

<template>
  <div class="page about-page">
    <StatusMessage :loading="loading" :error="error" />
    <button v-if="error" type="button" class="shop-button retry" @click="loadAbout">重新載入</button>

    <template v-if="about">
      <header class="intro">
        <div>
          <h1>{{ about.title }}</h1>
          <p class="course">{{ about.course }}</p>
          <p class="description">{{ about.description }}</p>
          <a
            v-if="about.presentation_url"
            class="shop-button presentation-link"
            :href="about.presentation_url"
            target="_blank"
            rel="noopener noreferrer"
          >查看專案簡報</a>
        </div>
        <img :src="logo" alt="" width="84" height="84" />
      </header>

      <div class="about-details">
        <section class="shop-panel">
          <h2 class="section-title">平台功能</h2>
          <dl class="features">
            <div v-for="feature in about.features" :key="feature.role">
              <dt>{{ feature.role }}</dt>
              <dd>{{ feature.description }}</dd>
            </div>
          </dl>
          <h3>使用技術</h3>
          <p class="technologies">{{ about.technologies.join(' · ') }}</p>
        </section>

        <section class="shop-panel">
          <h2 class="section-title">團隊成員</h2>
          <ul class="members">
            <li v-for="member in about.members" :key="member.student_id">
              <span class="student-id">{{ member.student_id }}</span>
              <span class="member-name">{{ member.name }}</span>
            </li>
          </ul>
        </section>
      </div>
    </template>
  </div>
</template>

<style scoped>
.about-page { max-width: 1000px; padding-top: 24px; }
.intro {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
  padding: clamp(20px, 4vw, 36px);
  border: 1px solid var(--border);
  background: linear-gradient(120deg, #213d54, var(--bg-panel) 75%);
}
.intro h1 { font-size: clamp(24px, 4vw, 36px); line-height: 1.2; font-weight: 600; }
.intro img {
  flex: none;
  width: clamp(44px, 10vw, 84px);
  height: auto;
  filter: invert(1);
  mix-blend-mode: screen;
}
.course { color: var(--accent); }
.description { max-width: 66ch; line-height: 1.7; }
.course, .description { margin: 12px 0 0; font-size: 14px; }
.presentation-link { display: inline-block; margin-top: 16px; }

.about-details {
  display: grid;
  grid-template-columns: minmax(0, 3fr) minmax(0, 2fr);
  gap: 16px;
  margin-top: 16px;
}
.about-details section { padding: 22px; }
.features { display: grid; gap: 12px; margin: 0 0 18px; }
.features dt { font-weight: 600; color: var(--text-bright); }
.features dd { margin: 2px 0 0; }
.features, .technologies, .members { font-size: 14px; }
.technologies { margin: 4px 0 0; color: var(--text-dim); }
.members { margin: 0; padding: 0; list-style: none; }
.members li { display: flex; gap: 16px; padding: 10px 0; }
.members li + li { border-top: 1px solid var(--border); }
.student-id { font-variant-numeric: tabular-nums; color: var(--text-dim); }
.member-name { color: var(--text-bright); }
.retry { margin-top: 12px; }

@media (max-width: 660px) {
  .about-details { grid-template-columns: 1fr; }
  .intro { align-items: flex-start; gap: 12px; }
}
</style>
