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
        Schema::create('games', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('category_id');

            $table->foreign('category_id')
                ->references('id')
                ->on('categories')
                ->restrictOnDelete();

            $table->foreignId('merchant_id')
                ->nullable()
                ->constrained('merchants')
                ->restrictOnDelete();

            $table->string('name');
            $table->text('description')->nullable();
            $table->timestamp('publish_at');
            $table->unsignedBigInteger('sell_num')->default(0);
            $table->string('version', 50);
            $table->decimal('price', 12, 2);
            $table->string('age_rate', 20);
            $table->timestamp('last_update')->nullable();

            $table->timestamps();
        });

        DB::statement(
            'ALTER TABLE games ADD CONSTRAINT games_price_nonnegative CHECK (price >= 0)'
        );

        DB::statement(
            'ALTER TABLE games ADD CONSTRAINT games_sell_num_nonnegative CHECK (sell_num >= 0)'
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
