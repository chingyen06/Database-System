<script setup>
import { onMounted, ref } from 'vue'
import { getGames } from '../api/games'

const games = ref([])
const loading = ref(true)
const error = ref('')

onMounted(async () => {
    try{
        games.value = await getGames()
    }catch(err){
        error.value = `取得遊戲列表失敗 : ${err.message}`
    }finally{
        loading.value = false
    }
})
</script>

<template>
    <main class="games-page">
        <h1>遊戲列表</h1>

        <p v-if="loading">正在載入遊戲資料...</p>
        <p v-else-if="error">{{ error }}</p>
        <p v-else-if="games.length==0">目前沒有遊戲資料</p>

        <div v-else class="games-grid">
            <RouterLink
                v-for="game in games"
                :key="game_id"
                :to="{ name: 'game-detail', params: {id:game.id} }"
                class="game-card"
            >
                <h2>{{ game.name }}</h2>
                <p>{{ game.description || '暫無遊戲介紹' }}</p>
                <p>價格 : NT$ {{ game.price }}</p>

                <p v-if="game.category">
                    分類 : {{ game.category.name }}
                </p>

                <p v-if="game.tags?.length">
                    標籤 : {{ game.tags.map(tag => tag.name).join('、') }}
                </p>
                <span class="'detail-link'">查看遊戲詳情 -></span>
            </RouterLink>
        </div>
    </main>
</template>

<style scoped>
.games-page {
    max-width: 1100px;
    margin: 0 auto;
    padding:24px;
}

.games-grid{
    display:grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
}

.game-card{
    display: block;
    padding:20px;
    border: 1px solid #ddd;
    border-radius: 8px;
    color: inherit;
    text-decoration: none;
    transition:
        transition 0.2s ease,
        box-shadow 0.2s ease;
}

.game-card:hover{
    transform: translateY(-4px);
    box-shadow: 0 4px 12px rgba(0, 0, 0.12);
}

.game-card h2{
     margin-top: 0;
}

.game-card p{
    overflow-wrap: anywhere;
}

.detail-link{
    display: inline-block;
    margin-top: 12px;
    color: #8b5e3c;
    font-weight: bold;
}
</style>