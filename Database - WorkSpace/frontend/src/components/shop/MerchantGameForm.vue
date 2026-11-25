<script setup>
import { reactive } from 'vue'

const props = defineProps({
  game: { type: Object, default: null },
  categories: { type: Array, required: true },
  tags: { type: Array, required: true },
  busy: { type: Boolean, required: true },
})
const emit = defineEmits(['save', 'cancel'])

function localDateTime(value) {
  const date = value ? new Date(value) : new Date()
  return new Date(date.getTime() - date.getTimezoneOffset() * 60_000).toISOString().slice(0, 19)
}

let nextRequirementKey = 0
const fields = [
  ['os', '作業系統'],
  ['cpu', '處理器'],
  ['ram', '記憶體'],
  ['gpu', '顯示卡'],
  ['storage', '儲存空間'],
]

const form = reactive({
  name: props.game?.name ?? '',
  category_id: props.game?.category?.id ?? '',
  description: props.game?.description ?? '',
  publish_at: localDateTime(props.game?.publishAt),
  version: props.game?.version ?? '',
  price: props.game?.price ?? '',
  age_rate: props.game?.ageRate ?? '',
  is_listed: props.game?.storeStatus !== 'unlisted',
  cover_url: props.game?.headerImage ?? '',
  tag_ids: props.game?.tags.map(({ id }) => id) ?? [],
  languages: props.game?.languages.join(', ') ?? '',
  platforms: props.game?.platforms.join(', ') ?? '',
  requirements: props.game?.requirements.map((row) => ({ ...row, key: nextRequirementKey++ })) ?? [],
})

function addRequirement() {
  form.requirements.push({
    key: nextRequirementKey++,
    type: 'minimum',
    os: '',
    cpu: '',
    ram: '',
    gpu: '',
    storage: '',
  })
}

function commaList(value) {
  return [...new Set(value.split(/[,，]/).map((entry) => entry.trim()).filter(Boolean))]
}

function submit() {
  emit('save', {
    ...form,
    publish_at: new Date(form.publish_at).toISOString(),
    cover_url: form.cover_url || null,
    languages: commaList(form.languages),
    platforms: commaList(form.platforms),
    requirements: form.requirements.map(({ type, os, cpu, ram, gpu, storage, others }) => ({
      type, os, cpu, ram, gpu, storage, others,
    })),
  })
}
</script>

<template>
  <form class="shop-sign-in game-editor" @submit.prevent="submit">
    <h2>{{ game ? '編輯遊戲' : '新增遊戲' }}</h2>
    <div class="fields">
      <label>遊戲名稱<input v-model.trim="form.name" required maxlength="255" /></label>
      <label>
        分類
        <select v-model="form.category_id" required>
          <option disabled value="">請選擇分類</option>
          <option v-for="category in categories" :key="category.id" :value="category.id">
            {{ category.name }}
          </option>
        </select>
      </label>
      <label>
        發行時間
        <input v-model="form.publish_at" type="datetime-local" step="1" required />
      </label>
      <label>
        價格（NT$）
        <input v-model="form.price" type="number" min="0" max="9999999999.99" step="0.01" required />
      </label>
      <label>版本<input v-model.trim="form.version" required maxlength="50" /></label>
      <label>年齡分級<input v-model.trim="form.age_rate" required maxlength="20" /></label>
    </div>
    <label>遊戲介紹<textarea v-model.trim="form.description" rows="4" maxlength="20000" /></label>
    <label>封面網址<input v-model.trim="form.cover_url" type="url" maxlength="2048" /></label>
    <div class="fields">
      <label>
        支援語言
        <input v-model="form.languages" placeholder="English, Traditional_Chinese" />
      </label>
      <label>
        支援平台
        <input v-model="form.platforms" placeholder="windows, macOS, linux" />
      </label>
    </div>
    <p class="field-note">語言與平台可輸入多項，請用逗號分隔。</p>
    <label v-if="tags.length">
      標籤
      <select v-model="form.tag_ids" multiple size="5">
        <option v-for="tag in tags" :key="tag.id" :value="tag.id">{{ tag.name }}</option>
      </select>
    </label>

    <fieldset v-for="(row, index) in form.requirements" :key="row.key">
      <legend>系統配備 {{ index + 1 }}</legend>
      <div class="fields">
        <label>
          配備等級
          <select v-model="row.type">
            <option value="minimum">最低配備</option>
            <option value="recommended">建議配備</option>
          </select>
        </label>
        <label v-for="[field, label] in fields" :key="field">
          {{ label }}<input v-model.trim="row[field]" required maxlength="255" />
        </label>
      </div>
      <button class="shop-button" type="button" :disabled="busy" @click="form.requirements.splice(index, 1)">
        移除這筆配備
      </button>
    </fieldset>
    <button class="shop-button" type="button" :disabled="busy || form.requirements.length >= 20" @click="addRequirement">
      新增系統配備
    </button>

    <label class="listing">
      <input v-model="form.is_listed" type="checkbox" />
      開放上架
    </label>
    <p class="field-note">開放上架且到達發行時間後，玩家才可購買。</p>
    <div class="shop-actions">
      <button class="shop-button" type="button" :disabled="busy" @click="emit('cancel')">取消</button>
      <button class="shop-button" type="submit" :disabled="busy">儲存遊戲</button>
    </div>
  </form>
</template>

<style scoped>
.game-editor {
  max-width: 820px;
}

.game-editor h2 {
  margin-bottom: 16px;
}

.fields {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr));
  gap: 0 14px;
}

select,
textarea {
  min-width: 0;
  padding: 8px;
  border: 1px solid var(--border);
  border-radius: 3px;
  background: var(--bg);
  color: var(--text-bright);
  font: inherit;
}

fieldset {
  margin: 0 0 14px;
  padding: 12px;
  border: 1px solid var(--border);
}

.game-editor .listing {
  display: flex;
  align-items: center;
  margin: 14px 0 0;
}

.field-note {
  margin-bottom: 14px;
  color: var(--text-dim);
}
</style>
