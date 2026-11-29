<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AboutController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json(['data' => [
            'title' => 'Forge 數位遊戲發行與商城平台',
            'course' => '國立臺北科技大學「資料庫系統」課程專題',
            'presentation_url' => 'https://www.canva.com/design/DAHZ7m8we-s/UCwd-Tq2_54Wka3b3HwM9A/edit',
            'description' => 'Forge 把遊戲發行、購買和庫藏管理串在同一個平台。我們依 EER 圖設計玩家、商家、遊戲和訂單的資料關聯。玩家結帳後，系統會從錢包扣款、建立訂單，並把遊戲加入庫藏。',
            'features' => [
                ['role' => '玩家', 'description' => '瀏覽與購買遊戲、管理庫藏、加入好友並發表評論。'],
                ['role' => '商家', 'description' => '管理遊戲發行資訊、上下架狀態、圖片與影片。'],
                ['role' => '管理員', 'description' => '處理客服檢舉並查閱操作紀錄。'],
            ],
            'technologies' => ['Vue 3', 'Laravel 13', 'PostgreSQL 18', 'Docker Compose'],
            'members' => [
                ['student_id' => '113820016', 'name' => '林稚蓁'],
                ['student_id' => '113820019', 'name' => '張宏愷'],
                ['student_id' => '113820024', 'name' => '蘇珊'],
                ['student_id' => '113820032', 'name' => '曾靖諺'],
                ['student_id' => '113820033', 'name' => '謝奕宏'],
            ],
        ]]);
    }
}
