<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cart_game', function (Blueprint $table) {
            $table->unsignedBigInteger('cart_id');

            $table->foreign('cart_id')
                ->references('player_id')
                ->on('carts')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('game_id');

            $table->foreign('game_id')
                ->references('id')
                ->on('games')
                ->cascadeOnDelete();

            $table->primary(['cart_id', 'game_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cart_game');
    }
};
