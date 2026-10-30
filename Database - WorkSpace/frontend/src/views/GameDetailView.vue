<script setup>
const props = defineProps({
    id:{
        type: String,
        required: true,
    },
})
</script>

<template>
    <main class="game-detail">
        <h1>遊戲詳細資料</h1>
        <p>目前遊戲 ID : {{ props.id }}</p>

        <RouterLink to="/games">
            <- 返回遊戲列表
        </RouterLink>
    </main>
</template>