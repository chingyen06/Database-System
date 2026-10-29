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
        loading.valse = false
    }
})
</script>

<template>
    <main class="games-page">
        <hi>遊戲列表</hi>

        <p v-if="loading">正在載入遊戲資料...</p>
        <p v-else-if="error">{{ error }}</p>
        <p v-else-if="games.length==0">目前沒有遊戲資料</p>

        <div v-else class="games-grid">
            <article
                v-for="game in games"
                :key="game.id"
                class="game-card"    
            >
                <h2>{{ game.name }}</h2>
                <p>{{ game.description || 'None' }}</p>
                <p>價格 : NT$ {{ game.price }}</p>
                <p v-if="game.category">分類 : {{ game.category.name }}</p>
                <p v-if="game.tags?.length">標籤 : {{ game.tags.map(tag => tag.name).join('、') }}</p>
            </article>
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
    padding: 20px;
    border: 1px solid #ddd;
    border-radius: 8px;
}

.game-card h2{
     margin-top: 0;
}

.game-card p{
    overflow-wrap: anywhere;
}
</style>