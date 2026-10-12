<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('friend', function (Blueprint $table) {
            $table->unsignedBigInteger('player_id');

            $table->foreign('player_id')
                ->references('user_id')
                ->on('players')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('friend_id');
            
            $table->foreign('friend_id')
                ->references('user_id')
                ->on('players')
                ->cascadeOnDelete();

            $table->primary(['player_id', 'friend_id']);
        });

        DB::statement("
            ALTER TABLE friend
            ADD CONSTRAINT friend_no_self_reference_check
            CHECK (player_id <> friend_id)
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('friend');
    }
};
