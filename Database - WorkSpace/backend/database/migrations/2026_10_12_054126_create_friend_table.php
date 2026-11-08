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
            $table->unsignedBigInteger('requester_id');

            $table->foreign('requester_id')
                ->references('user_id')
                ->on('players')
                ->cascadeOnDelete();

            $table->unsignedBigInteger('receiver_id');
            
            $table->foreign('receiver_id')
                ->references('user_id')
                ->on('players')
                ->cascadeOnDelete();

            $table->primary(['requester_id', 'receiver_id']);
        });

        DB::statement("
            ALTER TABLE friend
            ADD CONSTRAINT friend_no_self_reference_check
            CHECK (requester_id <> receiver_id)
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
