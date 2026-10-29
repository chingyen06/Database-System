import { api } from './client'

export async function getGames(){
    const response = await api.get('/api/games')
    return response.data
}

export async function getGame(id){
    const response = await api.get(`/api/games/${id}`)
    return response.data
}