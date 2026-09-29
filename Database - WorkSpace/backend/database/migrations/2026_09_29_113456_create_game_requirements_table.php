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
        Schema::create('game_requirements', function (Blueprint $table) {
            $table->id();

            $table->foreignId('game_id')
                ->constrained('games')
                ->cascadeOnDelete();

            $table->string('type', 20);

            $table->string('os', 100)->nullable();
            $table->string('cpu', 200)->nullable();
            $table->string('memory', 100)->nullable();
            $table->string('gpu', 200)->nullable();
            $table->string('storage', 100)->nullable();
            $table->string('directx', 50)->nullable();

            $table->text('additional_notes')->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('game_requirements');
    }
};
